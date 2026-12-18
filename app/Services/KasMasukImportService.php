<?php

namespace App\Services;

use App\Enums\JenisDanaEnum;
use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use ZipArchive;

class KasMasukImportService
{
    public const MAX_ROWS = 5000;

    private const JENIS_COLUMNS = [
        'zakat' => JenisDanaEnum::ZAKAT_MAAL,
        'zakat maal' => JenisDanaEnum::ZAKAT_MAAL,
        'zakat fitrah' => JenisDanaEnum::ZAKAT_FITRAH,
        'ist' => JenisDanaEnum::IST,
        'istt' => JenisDanaEnum::ISTT,
        'dskl' => JenisDanaEnum::DSKL,
        'fidyah' => JenisDanaEnum::FIDYAH,
        'infak' => JenisDanaEnum::INFAQ,
        'infaq' => JenisDanaEnum::INFAQ,
        'titipan' => JenisDanaEnum::TITIPAN,
    ];

    private const REQUIRED_HEADERS = ['tgl transaksi', 'nama'];

    /**
     * Baca file xlsx template kas masuk, konversi wide (kolom jenis)
     * menjadi baris transaksi per jenis dana, lengkap dengan validasi.
     *
     * @return array{rows: Collection<int, array>, summary: array<string, int|float>}
     */
    public function parse(UploadedFile $file): array
    {
        [$headers, $dataRows, $blankRows] = $this->readSheet($file);

        if (count($dataRows) > self::MAX_ROWS) {
            throw new InvalidArgumentException('Jumlah baris melebihi batas '.self::MAX_ROWS.' baris per file.');
        }

        $headerMap = $this->mapHeaders($headers);

        $rows = collect();
        $validRows = 0;
        $errorRows = 0;
        $skippedRows = 0;
        $transactions = 0;
        $amount = 0.0;

        foreach ($dataRows as $rowNumber => $cells) {
            $row = $this->buildRow((int) $rowNumber, $cells, $headerMap);
            $rows->push($row);

            if ($row['errors'] !== []) {
                $errorRows++;
            } elseif ($row['items'] === []) {
                $skippedRows++;
            } else {
                $validRows++;
                $transactions += count($row['items']);
                $amount += $row['total'];
            }
        }

        $summary = [
            'total_rows' => $rows->count(),
            'valid_rows' => $validRows,
            'error_rows' => $errorRows,
            'skipped_rows' => $skippedRows,
            'blank_rows' => $blankRows,
            'total_transactions' => $transactions,
            'total_amount' => round($amount, 2),
        ];

        return ['rows' => $rows, 'summary' => $summary];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, string>>, 2: int}
     */
    private function readSheet(UploadedFile $file): array
    {
        $zip = new ZipArchive;
        if ($zip->open((string) $file->getRealPath()) !== true) {
            throw new InvalidArgumentException('File bukan Excel (.xlsx) yang valid.');
        }

        try {
            $sheetXml = $this->firstWorksheetXml($zip);
            if ($sheetXml === null) {
                throw new InvalidArgumentException('Sheet tidak ditemukan di dalam file Excel.');
            }

            $sharedStrings = $this->readSharedStrings($zip);
        } finally {
            $zip->close();
        }

        return $this->parseSheetXml($sheetXml, $sharedStrings);
    }

