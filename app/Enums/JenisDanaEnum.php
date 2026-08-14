<?php

namespace App\Enums;

enum JenisDanaEnum: string
{
    case ZAKAT = 'zakat';
    case INFAQ = 'infaq';
    case SEDEKAH = 'sedekah';

    public function label(): string
    {
        return match ($this) {
            self::ZAKAT => 'Zakat',
            self::INFAQ => 'Infaq',
            self::SEDEKAH => 'Sedekah',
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