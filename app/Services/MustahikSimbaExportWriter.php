<?php

namespace App\Services;

use App\Models\Mustahik;
use App\Support\SimpleXlsxWriter;
use Illuminate\Support\Collection;

class MustahikSimbaExportWriter
{
    public const FILE_PREFIX = 'mustahik-simba-';

    private const HEADERS = [
        'Tanggal registrasi',
        'Nama lengkap',
        'NIK',
        'tempat lahir',
        'tanggal lahir',
        'jenis kelamin',
        'pekerjaan',
        'alamat',
        'telepon',
        'handphone',
        'email',
        'keterangan',
    ];

    private const WIDTHS = [16, 30, 20, 18, 15, 14, 24, 52, 16, 16, 26, 32];

    /**
     * Ekspor koleksi Mustahik ke format Excel upload SIMBA Perorangan (.xlsx)
     * sesuai `Template Migrasi Mustahik Perorangan (Sample).xlsx`.
     *
     * @param  Collection<int, Mustahik>  $mustahiks
     */
    public function build(Collection $mustahiks): string
    {
        $rows = [];

        foreach ($mustahiks as $m) {
            $jkUpper = mb_strtoupper(trim((string) $m->jenis_kelamin));
            $jkSimba = match (true) {
                in_array($jkUpper, ['L', 'LK', 'LAKI', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA'], true) => 'Pria',
                in_array($jkUpper, ['P', 'PR', 'PEREMPUAN', 'WANITA'], true) => 'Wanita',
                default => '',
            };

            $rows[] = [
                SimpleXlsxWriter::formatDateId($m->created_at),
                (string) $m->nama,
                (string) ($m->nik ?? ''),
                (string) ($m->tempat_lahir ?? ''),
                SimpleXlsxWriter::formatDateId($m->tanggal_lahir),
                $jkSimba,
                (string) ($m->pekerjaan ?? ''),
                $this->buildSimbaAlamat($m),
                (string) ($m->kontak ?? ''),
                (string) ($m->no_hp ?? ''),
                (string) ($m->email ?? ''),
                (string) ($m->keterangan ?? ''),
            ];
        }

        return SimpleXlsxWriter::buildWorkbook([
            [
                'name' => 'Sheet1',
                'headers' => self::HEADERS,
                'widths' => self::WIDTHS,
                'textColumns' => [0, 2, 4, 8, 9],
                'numericColumns' => [],
                'rows' => $rows,
            ],
        ]);
    }

    private function buildSimbaAlamat(Mustahik $m): string
    {
        $parts = [];
        $base = trim((string) ($m->alamat ?? ''));
        if ($base !== '') {
            $parts[] = $base;
        }

        $rt = trim((string) ($m->rt ?? ''));
        $rw = trim((string) ($m->rw ?? ''));
        if ($rt !== '' && ! preg_match('/\bRT\b/i', $base)) {
            $parts[] = 'RT. '.str_pad($rt, 2, '0', STR_PAD_LEFT);
        }
        if ($rw !== '' && ! preg_match('/\bRW\b/i', $base)) {
            $parts[] = 'RW. '.str_pad($rw, 2, '0', STR_PAD_LEFT);
        }

        $kel = trim((string) ($m->kelurahan ?? ''));
        if ($kel !== '' && ! str_contains(mb_strtoupper($base), mb_strtoupper(str_replace(['KEL. ', 'DESA '], '', $kel)))) {
            $parts[] = $kel;
        }

        $kec = trim((string) ($m->kecamatan ?? ''));
        if ($kec !== '' && ! str_contains(mb_strtoupper($base), mb_strtoupper(str_replace('KEC. ', '', $kec)))) {
            $parts[] = $kec;
        }

        $joined = implode(' ', array_filter($parts));
        if ($joined !== '' && str_starts_with(mb_strtoupper($kec), 'KEC. ') && in_array(mb_strtoupper($kec), ['KEC. KOTA', 'KEC. MOJOROTO', 'KEC. PESANTREN'], true) && ! preg_match('/KOTA\s+KEDIRI/i', $joined)) {
            $joined .= ' KOTA KEDIRI';
        }

        return trim($joined);
    }
}
