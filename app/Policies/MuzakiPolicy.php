<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Muzaki;
use App\Models\User;

class MuzakiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_MUZAKIS);
    }

    public function view(User $user, Muzaki $muzaki): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_MUZAKIS);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_MUZAKI);
    }

    public function update(User $user, Muzaki $muzaki): bool
    {
        return $user->hasPermission(PermissionEnum::UPDATE_MUZAKI);
    }

    public function delete(User $user, Muzaki $muzaki): bool
    {
        return $user->hasPermission(PermissionEnum::DELETE_MUZAKI);
    }

    public function restore(User $user, Muzaki $muzaki): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Muzaki $muzaki): bool
    {
        return $user->isAdmin();
    }
}