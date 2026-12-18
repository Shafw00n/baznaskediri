<?php

namespace App\Services;

use App\Support\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MuzakiExportWriter
{
    private const HEADERS = [
        'No',
        'No. Registrasi',
        'Tgl Registrasi',
        'Nama Muzaki',
        'Instansi',
        'NPWZ',
        'NIK',
        'Jenis',
        'No. HP',
        'Email',
        'Status',
    ];

    private const WIDTHS = [6, 22, 14, 32, 34, 20, 20, 12, 16, 32, 10];

    /**
     * Bangun file export xlsx (kembalian berupa isi binary),
     * siap di-stream download tanpa menyimpan file di server.
     */
    public function build(Collection $muzakis): string
    {
        $rows = [];
        $seq = 0;

        foreach ($muzakis as $muzaki) {
            $seq++;
            $rows[] = [
                $seq,
                $muzaki->no_registrasi ?? '-',
                $muzaki->created_at ? Carbon::parse($muzaki->created_at)->format('d/m/Y') : '-',
                $muzaki->nama,
                $muzaki->lembaga_instansi ?? '-',
                $muzaki->npwz ?? '-',
                $muzaki->nik ?? '-',
                $muzaki->jenis?->label() ?? '-',
                $muzaki->no_hp ?? '-',
                $muzaki->email ?? '-',
                $muzaki->is_active ? 'aktif' : 'nonaktif',
            ];
        }

        return SimpleXlsxWriter::buildWorkbook([
            [
                'name' => 'Daftar Muzaki',
                'headers' => self::HEADERS,
                'widths' => self::WIDTHS,
                'textColumns' => [1, 2, 5, 6, 8],
                'numericColumns' => [0],
                'rows' => $rows,
            ],
        ]);
    }
}
