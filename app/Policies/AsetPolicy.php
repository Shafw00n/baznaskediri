<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Aset;
use App\Models\User;

class AsetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_ASET);
    }

    public function view(User $user, Aset $aset): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_ASET);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_ASET);
    }

    public function update(User $user, Aset $aset): bool
    {
        return $user->hasPermission(PermissionEnum::UPDATE_ASET);
    }

    public function delete(User $user, Aset $aset): bool
    {
        return $user->hasPermission(PermissionEnum::DELETE_ASET);
    }
}
