<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Mustahik;
use App\Models\User;

class MustahikPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_MUSTAHIKS);
    }

    public function view(User $user, Mustahik $mustahik): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_MUSTAHIKS);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_MUSTAHIK);
    }

    public function update(User $user, Mustahik $mustahik): bool
    {
        return $user->hasPermission(PermissionEnum::UPDATE_MUSTAHIK);
    }

    public function delete(User $user, Mustahik $mustahik): bool
    {
        return $user->isAdmin() && $user->hasPermission(PermissionEnum::DELETE_MUSTAHIK);
    }

    public function restore(User $user, Mustahik $mustahik): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Mustahik $mustahik): bool
    {
        return $user->isAdmin();
    }
}