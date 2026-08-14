<?php

namespace App\Repositories;

use App\Enums\DonationStatusEnum;
use App\Models\Donasi;

class DonasRepository
{
    public function __construct(private Donasi $model) {}

    public function findWithLock(int $id): ?Donasi
    {
        return $this->model->whereKey($id)->lockForUpdate()->first();
    }

    public function getPendingCount(): int
    {
        return $this->model->where('status', DonationStatusEnum::PENDING->value)->count();
    }

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPaginated(int $perPage = 20, array $filters = [])
    {
        return $this->model
            ->with('muzaki')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['jenis_dana'] ?? null, fn ($q, $jenis) => $q->where('jenis_dana', $jenis))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->whereHas('muzaki', fn ($q) => $q->where('nama', 'like', "%{$search}%"))
                        ->orWhere('jenis_dana', 'like', "%{$search}%")
                        ->orWhere('jumlah', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($perPage);
    }
}