<?php

namespace App\Enums;

enum MetodePembayaranEnum: string
{
    case TRANSFER = 'transfer';
    case TUNAI = 'tunai';
    case CEK = 'cek';

    public function label(): string
    {
        return match ($this) {
            self::TRANSFER => 'Transfer',
            self::TUNAI => 'Tunai',
            self::CEK => 'Cek',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }
}
