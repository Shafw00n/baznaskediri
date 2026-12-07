<?php

namespace App\Services;

use App\Models\Muzaki;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Throwable;
use ZipArchive;

class MuzakiImportService
{
    private const MAX_ROWS = 5000;

    private const HEADER_ALIASES = [
        'no' => 'no',
        'tgl reg' => 'tgl_reg',
        'tgl reg.' => 'tgl_reg',
        'tgl registrasi' => 'tgl_reg',
        'tanggal registrasi' => 'tgl_reg',
        'no reg' => 'no_reg',
        'no reg.' => 'no_reg',
        'no registrasi' => 'no_reg',
        'npwz' => 'npwz',
        'nama' => 'nama',
    ];

    /**
     * @return array{rows: Collection<int, array<string, mixed>>, summary: array<string, int>}
     */
    public function parse(UploadedFile $file): array
    {
        $rawRows = $this->readSheetRows($file);

        if ($rawRows === []) {
            throw new InvalidArgumentException('File Excel kosong atau tidak bisa dibaca.');
        }

        $headerRowNumber = (int) array_key_first($rawRows);
        $headerMap = $this->mapHeaders($rawRows[$headerRowNumber]);

        foreach (['npwz', 'nama'] as $required) {
            if (! isset($headerMap[$required])) {
                throw new InvalidArgumentException(
                    'Kolom wajib tidak ditemukan: '.$required.'. Format yang diharapkan: No | Tgl Reg | No Reg. | NPWZ | Nama.'
                );
            }
        }

        $columnOf = $headerMap;

        $dataRows = array_filter(
            $rawRows,
            fn (int $number) => $number > $headerRowNumber,
            ARRAY_FILTER_USE_KEY
        );

        if (count($dataRows) > self::MAX_ROWS) {
            throw new InvalidArgumentException('Maksimal '.number_format(self::MAX_ROWS, 0, ',', '.').' baris per file.');
        }

        $seenNpwz = [];
        $seenNoReg = [];
        $nameCounts = [];
        foreach ($dataRows as $cells) {
            $nama = mb_strtolower(trim((string) ($cells[$columnOf['nama']] ?? '')));
            if ($nama !== '') {
                $nameCounts[$nama] = ($nameCounts[$nama] ?? 0) + 1;
            }
        }

        $rows = collect();
        $summary = [
            'total_rows' => 0,
            'will_import' => 0,
            'existing' => 0,
            'error_rows' => 0,
            'generate_npwz' => 0,
            'duplicate_names' => 0,
        ];

        foreach ($dataRows as $rowNumber => $cells) {
            $nama = trim((string) ($cells[$columnOf['nama']] ?? ''));
            $npwz = trim((string) ($cells[$columnOf['npwz']] ?? ''));
            $noReg = trim((string) (isset($columnOf['no_reg']) ? ($cells[$columnOf['no_reg']] ?? '') : ''));
            $tglRaw = trim((string) (isset($columnOf['tgl_reg']) ? ($cells[$columnOf['tgl_reg']] ?? '') : ''));

            if ($nama === '' && $npwz === '') {
                continue;
            }

            $summary['total_rows']++;
            $errors = [];
            $flags = [];

            if ($nama === '') {
                $errors[] = 'Nama kosong.';
            }

            if ($npwz !== '') {
                if (! ctype_digit($npwz)) {
                    $errors[] = 'NPWZ harus angka (contoh 357130010000554).';
                } elseif (strlen($npwz) < 6 || strlen($npwz) > 30) {
                    $errors[] = 'NPWZ harus 6-30 digit.';
                }
            } else {
                $flags[] = 'npwz_kosong';
            }

            if ($npwz !== '' && ctype_digit($npwz)) {
                if (isset($seenNpwz[$npwz])) {
                    $errors[] = 'NPWZ ganda di dalam file (baris '.$seenNpwz[$npwz].').';
                } else {
                    $seenNpwz[$npwz] = $rowNumber;
                }
            }

            if ($noReg !== '') {
                if (isset($seenNoReg[$noReg])) {
                    $errors[] = 'No Registrasi ganda di dalam file (baris '.$seenNoReg[$noReg].').';
                } else {
                    $seenNoReg[$noReg] = $rowNumber;
                }
            }

            $exists = false;
            if ($errors === []) {
                if ($npwz !== '' && Muzaki::withTrashed()->where('npwz', $npwz)->exists()) {
                    $exists = true;
                }
                if ($noReg !== '' && Muzaki::withTrashed()->where('no_registrasi', $noReg)->exists()) {
                    $exists = true;
                }
            }

            if (mb_strtolower($nama) !== '' && ($nameCounts[mb_strtolower($nama)] ?? 0) > 1) {
                $flags[] = 'nama_ganda';
            }

            if ($npwz === '') {
                $summary['generate_npwz']++;
            }

            $status = $errors !== [] ? 'error' : ($exists ? 'ada' : 'baru');

            match ($status) {
                'error' => $summary['error_rows']++,
                'ada' => $summary['existing']++,
                default => $summary['will_import']++,
            };

            $rows->push([
                'row_number' => $rowNumber,
                'nama' => $nama,
                'npwz' => $npwz !== '' ? $npwz : null,
                'no_reg' => $noReg !== '' ? $noReg : null,
                'tgl_reg' => $this->parseDate($tglRaw),
                'flags' => $flags,
                'errors' => $errors,
                'status' => $status,
            ]);
        }

        $summary['duplicate_names'] = collect($nameCounts)->filter(fn (int $c) => $c > 1)->count();

        return ['rows' => $rows, 'summary' => $summary];
    }

