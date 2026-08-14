<?php

namespace App\Enums;

enum JenisMuzakiEnum: string
{
    case INDIVIDU = 'individu';
    case LEMBAGA = 'lembaga';

    public function label(): string
    {
        return match ($this) {
            self::INDIVIDU => 'Individu',
            self::LEMBAGA => 'Lembaga',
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