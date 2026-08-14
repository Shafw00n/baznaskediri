<?php

namespace App\Enums;

enum FileTypeEnum: string
{
    case SURAT_PERMOHONAN = 'surat_permohonan';
    case SKTM = 'sktm';
    case KTP = 'ktp';
    case KK = 'kk';
    case DOKUMEN_LAINNYA = 'dokumen_lainnya';

    public function label(): string
    {
        return match ($this) {
            self::SURAT_PERMOHONAN => 'Surat Permohonan',
            self::SKTM => 'SKTM (Surat Keterangan Tidak Mampu)',
            self::KTP => 'KTP (Kartu Tanda Penduduk)',
            self::KK => 'KK (Kartu Keluarga)',
            self::DOKUMEN_LAINNYA => 'Dokumen Lainnya',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }
}
