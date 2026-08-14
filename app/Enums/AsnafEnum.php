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
            self::FAKIR => 'Fakir (Poor)',
            self::MISKIN => 'Miskin (Needy)',
            self::RIQAB => 'Riqab (Freeing Captives)',
            self::MUALLAF => 'Muallaf (Reconciling Hearts)',
            self::GHARIM => 'Gharim (Those in Debt)',
            self::IBNU_SABIL => 'Ibnu Sabil (Travelers)',
            self::FISABILILLAH => 'Fisabilillah (Way of Allah)',
            self::LAINNYA => 'Lainnya (Others)',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }
}
