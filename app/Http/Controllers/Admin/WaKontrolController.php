<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\MetodePembayaranEnum;
use App\Http\Controllers\Controller;
use App\Models\Donasi;
use App\Services\WaNotificationService;
use App\Support\PiiCrypto;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class WaKontrolController extends Controller
{
    /**
     * Daftar donasi terverifikasi (approved) yang punya nomor HP —
     * siap dikirimi ucapan terima kasih via WhatsApp.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Donasi::class);

        $q = trim((string) $request->get('q', ''));
        $dari = (string) $request->get('dari', '');
        $sampai = (string) $request->get('sampai', '');

        $query = Donasi::query()
            ->where('status', DonationStatusEnum::APPROVED->value)
            ->whereHas('muzaki', fn ($q) => $q->whereNotNull('no_hp')->where('no_hp', '!=', ''))
            ->with('muzaki');

        if ($q !== '') {
            $idHash = PiiCrypto::hashId($q);
            $phoneHash = PiiCrypto::hashPhone($q);

            $query->where(function ($sub) use ($q, $idHash, $phoneHash) {
                $sub->whereHas('muzaki', function ($m) use ($q, $idHash, $phoneHash) {
                        $m->where('nama', 'like', "%{$q}%");
                        if ($idHash !== null) {
                            $m->orWhere('npwz_hash', $idHash)
                              ->orWhere('nik_hash', $idHash);
                        }
                        if ($phoneHash !== null) {
                            $m->orWhere('no_hp_hash', $phoneHash);
                        }
                    })
                    ->orWhere('midtrans_order_id', 'like', "%{$q}%");
            });
        }

        if (Carbon::hasFormat($dari, 'Y-m-d')) {
            $query->whereDate('tanggal', '>=', $dari);
        }
        if (Carbon::hasFormat($sampai, 'Y-m-d')) {
            $query->whereDate('tanggal', '<=', $sampai);
        }

        $selectedJenis = (string) $request->get('jenis_dana', '');
        if (JenisDanaEnum::tryFrom($selectedJenis)) {
            $query->where('jenis_dana', $selectedJenis);
        } else {
            $selectedJenis = '';
        }

        $selectedMetode = (string) $request->get('metode', '');
        if (MetodePembayaranEnum::tryFrom($selectedMetode)) {
            $query->where('metode', $selectedMetode);
        } else {
            $selectedMetode = '';
        }

        $selectedWa = (string) $request->get('wa_status', 'semua');
        if (! in_array($selectedWa, ['semua', 'belum', 'terkirim', 'gagal'], true)) {
            $selectedWa = 'semua';
        }
        if ($selectedWa === 'belum') {
            $query->whereNull('wa_sent_at');
        } elseif ($selectedWa === 'terkirim') {
            $query->where('wa_status', 'terkirim');
        } elseif ($selectedWa === 'gagal') {
            $query->where('wa_status', 'gagal');
        }

        $previewRows = (clone $query)->get();
        $previewGroups = $previewRows->groupBy(fn (Donasi $donasi) =>
            preg_replace('/\D+/', '', (string) $donasi->muzaki->no_hp)
        );
        $preview = [
            'transaksi' => $previewRows->count(),
            'donatur' => $previewGroups->count(),
            'total' => (float) $previewRows->sum('jumlah'),
        ];

        $donasis = $query->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $jenisOptions = collect(JenisDanaEnum::cases())
            ->map(fn (JenisDanaEnum $e) => ['value' => $e->value, 'label' => $e->label()])
            ->all();
        $metodeOptions = collect(MetodePembayaranEnum::cases())
            ->map(fn (MetodePembayaranEnum $e) => ['value' => $e->value, 'label' => $e->label()])
            ->all();

        return view('admin.wa-kontrol', compact(
            'donasis', 'preview', 'q', 'dari', 'sampai',
            'selectedJenis', 'selectedMetode', 'selectedWa', 'jenisOptions', 'metodeOptions'
        ));
    }

    /**
     * Kirim WA untuk satu atau beberapa donasi sekaligus.
     * Parameter $donasiId bisa "12" atau "12,13,14" (dipisah koma).
     * Donasi dengan donatur yang sama digabung jadi SATU pesan,
     * jadi 6 transaksi dari muzaki yang sama tidak mengirim 6 WA.
     */
    public function kirimWA(WaNotificationService $wa, string $donasiId)
    {
        $this->authorize('verify', Donasi::class);

        $ids = collect(explode(',', $donasiId))
            ->map(fn ($value) => (int) trim($value))
            ->filter()
            ->unique()
            ->values()
            ->all();

        abort_if($ids === [], 404);

        $donasis = Donasi::with('muzaki')
            ->whereIn('id', $ids)
            ->get();

        $valid = $donasis->filter(fn (Donasi $donasi) =>
            $donasi->status === DonationStatusEnum::APPROVED
            && $donasi->muzaki
            && ! empty($donasi->muzaki->no_hp)
        );

        if ($valid->isEmpty()) {
            return back()->with('error', 'Tidak ada donasi terverifikasi dengan nomor HP pada pilihan ini.');
        }

        // Group per nomor HP (normalisasi angka) — satu pesan per donatur.
        $groups = $valid->groupBy(fn (Donasi $donasi) =>
            preg_replace('/\D+/', '', (string) $donasi->muzaki->no_hp)
        );

        $maxPerKlik = max(1, (int) env('WA_BULK_MAX_PER_CLICK', 10));
        $maxPerHari = max(1, (int) env('WA_BULK_MAX_PER_DAY', 50));
        $jamMulai = (int) env('WA_BULK_START_HOUR', 8);
        $jamSelesai = (int) env('WA_BULK_END_HOUR', 20);
        $jedaDetik = max(0, (int) env('WA_BULK_DELAY_SECONDS', 10));
        $jamAktif = filter_var(env('WA_BULK_HOURS_ENABLED', false), FILTER_VALIDATE_BOOL);

        if ($jamAktif && (now()->hour < $jamMulai || now()->hour >= $jamSelesai)) {
            return back()->with('error', "Kirim WA massal hanya jam {$jamMulai}:00–{$jamSelesai}:00.");
        }

        $terkirimHariIni = Donasi::whereDate('wa_sent_at', today())->count();
        $sisaKuotaHarian = max(0, $maxPerHari - $terkirimHariIni);

        if ($sisaKuotaHarian === 0) {
            return back()->with('error', "Batas WA harian tercapai ({$maxPerHari} pesan/hari). Coba besok.");
        }

        if ($groups->count() > $maxPerKlik) {
            return back()->with('error', "Maksimal {$maxPerKlik} donatur per klik. Anda memilih {$groups->count()} donatur — persempit filter atau kirim bertahap.");
        }

        if ($groups->count() > $sisaKuotaHarian) {
            return back()->with('error', "Sisa kuota harian {$sisaKuotaHarian} pesan, sedangkan pilihan Anda {$groups->count()} donatur. Kurangi pilihan.");
        }

        $terkirim = 0;
        $gagal = 0;
        $cooldown = 0;
        $index = 0;

        foreach ($groups as $group) {
            if ($index > 0 && $jedaDetik > 0) {
                sleep($jedaDetik);
            }
            $index++;

            $first = $group->first();

            $recent = Donasi::whereNotNull('wa_sent_at')
                ->where('wa_sent_at', '>=', now()->subDays(30))
                ->whereHas('muzaki', fn ($m) => $m->whereNoHp($first->muzaki->no_hp))
                ->exists();

            if ($recent) {
                $cooldown++;
                continue;
            }

            $total = (float) $group->sum('jumlah');
            $jenis = $group->count() > 1
                ? 'beberapa donasi ZIS (' . $group->count() . ' transaksi)'
                : ($first->jenis_dana?->label() ?? 'Donasi');

            $sent = $wa->sendDonationThanks(
                $first->muzaki->no_hp,
                $first->muzaki->nama,
                $total,
                $jenis,
                $first->tanggal
            );

            $group->each(function (Donasi $donasi) use ($sent) {
                $donasi->update([
                    'wa_status' => $sent ? 'terkirim' : 'gagal',
                    'wa_sent_at' => $sent ? now() : null,
                    'wa_error' => $sent ? null : 'Gagal mengirim via Fonnte — cek log aplikasi atau status device.',
                ]);
            });

            if ($sent) {
                $terkirim++;
            } else {
                $gagal++;
            }
        }

        $skipped = count($ids) - $valid->count();

        $message = "WA terkirim: {$terkirim} pesan untuk {$groups->count()} donatur "
            . "dari {$valid->count()} transaksi terpilih.";

        if ($cooldown > 0) {
            $message .= " {$cooldown} donatur dilewati (sudah menerima WA dalam 30 hari terakhir).";
        }
        if ($skipped > 0) {
            $message .= " {$skipped} transaksi dilewati (belum approved / tanpa nomor HP).";
        }

        if ($terkirim === 0 && $gagal > 0) {
            return back()->with('error', 'WA gagal dikirim — cek WA_NOTIF_ENABLED / token Fonnte. ' . $message);
        }

        return redirect()->route('admin.wa-kontrol')->with('success', $message);
    }
}
