<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Donasi;
use App\Models\User;

class DonasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_DONASI);
    }

    public function view(User $user, Donasi $donasi): bool
    {
        // Admin melihat semua; staff hanya donasi yang ia buat sendiri.
        return $user->isAdmin() || $donasi->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_DONASI);
    }

    public function verify(User $user): bool
    {
        return $user->isAdmin() || $user->hasPermission(PermissionEnum::VERIFY_DONASI);
    }

    public function update(User $user, Donasi $donasi): bool
    {
        return $user->isAdmin() || $donasi->created_by === $user->id;
    }

    public function delete(User $user, Donasi $donasi): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Donasi $donasi): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Donasi $donasi): bool
    {
        return $user->isAdmin();
    }
}