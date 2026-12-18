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
        return $user->hasPermission(PermissionEnum::VIEW_DONASI);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_DONASI);
    }

    public function verify(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VERIFY_DONASI);
    }

    public function update(User $user, Donasi $donasi): bool
    {
        return $user->hasPermission(PermissionEnum::UPDATE_DONASI);
    }

    public function delete(User $user, Donasi $donasi): bool
    {
        return $user->hasPermission(PermissionEnum::DELETE_DONASI);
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