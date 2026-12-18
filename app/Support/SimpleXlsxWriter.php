<?php

namespace App\Support;

use ZipArchive;

class SimpleXlsxWriter
{
    /**
     * Bangun file Excel (.xlsx) dalam bentuk binary dengan header hijau BAZNAS,
     * freeze row 1, autoFilter, kolom Text (@ / numFmtId=49), dan kolom Numerik (#,##0).
     *
     * @param  array<int, array{
     *     name: string,
     *     headers: array<int, string>,
     *     widths: array<int, int|float>,
     *     textColumns?: array<int, int>,
     *     numericColumns?: array<int, int>,
     *     rows: iterable<int, array<int, mixed>>
     * }>  $sheets
     */
    public static function buildWorkbook(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($path === false) {
            throw new \RuntimeException('Tidak bisa membuat file sementara Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($path);

            throw new \RuntimeException('Tidak bisa membangun arsip Excel.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml($sheets));
        $zip->addFromString('_rels/.rels', self::rootRelsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml($sheets));
        $zip->addFromString('xl/styles.xml', self::stylesXml());

        foreach (array_values($sheets) as $idx => $sheet) {
            $zip->addFromString(
                'xl/worksheets/sheet'.($idx + 1).'.xml',
                self::sheetXml($sheet)
            );
        }

        $zip->close();

        $binary = file_get_contents($path);
        @unlink($path);

        if ($binary === false) {
            throw new \RuntimeException('Tidak bisa membaca hasil file Excel.');
        }

        return $binary;
    }

    /**
     * Format tanggal ke dd/mm/yyyy atau null.
     */
    public static function formatDateId(mixed $date): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        if ($date instanceof \DateTimeInterface) {
            return $date->format('d/m/Y');
        }

        try {
            return \Carbon\Carbon::parse((string) $date)->format('d/m/Y');
        } catch (\Throwable) {
            return (string) $date;
        }
    }

    /**
     * Nama bulan Indonesia uppercase + tahun, mis. "JANUARI 2026".
     */
    public static function formatPeriodeId(mixed $date): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $months = [
            1 => 'JANUARI',
            2 => 'FEBRUARI',
            3 => 'MARET',
            4 => 'APRIL',
            5 => 'MEI',
            6 => 'JUNI',
            7 => 'JULI',
            8 => 'AGUSTUS',
            9 => 'SEPTEMBER',
            10 => 'OKTOBER',
            11 => 'NOVEMBER',
            12 => 'DESEMBER',
        ];

        try {
            $dt = $date instanceof \DateTimeInterface
                ? $date
                : \Carbon\Carbon::parse((string) $date);

            return ($months[(int) $dt->format('n')] ?? '').' '.$dt->format('Y');
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $sheets
     */
    private static function contentTypesXml(array $sheets): string
    {
        $overrides = '';
        foreach (array_values($sheets) as $idx => $unused) {
            $num = $idx + 1;
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$num.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$overrides
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<int, array<string, mixed>>  $sheets
     */
    private static function workbookXml(array $sheets): string
    {
        $sheetTags = '';
        foreach (array_values($sheets) as $idx => $sheet) {
            $id = $idx + 1;
            $rId = 'rId'.($idx + 2);
            $name = htmlspecialchars((string) $sheet['name'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $sheetTags .= '<sheet name="'.$name.'" sheetId="'.$id.'" r:id="'.$rId.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetTags.'</sheets>'
            .'</workbook>';
    }

    /**
     * @param  array<int, array<string, mixed>>  $sheets
     */
    private static function workbookRelsXml(array $sheets): string
    {
        $rels = '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        foreach (array_values($sheets) as $idx => $unused) {
            $num = $idx + 1;
            $rId = 'rId'.($idx + 2);
            $rels .= '<Relationship Id="'.$rId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$num.'.xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    private static function stylesXml(): string
    {
        // style 0 = default, 1 = bold, 2 = header hijau BAZNAS, 3 = Text (@ / numFmtId 49), 4 = Integer, 5 = Decimal
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0"/><numFmt numFmtId="165" formatCode="#,##0.00"/></numFmts>'
            .'<fonts count="3">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF065F46"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFD1D5DB"/></left>'
            .'<right style="thin"><color rgb="FFD1D5DB"/></right>'
            .'<top style="thin"><color rgb="FFD1D5DB"/></top>'
            .'<bottom style="thin"><color rgb="FFD1D5DB"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="6">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /**
     * @param  array{
     *     name: string,
     *     headers: array<int, string>,
     *     widths: array<int, int|float>,
     *     textColumns?: array<int, int>,
     *     numericColumns?: array<int, int>,
     *     rows: iterable<int, array<int, mixed>>
     * }  $sheet
     */
    private static function sheetXml(array $sheet): string
    {
        $headers = $sheet['headers'];
        $widths = $sheet['widths'];
        $textCols = $sheet['textColumns'] ?? [];
        $numericCols = $sheet['numericColumns'] ?? [];

        $columns = [];
        foreach ($widths as $idx => $width) {
            $colNum = $idx + 1;
            $styleAttr = in_array($idx, $textCols, true)
                ? ' style="3"'
                : (in_array($idx, $numericCols, true) && $idx > 0 ? ' style="4"' : '');
            $columns[] = '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"'.$styleAttr.'/>';
        }

        $headerCells = [];
        foreach ($headers as $idx => $label) {
            $ref = self::columnLetter($idx).'1';
            $headerCells[] = '<c r="'.$ref.'" s="2" t="inlineStr"><is><t>'
                .self::escapeXml((string) $label)
                .'</t></is></c>';
        }

        $xmlRows = ['<row r="1" ht="24" customHeight="1">'.implode('', $headerCells).'</row>'];

        $rowNumber = 1;
        foreach ($sheet['rows'] as $row) {
            $rowNumber++;
            $cells = [];
            foreach ($headers as $idx => $unused) {
                $val = $row[$idx] ?? '';
                if ($val === null || $val === '') {
                    continue;
                }

                $ref = self::columnLetter($idx).$rowNumber;
                if (in_array($idx, $numericCols, true) && is_numeric($val)) {
                    $numVal = 0 + $val;
                    $isDecimal = fmod((float) $numVal, 1.0) !== 0.0;
                    $styleAttr = $idx > 0 ? ($isDecimal ? ' s="5"' : ' s="4"') : '';
                    $cells[] = '<c r="'.$ref.'"'.$styleAttr.'><v>'.self::escapeXml((string) $numVal).'</v></c>';
                } else {
                    $styleAttr = in_array($idx, $textCols, true) ? ' s="3"' : '';
                    $cells[] = '<c r="'.$ref.'"'.$styleAttr.' t="inlineStr"><is><t xml:space="preserve">'
                        .self::escapeXml((string) $val)
                        .'</t></is></c>';
                }
            }

            $xmlRows[] = '<row r="'.$rowNumber.'">'.implode('', $cells).'</row>';
        }

        $lastColumn = self::columnLetter(max(0, count($headers) - 1));

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:'.$lastColumn.$rowNumber.'"/>'
            .'<sheetViews><sheetView workbookViewId="0">'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            .'<selection pane="bottomLeft" activeCell="A2" sqref="A2"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols>'.implode('', $columns).'</cols>'
            .'<sheetData>'.implode('', $xmlRows).'</sheetData>'
            .'<autoFilter ref="A1:'.$lastColumn.'1"/>'
            .'<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    public static function columnLetter(int $index): string
    {
        $letters = '';
        $index++;
        while ($index > 0) {
            $index--;
            $letters = chr(65 + $index % 26).$letters;
            $index = intdiv($index, 26);
        }

        return $letters;
    }

    /**
     * Escape text untuk OOXML dan buang karakter kontrol ASCII ilegal agar Excel tidak menolak XML.
     */
    public static function escapeXml(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? $value;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
