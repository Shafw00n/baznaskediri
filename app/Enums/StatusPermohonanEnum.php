<?php

namespace App\Enums;

enum StatusPermohonanEnum: string
{
    case PENDING_VERIFIKASI = 'pending_verifikasi';
    case VERIFIED = 'verified';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case PROCESSED = 'processed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_VERIFIKASI => 'Menunggu Verifikasi',
            self::VERIFIED => 'Terverifikasi',
            self::APPROVED => 'Disetujui',
            self::REJECTED => 'Ditolak',
            self::PROCESSED => 'Diproses',
        };
    }
}