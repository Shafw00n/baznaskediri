<?php

namespace App\Support;

use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use ZipArchive;

/**
 * Pembaca ringan berkas .xlsx (OOXML) tanpa dependensi eksternal tambahan.
 * Mengekstrak baris-per-baris sebagai array [rowNumber => [colIndex (0-based) => string]].
 */
class SimpleXlsxReader
{
    /**
     * @return array<int, array<int, string>>
     */
    public static function readFirstSheetRows(string $filePath): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new InvalidArgumentException('File Excel tidak ditemukan atau tidak dapat dibaca.');
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('File tidak valid. Pastikan berformat .xlsx asli.');
        }

        try {
            $sharedStrings = self::readSharedStrings($zip);
            $sheetPath = self::resolveFirstWorksheetPath($zip);
            $sheetXml = $zip->getFromName($sheetPath);

            if (! is_string($sheetXml)) {
                throw new InvalidArgumentException('Worksheet pertama pada file .xlsx tidak ditemukan.');
            }

            return self::parseWorksheetXml($sheetXml, $sharedStrings);
        } finally {
            $zip->close();
        }
    }

    /**
     * Baca seluruh worksheet yang ada pada file .xlsx, diindeks berdasarkan nama sheet.
     *
     * @return array<string, array<int, array<int, string>>>
     */
    public static function readAllSheetsRows(string $filePath): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new InvalidArgumentException('File Excel tidak ditemukan atau tidak dapat dibaca.');
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('File tidak valid. Pastikan berformat .xlsx asli.');
        }

        try {
            $sharedStrings = self::readSharedStrings($zip);
            $result = [];

            foreach (self::resolveAllWorksheetPaths($zip) as $sheetName => $sheetPath) {
                $sheetXml = $zip->getFromName($sheetPath);
                if (! is_string($sheetXml)) {
                    continue;
                }
                $result[$sheetName] = self::parseWorksheetXml($sheetXml, $sharedStrings);
            }

            return $result;
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @return array<int, array<int, string>>
     */
    private static function parseWorksheetXml(string $sheetXml, array $sharedStrings): array
    {
        $dom = self::loadXml($sheetXml);
        if ($dom === null) {
            throw new InvalidArgumentException('XML worksheet pada file .xlsx rusak atau tidak valid.');
        }

        $rows = [];
        foreach ($dom->getElementsByTagName('row') as $rowEl) {
            $rowNum = (int) $rowEl->getAttribute('r');
            $cells = [];
            $cursor = 0;

            foreach ($rowEl->childNodes as $child) {
                if (! $child instanceof DOMElement || $child->localName !== 'c') {
                    continue;
                }

                $ref = $child->getAttribute('r');
                $colIdx = $ref !== '' ? self::columnIndex($ref) : $cursor;
                $cursor = $colIdx + 1;

                $val = self::cellValue($child, $sharedStrings);
                if ($val !== '') {
                    $cells[$colIdx] = $val;
                }
            }

            if ($cells !== []) {
                ksort($cells);
                $rows[$rowNum > 0 ? $rowNum : (count($rows) + 1)] = $cells;
            }
        }

        ksort($rows);

        return $rows;
    }

    public static function parseDate(?string $raw): ?string
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return null;
        }

        // Serial tanggal Excel (mis. 46023 = 2026-01-01)
        if (is_numeric($val) && (float) $val >= 25000 && (float) $val <= 75000) {
            $days = (int) floor((float) $val);

            return Carbon::createFromDate(1899, 12, 30)->addDays($days)->format('Y-m-d');
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd.m.Y', 'Y-m-d H:i:s'] as $fmt) {
            try {
                $parsed = Carbon::createFromFormat($fmt, $val);
                if ($parsed !== false) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable) {
                // Coba format berikutnya
            }
        }

        try {
            return Carbon::parse($val)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    public static function parseNominal(string|int|float|null $raw): float
    {
        if (is_int($raw) || is_float($raw)) {
            return round((float) $raw, 2);
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return 0.0;
        }

        $str = str_ireplace(['rp', 'idr', ' '], '', $str);

        if (is_numeric($str)) {
            return round((float) $str, 2);
        }

        // Format Indonesia dengan koma desimal: 1.500.000,50 atau 4421,94
        if (str_contains($str, ',') && preg_match('/,\d{1,2}$/', $str)) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);

            return is_numeric($str) ? round((float) $str, 2) : 0.0;
        }

        // Ribuan pakai titik tanpa desimal: 10.000.000
        if (substr_count($str, '.') > 1 || preg_match('/^\d{1,3}(\.\d{3})+$/', $str)) {
            $str = str_replace('.', '', $str);
        }

        $str = str_replace(',', '', $str);

        return is_numeric($str) ? round((float) $str, 2) : 0.0;
    }

    private static function resolveFirstWorksheetPath(ZipArchive $zip): string
    {
        $paths = self::resolveAllWorksheetPaths($zip);

        return $paths !== [] ? reset($paths) : 'xl/worksheets/sheet1.xml';
    }

    /**
     * @return array<string, string>
     */
    private static function resolveAllWorksheetPaths(ZipArchive $zip): array
    {
        $wbXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        $paths = [];
        if (is_string($wbXml) && is_string($relsXml)) {
            $wbDom = self::loadXml($wbXml);
            $relsDom = self::loadXml($relsXml);

            if ($wbDom !== null && $relsDom !== null) {
                $relMap = [];
                foreach ($relsDom->getElementsByTagName('Relationship') as $rel) {
                    $relMap[$rel->getAttribute('Id')] = ltrim($rel->getAttribute('Target'), '/');
                }

                foreach ($wbDom->getElementsByTagName('sheet') as $sheetEl) {
                    if (! $sheetEl instanceof DOMElement) {
                        continue;
                    }
                    $name = $sheetEl->getAttribute('name') ?: ('Sheet'.(count($paths) + 1));
                    $rId = $sheetEl->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                    if ($rId !== '' && isset($relMap[$rId])) {
                        $target = $relMap[$rId];
                        $paths[$name] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                    }
                }
            }
        }

        return $paths !== [] ? $paths : ['Sheet1' => 'xl/worksheets/sheet1.xml'];
    }

    /**
     * @return array<int, string>
     */
    private static function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if (! is_string($xml)) {
            return [];
        }

        $dom = self::loadXml($xml);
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

    private static function loadXml(string $xml): ?DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $ok = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $ok ? $dom : null;
    }

    private static function columnIndex(string $ref): int
    {
        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $ref));
        $index = 0;
        foreach (str_split($letters) as $char) {
            $index = $index * 26 + (ord($char) - 64);
        }

        return max(0, $index - 1);
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private static function cellValue(DOMElement $cell, array $sharedStrings): string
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
     * Deteksi baris header pada sheet berdasarkan peta alias label kolom yang dinormalisasi.
     *
     * @param  array<int, array<int, string>>  $rows
     * @param  array<string, string>  $aliases
     * @param  list<string>  $requiredKeys
     * @param  (callable(array<string, int>): bool)|null  $validator
     * @return array{headerRow: int, map: array<string, int>}|null
     */
    public static function detectHeaderRow(
        array $rows,
        array $aliases,
        array $requiredKeys,
        ?callable $validator = null,
        int $maxScanRow = 10
    ): ?array {
        foreach ($rows as $rowNum => $cells) {
            if ($rowNum > $maxScanRow) {
                break;
            }

            $map = [];
            foreach ($cells as $colIdx => $label) {
                $norm = strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $label)));
                if ($norm !== '' && isset($aliases[$norm]) && ! isset($map[$aliases[$norm]])) {
                    $map[$aliases[$norm]] = $colIdx;
                }
            }

            $hasAll = true;
            foreach ($requiredKeys as $req) {
                if (! isset($map[$req])) {
                    $hasAll = false;

                    break;
                }
            }

            if ($hasAll && ($validator === null || $validator($map))) {
                return ['headerRow' => $rowNum, 'map' => $map];
            }
        }

        return null;
    }
}
