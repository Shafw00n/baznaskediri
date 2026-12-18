<?php

namespace App\Services;

use ZipArchive;

class KasMasukTemplateWriter
{
    public const FILE_NAME = 'Template Migrasi Kas Masuk.xlsx';

    private const HEADERS = [
        'No',
        'tgl_transaksi',
        'NPWZ',
        'nama',
        'NIK',
        'No HP',
        'zakat',
        'zakat fitrah',
        'ist',
        'istt',
        'dskl',
        'fidyah',
        'Keterangan',
        'Periode',
    ];

    private const WIDTHS = [6, 14, 20, 28, 20, 16, 12, 12, 10, 10, 10, 10, 30, 16];

    /** Indeks kolom (0-based) yang diformat Text (@ / numFmtId=49) agar angka panjang & tanggal tidak berubah otomatis di Excel: tgl_transaksi, NPWZ, NIK, No HP, Periode. */
    private const TEXT_COLUMN_INDEXES = [1, 2, 4, 5, 13];

    /**
     * Bangun file template xlsx (kembalian berupa isi binary),
     * siap di-stream download tanpa menyimpan file di server.
     */
    public function build(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'tmpl_');
        if ($path === false) {
            throw new \RuntimeException('Tidak bisa membuat file sementara untuk template.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($path);

            throw new \RuntimeException('Tidak bisa membangun arsip template Excel.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml());
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->petunjukSheetXml());

        $zip->close();

        $binary = file_get_contents($path);
        @unlink($path);

        if ($binary === false) {
            throw new \RuntimeException('Tidak bisa membaca hasil template Excel.');
        }

        return $binary;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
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

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="Kas Masuk" sheetId="1" r:id="rId1"/>'
            .'<sheet name="Petunjuk Pengisian" sheetId="2" r:id="rId3"/>'
            .'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="3">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF047857"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FF065F46"/></left>'
            .'<right style="thin"><color rgb="FF065F46"/></right>'
            .'<top style="thin"><color rgb="FF065F46"/></top>'
            .'<bottom style="thin"><color rgb="FF065F46"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center" wrapText="1"/>'
            .'</xf>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function sheetXml(): string
    {
        $columns = [];
        foreach (self::WIDTHS as $index => $width) {
            $position = $index + 1;
            $styleAttr = in_array($index, self::TEXT_COLUMN_INDEXES, true) ? ' style="3"' : '';
            $columns[] = '<col min="'.$position.'" max="'.$position.'" width="'.$width.'" customWidth="1"'.$styleAttr.'/>';
        }

        $cells = [];
        foreach (self::HEADERS as $index => $label) {
            $ref = $this->columnLetter($index).'1';
            $cells[] = '<c r="'.$ref.'" s="2" t="inlineStr"><is><t>'
                .htmlspecialchars($label, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                .'</t></is></c>';
        }

        $lastColumn = $this->columnLetter(count(self::HEADERS) - 1);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:'.$lastColumn.'1"/>'
            .'<sheetViews><sheetView workbookViewId="0">'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            .'<selection pane="bottomLeft" activeCell="A2" sqref="A2"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols>'.implode('', $columns).'</cols>'
            .'<sheetData><row r="1" ht="22" customHeight="1">'.implode('', $cells).'</row></sheetData>'
            .'<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    private function petunjukSheetXml(): string
    {
        $lines = [
            1 => [true, 'PETUNJUK PENGISIAN TEMPLATE KAS MASUK — PORTAL MUZAKI UPZ BAZNAS KOTA KEDIRI'],
            3 => [false, '1. Isi data pada sheet Kas Masuk mulai baris ke-2. Satu baris = satu penyumbang.'],
            4 => [false, '2. tgl_transaksi: kolom sudah diformat Text — tulis hari/bulan/tahun contoh 01/10/2026 (aman saat import & migrasi ke SIMBA; tanggal Excel juga diterima).'],
            5 => [false, '3. NPWZ opsional (6-30 digit, kolom sudah diformat Text agar tidak berubah jadi +14). Kosongkan kolom NPWZ untuk anggota muslim baru — sistem otomatis mendaftarkan data muzaki & menerbitkan NPWZ baru.'],
            6 => [false, '4. NIK (16 digit) & No HP juga sudah diformat Text (opsional untuk kelengkapan data anggota baru yang didaftarkan lembaga).'],
            7 => [false, '5. Kolom zakat, zakat fitrah, ist, istt, dskl, fidyah diisi nominal angka — contoh 1500000 atau 1.500.000. Jangan tulis Rp.'],
            8 => [false, '6. Isi hanya kolom dana yang sesuai. Kolom kosong / 0 akan dilewati. Satu baris boleh berisi beberapa jenis dana sekaligus.'],
            9 => [false, '7. Keterangan dan Periode opsional — kolom Periode sudah diformat Text (contoh JANUARI 2026) agar tidak berubah menjadi format tanggal Excel.'],
            10 => [false, '8. Maksimal 5.000 baris per file, ukuran file maksimal 5 MB, format wajib .xlsx.'],
            11 => [false, '9. Contoh baris lengkap: 1/10/2026 | (kosong atau NPWZ) | Ahmad Fauzi | 3571... | 0812... | zakat 500.000 | Oktober 2026.'],
            13 => [false, 'Setelah file diisi: buka menu Input Massal di portal Lembaga, unggah file, periksa pratinjau, lalu kirim ke admin untuk diverifikasi.'],
        ];

        $rows = [];
        foreach ($lines as $rowNumber => [$bold, $text]) {
            $style = $bold ? ' s="1"' : '';
            $rows[] = '<row r="'.$rowNumber.'"><c r="A'.$rowNumber.'"'.$style.' t="inlineStr"><is><t>'
                .htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                .'</t></is></c></row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:A12"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols><col min="1" max="1" width="110" customWidth="1"/></cols>'
            .'<sheetData>'.implode('', $rows).'</sheetData>'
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
