<?php

namespace App\Policies;

use App\Models\Mustahik;
use App\Models\User;

class MustahikPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Mustahik $mustahik): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Mustahik $mustahik): bool
    {
        return true;
    }

    public function delete(User $user, Mustahik $mustahik): bool
    {
        return $user->isAdmin();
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