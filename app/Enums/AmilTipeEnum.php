<?php

namespace App\Enums;

enum AmilTipeEnum: string
{
    case BAZNAS = 'baznas';
    case UPZ = 'upz';

    public function label(): string
    {
        return match ($this) {
            self::BAZNAS => 'Amil BAZNAS',
            self::UPZ => 'Amil UPZ',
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