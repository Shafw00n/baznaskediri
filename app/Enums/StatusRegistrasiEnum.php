<?php

namespace App\Enums;

enum StatusRegistrasiEnum: string
{
    case PENDING_VERIFIKASI = 'pending_verifikasi';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_VERIFIKASI => 'Menunggu Verifikasi',
            self::APPROVED => 'Disetujui',
            self::REJECTED => 'Ditolak',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::PENDING_VERIFIKASI => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
            self::APPROVED => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
            self::REJECTED => 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
        };
    }
}