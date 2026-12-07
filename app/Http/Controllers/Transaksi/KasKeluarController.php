<?php

namespace App\Http\Controllers\Transaksi;

use App\Enums\DonationStatusEnum;
use App\Exceptions\InsufficientBalanceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePenyaluranRequest;
use App\Http\Requests\VerifyPenyaluranRequest;
use App\Models\Donasi;
use App\Models\Penyaluran;
use App\Services\AuditService;
use App\Services\FileUploadService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasKeluarController extends Controller
{
    public function __construct(
        private FileUploadService $fileUploadService,
        private AuditService $auditService
    ) {}

    /**
     * POST /transaksi/kas-keluar
     */
    public function store(StorePenyaluranRequest $request)
    {
        $this->authorize('create', Penyaluran::class);

        $data = $request->validated();

        try {
            $penyaluran = DB::transaction(function () use ($data, $request) {
                $available = $this->availableBalance();

                if ((float) $data['jumlah'] > $available) {
                    throw new InsufficientBalanceException($available);
                }

                if ($request->hasFile('bukti_file')) {
                    $data['bukti_file'] = $this->fileUploadService->storeDistributionProof($request->file('bukti_file'));
                }

                return Penyaluran::create($data);
            });
        } catch (InsufficientBalanceException $e) {
            return redirect()->back()
                ->withErrors(['jumlah' => $e->getMessage()])
                ->withInput();
        }

        return redirect()->back()
            ->with('success', 'Penyaluran dana berhasil dicatat.');
    }

    /**
     * POST /transaksi/kas-keluar/{penyaluran}/verify
     */
    public function verify(VerifyPenyaluranRequest $request, Penyaluran $penyaluran)
    {
        $this->authorize('verify', $penyaluran);

        try {
            $verified = DB::transaction(function () use ($request, $penyaluran) {
                $current = Penyaluran::query()
                    ->whereKey($penyaluran->id)
                    ->lockForUpdate()
                    ->first();

                if (! $current || $current->status !== DonationStatusEnum::PENDING) {
                    return false;
                }

                if ($request->validated('decision') === DonationStatusEnum::APPROVED->value) {
                    $available = $this->availableBalance();

                    if ((float) $current->jumlah > $available) {
                        throw new InsufficientBalanceException($available);
                    }
                }

                $current->status = $request->validated('decision') === DonationStatusEnum::APPROVED->value
                    ? DonationStatusEnum::APPROVED
                    : DonationStatusEnum::REJECTED;
                $current->verified_by = auth()->id();
                $current->verified_at = now();
                $current->rejection_reason = $request->validated('decision') === DonationStatusEnum::REJECTED->value
                    ? $request->validated('rejection_reason')
                    : null;
                $current->save();

                $this->auditService->log('penyaluran_verified', $current);

                return true;
            });
        } catch (InsufficientBalanceException $e) {
            return redirect()->back()
                ->withErrors(['jumlah' => $e->getMessage()])
                ->withInput();
        }

        if (! $verified) {
            return back()->with('error', 'Penyaluran sudah diverifikasi sebelumnya.');
        }

        return redirect()->route('penyalurans.show', $penyaluran)
            ->with('success', $request->validated('decision') === DonationStatusEnum::APPROVED->value
                ? 'Penyaluran berhasil disetujui.'
                : 'Penyaluran berhasil ditolak.');
    }

    /**
     * POST /transaksi/kas-keluar/closing
     */
    public function closing(Request $request)
    {
        $this->authorize('closing', Penyaluran::class);

        $validated = $request->validate([
            'tanggal' => 'required|date',
        ]);

        $tanggal = $validated['tanggal'];

        $saldoAwal = (float) Donasi::query()
                ->where('status', DonationStatusEnum::APPROVED->value)
                ->where('tanggal', '<', $tanggal)
                ->sum('jumlah')
            - (float) Penyaluran::query()
                ->where('status', DonationStatusEnum::APPROVED->value)
                ->where('tanggal', '<', $tanggal)
                ->sum('jumlah');

        $totalPenerimaan = (float) Donasi::query()
            ->where('status', DonationStatusEnum::APPROVED->value)
            ->where('tanggal', $tanggal)
            ->sum('jumlah');

        $totalPenyaluran = (float) Penyaluran::query()
            ->where('status', DonationStatusEnum::APPROVED->value)
            ->where('tanggal', $tanggal)
            ->sum('jumlah');

        $saldoAkhir = $saldoAwal + $totalPenerimaan - $totalPenyaluran;

        return response()->json([
            'tanggal' => $tanggal,
            'saldo_awal' => $saldoAwal,
            'total_penerimaan' => $totalPenerimaan,
            'total_penyaluran' => $totalPenyaluran,
            'saldo_akhir' => $saldoAkhir,
            'selisih' => 0,
        ]);
    }

    /**
     * GET /transaksi/kas-keluar/{penyaluran}/spj
     */
    public function spj(Penyaluran $penyaluran)
    {
        $this->authorize('view', $penyaluran);

        $penyaluran->load('mustahik', 'program');

        $nomor = 'SPJ-' . $penyaluran->tanggal?->format('Ymd') . '-' . str_pad((string) $penyaluran->id, 4, '0', STR_PAD_LEFT);

        $pdf = Pdf::loadView('penyalurans.spj', [
            'penyaluran' => $penyaluran,
            'nomor' => $nomor,
            'terbilang' => $this->terbilang((float) $penyaluran->jumlah) . ' rupiah',
            'logo' => $this->logoDataUri(),
            'qr' => $this->qrDataUri(route('penyalurans.show', $penyaluran)),
        ])->setPaper('a4');

        return $pdf->stream($nomor . '.pdf');
    }

    /**
     * GET /transaksi/kas-keluar/{penyaluran}/kwitansi
     */
    public function kwitansi(Penyaluran $penyaluran)
    {
        $this->authorize('view', $penyaluran);

        $penyaluran->load('mustahik', 'program');

        $nomor = 'KWT-' . $penyaluran->tanggal?->format('Ymd') . '-' . str_pad((string) $penyaluran->id, 4, '0', STR_PAD_LEFT);

        $pdf = Pdf::loadView('penyalurans.kwitansi', [
            'penyaluran' => $penyaluran,
            'nomor' => $nomor,
            'terbilang' => $this->terbilang((float) $penyaluran->jumlah) . ' rupiah',
            'logo' => $this->logoDataUri(),
            'qr' => $this->qrDataUri(route('penyalurans.show', $penyaluran)),
        ])->setPaper('a4');

        return $pdf->stream($nomor . '.pdf');
    }

    private function logoDataUri(): string
    {
        $pngPath = public_path('img/garuda.png');
        if (is_file($pngPath)) {
            return 'data:image/png;base64,' . base64_encode((string) file_get_contents($pngPath));
        }

        $webpPath = public_path('img/garuda.webp');
        if (is_file($webpPath) && function_exists('imagecreatefromwebp')) {
            $img = @imagecreatefromwebp($webpPath);
            if ($img !== false) {
                ob_start();
                imagepng($img);
                $pngData = ob_get_clean();
                imagedestroy($img);

                if (is_string($pngData) && $pngData !== '') {
                    return 'data:image/png;base64,' . base64_encode($pngData);
                }
            }
        }

        return '';
    }

    private function qrDataUri(string $url): ?string
    {
        $context = stream_context_create(['http' => ['timeout' => 5]]);
        $png = @file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' . urlencode($url), false, $context);

        return $png !== false ? 'data:image/png;base64,' . base64_encode($png) : null;
    }

    private function terbilang(float $angka): string
    {
        $angka = (int) round($angka);
        $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($angka < 12) {
            return $satuan[$angka];
        }
        if ($angka < 20) {
            return $this->terbilang($angka - 10) . ' belas';
        }
        if ($angka < 100) {
            return trim($this->terbilang(intdiv($angka, 10)) . ' puluh ' . $this->terbilang($angka % 10));
        }
        if ($angka < 200) {
            return 'seratus ' . $this->terbilang($angka - 100);
        }
        if ($angka < 1000) {
            return trim($this->terbilang(intdiv($angka, 100)) . ' ratus ' . $this->terbilang($angka % 100));
        }
        if ($angka < 2000) {
            return 'seribu ' . $this->terbilang($angka - 1000);
        }
        if ($angka < 1000000) {
            return trim($this->terbilang(intdiv($angka, 1000)) . ' ribu ' . $this->terbilang($angka % 1000));
        }
        if ($angka < 1000000000) {
            return trim($this->terbilang(intdiv($angka, 1000000)) . ' juta ' . $this->terbilang($angka % 1000000));
        }

        return trim($this->terbilang(intdiv($angka, 1000000000)) . ' miliar ' . $this->terbilang($angka % 1000000000));
    }

    /**
     * Saldo kas tersedia: total penerimaan approved dikurangi total penyaluran approved.
     */
    private function availableBalance(): float
    {
        return (float) Donasi::query()
                ->where('status', DonationStatusEnum::APPROVED->value)
                ->sum('jumlah')
            - (float) Penyaluran::query()
                ->where('status', DonationStatusEnum::APPROVED->value)
                ->sum('jumlah');
    }
}