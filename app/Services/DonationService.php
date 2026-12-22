<?php

namespace App\Services;

use App\Enums\DonationStatusEnum;
use App\Enums\MetodePembayaranEnum;
use App\Models\Donasi;
use App\Repositories\DonasRepository;
use Illuminate\Support\Facades\DB;

class DonationService
{
    public function __construct(
        private DonasRepository $repository,
        private AuditService $auditService,
        private WaNotificationService $waNotificationService
    ) {}

    /**
     * Verify a donation using optimistic locking. Returns false when the
     * donation has already been verified.
     */
    public function verify(Donasi $donasi, string $decision, ?string $reason = null): bool
    {
        $approved = null;

        $verified = DB::transaction(function () use ($donasi, $decision, $reason, &$approved) {
            $locked = $this->repository->findWithLock($donasi->id);

            if (! $locked || $locked->status !== DonationStatusEnum::PENDING) {
                return false;
            }

            $locked->status = $decision === DonationStatusEnum::APPROVED->value
                ? DonationStatusEnum::APPROVED
                : DonationStatusEnum::REJECTED;
            $locked->verified_by = auth()->id();
            $locked->verified_at = now();
            $locked->rejection_reason = $decision === DonationStatusEnum::REJECTED->value
                ? $reason
                : null;
            $locked->save();

            $this->auditService->log('donation_verified', $locked);

            if ($locked->status === DonationStatusEnum::APPROVED
                && $locked->metode === MetodePembayaranEnum::MIDTRANS) {
                $approved = $locked;
            }

            return true;
        });

        if ($verified && $approved) {
            $this->notifyPaymentApproved($approved);
        }

        return $verified;
    }

    private function notifyPaymentApproved(Donasi $donasi): void
    {
        $muzaki = $donasi->muzaki;

        if (! $muzaki || empty($muzaki->no_hp)) {
            return;
        }

        $sent = $this->waNotificationService->sendDonationThanks(
            $muzaki->no_hp,
            $muzaki->nama,
            (float) $donasi->jumlah,
            $donasi->jenis_dana?->label() ?? (string) $donasi->jenis_dana,
            $donasi->tanggal
        );

        if ($sent) {
            $donasi->forceFill([
                'wa_status' => 'terkirim',
                'wa_sent_at' => now(),
                'wa_error' => null,
            ])->saveQuietly();
        }
    }

    /**
     * Batalkan donasi yang sudah approved (refund / chargeback Midtrans).
     */
    public function revoke(Donasi $donasi, string $reason): bool
    {
        return DB::transaction(function () use ($donasi, $reason) {
            $locked = $this->repository->findWithLock($donasi->id);

            if (! $locked || $locked->status !== DonationStatusEnum::APPROVED) {
                return false;
            }

            $locked->status = DonationStatusEnum::REJECTED;
            $locked->rejection_reason = $reason;
            $locked->verified_at = now();
            $locked->save();

            $this->auditService->log('donation_revoked', $locked);

            return true;
        });
    }
}