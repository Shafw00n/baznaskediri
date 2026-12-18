<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\AmilOperasional;
use App\Models\User;

class AmilOperasionalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_AMIL_OPERASIONAL);
    }

    public function view(User $user, AmilOperasional $amilOperasional): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_AMIL_OPERASIONAL);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_AMIL_OPERASIONAL);
    }

    public function update(User $user, AmilOperasional $amilOperasional): bool
    {
        return $user->hasPermission(PermissionEnum::UPDATE_AMIL_OPERASIONAL);
    }

    public function delete(User $user, AmilOperasional $amilOperasional): bool
    {
        return $user->hasPermission(PermissionEnum::DELETE_AMIL_OPERASIONAL);
    }
}
