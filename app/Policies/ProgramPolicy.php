<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Program;
use App\Models\User;

class ProgramPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_PROGRAMS);
    }

    public function view(User $user, Program $program): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_PROGRAMS);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_PROGRAM);
    }

    public function update(User $user, Program $program): bool
    {
        return $user->hasPermission(PermissionEnum::UPDATE_PROGRAM);
    }

    public function delete(User $user, Program $program): bool
    {
        return $user->hasPermission(PermissionEnum::DELETE_PROGRAM);
    }
}
