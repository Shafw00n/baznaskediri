<?php

namespace App\Enums;

enum AsnafEnum: string
{
    case FAKIR = 'fakir';
    case MISKIN = 'miskin';
    case RIQAB = 'riqab';
    case MUALLAF = 'muallaf';
    case GHARIM = 'gharim';
    case IBNU_SABIL = 'ibnu_sabil';
    case FISABILILLAH = 'fisabilillah';
    case LAINNYA = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::FAKIR => 'Fakir',
            self::MISKIN => 'Miskin',
            self::RIQAB => 'Riqab',
            self::MUALLAF => 'Muallaf',
            self::GHARIM => 'Gharim',
            self::IBNU_SABIL => 'Ibnu Sabil',
            self::FISABILILLAH => 'Fisabilillah',
            self::LAINNYA => 'Lainnya',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }
}
