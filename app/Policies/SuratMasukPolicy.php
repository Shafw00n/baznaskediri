<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\SuratMasuk;
use App\Models\User;

class SuratMasukPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_ARSIP_SURAT);
    }

    public function view(User $user, SuratMasuk $suratMasuk): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_ARSIP_SURAT);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_ARSIP_SURAT);
    }

    public function update(User $user, SuratMasuk $suratMasuk): bool
    {
        return $user->hasPermission(PermissionEnum::UPDATE_ARSIP_SURAT);
    }

    public function delete(User $user, SuratMasuk $suratMasuk): bool
    {
        return $user->hasPermission(PermissionEnum::DELETE_ARSIP_SURAT);
    }
}
