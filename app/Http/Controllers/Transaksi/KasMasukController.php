<?php

namespace App\Http\Controllers\Transaksi;

use App\Enums\DonationStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonasiRequest;
use App\Http\Requests\VerifyDonasiRequest;
use App\Models\Donasi;
use App\Models\User;
use App\Notifications\DonasiPendingNotification;
use App\Services\DonationService;
use App\Services\FileUploadService;

class KasMasukController extends Controller
{
    public function __construct(
        private DonationService $donationService,
        private FileUploadService $fileUploadService
    ) {}

    /**
     * POST /transaksi/kas-masuk
     */
    public function store(StoreDonasiRequest $request)
    {
        $this->authorize('create', Donasi::class);

        $data = $request->validated();
        $data['status'] = DonationStatusEnum::PENDING;
        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('bukti_file')) {
            $data['bukti_file'] = $this->fileUploadService->storeDonationProof($request->file('bukti_file'));
        }

        $donasi = Donasi::create($data);

        User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->get()
            ->each(fn (User $admin) => $admin->notify(new DonasiPendingNotification($donasi, $request->user())));

        return redirect()->back()
            ->with('success', 'Penerimaan ZIS dicatat dan menunggu verifikasi.');
    }

    /**
     * POST /transaksi/kas-masuk/{donasi}/verify
     */
    public function verify(VerifyDonasiRequest $request, Donasi $donasi)
    {
        $this->authorize('verify', Donasi::class);

        $updated = $this->donationService->verify(
            $donasi,
            $request->validated('decision'),
            $request->validated('rejection_reason')
        );

        if (! $updated) {
            return response()->json(['message' => 'Donasi sudah diverifikasi.'], 409);
        }

        return redirect()->back()
            ->with('success', $request->validated('decision') === DonationStatusEnum::APPROVED->value
                ? 'Penerimaan disetujui.'
                : 'Penerimaan ditolak.');
    }
}