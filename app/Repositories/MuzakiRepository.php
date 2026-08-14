<?php

namespace App\Repositories;

use App\Models\Muzaki;

class MuzakiRepository
{
    public function __construct(private Muzaki $model) {}

    public function getActive(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->model->where('is_active', true)->get();
    }

    public function findByNpwp(string $npwp): ?Muzaki
    {
        return $this->model->where('npwp', $npwp)->first();
    }

    public function findByNik(string $nik): ?Muzaki
    {
        return $this->model->where('nik', $nik)->first();
    }

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPaginated(int $perPage = 20, array $filters = [])
    {
        return $this->model
            ->when($filters['jenis'] ?? null, fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                        ->orWhere('npwp', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($perPage);
    }
}