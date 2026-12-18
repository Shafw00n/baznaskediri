<?php

namespace App\Services;

use App\Enums\AsnafEnum;
use App\Models\Penyaluran;
use App\Support\SimpleXlsxWriter;
use Illuminate\Support\Collection;

class KasKeluarSimbaExportWriter
{
    public const FILE_PREFIX = 'kas-keluar-simba-';

    private const HEADERS = [
        'No',
        'Tanggal',
        'NRM',
        'Nama',
        'Penerima Manfaat',
        'Fakir Miskin',
        'Riqab',
        'Gharimin',
        'Muallaf',
        'Fisabilillah',
        'Ibnu Sabil',
        'IST',
        'ISTT',
        'Keterangan',
    ];

    private const WIDTHS = [6, 14, 28, 30, 16, 14, 12, 12, 12, 14, 12, 12, 12, 36];

    /**
     * Ekspor koleksi Penyaluran ke format Excel upload SIMBA (.xlsx)
     * sesuai `Contoh Migrasi Kas Keluar 2017 (sample).xlsx`.
     *
     * @param  Collection<int, Penyaluran>  $penyalurans
     */
    public function build(Collection $penyalurans): string
    {
        $rows = [];
        $seq = 0;

        foreach ($penyalurans as $p) {
            $seq++;
            $nominal = (int) round((float) $p->jumlah);
            $sumber = strtolower(trim((string) $p->sumber_dana));
            $asnaf = $p->asnaf instanceof AsnafEnum
                ? $p->asnaf->value
                : strtolower(trim((string) $p->asnaf));

            if (in_array($sumber, ['infaq', 'sedekah', 'ist', 'istt', 'lainnya'], true)) {
                $colIdx = $sumber === 'ist' ? 11 : 12;
            } else {
                $colIdx = match ($asnaf) {
                    'fakir', 'miskin', 'lainnya' => 5,
                    'riqab' => 6,
                    'gharim' => 7,
                    'muallaf' => 8,
                    'fisabilillah' => 9,
                    'ibnu_sabil' => 10,
                    default => 5,
                };
            }

            $ketParts = array_filter([
                trim((string) ($p->jenis_bantuan ?? '')),
                trim((string) ($p->keterangan ?? '')),
            ]);
            $keterangan = implode(' — ', array_unique($ketParts));

            $row = [
                $seq,
                SimpleXlsxWriter::formatDateId($p->tanggal),
                (string) ($p->mustahik?->nrm ?? ''),
                (string) ($p->mustahik?->nama ?? ''),
                1,
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                $keterangan,
            ];
            $row[$colIdx] = $nominal;
            $rows[] = $row;
        }

        return SimpleXlsxWriter::buildWorkbook([
            [
                'name' => 'Sheet1',
                'headers' => self::HEADERS,
                'widths' => self::WIDTHS,
                'textColumns' => [1, 2],
                'numericColumns' => [0, 4, 5, 6, 7, 8, 9, 10, 11, 12],
                'rows' => $rows,
            ],
        ]);
    }
}