    private function firstWorksheetXml(ZipArchive $zip): ?string
    {
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (is_string($sheet)) {
            return $sheet;
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && preg_match('#^xl/worksheets/sheet\d*\.xml$#', $name)) {
                return $zip->getFromIndex($i) ?: null;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if (! is_string($xml) || $xml === '') {
            return [];
        }

        $dom = $this->loadXml($xml);
        if ($dom === null) {
            return [];
        }

        $strings = [];
        foreach ($dom->getElementsByTagName('si') as $si) {
            $text = '';
            foreach ($si->getElementsByTagName('t') as $t) {
                $text .= $t->textContent;
            }
            $strings[] = $text;
        }

        return $strings;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @return array{0: array<int, string>, 1: array<int, array<int, string>>, 2: int}
     */
    private function parseSheetXml(string $xml, array $sharedStrings): array
    {
        $dom = $this->loadXml($xml);
        if ($dom === null) {
            throw new InvalidArgumentException('Isi sheet Excel tidak bisa dibaca.');
        }

        $all = [];
        foreach ($dom->getElementsByTagName('row') as $rowEl) {
            $rowNumber = (int) $rowEl->getAttribute('r');
            $cells = [];
            foreach ($rowEl->getElementsByTagName('c') as $cellEl) {
                if (! $cellEl instanceof DOMElement) {
                    continue;
                }
                $cells[$this->columnIndex($cellEl->getAttribute('r'))] = $this->cellValue($cellEl, $sharedStrings);
            }
            $all[$rowNumber] = $cells;
        }

        if ($all === []) {
            throw new InvalidArgumentException('File Excel kosong.');
        }

        ksort($all);

        $headerKey = array_key_first($all);
        $headers = $headerKey !== null ? $all[$headerKey] : null;
        if ($headers === null) {
            throw new InvalidArgumentException('File Excel kosong.');
        }
        unset($all[$headerKey]);

        $blankRows = 0;
        $dataRows = [];
        foreach ($all as $rowNumber => $cells) {
            if ($this->isBlank($cells)) {
                $blankRows++;

                continue;
            }
            $dataRows[$rowNumber] = $cells;
        }

        return [$headers, $dataRows, $blankRows];
    }

    private function loadXml(string $xml): ?DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $ok = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $ok ? $dom : null;
    }

    private function columnIndex(string $ref): int
    {
        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $ref));
        $index = 0;
        foreach (str_split($letters) as $char) {
            $index = $index * 26 + (ord($char) - 64);
        }

        return $index - 1;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function cellValue(DOMElement $cell, array $sharedStrings): string
    {
        $type = $cell->getAttribute('t');

        if ($type === 'inlineStr') {
            $text = '';
            foreach ($cell->getElementsByTagName('t') as $t) {
                $text .= $t->textContent;
            }

            return trim($text);
        }

        $value = '';
        foreach ($cell->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'v') {
                $value = $child->textContent;

                break;
            }
        }

        if ($type === 's') {
            return trim($sharedStrings[(int) $value] ?? '');
        }

