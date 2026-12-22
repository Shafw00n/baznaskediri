<?php

namespace App\Http\Controllers;

use App\Enums\AsnafEnum;
use App\Enums\BidangEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\KategoriMustahikEnum;
use App\Enums\MetodePembayaranEnum;
use App\Enums\PermissionEnum;
use App\Enums\StatusMustahikEnum;
use App\Enums\StatusPermohonanEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Models\AmilOperasional;
use App\Models\Aset;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\HibahOperasional;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\Registration;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratPermohonan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user?->isMuzakiUpz()) {
            return redirect()->route('muzaki-upz.dashboard');
        }
        if ($user?->isMustahik()) {
            return redirect()->route('portal-mustahik.dashboard');
        }

        $period = $this->resolvePeriod($request->string('periode')->toString());
        $perms = $this->resolvePermissions($user);
        $queues = $this->pendingQueues($user, $perms, $request);

        $dashboard = [
            'period' => $period,
            'periodOptions' => $this->periodOptions(),
            'perms' => $perms,
            'queues' => $queues,
            'zis' => $perms['seeZis']
                ? $this->zisMetrics($period['start'], $period['end'], $queues)
                : null,
            'asnafDistribution' => $perms['seeZis']
                ? $this->asnafDistribution($period['start'], $period['end'])
                : [],
            'grafik' => $perms['seeZis']
                ? $this->grafikBulanan($period['chartYear'], $period['rolling12'])
                : null,
            'transactions' => ($perms['donasi'] || $perms['penyaluran'])
                ? $this->recentTransactions($perms['donasi'], $perms['penyaluran'])
                : [],
            'ops' => $perms['seeOps']
                ? $this->operationalAndAdminSummary($perms, $period['start'], $period['end'])
                : null,
            'recentProposals' => ($perms['bidangEmpatFocused'] && $perms['arsipSurat'])
                ? $this->recentArsipProposals()
                : [],
        ];

        return view('dashboard', compact('dashboard'));
    }

    /**
     * @return array{key: string, label: string, start: ?string, end: ?string, chartYear: int, rolling12: bool}
     */
    private function resolvePeriod(string $key): array
    {
        $now = now();

        return match ($key) {
            'bulan_ini' => [
                'key' => 'bulan_ini',
                'label' => 'Bulan '.$now->translatedFormat('F Y'),
                'start' => $now->copy()->startOfMonth()->toDateString(),
                'end' => $now->copy()->endOfMonth()->toDateString(),
                'chartYear' => $now->year,
                'rolling12' => false,
            ],
            'tahun_lalu' => [
                'key' => 'tahun_lalu',
                'label' => 'Tahun '.($now->year - 1),
                'start' => $now->copy()->subYear()->startOfYear()->toDateString(),
                'end' => $now->copy()->subYear()->endOfYear()->toDateString(),
                'chartYear' => $now->year - 1,
                'rolling12' => false,
            ],
            'semua' => [
                'key' => 'semua',
                'label' => 'Semua Periode',
                'start' => null,
                'end' => null,
                'chartYear' => $now->year,
                'rolling12' => true,
            ],
            default => [
                'key' => 'tahun_ini',
                'label' => 'Tahun '.$now->year,
                'start' => $now->copy()->startOfYear()->toDateString(),
                'end' => $now->copy()->endOfYear()->toDateString(),
                'chartYear' => $now->year,
                'rolling12' => false,
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    private function periodOptions(): array
    {
        $now = now();

        return [
            'tahun_ini' => 'Tahun '.$now->year,
            'bulan_ini' => 'Bulan Ini ('.$now->translatedFormat('M Y').')',
            'tahun_lalu' => 'Tahun '.($now->year - 1),
            'semua' => 'Semua Periode',
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function resolvePermissions(?User $user): array
    {
        $has = static fn (PermissionEnum $perm): bool => $user?->hasPermission($perm) ?? false;

        $donasi = $has(PermissionEnum::VIEW_DONASI);
        $verifyDonasi = $has(PermissionEnum::VERIFY_DONASI);
        $penyaluran = $has(PermissionEnum::VIEW_PENYALURAN);
        $muzaki = $has(PermissionEnum::VIEW_MUZAKIS);
        $mustahik = $has(PermissionEnum::VIEW_MUSTAHIKS);
        $permohonan = $has(PermissionEnum::VIEW_PERMOHONANS);
        $registrasi = $has(PermissionEnum::VIEW_REGISTRASI);
        $laporan = $has(PermissionEnum::VIEW_LAPORAN);
        $amilOps = $has(PermissionEnum::VIEW_AMIL_OPERASIONAL);
        $hibahOps = $has(PermissionEnum::VIEW_HIBAH_OPERASIONAL);
        $arsipSurat = $has(PermissionEnum::VIEW_ARSIP_SURAT);
        $aset = $has(PermissionEnum::VIEW_ASET);

        $seeZis = $donasi || $penyaluran || $laporan || $muzaki || $mustahik;
        $seeOps = $amilOps || $hibahOps || $arsipSurat || $aset;
        $bidangEmpatFocused = $user?->bidang === BidangEnum::ADMINISTRASI_SDM_UMUM && ! $donasi && ! $penyaluran;

        return compact(
            'donasi', 'verifyDonasi', 'penyaluran', 'muzaki', 'mustahik',
            'permohonan', 'registrasi', 'laporan', 'amilOps', 'hibahOps',
            'arsipSurat', 'aset', 'seeZis', 'seeOps', 'bidangEmpatFocused'
        );
    }

    /**
     * Hitung seluruh antrean verifikasi & tindak lanjut dengan query COUNT ringan
     * sekaligus isi cache badge sidebar pada request yang sama agar tidak query ganda.
     *
     * @param  array<string, bool>  $perms
     * @return array{permohonan: int, donasi: int, batch: int, penyaluran: int, registrasi: int, wa: int, total: int}
     */
    private function pendingQueues(?User $user, array $perms, Request $request): array
    {
        $permohonan = $perms['permohonan']
            ? Permohonan::where('status', StatusPermohonanEnum::PENDING_VERIFIKASI->value)->count()
            : 0;
        $donasi = $perms['donasi']
            ? Donasi::where('status', DonationStatusEnum::PENDING->value)->count()
            : 0;
        $batch = $perms['verifyDonasi']
            ? DonasiBatch::whereIn('status', [DonasiBatch::STATUS_PENDING, DonasiBatch::STATUS_PARTIAL])->count()
            : 0;
        $penyaluran = $perms['penyaluran']
            ? Penyaluran::where('status', DonationStatusEnum::PENDING->value)->count()
            : 0;
        $registrasi = $perms['registrasi']
            ? Registration::where('status', StatusRegistrasiEnum::PENDING_VERIFIKASI->value)->count()
            : 0;
        $wa = $perms['donasi']
            ? Donasi::where('status', DonationStatusEnum::APPROVED->value)
                ->whereNull('wa_sent_at')
                ->whereHas('muzaki', fn ($q) => $q->whereNotNull('no_hp')->where('no_hp', '!=', ''))
                ->count()
            : 0;

        $request->attributes->set('_simbaznas_sidebar_badges', [
            'permohonans' => $permohonan,
            'registrasi' => $registrasi,
            'batch' => $batch,
            'wa' => $wa,
        ]);

        return [
            'permohonan' => $permohonan,
            'donasi' => $donasi,
            'batch' => $batch,
            'penyaluran' => $penyaluran,
            'registrasi' => $registrasi,
            'wa' => $wa,
            'total' => $permohonan + $donasi + $batch + $penyaluran + $registrasi + $wa,
        ];
    }

    /**
     * @param  array<string, int>  $queues
     * @return array<string, mixed>
     */
    private function zisMetrics(?string $start, ?string $end, array $queues): array
    {
        $donasiByJenis = $this->applyDateRange(
            DB::table('donasis')->whereNull('deleted_at')->where('status', DonationStatusEnum::APPROVED->value),
            'tanggal',
            $start,
            $end
        )
            ->selectRaw('jenis_dana, SUM(jumlah) as total')
            ->groupBy('jenis_dana')
            ->pluck('total', 'jenis_dana');

        $totalZakat = (float) ($donasiByJenis['zakat'] ?? 0)
            + (float) ($donasiByJenis[JenisDanaEnum::ZAKAT_MAAL->value] ?? 0)
            + (float) ($donasiByJenis[JenisDanaEnum::ZAKAT_FITRAH->value] ?? 0);

        $totalInfakDskl = (float) ($donasiByJenis['infaq'] ?? 0)
            + (float) ($donasiByJenis['sedekah'] ?? 0)
            + (float) ($donasiByJenis[JenisDanaEnum::IST->value] ?? 0)
            + (float) ($donasiByJenis[JenisDanaEnum::ISTT->value] ?? 0)
            + (float) ($donasiByJenis[JenisDanaEnum::DSKL->value] ?? 0)
            + (float) ($donasiByJenis[JenisDanaEnum::FIDYAH->value] ?? 0);

        $totalDonasi = (float) $donasiByJenis->sum();

        $penyaluranAgg = $this->applyDateRange(
            DB::table('penyalurans')->whereNull('deleted_at')->where('status', DonationStatusEnum::APPROVED->value),
            'tanggal',
            $start,
            $end
        )
            ->selectRaw('COALESCE(SUM(jumlah), 0) as total_jumlah, COUNT(*) as tx_count, COUNT(DISTINCT mustahik_id) as mustahik_terbantu')
            ->first();

        $totalPenyaluran = (float) ($penyaluranAgg->total_jumlah ?? 0);
        $penyaluranTxCount = (int) ($penyaluranAgg->tx_count ?? 0);
        $mustahikTerbantu = (int) ($penyaluranAgg->mustahik_terbantu ?? 0);

        $saldoNet = $totalDonasi - $totalPenyaluran;
        $acrPercent = $totalDonasi > 0 ? round(($totalPenyaluran / $totalDonasi) * 100, 1) : 0.0;

        $muzakiCounts = Muzaki::where('is_active', true)
            ->selectRaw('jenis, COUNT(*) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis');

        $muzakiPerorangan = (int) ($muzakiCounts[JenisMuzakiEnum::INDIVIDU->value] ?? 0);
        $muzakiLembaga = (int) ($muzakiCounts[JenisMuzakiEnum::LEMBAGA->value] ?? 0);
        $totalMuzakki = (int) $muzakiCounts->sum();
        $totalMustahikAktif = Mustahik::where('status', StatusMustahikEnum::AKTIF->value)->count();

        return [
            'totalDonasi' => $totalDonasi,
            'totalZakat' => $totalZakat,
            'totalInfakDskl' => $totalInfakDskl,
            'totalPenyaluran' => $totalPenyaluran,
            'penyaluranTxCount' => $penyaluranTxCount,
            'mustahikTerbantu' => $mustahikTerbantu,
            'saldoNet' => $saldoNet,
            'acrPercent' => $acrPercent,
            'totalMuzakki' => $totalMuzakki,
            'muzakiPerorangan' => $muzakiPerorangan,
            'muzakiLembaga' => $muzakiLembaga,
            'totalMustahikAktif' => $totalMustahikAktif,
            'pendingDonasi' => $queues['donasi'],
            'pendingBatch' => $queues['batch'],
            'pendingPenyaluran' => $queues['penyaluran'],
        ];
    }

    /**
     * Distribusi per Asnaf menggunakan periode yang sama persis dengan KPI Dana Disalurkan.
     *
     * @return array<int, array{label: string, percent: int, amount: float, color: string}>
     */
    private function asnafDistribution(?string $start, ?string $end): array
    {
        $colors = [
            'fakir' => 'bg-rose-600',
            'miskin' => 'bg-amber-500',
            'fisabilillah' => 'bg-emerald-600',
            'ibnu_sabil' => 'bg-sky-500',
            'gharim' => 'bg-violet-500',
            'muallaf' => 'bg-teal-500',
            'riqab' => 'bg-indigo-500',
            'lainnya' => 'bg-slate-500',
        ];

        $rows = $this->applyDateRange(
            DB::table('penyalurans')
                ->leftJoin('mustahiks', 'penyalurans.mustahik_id', '=', 'mustahiks.id')
                ->whereNull('penyalurans.deleted_at')
                ->where('penyalurans.status', DonationStatusEnum::APPROVED->value),
            'penyalurans.tanggal',
            $start,
            $end
        )
            ->selectRaw("COALESCE(NULLIF(penyalurans.asnaf, ''), mustahiks.kategori, 'lainnya') as asnaf_key, SUM(penyalurans.jumlah) as total")
            ->groupBy('asnaf_key')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $grouped = [];
        foreach ($rows as $row) {
            $rawKey = strtolower(trim((string) $row->asnaf_key));
            $enum = AsnafEnum::tryFrom($rawKey);
            $label = $enum?->label()
                ?? KategoriMustahikEnum::tryFrom($rawKey)?->label()
                ?? 'Lainnya';
            $colorKey = $enum?->value ?? (isset($colors[$rawKey]) ? $rawKey : 'lainnya');

            if (! isset($grouped[$label])) {
                $grouped[$label] = ['amount' => 0.0, 'color' => $colors[$colorKey] ?? 'bg-slate-500'];
            }
            $grouped[$label]['amount'] += (float) $row->total;
        }

        uasort($grouped, static fn (array $a, array $b): int => $b['amount'] <=> $a['amount']);

        $total = max(1.0, array_sum(array_column($grouped, 'amount')));
        $result = [];
        foreach ($grouped as $label => $item) {
            $result[] = [
                'label' => $label,
                'percent' => (int) round(($item['amount'] / $total) * 100),
                'amount' => $item['amount'],
                'color' => $item['color'],
            ];
        }

        return $result;
    }

    /**
     * Grafik 12 bulan berbasis SQL GROUP BY (mengembalikan maksimal 12 baris dari DB).
     *
     * @return array<string, mixed>
     */
    private function grafikBulanan(int $chartYear, bool $rolling12): array
    {
        $driver = DB::connection()->getDriverName();
        $labels = [];
        $penerimaan = [];
        $penyaluran = [];

        if ($rolling12) {
            $ymExpr = $driver === 'sqlite'
                ? "strftime('%Y-%m', tanggal)"
                : "DATE_FORMAT(tanggal, '%Y-%m')";
            $rangeStart = now()->subMonths(11)->startOfMonth()->toDateString();
            $rangeEnd = now()->endOfMonth()->toDateString();

            $donasiMap = DB::table('donasis')
                ->whereNull('deleted_at')
                ->where('status', DonationStatusEnum::APPROVED->value)
                ->whereBetween('tanggal', [$rangeStart, $rangeEnd])
                ->selectRaw("{$ymExpr} as bucket, SUM(jumlah) as total")
                ->groupBy('bucket')
                ->pluck('total', 'bucket');

            $penyaluranMap = DB::table('penyalurans')
                ->whereNull('deleted_at')
                ->where('status', DonationStatusEnum::APPROVED->value)
                ->whereBetween('tanggal', [$rangeStart, $rangeEnd])
                ->selectRaw("{$ymExpr} as bucket, SUM(jumlah) as total")
                ->groupBy('bucket')
                ->pluck('total', 'bucket');

            for ($i = 11; $i >= 0; $i--) {
                $m = now()->subMonths($i);
                $bucket = $m->format('Y-m');
                $labels[] = $m->format("M 'y");
                $penerimaan[] = (float) ($donasiMap[$bucket] ?? 0);
                $penyaluran[] = (float) ($penyaluranMap[$bucket] ?? 0);
            }
            $subtitle = '12 bulan terakhir ('.now()->subMonths(11)->format('M Y').' – '.now()->format('M Y').')';
        } else {
            $monthExpr = $driver === 'sqlite'
                ? "CAST(strftime('%m', tanggal) AS INTEGER)"
                : 'MONTH(tanggal)';
            $yStart = Carbon::createFromDate($chartYear, 1, 1)->toDateString();
            $yEnd = Carbon::createFromDate($chartYear, 12, 31)->toDateString();

            $donasiMap = DB::table('donasis')
                ->whereNull('deleted_at')
                ->where('status', DonationStatusEnum::APPROVED->value)
                ->whereBetween('tanggal', [$yStart, $yEnd])
                ->selectRaw("{$monthExpr} as m, SUM(jumlah) as total")
                ->groupBy('m')
                ->pluck('total', 'm');

            $penyaluranMap = DB::table('penyalurans')
                ->whereNull('deleted_at')
                ->where('status', DonationStatusEnum::APPROVED->value)
                ->whereBetween('tanggal', [$yStart, $yEnd])
                ->selectRaw("{$monthExpr} as m, SUM(jumlah) as total")
                ->groupBy('m')
                ->pluck('total', 'm');

            $shortMonths = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
            foreach ($shortMonths as $num => $name) {
                $labels[] = $name;
                $penerimaan[] = (float) ($donasiMap[$num] ?? 0);
                $penyaluran[] = (float) ($penyaluranMap[$num] ?? 0);
            }
            $subtitle = 'Rekap bulanan Januari – Desember '.$chartYear;
        }

        $rawMax = max(0.0, ...$penerimaan, ...$penyaluran);
        $maxVal = $rawMax > 0 ? $this->niceCeiling($rawMax) : 1000000.0;
        $ticks = [];
        for ($i = 4; $i >= 0; $i--) {
            $val = ($maxVal / 4) * $i;
            $ticks[] = [
                'y' => 180 - ($i * 45),
                'label' => $this->formatCompactIdr($val),
            ];
        }

        return [
            'labels' => $labels,
            'penerimaan' => $penerimaan,
            'penyaluran' => $penyaluran,
            'maxVal' => $maxVal,
            'ticks' => $ticks,
            'subtitle' => $subtitle,
        ];
    }

    /**
     * Ambil maksimal 5 mutasi terbaru per tabel (bukan seluruh tabel) agar hemat I/O & memori.
     *
     * @return array<int, array<string, mixed>>
     */
    private function recentTransactions(bool $canDonasi, bool $canPenyaluran): array
    {
        $items = collect();

        if ($canDonasi) {
            $donasis = Donasi::with(['muzaki:id,nama,jenis', 'verifier:id,name'])
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(5)
                ->get();

            $creatorIds = $donasis->pluck('created_by')->filter()->unique()->all();
            $creators = $creatorIds !== []
                ? User::whereIn('id', $creatorIds)->get(['id', 'name', 'role'])->keyBy('id')
                : collect();

            foreach ($donasis as $d) {
                $creator = $creators->get($d->created_by);
                $metodeRaw = strtolower((string) ($d->metode instanceof \BackedEnum ? $d->metode->value : ($d->metode ?? '')));
                if ($d->verifier !== null) {
                    $sumberPetugas = $d->verifier->name;
                } elseif ($creator !== null && $creator->isAmilRole()) {
                    $sumberPetugas = $creator->name;
                } elseif ($d->batch_id !== null || ($creator !== null && $creator->isMuzakiUpz())) {
                    $sumberPetugas = 'Portal UPZ (Mandiri)';
                } elseif (in_array($metodeRaw, ['midtrans', 'online'], true)) {
                    $sumberPetugas = 'Portal / Online';
                } else {
                    $sumberPetugas = 'Mandiri / Publik';
                }

                $statusEnum = $d->status ?? DonationStatusEnum::PENDING;
                $items->push([
                    'tipe' => 'penerimaan',
                    'jenis' => $d->jenis_dana?->label() ?? 'ZIS',
                    'namaPihak' => $d->muzaki?->nama ?? '-',
                    'metode' => $d->metode instanceof MetodePembayaranEnum ? $d->metode->label() : strtoupper($metodeRaw ?: 'Manual'),
                    'sumberPetugas' => $sumberPetugas,
                    'statusValue' => $statusEnum->value,
                    'statusLabel' => $statusEnum->label(),
                    'jumlah' => (float) $d->jumlah,
                    'tanggal' => $d->tanggal?->format('d M Y') ?? '-',
                    'sortKey' => ($d->tanggal?->format('Y-m-d') ?? '0000-00-00').'-'.str_pad((string) $d->id, 10, '0', STR_PAD_LEFT),
                ]);
            }
        }

        if ($canPenyaluran) {
            $penyalurans = Penyaluran::with(['mustahik:id,nama', 'verifier:id,name'])
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(5)
                ->get();

            foreach ($penyalurans as $p) {
                $statusEnum = $p->status ?? DonationStatusEnum::PENDING;
                $items->push([
                    'tipe' => 'penyaluran',
                    'jenis' => $p->jenis_bantuan ?: ($p->asnaf?->label() ?? 'Penyaluran'),
                    'namaPihak' => $p->mustahik?->nama ?? '-',
                    'metode' => strtoupper((string) ($p->sumber_dana ?: 'ZIS')),
                    'sumberPetugas' => $p->verifier?->name ?? 'Amil BAZNAS',
                    'statusValue' => $statusEnum->value,
                    'statusLabel' => $statusEnum->label(),
                    'jumlah' => (float) $p->jumlah,
                    'tanggal' => $p->tanggal?->format('d M Y') ?? '-',
                    'sortKey' => ($p->tanggal?->format('Y-m-d') ?? '0000-00-00').'-'.str_pad((string) $p->id, 10, '0', STR_PAD_LEFT),
                ]);
            }
        }

        return $items
            ->sortByDesc('sortKey')
            ->values()
            ->take(5)
            ->all();
    }

    /**
     * Ringkasan Operasional Lembaga & Administrasi Umum (RBAC-aware, agregasi ringan).
     *
     * @param  array<string, bool>  $perms
     * @return array<string, mixed>
     */
    private function operationalAndAdminSummary(array $perms, ?string $start, ?string $end): array
    {
        $summary = [];

        if ($perms['amilOps']) {
            $amilAgg = $this->applyDateRange(
                DB::table('amil_operasionals')->whereNull('deleted_at'),
                'tanggal',
                $start,
                $end
            )
                ->selectRaw('kategori_sdm, COALESCE(SUM(nominal), 0) as total, COUNT(*) as cnt')
                ->groupBy('kategori_sdm')
                ->get();

            $sdm = 0.0;
            $nonSdm = 0.0;
            $count = 0;
            foreach ($amilAgg as $r) {
                $count += (int) $r->cnt;
                if ($r->kategori_sdm === AmilOperasional::KATEGORI_SDM) {
                    $sdm += (float) $r->total;
                } else {
                    $nonSdm += (float) $r->total;
                }
            }

            $summary['amil'] = [
                'total' => $sdm + $nonSdm,
                'sdm' => $sdm,
                'nonSdm' => $nonSdm,
                'count' => $count,
            ];
        }

        if ($perms['hibahOps']) {
            $hibahAgg = $this->applyDateRange(
                DB::table('hibah_operasionals')->whereNull('deleted_at'),
                'tanggal',
                $start,
                $end
            )
                ->selectRaw('jenis_transaksi, COALESCE(SUM(nominal), 0) as total')
                ->groupBy('jenis_transaksi')
                ->pluck('total', 'jenis_transaksi');

            $masuk = (float) ($hibahAgg[HibahOperasional::JENIS_KAS_MASUK] ?? 0);
            $keluar = (float) ($hibahAgg[HibahOperasional::JENIS_KAS_KELUAR] ?? 0);

            $summary['hibah'] = [
                'masuk' => $masuk,
                'keluar' => $keluar,
                'saldo' => $masuk - $keluar,
            ];
        }

        if ($perms['arsipSurat']) {
            $propAgg = SuratPermohonan::query()
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status_selesai = 'BELUM' THEN 1 ELSE 0 END) as in_progress")
                ->first();

            $summary['arsip'] = [
                'masuk' => SuratMasuk::count(),
                'keluar' => SuratKeluar::count(),
                'permohonanTotal' => (int) ($propAgg->total ?? 0),
                'permohonanProses' => (int) ($propAgg->in_progress ?? 0),
            ];
        }

        if ($perms['aset']) {
            $asetAgg = Aset::query()
                ->selectRaw("COUNT(*) as total_unit, COALESCE(SUM(harga), 0) as total_nilai, SUM(CASE WHEN kondisi IN ('Baru', 'Baik') THEN 1 ELSE 0 END) as kondisi_baik")
                ->first();

            $summary['aset'] = [
                'unit' => (int) ($asetAgg->total_unit ?? 0),
                'nilai' => (float) ($asetAgg->total_nilai ?? 0),
                'baik' => (int) ($asetAgg->kondisi_baik ?? 0),
            ];
        }

        return $summary;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentArsipProposals(): array
    {
        return SuratPermohonan::query()
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (SuratPermohonan $sp) => [
                'no_proposal' => $sp->no_proposal ?: '-',
                'nama_diusulkan' => $sp->nama_diusulkan,
                'program' => $sp->program_nama ?: ($sp->jenis_proposal ?: '-'),
                'kategori' => $sp->kategori_proposal,
                'status_selesai' => $sp->status_selesai,
                'keterangan' => $sp->keterangan,
                'nominal' => $sp->nominal !== null ? (float) $sp->nominal : null,
                'tanggal' => $sp->tanggal_masuk?->format('d M Y') ?? '-',
            ])
            ->all();
    }

    private function applyDateRange(QueryBuilder $query, string $column, ?string $start, ?string $end): QueryBuilder
    {
        if ($start !== null && $end !== null) {
            $query->whereBetween($column, [$start, $end]);
        }

        return $query;
    }

    private function niceCeiling(float $value): float
    {
        $exp = floor(log10($value));
        $base = pow(10, $exp);
        $fraction = $value / $base;

        $niceFraction = match (true) {
            $fraction <= 1.0 => 1.0,
            $fraction <= 2.0 => 2.0,
            $fraction <= 4.0 => 4.0,
            $fraction <= 5.0 => 5.0,
            $fraction <= 8.0 => 8.0,
            default => 10.0,
        };

        return $niceFraction * $base;
    }

    private function formatCompactIdr(float $value): string
    {
        if ($value <= 0) {
            return '0';
        }
        if ($value >= 1_000_000_000) {
            $num = rtrim(rtrim(number_format($value / 1_000_000_000, 1, ',', ''), '0'), ',');

            return $num.' M';
        }
        if ($value >= 1_000_000) {
            $num = rtrim(rtrim(number_format($value / 1_000_000, 1, ',', ''), '0'), ',');

            return $num.' jt';
        }
        if ($value >= 1_000) {
            return number_format($value / 1_000, 0, ',', '.').' rb';
        }

        return number_format($value, 0, ',', '.');
    }
}
