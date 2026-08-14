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
                ->where('tanggal', '<', $tanggal)
                ->sum('jumlah');

        $totalPenerimaan = (float) Donasi::query()
            ->where('status', DonationStatusEnum::APPROVED->value)
            ->where('tanggal', $tanggal)
            ->sum('jumlah');

        $totalPenyaluran = (float) Penyaluran::query()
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
     * Saldo kas tersedia: total penerimaan approved dikurangi total penyaluran.
     */
    private function availableBalance(): float
    {
        return (float) Donasi::query()
                ->where('status', DonationStatusEnum::APPROVED->value)
                ->sum('jumlah')
            - (float) Penyaluran::query()->sum('jumlah');
    }
}