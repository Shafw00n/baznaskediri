<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\SuratPermohonan;
use App\Models\User;

class SuratPermohonanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_ARSIP_SURAT);
    }

    public function view(User $user, SuratPermohonan $suratPermohonan): bool
    {
        return $user->hasPermission(PermissionEnum::VIEW_ARSIP_SURAT);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CREATE_ARSIP_SURAT);
    }

    public function update(User $user, SuratPermohonan $suratPermohonan): bool
    {
        return $user->hasPermission(PermissionEnum::UPDATE_ARSIP_SURAT);
    }

    public function delete(User $user, SuratPermohonan $suratPermohonan): bool
    {
        return $user->hasPermission(PermissionEnum::DELETE_ARSIP_SURAT);
    }
}
