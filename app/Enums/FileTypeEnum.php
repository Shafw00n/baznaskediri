<?php

namespace App\Enums;

enum FileTypeEnum: string
{
    case SURAT_PERMOHONAN = 'surat_permohonan';
    case SKTM = 'sktm';
    case KTP = 'ktp';
    case KK = 'kk';
    case BUKTI_DESIL = 'bukti_desil';
    case FOTO_KONDISI = 'foto_kondisi';
    case RAB = 'rab';
    case DOKUMEN_LAINNYA = 'dokumen_lainnya';

    public function label(): string
    {
        return match ($this) {
            self::SURAT_PERMOHONAN => 'Surat Permohonan',
            self::SKTM => 'SKTM (Surat Keterangan Tidak Mampu)',
            self::KTP => 'KTP (Kartu Tanda Penduduk)',
            self::KK => 'KK (Kartu Keluarga)',
            self::BUKTI_DESIL => 'Lampiran Desil Terbaru',
            self::FOTO_KONDISI => 'Foto Bukti Kondisi / Usaha / Rumah',
            self::RAB => 'RAB (Rencana Anggaran Biaya)',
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
