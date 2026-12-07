<?php

namespace App\Repositories;

use App\Models\Donasi;

class DonasRepository
{
    public function __construct(private Donasi $model) {}

    public function findWithLock(int $id): ?Donasi
    {
        return $this->model->whereKey($id)->lockForUpdate()->first();
    }
}