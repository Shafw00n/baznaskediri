<?php

namespace App\Services;

use App\Enums\JenisMuzakiEnum;
use App\Models\Muzaki;
use App\Support\SimpleXlsxReader;
use App\Support\SimpleXlsxWriter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use InvalidArgumentException;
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
        'nama muzaki' => 'nama',
        'jenis' => 'jenis',
        'instansi' => 'instansi',
        'nik' => 'nik',
        'no hp' => 'no_hp',
        'no. hp' => 'no_hp',
        'email' => 'email',
    ];

    public function templateXlsx(): string
    {
        return SimpleXlsxWriter::buildWorkbook([
            [
                'name' => 'Daftar Muzaki',
                'headers' => ['No', 'Tgl Reg', 'No Reg.', 'NPWZ', 'Nama'],
                'widths' => [8, 16, 22, 24, 36],
                'textColumns' => [1, 2, 3],
                'numericColumns' => [0],
                'rows' => [],
            ],
            [
                'name' => 'Petunjuk Pengisian',
                'headers' => ['PETUNJUK PENGISIAN TEMPLATE IMPOR MUZAKI — BAZNAS KOTA KEDIRI'],
                'widths' => [115],
                'textColumns' => [0],
                'rows' => [
                    ['1. Isi data pada sheet Daftar Muzaki mulai baris ke-2. Kolom wajib diisi: Nama.'],
                    ['2. Kolom Tgl Reg (format dd/mm/yyyy, mis. 21/12/2026), No Reg., dan NPWZ sudah diformat Text agar 15+ digit angka tidak berubah menjadi format eksponen (E+14).'],
                    ['3. Jika kolom NPWZ dikosongkan, sistem otomatis menerbitkan NPWZ baru secara berurutan.'],
                    ['4. Baris dengan NPWZ atau No Reg. yang sudah terdaftar di database otomatis dilewati saat impor.'],
                    ['5. Halaman Impor Excel Muzaki juga mendukung langsung file hasil Export to Excel dari menu Daftar Muzaki (maksimal 5.000 baris per file).'],
                ],
            ],
        ]);
    }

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
            $npwz = $this->cleanCellValue($cells[$columnOf['npwz']] ?? '');
            $noReg = $this->cleanCellValue(isset($columnOf['no_reg']) ? ($cells[$columnOf['no_reg']] ?? '') : '');
            $tglRaw = $this->cleanCellValue(isset($columnOf['tgl_reg']) ? ($cells[$columnOf['tgl_reg']] ?? '') : '');
            $jenisRaw = $this->cleanCellValue(isset($columnOf['jenis']) ? ($cells[$columnOf['jenis']] ?? '') : '');
            $instansi = $this->cleanCellValue(isset($columnOf['instansi']) ? ($cells[$columnOf['instansi']] ?? '') : '');
            $nik = preg_replace('/\D/', '', $this->cleanCellValue(isset($columnOf['nik']) ? ($cells[$columnOf['nik']] ?? '') : '')) ?: '';
            $noHp = $this->cleanCellValue(isset($columnOf['no_hp']) ? ($cells[$columnOf['no_hp']] ?? '') : '');
            $email = $this->cleanCellValue(isset($columnOf['email']) ? ($cells[$columnOf['email']] ?? '') : '');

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
                if ($npwz !== '' && Muzaki::withTrashed()->whereNpwz($npwz)->exists()) {
                    $exists = true;
                }
                if ($noReg !== '' && Muzaki::withTrashed()->whereNoRegistrasi($noReg)->exists()) {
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

            $jenis = str_contains(mb_strtolower($jenisRaw), 'lembaga')
                ? JenisMuzakiEnum::LEMBAGA->value
                : JenisMuzakiEnum::INDIVIDU->value;

            $rows->push([
                'row_number' => $rowNumber,
                'nama' => $nama,
                'npwz' => $npwz !== '' ? $npwz : null,
                'no_reg' => $noReg !== '' ? $noReg : null,
                'tgl_reg' => $this->parseDate($tglRaw),
                'jenis' => $jenis,
                'instansi' => $instansi !== '' ? $instansi : null,
                'nik' => strlen($nik) === 16 ? $nik : null,
                'no_hp' => $noHp !== '' ? $noHp : null,
                'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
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

    private function cleanCellValue(mixed $raw): string
    {
        $val = trim((string) $raw);

        return $val === '-' ? '' : $val;
    }

    private function parseDate(string $value): ?string
    {
        return SimpleXlsxReader::parseDate($value);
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
