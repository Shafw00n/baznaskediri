<?php

namespace App\Services;

use App\Support\SimpleXlsxWriter;
use ZipArchive;

class KasKeluarTemplateWriter
{
    public const FILE_NAME = 'Format_Migrasi_Kas_Keluar.xlsx';

    public const CONVERTED_FILE_NAME = 'Hasil_Konversi_SIMBA_Kas_Keluar.xlsx';

    /**
     * Header bersih 10 kolom (sudah membuang kolom export SIMBA yang tidak terpakai: Via, Penerima Manfaat, No Transaksi).
     */
    public const HEADERS = [
        'No',
        'Tanggal',
        'NRM',
        'Mustahik',
        'Program',
        'Kegiatan',
        'Asnaf',
        'Sumber Dana',
        'Jumlah',
        'Keterangan',
    ];

    private const WIDTHS = [
        7,  // No
        14, // Tanggal (Text)
        28, // NRM (Text, 24 digit)
        32, // Mustahik
        28, // Program
        44, // Kegiatan
        14, // Asnaf
        14, // Sumber Dana
        16, // Jumlah
        36, // Keterangan
    ];

    /**
     * Indeks kolom (0-based) bertipe Text (@ / numFmtId=49): Tanggal (1), NRM (2).
     * Mencegah NRM 24 digit berubah jadi notasi ilmiah dan menjaga tanggal tidak tertukar formatnya.
     */
    public const TEXT_COLUMN_INDEXES = [1, 2];

