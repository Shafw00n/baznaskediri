<?php

namespace App\Services;

use App\Enums\JenisDanaEnum;
use App\Models\Donasi;
use App\Support\SimpleXlsxWriter;
use Illuminate\Support\Collection;

class KasMasukSimbaExportWriter
{
    public const FILE_PREFIX = 'kas-masuk-simba-';

    private const HEADERS = [
        'No',
        'tgl_transaksi',
        'NPWZ',
        'nama',
        'zakat',
        'zakat fitrah',
        'ist',
        'istt',
        'dskl',
        'fidyah',
        'Keterangan',
        'Periode',
    ];

    private const WIDTHS = [6, 14, 22, 32, 14, 14, 14, 14, 12, 12, 32, 16];

    /**
     * Ekspor koleksi Donasi ke format Excel upload SIMBA (.xlsx)
     * sesuai template resmi BAZNAS (tgl_transaksi, NPWZ, dan Periode bertipe Text).
     *
     * @param  Collection<int, Donasi>  $donasis
     */
    public function build(Collection $donasis): string
    {
        $rows = [];
        $seq = 0;

        foreach ($donasis as $donasi) {
            $seq++;
            $nominal = (int) round((float) $donasi->jumlah);
            $jenis = $donasi->jenis_dana instanceof JenisDanaEnum
                ? $donasi->jenis_dana->value
                : (string) $donasi->jenis_dana;

            $colIdx = match (strtolower($jenis)) {
                'zakat_maal', 'zakat' => 4,
                'zakat_fitrah' => 5,
                'ist' => 6,
                'istt', 'infaq', 'sedekah' => 7,
                'dskl', 'titipan' => 8,
                'fidyah' => 9,
                default => 7,
            };

            $row = [
                $seq,
                SimpleXlsxWriter::formatDateId($donasi->tanggal),
                (string) ($donasi->muzaki?->npwz ?? ''),
                (string) ($donasi->muzaki?->nama ?? ''),
                '',
                '',
                '',
                '',
                '',
                '',
                (string) ($donasi->catatan ?? ''),
                ($donasi->periode !== null && trim((string) $donasi->periode) !== '')
                    ? strtoupper(trim((string) $donasi->periode))
                    : SimpleXlsxWriter::formatPeriodeId($donasi->tanggal),
            ];
            $row[$colIdx] = $nominal;
            $rows[] = $row;
        }

        return SimpleXlsxWriter::buildWorkbook([
            [
                'name' => 'Kas Masuk',
                'headers' => self::HEADERS,
                'widths' => self::WIDTHS,
                'textColumns' => [1, 2, 11],
                'numericColumns' => [0, 4, 5, 6, 7, 8, 9],
                'rows' => $rows,
            ],
        ]);
    }
}
