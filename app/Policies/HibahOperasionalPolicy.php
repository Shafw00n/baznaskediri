<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\HibahOperasional;
use App\Models\User;

class HibahOperasionalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_HIBAH_OPERASIONAL);
    }

    public function view(User $user, HibahOperasional $hibahOperasional): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_HIBAH_OPERASIONAL);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_HIBAH_OPERASIONAL);
    }

    public function update(User $user, HibahOperasional $hibahOperasional): bool
    {
        return $user->hasPermission(PermissionEnum::UPDATE_HIBAH_OPERASIONAL);
    }

    public function delete(User $user, HibahOperasional $hibahOperasional): bool
    {
        return $user->hasPermission(PermissionEnum::DELETE_HIBAH_OPERASIONAL);
    }
}