    /**
     * Bangun file template / hasil konversi Kas Keluar (.xlsx) dalam bentuk binary siap unduh.
     *
     * @param  iterable<int, array<string, mixed>>  $rows
     * @param  array<int, array<int, string>>  $auditSummaryRows
     * @param  array<int, array<int, string>>  $auditDetailRows
     */
    public function build(iterable $rows = [], array $auditSummaryRows = [], array $auditDetailRows = []): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kk_tmpl_');
        if ($path === false) {
            throw new \RuntimeException('Tidak bisa membuat file sementara untuk template Kas Keluar.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($path);

            throw new \RuntimeException('Tidak bisa membangun arsip Excel Kas Keluar.');
        }

        $hasAuditSheet = $auditSummaryRows !== [] || $auditDetailRows !== [];

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml($hasAuditSheet));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($hasAuditSheet));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml($hasAuditSheet));
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->dataSheetXml($rows));
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->petunjukSheetXml());

        if ($hasAuditSheet) {
            $zip->addFromString('xl/worksheets/sheet3.xml', $this->auditSheetXml($auditSummaryRows, $auditDetailRows));
        }

        $zip->close();

        $binary = file_get_contents($path);
        @unlink($path);

        if ($binary === false) {
            throw new \RuntimeException('Tidak bisa membaca hasil Excel Kas Keluar.');
        }

        return $binary;
    }

    private function contentTypesXml(bool $hasAuditSheet): string
    {
        $auditOverride = $hasAuditSheet
            ? '<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .$auditOverride
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(bool $hasAuditSheet): string
    {
        $auditSheet = $hasAuditSheet
            ? '<sheet name="Log Audit Data" sheetId="3" r:id="rId4"/>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="Kas Keluar" sheetId="1" r:id="rId1"/>'
            .'<sheet name="Petunjuk Pengisian" sheetId="2" r:id="rId3"/>'
            .$auditSheet
            .'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(bool $hasAuditSheet): string
    {
        $auditRel = $hasAuditSheet
            ? '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .$auditRel
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        // style 0 = default, 1 = bold, 2 = header hijau BAZNAS, 3 = Text (@), 4 = Integer Rupiah (#,##0)
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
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
            .'<cellXfs count="5">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $rows
     */
    private function dataSheetXml(iterable $rows): string
    {
        $columns = [];
        foreach (self::WIDTHS as $idx => $width) {
            $colNum = $idx + 1;
            $styleAttr = in_array($idx, self::TEXT_COLUMN_INDEXES, true)
                ? ' style="3"'
                : ($idx === 8 ? ' style="4"' : '');
            $columns[] = '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"'.$styleAttr.'/>';
        }

        $headerCells = [];
        foreach (self::HEADERS as $idx => $label) {
            $ref = $this->columnLetter($idx).'1';
            $headerCells[] = '<c r="'.$ref.'" s="2" t="inlineStr"><is><t>'
                .htmlspecialchars($label, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                .'</t></is></c>';
        }
        $xmlRows = ['<row r="1" ht="24" customHeight="1">'.implode('', $headerCells).'</row>'];

        $rowNumber = 1;
        $seq = 0;
        foreach ($rows as $row) {
            $rowNumber++;
            $seq++;

            $values = [
                $row['no'] ?? $seq,
                $row['tanggal'] ?? '',
                $row['nrm'] ?? '',
                $row['mustahik'] ?? '',
                $row['kategori_program'] ?? '',
                $row['jenis_bantuan'] ?? '',
                $row['asnaf'] ?? '',
                $row['sumber_dana'] ?? '',
                $row['jumlah'] ?? '',
                $row['keterangan'] ?? '',
            ];

            $cells = [];
            foreach ($values as $idx => $val) {
                $strVal = (string) $val;
                if ($strVal === '') {
                    continue;
                }

                $ref = $this->columnLetter($idx).$rowNumber;
                if ($idx === 0 || $idx === 8) {
                    $numStyle = $idx === 8 ? ' s="4"' : '';
                    $numVal = is_numeric($val) ? (0 + $val) : $strVal;
                    $cells[] = '<c r="'.$ref.'"'.$numStyle.'><v>'.SimpleXlsxWriter::escapeXml((string) $numVal).'</v></c>';
                } else {
                    $styleAttr = in_array($idx, self::TEXT_COLUMN_INDEXES, true) ? ' s="3"' : '';
                    $cells[] = '<c r="'.$ref.'"'.$styleAttr.' t="inlineStr"><is><t xml:space="preserve">'
                        .SimpleXlsxWriter::escapeXml($strVal)
                        .'</t></is></c>';
                }
            }

            $xmlRows[] = '<row r="'.$rowNumber.'">'.implode('', $cells).'</row>';
        }

        $lastColumn = $this->columnLetter(count(self::HEADERS) - 1);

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

    private function petunjukSheetXml(): string
    {
        $lines = [
            1 => [true, 'PETUNJUK PENGISIAN TEMPLATE MIGRASI KAS KELUAR (PENYALURAN) — BAZNAS KOTA KEDIRI'],
            3 => [false, '1. Satu baris pada sheet "Kas Keluar" mewakili 1 transaksi penyaluran dana ke seorang Mustahik atau Lembaga.'],
            4 => [false, '2. Kolom WAJIB: Tanggal (YYYY-MM-DD atau dd/mm/yyyy), NRM, Program / Kegiatan, Asnaf, Sumber Dana, dan Jumlah.'],
            5 => [false, '3. Format Text (@): kolom Tanggal dan NRM sudah dikunci sebagai Text agar NRM 24 digit tidak berubah menjadi notasi ilmiah (+23) dan format tanggal aman.'],
            6 => [false, '4. NRM wajib sudah terdaftar di menu Master Mustahik terlebih dahulu (impor data Mustahik 2024/2025/2026 & Kelompok sebelum migrasi Kas Keluar).'],
            7 => [false, '5. Pemilahan kolom dari export mentah SIMBA: kolom Via (COA kas bank), Penerima Manfaat (bernilai tetap 1), dan No Transaksi (dihasilkan otomatis oleh sistem SIMBAZNAS) tidak dipakai di tabel utama dan dapat langsung dihapus atau dibiarkan (sistem otomatis mengabaikannya saat konversi/impor).'],
            8 => [false, '6. Nilai Asnaf standar: fakir, miskin, riqab (Riqob SIMBA otomatis dinormalisasi ke riqab), muallaf, gharim, ibnu_sabil, fisabilillah, lainnya.'],
            9 => [false, '7. Nilai Sumber Dana standar: zakat, infaq (Infak/IST/ISTT dipetakan ke infaq), sedekah, lainnya.'],
            10 => [false, '8. Batas aman: maksimal 10.000 baris per file (.xlsx), ukuran file maksimal 5 MB.'],
            12 => [true, 'CONTOH ISIAN 1 BARIS:'],
            13 => [false, 'No: 1 | Tanggal: 2026-01-14 | NRM: 357130013506135803870007 | Mustahik: FARIDA YUANITA | Program: Bidang Kemanusiaan | Kegiatan: Bantuan Biaya Hidup | Asnaf: fakir | Sumber Dana: zakat | Jumlah: 200000 | Keterangan: FAKIR BULAN JANUARI'],
        ];

        $rows = [];
        foreach ($lines as $rowNumber => [$bold, $text]) {
            $style = $bold ? ' s="1"' : '';
            $rows[] = '<row r="'.$rowNumber.'"><c r="A'.$rowNumber.'"'.$style.' t="inlineStr"><is><t xml:space="preserve">'
                .htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                .'</t></is></c></row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:A13"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="16"/>'
            .'<cols><col min="1" max="1" width="135" customWidth="1"/></cols>'
            .'<sheetData>'.implode('', $rows).'</sheetData>'
            .'<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    /**
     * @param  array<int, array<int, string>>  $summaryRows
     * @param  array<int, array<int, string>>  $detailRows
     */
    private function auditSheetXml(array $summaryRows, array $detailRows): string
    {
        $allLines = [];
        foreach ($summaryRows as $r) {
            $allLines[] = ['type' => 'summary', 'cells' => $r];
        }
        if ($summaryRows !== [] && $detailRows !== []) {
            $allLines[] = ['type' => 'blank', 'cells' => []];
        }
        foreach ($detailRows as $idx => $r) {
            $allLines[] = ['type' => $idx === 0 ? 'detail_header' : 'detail', 'cells' => $r];
        }

        $xmlRows = [];
        $rNum = 0;
        foreach ($allLines as $idx => $entry) {
            $rNum++;
            if ($entry['type'] === 'blank') {
                continue;
            }
            $cells = [];
            foreach ($entry['cells'] as $cIdx => $val) {
                $ref = $this->columnLetter($cIdx).$rNum;
                $style = '';
                if ($idx === 0 && $entry['type'] === 'summary') {
                    $style = ' s="1"';
                } elseif ($entry['type'] === 'detail_header') {
                    $style = ' s="2"';
                } elseif ($cIdx === 3 && $entry['type'] === 'detail') {
                    $style = ' s="3"';
                }
                $cells[] = '<c r="'.$ref.'"'.$style.' t="inlineStr"><is><t xml:space="preserve">'
                    .SimpleXlsxWriter::escapeXml((string) $val)
                    .'</t></is></c>';
            }
            $ht = $entry['type'] === 'detail_header' ? ' ht="22" customHeight="1"' : '';
            $xmlRows[] = '<row r="'.$rNum.'"'.$ht.'>'.implode('', $cells).'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:F'.max(1, $rNum).'"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="16"/>'
            .'<cols>'
            .'<col min="1" max="1" width="38" customWidth="1"/>'
            .'<col min="2" max="2" width="26" customWidth="1"/>'
            .'<col min="3" max="3" width="34" customWidth="1"/>'
            .'<col min="4" max="4" width="28" customWidth="1" style="3"/>'
            .'<col min="5" max="5" width="34" customWidth="1"/>'
            .'<col min="6" max="6" width="68" customWidth="1"/>'
            .'</cols>'
            .'<sheetData>'.implode('', $xmlRows).'</sheetData>'
            .'<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    private function columnLetter(int $index): string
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
}
