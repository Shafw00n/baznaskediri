<?php

namespace App\Models;

use App\Enums\AmilTipeEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'is_active', 'must_change_password', 'permissions', 'amil_tipe', 'muzaki_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_STAFF = 'staff';

    public function isAdmin(): bool
    {
        return in_array($this->role, [RoleEnum::SUPERADMIN, RoleEnum::ADMIN], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === RoleEnum::SUPERADMIN;
    }

    public function isMuzakiUpz(): bool
    {
        return $this->role === RoleEnum::MUZAKI_UPZ;
    }

    /**
     * Check if this user is an amil/backoffice role (not muzaki_upz).
     */
    public function isAmilRole(): bool
    {
        return $this->role?->isAmil() ?? false;
    }

    public function muzaki(): BelongsTo
    {
        return $this->belongsTo(Muzaki::class);
    }

    public function hasPermission(PermissionEnum|string $permission): bool
    {
        $perm = $permission instanceof PermissionEnum ? $permission->value : $permission;

        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->isAmilRole()) {
            return false;
        }

        // Hak kelola Program & Media hanya otomatis dimiliki Superadmin;
        // Admin/Staff lain harus mendapat izin eksplisit dari Superadmin via RBAC.
        if (in_array($perm, PermissionEnum::superadminManagedValues(), true)) {
            return in_array($perm, $this->permissions ?? [], true);
        }

        if ($this->isAdmin()) {
            return true;
        }

        return in_array($perm, self::staffPermissions(), true)
            || in_array($perm, $this->permissions ?? [], true);
    }

    /**
     * Permissions granted to staff by default. Extend per user later via a
     * permissions table (PRD 4.5.2).
     *
     * @return array<int, string>
     */
    private static function staffPermissions(): array
    {
        return [
            PermissionEnum::VIEW_MUZAKIS->value,
            PermissionEnum::CREATE_MUZAKI->value,
            PermissionEnum::UPDATE_MUZAKI->value,
            PermissionEnum::VIEW_MUSTAHIKS->value,
            PermissionEnum::CREATE_MUSTAHIK->value,
            PermissionEnum::UPDATE_MUSTAHIK->value,
            PermissionEnum::VIEW_DONASI->value,
            PermissionEnum::CREATE_DONASI->value,
            PermissionEnum::UPDATE_DONASI->value,
            PermissionEnum::VIEW_PENYALURAN->value,
            PermissionEnum::CREATE_PENYALURAN->value,
            PermissionEnum::UPDATE_PENYALURAN->value,
            PermissionEnum::VIEW_LAPORAN->value,
            PermissionEnum::EXPORT_DATA->value,
            PermissionEnum::VIEW_PROGRAMS->value,
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => RoleEnum::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'permissions' => 'array',
            'amil_tipe' => AmilTipeEnum::class,
        ];
    }
}