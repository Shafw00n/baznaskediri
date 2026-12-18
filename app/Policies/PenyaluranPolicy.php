<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Penyaluran;
use App\Models\User;

class PenyaluranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_PENYALURAN);
    }

    public function view(User $user, Penyaluran $penyaluran): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_PENYALURAN);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_PENYALURAN);
    }

    public function update(User $user, Penyaluran $penyaluran): bool
    {
        return $user->hasPermission(PermissionEnum::UPDATE_PENYALURAN);
    }

    public function verify(User $user): bool
    {
        return $user->isAdmin();
    }

    public function closing(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Penyaluran $penyaluran): bool
    {
        return $user->hasPermission(PermissionEnum::DELETE_PENYALURAN);
    }

    public function restore(User $user, Penyaluran $penyaluran): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Penyaluran $penyaluran): bool
    {
        return $user->isAdmin();
    }
}