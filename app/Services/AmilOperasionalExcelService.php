<?php

namespace App\Services;

use App\Models\AmilOperasional;
use App\Support\SimpleXlsxReader;
use App\Support\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AmilOperasionalExcelService
{
    private const BULAN_NAMES = [
        1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
        5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
        9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER',
    ];

    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     summary: array{total_rows: int, new_rows: int, duplicate_rows: int, error_rows: int, total_nominal: float},
     *     errors: list<array{row: int, message: string}>
     * }
     */
    public function parseXlsx(string $filePath): array
    {
        $rawRows = SimpleXlsxReader::readFirstSheetRows($filePath);
        if ($rawRows === []) {
            throw new InvalidArgumentException('Sheet pertama pada file Excel kosong.');
        }

        // Cari baris header (mendukung baik file mentah DATA OPERASIONAL 2026.xlsx mulai kolom B baris 9 maupun template bersih baris 1 kolom A)
        $headerRowNum = null;
        $colMap = [];

        foreach ($rawRows as $rNum => $cells) {
            if ($rNum > 30) {
                break;
            }
            $candidate = $this->detectHeaderMap($cells);
            if ($candidate !== null) {
                $headerRowNum = $rNum;
                $colMap = $candidate;

                break;
            }
        }

        if ($headerRowNum === null) {
            throw new InvalidArgumentException('Header kolom wajib (Tanggal, Uraian, Sumber Amil/SDM, Nominal) tidak ditemukan di file Excel.');
        }

        $existingSignatures = AmilOperasional::query()
            ->get(['tanggal', 'uraian', 'penerima', 'sumber_amil', 'kategori_sdm', 'nominal'])
            ->map(fn (AmilOperasional $row) => $this->signature(
                $row->tanggal->format('Y-m-d'),
                $row->uraian,
                $row->penerima,
                $row->sumber_amil,
                $row->kategori_sdm,
                (float) $row->nominal
            ))
            ->flip()
            ->all();

        $items = [];
        $errors = [];
        $newRows = 0;
        $duplicateRows = 0;
        $totalNominal = 0.0;

        foreach ($rawRows as $rNum => $cells) {
            if ($rNum <= $headerRowNum) {
                continue;
            }

            $noVal = strtoupper(trim((string) ($cells[$colMap['no'] ?? -1] ?? '')));
            $uraianRaw = trim((string) ($cells[$colMap['uraian']] ?? ''));
            $tanggalRaw = trim((string) ($cells[$colMap['tanggal']] ?? ''));

            if ($noVal === 'JUMLAH' || strtoupper($uraianRaw) === 'JUMLAH' || strtoupper($uraianRaw) === 'TOTAL') {
                continue;
            }

            if ($tanggalRaw === '' && $uraianRaw === '') {
                continue;
            }

            $tanggal = SimpleXlsxReader::parseDate($tanggalRaw);
            $penerima = trim((string) ($cells[$colMap['penerima'] ?? -1] ?? ''));
            $sumberAmil = $this->normalizeSumberAmil($cells[$colMap['sumber_amil'] ?? -1] ?? '');
            $kategoriSdm = $this->normalizeKategoriSdm($cells[$colMap['kategori_sdm'] ?? -1] ?? '');
            $nominal = SimpleXlsxReader::parseNominal($cells[$colMap['nominal']] ?? '');
            $keterangan = isset($colMap['keterangan']) ? trim((string) ($cells[$colMap['keterangan']] ?? '')) : '';

            if ($tanggal === null || $uraianRaw === '' || $nominal <= 0) {
                $errors[] = [
                    'row' => $rNum,
                    'message' => 'Data tidak lengkap/tidak valid (Tanggal, Uraian, atau Nominal <= 0).',
                ];

                continue;
            }

            $sig = $this->signature($tanggal, $uraianRaw, $penerima !== '' ? $penerima : '-', $sumberAmil, $kategoriSdm, $nominal);
            $isDuplicate = isset($existingSignatures[$sig]);
            if ($isDuplicate) {
                $duplicateRows++;
            } else {
                $newRows++;
                $existingSignatures[$sig] = true;
            }

            $totalNominal += $nominal;
            $items[] = [
                'row' => $rNum,
                'tanggal' => $tanggal,
                'uraian' => mb_substr($uraianRaw, 0, 500),
                'penerima' => mb_substr($penerima !== '' ? $penerima : '-', 0, 255),
                'sumber_amil' => $sumberAmil,
                'kategori_sdm' => $kategoriSdm,
                'nominal' => $nominal,
                'keterangan' => $keterangan !== '' ? $keterangan : null,
                'is_duplicate' => $isDuplicate,
            ];
        }

        return [
            'items' => $items,
            'summary' => [
                'total_rows' => count($items),
                'new_rows' => $newRows,
                'duplicate_rows' => $duplicateRows,
                'error_rows' => count($errors),
                'total_nominal' => round($totalNominal, 2),
            ],
            'errors' => $errors,
        ];
    }

    /**
     * @return array{imported: int, skipped_duplicates: int, errors: list<array{row: int, message: string}>, total_nominal: float}
     */
    public function importXlsx(string $filePath, ?int $userId, bool $skipDuplicates = true): array
    {
        $parsed = $this->parseXlsx($filePath);
        $imported = 0;
        $skipped = 0;
        $importedNominal = 0.0;

        DB::transaction(function () use ($parsed, $userId, $skipDuplicates, &$imported, &$skipped, &$importedNominal): void {
            foreach ($parsed['items'] as $item) {
                if ($skipDuplicates && $item['is_duplicate']) {
                    $skipped++;

                    continue;
                }

                AmilOperasional::create([
                    'tanggal' => $item['tanggal'],
                    'uraian' => $item['uraian'],
                    'penerima' => $item['penerima'],
                    'sumber_amil' => $item['sumber_amil'],
                    'kategori_sdm' => $item['kategori_sdm'],
                    'nominal' => $item['nominal'],
                    'keterangan' => $item['keterangan'],
                    'created_by' => $userId,
                ]);

                $imported++;
                $importedNominal += (float) $item['nominal'];
            }
        });

        return [
            'imported' => $imported,
            'skipped_duplicates' => $skipped,
            'errors' => $parsed['errors'],
            'total_nominal' => round($importedNominal, 2),
        ];
    }

    /**
     * @param  Collection<int, AmilOperasional>  $rows
     */
    public function exportXlsx(Collection $rows, ?int $tahun = null): string
    {
        $sorted = $rows->sortBy([['tanggal', 'asc'], ['id', 'asc']])->values();
        $sheet1Rows = [];
        $monthly = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthly[$m] = ['sdm_z' => 0.0, 'sdm_i' => 0.0, 'non_z' => 0.0, 'non_i' => 0.0, 'total' => 0.0];
        }

        foreach ($sorted as $idx => $item) {
            $sheet1Rows[] = [
                $idx + 1,
                SimpleXlsxWriter::formatDateId($item->tanggal),
                $item->uraian,
                $item->penerima,
                $item->sumber_amil,
                $item->kategori_sdm,
                (float) $item->nominal,
                $item->keterangan ?? '',
            ];

            $m = (int) $item->tanggal->format('n');
            $nom = (float) $item->nominal;
            $isZakat = $item->sumber_amil === AmilOperasional::SUMBER_ZAKAT;
            $isSdm = $item->kategori_sdm === AmilOperasional::KATEGORI_SDM;

            if ($isSdm && $isZakat) {
                $monthly[$m]['sdm_z'] += $nom;
            } elseif ($isSdm && ! $isZakat) {
                $monthly[$m]['sdm_i'] += $nom;
            } elseif (! $isSdm && $isZakat) {
                $monthly[$m]['non_z'] += $nom;
            } else {
                $monthly[$m]['non_i'] += $nom;
            }
            $monthly[$m]['total'] += $nom;
        }

        $sheet2Rows = [];
        foreach ($monthly as $m => $vals) {
            $label = self::BULAN_NAMES[$m].($tahun ? ' '.$tahun : '');
            $sheet2Rows[] = [
                $m,
                $label,
                round($vals['sdm_z'], 2),
                round($vals['sdm_i'], 2),
                round($vals['non_z'], 2),
                round($vals['non_i'], 2),
                round($vals['total'], 2),
            ];
        }

        return SimpleXlsxWriter::buildWorkbook([
            [
                'name' => 'Amil Operasional',
                'headers' => ['No', 'Tanggal', 'Uraian', 'Penerima', 'Sumber Amil', 'SDM/Non SDM', 'Nominal', 'Keterangan'],
                'widths' => [6, 14, 48, 32, 14, 14, 18, 30],
                'textColumns' => [1],
                'numericColumns' => [0, 6],
                'rows' => $sheet1Rows,
            ],
            [
                'name' => 'Rekap Bulanan',
                'headers' => ['No', 'Bulan', 'SDM (Zakat)', 'SDM (Infak)', 'Non SDM (Zakat)', 'Non SDM (Infak)', 'Total Nominal'],
                'widths' => [6, 18, 18, 18, 18, 18, 20],
                'textColumns' => [1],
                'numericColumns' => [0, 2, 3, 4, 5, 6],
                'rows' => $sheet2Rows,
            ],
        ]);
    }

    public function templateXlsx(): string
    {
        return SimpleXlsxWriter::buildWorkbook([
            [
                'name' => 'Amil Operasional',
                'headers' => ['No', 'Tanggal', 'Uraian', 'Penerima', 'Sumber Amil', 'SDM/Non SDM', 'Nominal', 'Keterangan'],
                'widths' => [6, 14, 48, 32, 14, 14, 18, 30],
                'textColumns' => [1],
                'numericColumns' => [0, 6],
                'rows' => [
                    [1, Carbon::today()->format('d/m/Y'), 'CONTOH: GAJI STAF PELAKSANA', 'PELAKSANA BAZNAS KOTA KEDIRI', 'ZAKAT', 'SDM', 11350000, 'Contoh pengisian SDM Zakat'],
                    [2, Carbon::today()->format('d/m/Y'), 'CONTOH: BAYAR LISTRIK KANTOR', 'BANK JATIM', 'INFAK', 'Non SDM', 335500, 'Contoh pengisian Non SDM Infak'],
                ],
            ],
        ]);
    }

    /**
     * @param  array<int, string>  $cells
     * @return array<string, int>|null
     */
    private function detectHeaderMap(array $cells): ?array
    {
        $map = [];
        // Batasi pembacaan header pada kolom 0..9 agar tidak bertabrakan dengan tabel rekap bulanan (kolom K..S) di Excel asli.
        foreach ($cells as $colIdx => $label) {
            if ($colIdx > 9) {
                continue;
            }
            $norm = strtolower(trim((string) preg_replace('/\s+/', ' ', $label)));
            if (in_array($norm, ['no', 'no.'], true) && ! isset($map['no'])) {
                $map['no'] = $colIdx;
            } elseif (str_contains($norm, 'tanggal') || $norm === 'tgl') {
                $map['tanggal'] = $colIdx;
            } elseif ($norm === 'uraian' || str_contains($norm, 'keperluan') || str_contains($norm, 'deskripsi')) {
                $map['uraian'] = $colIdx;
            } elseif (str_contains($norm, 'penerima')) {
                $map['penerima'] = $colIdx;
            } elseif (str_contains($norm, 'sumber')) {
                $map['sumber_amil'] = $colIdx;
            } elseif (str_contains($norm, 'sdm')) {
                $map['kategori_sdm'] = $colIdx;
            } elseif (str_contains($norm, 'nominal') || str_contains($norm, 'jumlah')) {
                $map['nominal'] = $colIdx;
            } elseif (str_contains($norm, 'keterangan') || $norm === 'ket') {
                $map['keterangan'] = $colIdx;
            }
        }

        if (isset($map['tanggal'], $map['uraian'], $map['nominal'])) {
            return $map;
        }

        return null;
    }

    private function normalizeSumberAmil(string $raw): string
    {
        $up = strtoupper(trim($raw));

        return str_starts_with($up, 'Z') ? AmilOperasional::SUMBER_ZAKAT : AmilOperasional::SUMBER_INFAK;
    }

    private function normalizeKategoriSdm(string $raw): string
    {
        $norm = strtoupper(trim((string) preg_replace('/[\s_-]+/', ' ', $raw)));

        if ($norm === 'SDM') {
            return AmilOperasional::KATEGORI_SDM;
        }

        return AmilOperasional::KATEGORI_NON_SDM;
    }

    private function signature(
        string $tanggal,
        string $uraian,
        string $penerima,
        string $sumber,
        string $sdm,
        float $nominal
    ): string {
        return implode('|', [
            $tanggal,
            mb_strtolower(trim($uraian)),
            mb_strtolower(trim($penerima)),
            strtoupper(trim($sumber)),
            strtoupper(trim($sdm)),
            number_format($nominal, 2, '.', ''),
        ]);
    }
}
