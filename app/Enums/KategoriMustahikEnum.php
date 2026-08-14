<?php

namespace App\Enums;

enum KategoriMustahikEnum: string
{
    case FAKIR = 'fakir';
    case MISKIN = 'miskin';
    case LAINNYA = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::FAKIR => 'Fakir',
            self::MISKIN => 'Miskin',
            self::LAINNYA => 'Lainnya',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }
}