    /**
     * @param  array<string, string>  $cells
     * @return array<string, string>
     */
    private function mapHeaders(array $cells): array
    {
        $map = [];
        foreach ($cells as $column => $label) {
            $key = mb_strtolower(trim(str_replace('_', ' ', (string) preg_replace('/\s+/', ' ', (string) $label))));
            if ($key !== '' && isset(self::HEADER_ALIASES[$key]) && ! isset($map[self::HEADER_ALIASES[$key]])) {
                $map[self::HEADER_ALIASES[$key]] = $column;
            }
        }

        return $map;
    }

    private function parseDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $serial = (int) $value;

            if ($serial >= 20000 && $serial <= 80000) {
                return Carbon::create(1899, 12, 30)->addDays($serial)->format('Y-m-d');
            }

            return null;
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function readSheetRows(UploadedFile $file): array
    {
        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            throw new InvalidArgumentException('File tidak bisa dibaca sebagai arsip Excel (.xlsx).');
        }

        $shared = [];
        $ss = $zip->getFromName('xl/sharedStrings.xml');
        if (is_string($ss)) {
            $xml = simplexml_load_string($ss);
            if ($xml !== false) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $shared[] = (string) $si->t;
                    } else {
                        $buffer = '';
                        foreach ($si->r as $run) {
                            $buffer .= (string) $run->t;
                        }
                        $shared[] = $buffer;
                    }
                }
            }
        }

        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if (! is_string($sheet)) {
            throw new InvalidArgumentException('Sheet data tidak ditemukan di dalam file Excel.');
        }

        preg_match_all('/<row [^>]*r="(\d+)"[^>]*>(.*?)<\/row>/s', $sheet, $rowMatches, PREG_SET_ORDER);

        $rows = [];
        foreach ($rowMatches as $rowMatch) {
            $cells = [];
            preg_match_all(
                '/<c r="([A-Z]+)(\d+)"([^>]*?)(?:\/>|>(?:<v>([^<]*)<\/v>|<is>(.*?)<\/is>)?<\/c>)/s',
                $rowMatch[2],
                $cellMatches,
                PREG_SET_ORDER
            );

            foreach ($cellMatches as $cell) {
                $value = $cell[4] ?? '';
                $inline = $cell[5] ?? '';
                if ($inline !== '') {
                    $value = trim(strip_tags($inline));
                }
                if (str_contains($cell[3] ?? '', 't="s"') && $value !== '') {
                    $value = $shared[(int) $value] ?? '';
                }
                $cells[$cell[1]] = $value;
            }

            $rows[(int) $rowMatch[1]] = $cells;
        }

        return $rows;
    }
}