        return trim($value);
    }

    /**
     * @param  array<int, string>  $cells
     */
    private function isBlank(array $cells): bool
    {
        foreach ($cells as $value) {
            if (trim($value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $headers
     * @return array<string, int>
     */
    private function mapHeaders(array $headers): array
    {
        $map = [];
        foreach ($headers as $index => $label) {
            $key = $this->normalizeHeader($label);
            if ($key !== '' && ! isset($map[$key])) {
                $map[$key] = (int) $index;
            }
        }

        $missing = [];
        foreach (self::REQUIRED_HEADERS as $required) {
            if (! isset($map[$required])) {
                $missing[] = $required;
            }
        }

        if ($missing === [] && array_intersect(array_keys($map), array_keys(self::JENIS_COLUMNS)) === []) {
            $missing[] = 'kolom nominal (zakat / zakat fitrah / ist / istt / dskl / fidyah)';
        }

        if ($missing !== []) {
            throw new InvalidArgumentException('Kolom tidak ditemukan: '.implode(', ', $missing).'. Gunakan template resmi yang diunduh dari portal.');
        }

        return $map;
    }

    private function normalizeHeader(string $header): string
    {
        $header = trim($header);
        $header = str_replace('_', ' ', $header);
        $header = (string) preg_replace('/\s+/', ' ', $header);

        return mb_strtolower($header);
    }

    /**
     * @param  array<int, string>  $cells
     * @param  array<string, int>  $headerMap
     * @return array<string, mixed>
     */
    private function buildRow(int $rowNumber, array $cells, array $headerMap): array
    {
        $get = function (string $field) use ($cells, $headerMap): string {
            $index = $headerMap[$field] ?? null;

            return $index === null ? '' : trim((string) ($cells[$index] ?? ''));
        };

        $errors = [];
        $warnings = [];

        $npwz = (string) preg_replace('/\s+/', '', $get('npwz'));
        $nik = (string) preg_replace('/\D+/', '', $get('nik'));
        $noHp = trim($get('no hp') ?: ($get('hp') ?: $get('whatsapp')));
        $nama = $get('nama');
        $tanggalRaw = $get('tgl transaksi');
        $periode = $get('periode');
        $keterangan = $get('keterangan');

        if ($npwz !== '' && ! preg_match('/^\d{6,30}$/', $npwz)) {
            $errors[] = 'NPWZ tidak valid (harus berupa angka 6-30 digit): "'.$npwz.'"';
        }

        if ($nik !== '' && ! preg_match('/^\d{16}$/', $nik)) {
            $errors[] = 'NIK harus tepat 16 digit angka: "'.$nik.'"';
        }

        if ($nama === '') {
            $errors[] = 'Nama kosong';
        } elseif (mb_strlen($nama) > 255) {
            $errors[] = 'Nama terlalu panjang';
        }

        $tanggal = $this->parseDate($tanggalRaw);
        if ($tanggalRaw === '') {
            $errors[] = 'Tanggal kosong';
        } elseif ($tanggal === null) {
            $errors[] = 'Tanggal tidak valid: "'.$tanggalRaw.'"';
        }

        if (mb_strlen($periode) > 20) {
            $errors[] = 'Periode maksimal 20 karakter';
        }

        if (mb_strlen($keterangan) > 1000) {
            $errors[] = 'Keterangan maksimal 1000 karakter';
        }

        $items = [];
        foreach ($headerMap as $header => $index) {
            if (! isset(self::JENIS_COLUMNS[$header])) {
                continue;
            }

            $raw = trim((string) ($cells[$index] ?? ''));
            if ($raw === '') {
                continue;
            }

            $amount = $this->parseAmount($raw);
            if ($amount === null) {
                $warnings[] = 'Nominal "'.$raw.'" pada kolom '.$header.' tidak dikenali — dilewati';

                continue;
            }

            if ($amount < 0) {
                $errors[] = 'Nominal negatif pada kolom '.$header;

                continue;
            }

            if ($amount == 0.0) {
                continue;
            }

            $items[] = [
                'jenis' => self::JENIS_COLUMNS[$header]->value,
                'jumlah' => round($amount, 2),
            ];
        }

        if ($items === [] && $errors === []) {
            $warnings[] = 'Tidak ada nominal — baris dilewati';
        }

        return [
            'row_number' => $rowNumber,
            'npwz' => $npwz,
            'nik' => $nik,
            'no_hp' => $noHp,
            'nama' => $nama,
            'tanggal' => $tanggal,
            'periode' => $periode,
            'keterangan' => $keterangan,
            'items' => $items,
            'total' => round(array_sum(array_column($items, 'jumlah')), 2),
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * Terima sel tanggal Excel (serial number) maupun teks
     * d/m/Y atau Y-m-d.
     */
    private function parseDate(string $raw): ?string
    {
        $value = trim($raw);
        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            // 36526 = 2000-01-01, 80000 = 2119-01-01 (serial Excel, epoch 1900).
            $serial = (float) $value;
            if ($serial < 36526 || $serial > 80000) {
                return null;
            }

            // 25569 = jumlah hari antara epoch Excel (1900) dan Unix epoch.
            return gmdate('Y-m-d', (int) round(($serial - 25569) * 86400));
        }

        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $value, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            if ($year >= 2000 && $year <= 2100 && checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }

            return null;
        }

        if (preg_match('/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})$/', $value, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if ($year >= 2000 && $year <= 2100 && checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }

            return null;
        }

        return null;
    }

    /**
     * Terima angka polos, format Indonesia "1.500.000" maupun
     * desimal koma "1500,5".
     */
    private function parseAmount(string $raw): ?float
    {
        $value = trim($raw);
        if ($value === '') {
            return null;
        }

        $value = (string) preg_replace('/[^0-9,.\-]/u', '', $value);
        if ($value === '' || $value === '-' || $value === '.' || $value === ',') {
            return null;
        }

        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $value)) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $value)) {
            $value = str_replace(',', '', $value);
        } else {
            $value = str_replace(',', '.', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
