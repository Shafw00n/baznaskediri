<?php

namespace App\Services;

use App\Enums\DonationStatusEnum;
use App\Models\Donasi;
use App\Repositories\DonasRepository;
use Illuminate\Support\Facades\DB;

class DonationService
{
    public function __construct(
        private DonasRepository $repository,
        private AuditService $auditService
    ) {}

    /**
     * Verify a donation using optimistic locking. Returns false when the
     * donation has already been verified.
     */
    public function verify(Donasi $donasi, string $decision, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($donasi, $decision, $reason) {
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

            return true;
        });
    }
}