<?php

namespace App\Services;

use App\Models\HibahOperasional;
use App\Support\SimpleXlsxReader;
use App\Support\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class HibahOperasionalExcelService
{
    private const BULAN_NAMES = [
        1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
        5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
        9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER',
    ];

    /**
     * Mendukung dua format:
     * 1. Format template datar sistem (kolom Jenis Transaksi, Tanggal, Uraian, Nominal, ...)
     * 2. Format laporan bertingkat asli HIBAH OPERASIONAL 2026.xlsx dari SIMBA/Excel (NO | URAIAN | Sub | TANGGAL | NAMA PENERIMA | PENGHIMPUNAN | OPERASIONAL | KET | SALDO)
     *
     * @return array{
     *     items: list<array<string, mixed>>,
     *     summary: array{total_rows: int, new_rows: int, duplicate_rows: int, error_rows: int, total_masuk: float, total_keluar: float},
     *     errors: list<array{row: int, message: string}>
     * }
     */
    public function parseXlsx(string $filePath): array
    {
        $rawRows = SimpleXlsxReader::readFirstSheetRows($filePath);
        if ($rawRows === []) {
            throw new InvalidArgumentException('Sheet pertama pada file Excel kosong.');
        }

        // Deteksi format datar (template ekspor aplikasi) vs format bertingkat HIBAH OPERASIONAL 2026.xlsx
        $flatMap = $this->detectFlatHeader($rawRows);

        $existingSignatures = HibahOperasional::query()
            ->get(['jenis_transaksi', 'tanggal', 'uraian', 'nama_penerima', 'nominal'])
            ->map(fn (HibahOperasional $row) => $this->signature(
                $row->jenis_transaksi,
                $row->tanggal->format('Y-m-d'),
                $row->uraian,
                $row->nama_penerima ?? '',
                (float) $row->nominal
            ))
            ->flip()
            ->all();

        $parsedRows = $flatMap !== null
            ? $this->parseFlatRows($rawRows, $flatMap['headerRow'], $flatMap['map'])
            : $this->parseHierarchicalSimbaRows($rawRows);

        $items = [];
        $errors = $parsedRows['errors'];
        $newRows = 0;
        $duplicateRows = 0;
        $totalMasuk = 0.0;
        $totalKeluar = 0.0;

        foreach ($parsedRows['items'] as $item) {
            $sig = $this->signature(
                $item['jenis_transaksi'],
                $item['tanggal'],
                $item['uraian'],
                $item['nama_penerima'] ?? '',
                (float) $item['nominal']
            );
            $isDuplicate = isset($existingSignatures[$sig]);
            if ($isDuplicate) {
                $duplicateRows++;
            } else {
                $newRows++;
                $existingSignatures[$sig] = true;
            }

            if ($item['jenis_transaksi'] === HibahOperasional::JENIS_KAS_MASUK) {
                $totalMasuk += (float) $item['nominal'];
            } else {
                $totalKeluar += (float) $item['nominal'];
            }

            $item['is_duplicate'] = $isDuplicate;
            $items[] = $item;
        }

        return [
            'items' => $items,
            'summary' => [
                'total_rows' => count($items),
                'new_rows' => $newRows,
                'duplicate_rows' => $duplicateRows,
                'error_rows' => count($errors),
                'total_masuk' => round($totalMasuk, 2),
                'total_keluar' => round($totalKeluar, 2),
            ],
            'errors' => $errors,
        ];
    }

    /**
     * @return array{imported: int, skipped_duplicates: int, errors: list<array{row: int, message: string}>, total_masuk: float, total_keluar: float}
     */
    public function importXlsx(string $filePath, ?int $userId, bool $skipDuplicates = true): array
    {
        $parsed = $this->parseXlsx($filePath);
        $imported = 0;
        $skipped = 0;
        $totalMasuk = 0.0;
        $totalKeluar = 0.0;

        DB::transaction(function () use ($parsed, $userId, $skipDuplicates, &$imported, &$skipped, &$totalMasuk, &$totalKeluar): void {
            foreach ($parsed['items'] as $item) {
                if ($skipDuplicates && $item['is_duplicate']) {
                    $skipped++;

                    continue;
                }

                HibahOperasional::create([
                    'jenis_transaksi' => $item['jenis_transaksi'],
                    'sumber_dana' => $item['sumber_dana'],
                    'tanggal' => $item['tanggal'],
                    'kategori_kegiatan' => $item['kategori_kegiatan'],
                    'sub_kegiatan' => $item['sub_kegiatan'],
                    'uraian' => $item['uraian'],
                    'nama_penerima' => $item['nama_penerima'],
                    'nominal' => $item['nominal'],
                    'kategori_sdm' => $item['kategori_sdm'],
                    'keterangan' => $item['keterangan'],
                    'created_by' => $userId,
                ]);

                $imported++;
                if ($item['jenis_transaksi'] === HibahOperasional::JENIS_KAS_MASUK) {
                    $totalMasuk += (float) $item['nominal'];
                } else {
                    $totalKeluar += (float) $item['nominal'];
                }
            }
        });

        return [
            'imported' => $imported,
            'skipped_duplicates' => $skipped,
            'errors' => $parsed['errors'],
            'total_masuk' => round($totalMasuk, 2),
            'total_keluar' => round($totalKeluar, 2),
        ];
    }

    /**
     * @param  Collection<int, HibahOperasional>  $rows
     */
    public function exportXlsx(Collection $rows, ?int $tahun = null): string
    {
        $ordered = $rows->sortBy([['tanggal', 'asc'], ['id', 'asc']])->values();
        $sheet1Rows = [];
        $saldoBerjalan = 0.0;

        $monthly = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthly[$m] = ['masuk' => 0.0, 'keluar_sdm' => 0.0, 'keluar_non_sdm' => 0.0, 'keluar_total' => 0.0];
        }

        foreach ($ordered as $idx => $item) {
            $isMasuk = $item->jenis_transaksi === HibahOperasional::JENIS_KAS_MASUK;
            $nom = (float) $item->nominal;
            $saldoBerjalan += $isMasuk ? $nom : -$nom;

            $sheet1Rows[] = [
                $idx + 1,
                $isMasuk ? 'Kas Masuk' : 'Kas Keluar',
                $item->sumber_dana ?? HibahOperasional::SUMBER_HIBAH,
                SimpleXlsxWriter::formatDateId($item->tanggal),
                $item->kategori_kegiatan ?? '',
                $item->sub_kegiatan ?? '',
                $item->uraian,
                $item->nama_penerima ?? '',
                $isMasuk ? $nom : '',
                $isMasuk ? '' : $nom,
                $isMasuk ? '-' : ($item->kategori_sdm ?? HibahOperasional::KATEGORI_NON_SDM),
                round($saldoBerjalan, 2),
                $item->keterangan ?? '',
            ];

            $m = (int) $item->tanggal->format('n');
            if ($isMasuk) {
                $monthly[$m]['masuk'] += $nom;
            } else {
                if (strtoupper((string) $item->kategori_sdm) === HibahOperasional::KATEGORI_SDM) {
                    $monthly[$m]['keluar_sdm'] += $nom;
                } else {
                    $monthly[$m]['keluar_non_sdm'] += $nom;
                }
                $monthly[$m]['keluar_total'] += $nom;
            }
        }

        $sheet2Rows = [];
        foreach ($monthly as $m => $vals) {
            $sheet2Rows[] = [
                $m,
                self::BULAN_NAMES[$m].($tahun ? ' '.$tahun : ''),
                round($vals['masuk'], 2),
                round($vals['keluar_sdm'], 2),
                round($vals['keluar_non_sdm'], 2),
                round($vals['keluar_total'], 2),
            ];
        }

        return SimpleXlsxWriter::buildWorkbook([
            [
                'name' => 'Hibah APBD Operasional',
                'headers' => [
                    'No', 'Jenis Transaksi', 'Sumber Dana', 'Tanggal', 'Kategori Kegiatan',
                    'Sub Kegiatan', 'Uraian', 'Nama Penerima', 'Penghimpunan (Masuk)',
                    'Operasional (Keluar)', 'SDM/Non SDM', 'Saldo Berjalan', 'Keterangan',
                ],
                'widths' => [6, 15, 13, 14, 28, 24, 38, 28, 20, 20, 14, 18, 28],
                'textColumns' => [3],
                'numericColumns' => [0, 8, 9, 11],
                'rows' => $sheet1Rows,
            ],
            [
                'name' => 'Rekap Bulanan',
                'headers' => ['No', 'Bulan', 'Kas Masuk (Rp)', 'Kas Keluar SDM (Rp)', 'Kas Keluar Non SDM (Rp)', 'Total Operasional (Rp)'],
                'widths' => [6, 18, 20, 20, 22, 22],
                'textColumns' => [1],
                'numericColumns' => [0, 2, 3, 4, 5],
                'rows' => $sheet2Rows,
            ],
        ]);
    }

    public function templateXlsx(): string
    {
        return SimpleXlsxWriter::buildWorkbook([
            [
                'name' => 'Hibah APBD Operasional',
                'headers' => [
                    'No', 'Jenis Transaksi', 'Sumber Dana', 'Tanggal', 'Kategori Kegiatan',
                    'Sub Kegiatan', 'Uraian', 'Nama Penerima', 'Nominal', 'SDM/Non SDM', 'Keterangan',
                ],
                'widths' => [6, 16, 14, 14, 28, 24, 38, 28, 18, 14, 28],
                'textColumns' => [3],
                'numericColumns' => [0, 8],
                'rows' => [
                    [1, 'Kas Masuk', 'HIBAH', Carbon::today()->format('d/m/Y'), 'KAS MASUK DANA HIBAH', '', 'Pencairan Dana Hibah Tahap I', 'PEMKOT KEDIRI', 100000000, '', 'Contoh Kas Masuk'],
                    [2, 'Kas Keluar', 'HIBAH', Carbon::today()->format('d/m/Y'), 'HAK KEUANGAN AMIL', 'PIMPINAN', 'Honor Pimpinan Bulan Berjalan', 'PIMPINAN BAZNAS KOTA KEDIRI', 10000000, 'SDM', 'Contoh Kas Keluar SDM'],
                ],
            ],
        ]);
    }

    /**
     * @param  array<int, array<int, string>>  $rawRows
     * @return array{headerRow: int, map: array<string, int>}|null
     */
    private function detectFlatHeader(array $rawRows): ?array
    {
        foreach ($rawRows as $rNum => $cells) {
            if ($rNum > 10) {
                break;
            }
            $map = [];
            foreach ($cells as $colIdx => $label) {
                if ($colIdx > 14) {
                    continue;
                }
                $norm = strtolower(trim((string) preg_replace('/\s+/', ' ', $label)));
                if (str_contains($norm, 'jenis transaksi') || $norm === 'jenis') {
                    $map['jenis'] = $colIdx;
                } elseif (str_contains($norm, 'sumber')) {
                    $map['sumber_dana'] = $colIdx;
                } elseif (str_contains($norm, 'tanggal') || $norm === 'tgl') {
                    $map['tanggal'] = $colIdx;
                } elseif (str_contains($norm, 'kategori kegiatan') || $norm === 'kategori') {
                    $map['kategori_kegiatan'] = $colIdx;
                } elseif (str_contains($norm, 'sub kegiatan')) {
                    $map['sub_kegiatan'] = $colIdx;
                } elseif ($norm === 'uraian') {
                    $map['uraian'] = $colIdx;
                } elseif (str_contains($norm, 'penerima')) {
                    $map['nama_penerima'] = $colIdx;
                } elseif ($norm === 'nominal' || str_contains($norm, 'jumlah')) {
                    $map['nominal'] = $colIdx;
                } elseif (str_contains($norm, 'penghimpunan')) {
                    $map['masuk'] = $colIdx;
                } elseif (str_contains($norm, 'operasional')) {
                    $map['keluar'] = $colIdx;
                } elseif (str_contains($norm, 'sdm')) {
                    $map['kategori_sdm'] = $colIdx;
                } elseif (str_contains($norm, 'keterangan')) {
                    $map['keterangan'] = $colIdx;
                }
            }

            if (isset($map['jenis'], $map['tanggal'], $map['uraian']) && (isset($map['nominal']) || isset($map['masuk'], $map['keluar']))) {
                return ['headerRow' => $rNum, 'map' => $map];
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<int, string>>  $rawRows
     * @param  array<string, int>  $map
     * @return array{items: list<array<string, mixed>>, errors: list<array{row: int, message: string}>}
     */
    private function parseFlatRows(array $rawRows, int $headerRow, array $map): array
    {
        $items = [];
        $errors = [];

        foreach ($rawRows as $rNum => $cells) {
            if ($rNum <= $headerRow) {
                continue;
            }

            $uraian = trim((string) ($cells[$map['uraian']] ?? ''));
            $tglRaw = trim((string) ($cells[$map['tanggal']] ?? ''));
            if ($uraian === '' && $tglRaw === '') {
                continue;
            }
            if (strtoupper($uraian) === 'TOTAL' || strtoupper($uraian) === 'JUMLAH') {
                continue;
            }

            $tanggal = SimpleXlsxReader::parseDate($tglRaw);
            $jenisRaw = strtolower(trim((string) ($cells[$map['jenis']] ?? '')));
            $masukNom = isset($map['masuk']) ? SimpleXlsxReader::parseNominal($cells[$map['masuk']] ?? '') : 0.0;
            $keluarNom = isset($map['keluar']) ? SimpleXlsxReader::parseNominal($cells[$map['keluar']] ?? '') : 0.0;
            $singleNom = isset($map['nominal']) ? SimpleXlsxReader::parseNominal($cells[$map['nominal']] ?? '') : 0.0;

            $isMasuk = str_contains($jenisRaw, 'masuk') || ($masukNom > 0 && $keluarNom <= 0);
            $nominal = $isMasuk ? ($masukNom > 0 ? $masukNom : $singleNom) : ($keluarNom > 0 ? $keluarNom : $singleNom);

            if ($tanggal === null || $uraian === '' || $nominal <= 0) {
                $errors[] = [
                    'row' => $rNum,
                    'message' => 'Baris Hibah/APBD tidak lengkap (Tanggal, Uraian, atau Nominal <= 0).',
                ];

                continue;
            }

            $sumberRaw = strtoupper(trim((string) ($cells[$map['sumber_dana'] ?? -1] ?? 'HIBAH')));
            $sumber = str_contains($sumberRaw, 'APBD') ? HibahOperasional::SUMBER_APBD : HibahOperasional::SUMBER_HIBAH;

            $sdmRaw = strtoupper(trim((string) ($cells[$map['kategori_sdm'] ?? -1] ?? '')));
            $kategoriSdm = $isMasuk
                ? null
                : ($sdmRaw === 'SDM' ? HibahOperasional::KATEGORI_SDM : HibahOperasional::KATEGORI_NON_SDM);

            $items[] = [
                'row' => $rNum,
                'jenis_transaksi' => $isMasuk ? HibahOperasional::JENIS_KAS_MASUK : HibahOperasional::JENIS_KAS_KELUAR,
                'sumber_dana' => $sumber,
                'tanggal' => $tanggal,
                'kategori_kegiatan' => isset($map['kategori_kegiatan']) ? (trim((string) ($cells[$map['kategori_kegiatan']] ?? '')) ?: null) : null,
                'sub_kegiatan' => isset($map['sub_kegiatan']) ? (trim((string) ($cells[$map['sub_kegiatan']] ?? '')) ?: null) : null,
                'uraian' => mb_substr($uraian, 0, 500),
                'nama_penerima' => isset($map['nama_penerima']) ? (trim((string) ($cells[$map['nama_penerima']] ?? '')) ?: null) : null,
                'nominal' => $nominal,
                'kategori_sdm' => $kategoriSdm,
                'keterangan' => isset($map['keterangan']) ? (trim((string) ($cells[$map['keterangan']] ?? '')) ?: null) : null,
            ];
        }

        return ['items' => $items, 'errors' => $errors];
    }

    /**
     * Parser khusus format laporan bertingkat HIBAH OPERASIONAL 2026.xlsx dari Mas Soni/SIMBA.
     *
     * @param  array<int, array<int, string>>  $rawRows
     * @return array{items: list<array<string, mixed>>, errors: list<array{row: int, message: string}>}
     */
    private function parseHierarchicalSimbaRows(array $rawRows): array
    {
        $headerRowNum = null;
        foreach ($rawRows as $rNum => $cells) {
            if ($rNum > 20) {
                break;
            }
            $joined = strtoupper(implode(' ', array_filter($cells, fn ($v, $k) => $k <= 9, ARRAY_FILTER_USE_BOTH)));
            if (str_contains($joined, 'URAIAN') && str_contains($joined, 'TANGGAL')) {
                $headerRowNum = $rNum;

                break;
            }
        }

        if ($headerRowNum === null) {
            throw new InvalidArgumentException('Header kolom Hibah/APBD Operasional tidak dikenali.');
        }

        $items = [];
        $errors = [];
        $currentKategori = null;
        $currentSub = null;

        foreach ($rawRows as $rNum => $cells) {
            if ($rNum <= $headerRowNum) {
                continue;
            }

            // Hanya baca kolom A..J (0..9); kolom K+ adalah tabel rekap bulanan terpisah
            $colB = trim((string) ($cells[1] ?? ''));
            $colC = trim((string) ($cells[2] ?? ''));
            $colD = trim((string) ($cells[3] ?? ''));
            $colE = trim((string) ($cells[4] ?? ''));
            $colF = trim((string) ($cells[5] ?? ''));
            $colG = SimpleXlsxReader::parseNominal($cells[6] ?? '');
            $colH = SimpleXlsxReader::parseNominal($cells[7] ?? '');
            $colI = trim((string) ($cells[8] ?? ''));

            if (strtoupper($colC) === 'TOTAL' || strtoupper($colB) === 'TOTAL') {
                break;
            }

            if ($colC === '' && $colD === '' && $colE === '' && $colG <= 0 && $colH <= 0) {
                continue;
            }

            // Baris judul Kategori Kegiatan Level 1 (mis. NO=2, C='HAK KEUANGAN AMIL')
            if ($colE === '' && $colG <= 0 && $colH <= 0) {
                if ($colB !== '' && is_numeric($colB) && $colC !== '') {
                    $currentKategori = $colC;
                    $currentSub = null;
                } elseif (preg_match('/^[a-z]\.?$/i', $colC) && $colD !== '') {
                    $currentSub = $colD;
                }

                continue;
            }

            $tanggal = SimpleXlsxReader::parseDate($colE);
            $nominalMasuk = $colG;
            $nominalKeluar = $colH;

            if ($tanggal === null || ($nominalMasuk <= 0 && $nominalKeluar <= 0)) {
                $errors[] = [
                    'row' => $rNum,
                    'message' => 'Baris Hibah transaksi tidak memiliki Tanggal atau Nominal Penghimpunan/Operasional valid.',
                ];

                continue;
            }

            if ($nominalMasuk > 0) {
                $items[] = [
                    'row' => $rNum,
                    'jenis_transaksi' => HibahOperasional::JENIS_KAS_MASUK,
                    'sumber_dana' => HibahOperasional::SUMBER_HIBAH,
                    'tanggal' => $tanggal,
                    'kategori_kegiatan' => $colC !== '' ? $colC : 'KAS MASUK DANA HIBAH',
                    'sub_kegiatan' => $colD !== '' ? $colD : null,
                    'uraian' => mb_substr($colC !== '' ? $colC : $colD, 0, 500),
                    'nama_penerima' => $colF !== '' ? $colF : 'PEMERINTAH KOTA KEDIRI',
                    'nominal' => $nominalMasuk,
                    'kategori_sdm' => null,
                    'keterangan' => null,
                ];
            }

            if ($nominalKeluar > 0) {
                $uraianItem = ltrim(trim($colD !== '' ? $colD : $colC), '- ');
                $sdmUp = strtoupper($colI);
                $kategoriSdm = $sdmUp === 'SDM' ? HibahOperasional::KATEGORI_SDM : HibahOperasional::KATEGORI_NON_SDM;

                $items[] = [
                    'row' => $rNum,
                    'jenis_transaksi' => HibahOperasional::JENIS_KAS_KELUAR,
                    'sumber_dana' => HibahOperasional::SUMBER_HIBAH,
                    'tanggal' => $tanggal,
                    'kategori_kegiatan' => $currentKategori,
                    'sub_kegiatan' => $currentSub,
                    'uraian' => mb_substr($uraianItem !== '' ? $uraianItem : 'Pengeluaran Operasional Hibah', 0, 500),
                    'nama_penerima' => $colF !== '' ? $colF : null,
                    'nominal' => $nominalKeluar,
                    'kategori_sdm' => $kategoriSdm,
                    'keterangan' => null,
                ];
            }
        }

        return ['items' => $items, 'errors' => $errors];
    }

    private function signature(
        string $jenis,
        string $tanggal,
        string $uraian,
        string $penerima,
        float $nominal
    ): string {
        return implode('|', [
            strtolower(trim($jenis)),
            $tanggal,
            mb_strtolower(trim($uraian)),
            mb_strtolower(trim($penerima)),
            number_format($nominal, 2, '.', ''),
        ]);
    }
}
