<?php

namespace App\Repositories;

use App\Models\Mustahik;

class MustahikRepository
{
    public function __construct(private Mustahik $model) {}

    public function getActive(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->model->where('status', 'aktif')->get();
    }

    public function findByNik(string $nik): ?Mustahik
    {
        return $this->model->where('nik', $nik)->first();
    }

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPaginated(int $perPage = 20, array $filters = [])
    {
        return $this->model
            ->when($filters['kategori'] ?? null, fn ($q, $kategori) => $q->where('kategori', $kategori))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['desil'] ?? null, fn ($q, $desil) => $q->where('desil', $desil))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($perPage);
    }
}