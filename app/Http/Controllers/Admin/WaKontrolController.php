<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\MetodePembayaranEnum;
use App\Http\Controllers\Controller;
use App\Models\Donasi;
use App\Services\AuditService;
use App\Services\WaNotificationService;
use App\Support\PiiCrypto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class WaKontrolController extends Controller
{
    private const ALLOWED_MODES = ['donatur', 'transaksi'];

    private const ALLOWED_WA_FILTERS = ['belum', 'terkirim', 'gagal'];

    public function index(Request $request, WaNotificationService $wa): View
    {
        $this->authorize('viewAny', Donasi::class);

        $mode = in_array($request->input('mode'), self::ALLOWED_MODES, true)
            ? (string) $request->input('mode')
            : 'donatur';

        $baseQuery = $this->baseApprovedQuery();
        $filters = $this->applyFilters($baseQuery, $request);

        $statusCounts = $this->computeStatusCounts(clone $baseQuery);

        $selectedWa = $filters['selectedWa'];
        if (in_array($selectedWa, self::ALLOWED_WA_FILTERS, true)) {
            $this->applyWaStatusFilter($baseQuery, $selectedWa);
        }

        $summaryRow = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_donasi, COUNT(DISTINCT muzaki_id) as total_donatur, COALESCE(SUM(jumlah), 0) as total_nominal')
            ->first();

        $preview = [
            'total_donasi' => (int) ($summaryRow->total_donasi ?? 0),
            'total_donatur' => (int) ($summaryRow->total_donatur ?? 0),
            'total_nominal' => (float) ($summaryRow->total_nominal ?? 0),
        ];

        $donorGroups = null;
        $donasis = null;

        if ($mode === 'donatur') {
            $donorGroups = $this->buildDonorGroupsPaginator(clone $baseQuery, $wa);
        } else {
            $donasis = $this->buildTransactionPaginator(clone $baseQuery, $wa);
        }

        $waConfig = config('services.whatsapp', []);
        $maxPerDay = max(1, (int) ($waConfig['bulk_max_per_day'] ?? 100));
        $sentTodayCount = Donasi::whereDate('wa_sent_at', today())
            ->distinct()
            ->count('muzaki_id');

        return view('admin.wa-kontrol', [
            'mode' => $mode,
            'donorGroups' => $donorGroups,
            'donasis' => $donasis,
            'preview' => $preview,
            'statusCounts' => $statusCounts,
            'jenisDanaList' => JenisDanaEnum::cases(),
            'metodeList' => MetodePembayaranEnum::cases(),
            'selectedJenis' => $filters['selectedJenis'],
            'selectedMetode' => $filters['selectedMetode'],
            'selectedWa' => $selectedWa,
            'q' => $filters['q'],
            'dari' => $filters['dari'],
            'sampai' => $filters['sampai'],
            'waEnabled' => $wa->isEnabled(),
            'waHasCredentials' => $wa->hasGatewayCredentials(),
            'waDriverName' => $wa->driverName(),
            'maxPerClick' => max(1, (int) ($waConfig['bulk_max_per_click'] ?? 25)),
            'maxPerDay' => $maxPerDay,
            'sentTodayCount' => $sentTodayCount,
            'remainingTodayQuota' => max(0, $maxPerDay - $sentTodayCount),
            'cooldownDays' => max(0, (int) ($waConfig['bulk_cooldown_days'] ?? 30)),
            'delaySeconds' => max(0, (int) ($waConfig['bulk_delay_seconds'] ?? 2)),
        ]);
    }

    public function kirimWA(
        Request $request,
        WaNotificationService $wa,
        AuditService $audit,
        string $donasiId
    ): RedirectResponse {
        $this->authorize('verify', Donasi::class);

        $waConfig = config('services.whatsapp', []);
        $maxPerClick = max(1, (int) ($waConfig['bulk_max_per_click'] ?? 25));
        $maxPerDay = max(1, (int) ($waConfig['bulk_max_per_day'] ?? 100));
        $delaySeconds = max(0, (int) ($waConfig['bulk_delay_seconds'] ?? 2));
        $cooldownDays = max(0, (int) ($waConfig['bulk_cooldown_days'] ?? 30));
        $hoursEnabled = (bool) ($waConfig['bulk_hours_enabled'] ?? false);
        $startHour = (int) ($waConfig['bulk_start_hour'] ?? 8);
        $endHour = (int) ($waConfig['bulk_end_hour'] ?? 20);

        if (! $wa->isEnabled() || ! $wa->hasGatewayCredentials()) {
            return redirect()->back()->with(
                'error',
                "Gateway {$wa->driverName()} belum aktif atau kredensialnya belum diisi. Gunakan tombol WA Web lalu klik Tandai Terkirim untuk mengirim secara manual."
            );
        }

        if ($hoursEnabled) {
            $jam = (int) now()->format('G');
            if ($jam < $startHour || $jam >= $endHour) {
                return redirect()->back()->with(
                    'error',
                    "Pengiriman WA hanya diperbolehkan pukul {$startHour}.00 hingga {$endHour}.00 WIB agar tidak dianggap spam."
                );
            }
        }

        [$valid, $invalidCount] = $this->resolveApprovedDonations($donasiId);
        if ($valid->isEmpty()) {
            return redirect()->back()->with(
                'error',
                'Tidak ada donasi berstatus disetujui dengan nomor HP donatur yang valid.'
            );
        }

        $grouped = $valid->groupBy('muzaki_id');

        if ($grouped->count() > $maxPerClick) {
            return redirect()->back()->with(
                'error',
                "Maksimal {$maxPerClick} donatur unik per sekali kirim (dipilih {$grouped->count()} donatur). Silakan kirim bertahap."
            );
        }

        $sentTodayCount = Donasi::whereDate('wa_sent_at', today())
            ->distinct()
            ->count('muzaki_id');
        $remainingQuota = max(0, $maxPerDay - $sentTodayCount);

        if ($grouped->count() > $remainingQuota) {
            return redirect()->back()->with(
                'error',
                "Kuota harian tercapai: hari ini sudah terkirim {$sentTodayCount}/{$maxPerDay} donatur (sisa kuota {$remainingQuota} donatur)."
            );
        }

        $recentDonorIds = collect();
        if ($cooldownDays > 0 && ! $request->boolean('force')) {
            $recentDonorIds = Donasi::whereIn('muzaki_id', $grouped->keys()->all())
                ->where('wa_status', 'terkirim')
                ->where('wa_sent_at', '>=', now()->subDays($cooldownDays))
                ->pluck('muzaki_id')
                ->unique();
        }

        $eligibleGroups = $grouped->reject(
            fn (Collection $items, $muzakiId) => $recentDonorIds->contains($muzakiId)
        );
        $skippedCooldown = $grouped->count() - $eligibleGroups->count();

        if ($eligibleGroups->isEmpty()) {
            return redirect()->back()->with(
                'error',
                "Semua donatur terpilih sudah pernah dikirimi WA dalam {$cooldownDays} hari terakhir (pembatas anti-spam aktif)."
            );
        }

        @set_time_limit(max(30, ($eligibleGroups->count() * $delaySeconds) + 30));

        $sentGroups = 0;
        $sentTransactions = 0;
        $failedGroups = 0;
        $processed = 0;
        $totalEligible = $eligibleGroups->count();

        foreach ($eligibleGroups as $items) {
            $processed++;
            /** @var Donasi $firstItem */
            $firstItem = $items->sortByDesc('tanggal')->first();
            $muzaki = $firstItem->muzaki;
            $totalNominal = (float) $items->sum('jumlah');
            $jenisLabel = $this->formatJenisLabel($items);

            $ok = $wa->sendDonationThanks(
                (string) $muzaki->no_hp,
                (string) ($muzaki->nama ?? 'Donatur'),
                $totalNominal,
                $jenisLabel,
                $firstItem->tanggal
            );

            $itemIds = $items->pluck('id')->all();

            if ($ok) {
                Donasi::whereIn('id', $itemIds)->update([
                    'wa_status' => 'terkirim',
                    'wa_sent_at' => now(),
                    'wa_error' => null,
                ]);
                $audit->log('wa_sent', $firstItem, [
                    'muzaki_id' => $muzaki->id,
                    'donasi_ids' => $itemIds,
                    'tx_count' => count($itemIds),
                    'total_nominal' => $totalNominal,
                    'driver' => $wa->driver(),
                ]);
                $sentGroups++;
                $sentTransactions += count($itemIds);
            } else {
                Donasi::whereIn('id', $itemIds)->update([
                    'wa_status' => 'gagal',
                    'wa_error' => "Gagal mengirim via {$wa->driverName()} (periksa device/kuota/token atau gunakan WA Web manual).",
                ]);
                $failedGroups++;
            }

            if ($delaySeconds > 0 && $processed < $totalEligible) {
                sleep($delaySeconds);
            }
        }

        $parts = [];
        if ($sentGroups > 0) {
            $parts[] = "Berhasil mengirim WA ke {$sentGroups} donatur ({$sentTransactions} transaksi) via {$wa->driverName()}";
        }
        if ($failedGroups > 0) {
            $parts[] = "{$failedGroups} donatur gagal dikirim";
        }
        if ($skippedCooldown > 0) {
            $parts[] = "{$skippedCooldown} donatur dilewati karena sudah dikirimi WA dalam {$cooldownDays} hari terakhir";
        }
        if ($invalidCount > 0) {
            $parts[] = "{$invalidCount} transaksi dilewati karena belum disetujui atau belum punya No. HP";
        }

        $message = implode('. ', $parts).'.';

        if ($sentGroups === 0) {
            return redirect()->back()->with('error', $message);
        }

        return redirect()->back()->with('success', $message);
    }

    public function tandaiTerkirim(
        AuditService $audit,
        string $donasiId
    ): RedirectResponse {
        $this->authorize('verify', Donasi::class);

        [$valid, $invalidCount] = $this->resolveApprovedDonations($donasiId);
        if ($valid->isEmpty()) {
            return redirect()->back()->with(
                'error',
                'Tidak ada donasi berstatus disetujui dengan nomor HP valid untuk ditandai terkirim.'
            );
        }

        $grouped = $valid->groupBy('muzaki_id');
        $now = now();

        Donasi::whereIn('id', $valid->pluck('id')->all())->update([
            'wa_status' => 'terkirim',
            'wa_sent_at' => $now,
            'wa_error' => null,
        ]);

        foreach ($grouped as $items) {
            /** @var Donasi $firstItem */
            $firstItem = $items->first();
            $audit->log('wa_marked_sent', $firstItem, [
                'muzaki_id' => $firstItem->muzaki_id,
                'donasi_ids' => $items->pluck('id')->all(),
                'tx_count' => $items->count(),
                'total_nominal' => (float) $items->sum('jumlah'),
                'method' => 'manual_wa_web',
            ]);
        }

        $message = "Berhasil menandai {$grouped->count()} donatur ({$valid->count()} transaksi) sebagai terkirim via WA manual.";
        if ($invalidCount > 0) {
            $message .= " {$invalidCount} transaksi dilewati karena belum disetujui atau tidak memiliki No. HP.";
        }

        return redirect()->back()->with('success', $message);
    }

    private function baseApprovedQuery(): Builder
    {
        return Donasi::query()
            ->where('status', DonationStatusEnum::APPROVED->value)
            ->whereHas('muzaki', fn ($mq) => $mq->whereNotNull('no_hp')->where('no_hp', '!=', ''));
    }

    /**
     * @return array{q: string, dari: string, sampai: string, selectedJenis: string, selectedMetode: string, selectedWa: string}
     */
    private function applyFilters(Builder $query, Request $request): array
    {
        $q = trim((string) $request->input('q', ''));
        if ($q !== '') {
            $npwzHash = PiiCrypto::hashId($q);
            $nikHash = PiiCrypto::hashId($q);
            $phoneHash = PiiCrypto::hashPhone($q);

            $query->where(function ($sub) use ($q, $npwzHash, $nikHash, $phoneHash) {
                $sub->where('midtrans_order_id', 'like', "%{$q}%")
                    ->orWhereHas('muzaki', function ($mq) use ($q, $npwzHash, $nikHash, $phoneHash) {
                        $mq->where('nama', 'like', "%{$q}%");
                        if ($npwzHash !== null) {
                            $mq->orWhere('npwz_hash', $npwzHash);
                        }
                        if ($nikHash !== null) {
                            $mq->orWhere('nik_hash', $nikHash);
                        }
                        if ($phoneHash !== null) {
                            $mq->orWhere('no_hp_hash', $phoneHash);
                        }
                    });
            });
        }

        $selectedJenis = (string) $request->input('jenis_dana', '');
        if ($selectedJenis !== '' && JenisDanaEnum::tryFrom($selectedJenis) !== null) {
            $query->where('jenis_dana', $selectedJenis);
        } else {
            $selectedJenis = '';
        }

        $selectedMetode = (string) $request->input('metode', '');
        if ($selectedMetode !== '' && MetodePembayaranEnum::tryFrom($selectedMetode) !== null) {
            $query->where('metode', $selectedMetode);
        } else {
            $selectedMetode = '';
        }

        $dari = trim((string) $request->input('dari', ''));
        if ($dari !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) === 1) {
            $query->whereDate('tanggal', '>=', $dari);
        } else {
            $dari = '';
        }

        $sampai = trim((string) $request->input('sampai', ''));
        if ($sampai !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) === 1) {
            $query->whereDate('tanggal', '<=', $sampai);
        } else {
            $sampai = '';
        }

        $selectedWa = (string) $request->input('wa_status', '');
        if (! in_array($selectedWa, self::ALLOWED_WA_FILTERS, true)) {
            $selectedWa = '';
        }

        return [
            'q' => $q,
            'dari' => $dari,
            'sampai' => $sampai,
            'selectedJenis' => $selectedJenis,
            'selectedMetode' => $selectedMetode,
            'selectedWa' => $selectedWa,
        ];
    }

    private function applyWaStatusFilter(Builder $query, string $waStatus): void
    {
        if ($waStatus === 'belum') {
            $query->where(fn ($sub) => $sub
                ->whereNull('wa_status')
                ->orWhere('wa_status', '')
                ->orWhere('wa_status', 'belum'));
        } else {
            $query->where('wa_status', $waStatus);
        }
    }

    /**
     * @return array{semua: int, belum: int, terkirim: int, gagal: int}
     */
    private function computeStatusCounts(Builder $query): array
    {
        $rows = $query
            ->selectRaw('wa_status, COUNT(*) as total')
            ->groupBy('wa_status')
            ->get();

        $counts = [
            'semua' => 0,
            'belum' => 0,
            'terkirim' => 0,
            'gagal' => 0,
        ];

        foreach ($rows as $row) {
            $total = (int) $row->total;
            $status = (string) ($row->wa_status ?? '');
            $counts['semua'] += $total;

            if ($status === 'terkirim') {
                $counts['terkirim'] += $total;
            } elseif ($status === 'gagal') {
                $counts['gagal'] += $total;
            } else {
                $counts['belum'] += $total;
            }
        }

        return $counts;
    }

    private function buildDonorGroupsPaginator(Builder $filteredQuery, WaNotificationService $wa)
    {
        $paginator = (clone $filteredQuery)
            ->selectRaw('muzaki_id, MAX(tanggal) as last_date, MIN(tanggal) as first_date, MAX(id) as max_id')
            ->groupBy('muzaki_id')
            ->orderByDesc('last_date')
            ->orderByDesc('max_id')
            ->paginate(15)
            ->withQueryString();

        $pageMuzakiIds = $paginator->getCollection()->pluck('muzaki_id')->all();

        $groupedDonations = $pageMuzakiIds === []
            ? collect()
            : (clone $filteredQuery)
                ->with('muzaki')
                ->whereIn('muzaki_id', $pageMuzakiIds)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get()
                ->groupBy('muzaki_id');

        $paginator->through(function ($row) use ($groupedDonations, $wa) {
            /** @var Collection<int, Donasi> $items */
            $items = $groupedDonations->get($row->muzaki_id, collect());
            /** @var Donasi|null $latest */
            $latest = $items->first();
            $muzaki = $latest?->muzaki;
            $totalNominal = (float) $items->sum('jumlah');
            $jenisLabel = $this->formatJenisLabel($items);
            $methods = $items
                ->map(fn (Donasi $d) => $d->metode instanceof MetodePembayaranEnum
                    ? $d->metode->label()
                    : ucfirst((string) $d->metode))
                ->filter()
                ->unique()
                ->values()
                ->implode(', ');

            $txCount = $items->count();
            $sentCount = $items->where('wa_status', 'terkirim')->count();
            $failedCount = $items->where('wa_status', 'gagal')->count();

            if ($txCount > 0 && $sentCount === $txCount) {
                $groupStatus = 'terkirim';
            } elseif ($sentCount > 0) {
                $groupStatus = 'sebagian';
            } elseif ($failedCount > 0) {
                $groupStatus = 'gagal';
            } else {
                $groupStatus = 'belum';
            }

            $latestDate = $latest?->tanggal;
            $earliestDate = $items->last()?->tanggal;
            $previewMessage = $wa->buildDonationThanksMessage(
                (string) ($muzaki?->nama ?? 'Donatur'),
                $totalNominal,
                $jenisLabel,
                $latestDate
            );

            return (object) [
                'muzaki_id' => $row->muzaki_id,
                'muzaki' => $muzaki,
                'donasi_ids' => $items->pluck('id')->implode(','),
                'tx_count' => $txCount,
                'sent_count' => $sentCount,
                'failed_count' => $failedCount,
                'total_nominal' => $totalNominal,
                'jenis_summary' => $jenisLabel,
                'methods_summary' => $methods !== '' ? $methods : 'Lainnya',
                'first_date' => $earliestDate,
                'last_date' => $latestDate,
                'wa_group_status' => $groupStatus,
                'last_wa_sent_at' => $items->pluck('wa_sent_at')->filter()->max(),
                'last_wa_error' => $items->where('wa_status', 'gagal')->pluck('wa_error')->filter()->first(),
                'preview_message' => $previewMessage,
                'wa_web_url' => $wa->buildWhatsAppWebUrl((string) ($muzaki?->no_hp ?? ''), $previewMessage),
            ];
        });

        return $paginator;
    }

    private function buildTransactionPaginator(Builder $filteredQuery, WaNotificationService $wa)
    {
        $donasis = $filteredQuery
            ->with('muzaki')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $donasis->through(function (Donasi $donasi) use ($wa) {
            $jenisLabel = $this->formatSingleJenisLabel($donasi);
            $message = $wa->buildDonationThanksMessage(
                (string) ($donasi->muzaki?->nama ?? 'Donatur'),
                (float) $donasi->jumlah,
                $jenisLabel,
                $donasi->tanggal
            );
            $donasi->setAttribute('jenis_label', $jenisLabel);
            $donasi->setAttribute('preview_message', $message);
            $donasi->setAttribute(
                'wa_web_url',
                $wa->buildWhatsAppWebUrl((string) ($donasi->muzaki?->no_hp ?? ''), $message)
            );

            return $donasi;
        });

        return $donasis;
    }

    private function formatSingleJenisLabel(Donasi $donasi): string
    {
        if ($donasi->jenis_dana instanceof JenisDanaEnum) {
            return $donasi->jenis_dana->label();
        }

        $raw = (string) $donasi->jenis_dana;

        return $raw !== '' ? ucfirst(str_replace('_', ' ', $raw)) : 'ZIS';
    }

    /**
     * @param  Collection<int, Donasi>  $items
     */
    private function formatJenisLabel(Collection $items): string
    {
        $labels = $items
            ->map(fn (Donasi $d) => $this->formatSingleJenisLabel($d))
            ->unique()
            ->values();

        if ($labels->isEmpty()) {
            return 'ZIS';
        }

        if ($labels->count() <= 3) {
            return $labels->implode(', ');
        }

        $head = $labels->take(3)->implode(', ');
        $remaining = $labels->count() - 3;

        return "{$head}, dan {$remaining} jenis lainnya";
    }

    /**
     * @return array{0: Collection<int, Donasi>, 1: int}
     */
    private function resolveApprovedDonations(string $donasiId): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', explode(',', $donasiId)),
            fn (int $id) => $id > 0
        )));

        if ($ids === []) {
            return [collect(), 0];
        }

        $records = Donasi::with('muzaki')->whereIn('id', $ids)->get();

        $valid = $records->filter(
            fn (Donasi $d) => $d->status === DonationStatusEnum::APPROVED
                && $d->muzaki !== null
                && ! empty($d->muzaki->no_hp)
        )->values();

        $invalidCount = $records->count() - $valid->count();

        return [$valid, $invalidCount];
    }
}
