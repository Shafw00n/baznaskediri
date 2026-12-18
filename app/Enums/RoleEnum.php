<?php

namespace App\Enums;

enum RoleEnum: string
{
    case SUPERADMIN = 'superadmin';
    case ADMIN = 'admin';
    case STAFF = 'staff';
    case MUZAKI_UPZ = 'muzaki_upz';
    case MUSTAHIK = 'mustahik';

    public function label(): string
    {
        return match ($this) {
            self::SUPERADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::STAFF => 'Staff',
            self::MUZAKI_UPZ => 'Muzaki UPZ',
            self::MUSTAHIK => 'Mustahik',
        };
    }

    /**
     * Options for amil/admin management (excludes non-amil portal roles).
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->reject(fn (self $case) => ! $case->isAmil())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }

    /**
     * Check if this role is an amil/backoffice role.
     */
    public function isAmil(): bool
    {
        return in_array($this, [self::SUPERADMIN, self::ADMIN, self::STAFF], true);
    }
}