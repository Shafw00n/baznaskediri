<?php

namespace App\Models;

use App\Enums\AmilTipeEnum;
use App\Enums\BidangEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'bidang', 'is_active', 'must_change_password', 'permissions', 'amil_tipe', 'muzaki_id', 'mustahik_id'])]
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

    public function isMustahik(): bool
    {
        return $this->role === RoleEnum::MUSTAHIK;
    }

    /**
     * Check if this user is an amil/backoffice role (not muzaki_upz or mustahik).
     */
    public function isAmilRole(): bool
    {
        return $this->role?->isAmil() ?? false;
    }

    public function muzaki(): BelongsTo
    {
        return $this->belongsTo(Muzaki::class);
    }

    public function mustahik(): BelongsTo
    {
        return $this->belongsTo(Mustahik::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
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
        if (isset(PermissionEnum::superadminManagedMap()[$perm])) {
            return in_array($perm, $this->permissions ?? [], true);
        }

        if ($this->isAdmin()) {
            return true;
        }

        // RBAC ketat per Bidang: Staff hanya mengakses modul sesuai izin eksplisitnya.
        return in_array($perm, $this->permissions ?? [], true);
    }

    /**
     * Ringkasan modul yang aktif untuk ditampilkan pada tabel Data Amil.
     *
     * @return array<int, string>
     */
    public function permissionSummaryTags(): array
    {
        if ($this->isSuperAdmin()) {
            return ['Akses Penuh (Superadmin)'];
        }

        if ($this->isAdmin()) {
            $tags = ['Semua Operasional'];
            $perms = $this->permissions ?? [];
            if (array_intersect($perms, PermissionEnum::superadminManagedValues()) !== []) {
                $tags[] = 'Kelola Program';
            }

            return $tags;
        }

        $perms = array_flip($this->permissions ?? []);
        if ($perms === []) {
            return [];
        }

        $modules = [
            'Muzakki' => [PermissionEnum::VIEW_MUZAKIS->value, PermissionEnum::CREATE_MUZAKI->value, PermissionEnum::UPDATE_MUZAKI->value, PermissionEnum::DELETE_MUZAKI->value],
            'Kas Masuk' => [PermissionEnum::VIEW_DONASI->value, PermissionEnum::CREATE_DONASI->value, PermissionEnum::UPDATE_DONASI->value, PermissionEnum::DELETE_DONASI->value],
            'Verif Batch/WA' => [PermissionEnum::VERIFY_DONASI->value],
            'Mustahik' => [PermissionEnum::VIEW_MUSTAHIKS->value, PermissionEnum::CREATE_MUSTAHIK->value, PermissionEnum::UPDATE_MUSTAHIK->value, PermissionEnum::DELETE_MUSTAHIK->value],
            'Kas Keluar' => [PermissionEnum::VIEW_PENYALURAN->value, PermissionEnum::CREATE_PENYALURAN->value, PermissionEnum::UPDATE_PENYALURAN->value, PermissionEnum::DELETE_PENYALURAN->value],
            'Permohonan' => [PermissionEnum::VIEW_PERMOHONANS->value, PermissionEnum::VERIFY_PERMOHONANS->value],
            'Program' => [PermissionEnum::VIEW_PROGRAMS->value, PermissionEnum::CREATE_PROGRAM->value, PermissionEnum::UPDATE_PROGRAM->value, PermissionEnum::DELETE_PROGRAM->value],
            'Laporan' => [PermissionEnum::VIEW_LAPORAN->value, PermissionEnum::EXPORT_DATA->value],
            'Amil Ops' => [PermissionEnum::VIEW_AMIL_OPERASIONAL->value, PermissionEnum::CREATE_AMIL_OPERASIONAL->value, PermissionEnum::UPDATE_AMIL_OPERASIONAL->value, PermissionEnum::DELETE_AMIL_OPERASIONAL->value],
            'Hibah Ops' => [PermissionEnum::VIEW_HIBAH_OPERASIONAL->value, PermissionEnum::CREATE_HIBAH_OPERASIONAL->value, PermissionEnum::UPDATE_HIBAH_OPERASIONAL->value, PermissionEnum::DELETE_HIBAH_OPERASIONAL->value],
            'Arsip Surat' => [PermissionEnum::VIEW_ARSIP_SURAT->value, PermissionEnum::CREATE_ARSIP_SURAT->value, PermissionEnum::UPDATE_ARSIP_SURAT->value, PermissionEnum::DELETE_ARSIP_SURAT->value],
            'Aset' => [PermissionEnum::VIEW_ASET->value, PermissionEnum::CREATE_ASET->value, PermissionEnum::UPDATE_ASET->value, PermissionEnum::DELETE_ASET->value],
            'Registrasi' => [PermissionEnum::VIEW_REGISTRASI->value, PermissionEnum::VERIFY_REGISTRASI->value],
        ];

        $tags = [];
        foreach ($modules as $label => $keys) {
            foreach ($keys as $key) {
                if (isset($perms[$key])) {
                    $tags[] = $label;
                    break;
                }
            }
        }

        return $tags;
    }

    /**
     * Ambil seluruh pengguna amil aktif yang berwenang menerima notifikasi izin tertentu.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function notificationRecipientsForPermission(PermissionEnum $permission): \Illuminate\Support\Collection
    {
        return static::query()
            ->whereIn('role', [RoleEnum::ADMIN->value, RoleEnum::SUPERADMIN->value, RoleEnum::STAFF->value])
            ->where('is_active', true)
            ->get()
            ->filter(fn (self $user) => $user->hasPermission($permission))
            ->values();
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
            'bidang' => BidangEnum::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'permissions' => 'array',
            'amil_tipe' => AmilTipeEnum::class,
        ];
    }
}