<?php

namespace App\Services;

use App\Support\WilayahKediri;
use Carbon\Carbon;
use ZipArchive;

class MustahikTemplateWriter
{
    public const FILE_NAME = 'Format_Migrasi_Mustahik.xlsx';

    public const CONVERTED_FILE_NAME = 'Hasil_Konversi_SIMBA_Mustahik.xlsx';

    public const HEADERS = [
        'No',
        'NRM',
        'Nama',
        'NIK',
        'Jenis Kelamin',
        'Tempat Lahir',
        'Tgl Lahir',
        'Alamat',
        'RT',
        'RW',
        'Kelurahan',
        'Kecamatan',
        'Kode Pos',
        'No HP',
        'Email',
        'Kategori',
        'Desil',
        'Status',
        'Pekerjaan',
        'Penanggung Jawab',
        'Keterangan',
        'Tgl Registrasi',
    ];

    private const WIDTHS = [
        6,  // No
        28, // NRM (Text, 24 digit: 35713001 + NIK)
        30, // Nama
        20, // NIK (Text)
        15, // Jenis Kelamin
        18, // Tempat Lahir
        14, // Tgl Lahir (Text)
        34, // Alamat
        8,  // RT (Text)
        8,  // RW (Text)
        22, // Kelurahan
        18, // Kecamatan
        12, // Kode Pos (Text)
        16, // No HP (Text)
        26, // Email
        14, // Kategori
        8,  // Desil
        12, // Status
        22, // Pekerjaan
        26, // Penanggung Jawab
        32, // Keterangan
        14, // Tgl Registrasi (Text)
    ];

    /**
     * Indeks kolom (0-based) yang diformat Text (@ / numFmtId=49):
     * NRM (1), NIK (3), Tgl Lahir (6), RT (8), RW (9), Kode Pos (12), No HP (13), Tgl Registrasi (21).
     * Mencegah NIK/NRM berubah jadi +15, angka 0 depan hilang, atau tanggal tertukar di Excel.
     */
    public const TEXT_COLUMN_INDEXES = [1, 3, 6, 8, 9, 12, 13, 21];

    /**
     * Bangun file template migrasi mustahik (.xlsx) dalam bentuk binary siap unduh.
     *
     * @param  iterable<int, array<string, mixed>>  $rows
     */
    public function build(iterable $rows = []): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mst_tmpl_');
        if ($path === false) {
            throw new \RuntimeException('Tidak bisa membuat file sementara untuk template mustahik.');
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
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->dataSheetXml($rows));
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->petunjukSheetXml());
        $zip->addFromString('xl/worksheets/sheet3.xml', $this->wilayahSheetXml());

        $zip->close();

        $binary = file_get_contents($path);
        @unlink($path);

        if ($binary === false) {
            throw new \RuntimeException('Tidak bisa membaca hasil template Excel mustahik.');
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
            .'<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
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
            .'<sheet name="Data Mustahik" sheetId="1" r:id="rId1"/>'
            .'<sheet name="Petunjuk Pengisian" sheetId="2" r:id="rId3"/>'
            .'<sheet name="Referensi Wilayah" sheetId="3" r:id="rId4"/>'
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
            .'<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/>'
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

    /**
     * @param  iterable<int, array<string, mixed>>  $rows
     */
    private function dataSheetXml(iterable $rows = []): string
    {
        $columns = [];
        foreach (self::WIDTHS as $index => $width) {
            $position = $index + 1;
            $styleAttr = in_array($index, self::TEXT_COLUMN_INDEXES, true) ? ' style="3"' : '';
            $columns[] = '<col min="'.$position.'" max="'.$position.'" width="'.$width.'" customWidth="1"'.$styleAttr.'/>';
        }

        $headerCells = [];
        foreach (self::HEADERS as $index => $label) {
            $ref = $this->columnLetter($index).'1';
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

            $tglLahirFormatted = '';
            if (! empty($row['tanggal_lahir'])) {
                try {
                    $tglLahirFormatted = Carbon::parse((string) $row['tanggal_lahir'])->format('d/m/Y');
                } catch (\Throwable) {
                    $tglLahirFormatted = (string) $row['tanggal_lahir'];
                }
            }

            $tglRegFormatted = '';
            if (! empty($row['tgl_registrasi'])) {
                try {
                    $tglRegFormatted = Carbon::parse((string) $row['tgl_registrasi'])->format('d/m/Y');
                } catch (\Throwable) {
                    $tglRegFormatted = (string) $row['tgl_registrasi'];
                }
            }

            $nrmValue = (string) ($row['nrm'] ?: ($row['predicted_nrm'] ?? ''));

            $values = [
                (string) $seq,
                $nrmValue,
                (string) ($row['nama'] ?? ''),
                (string) ($row['nik'] ?? ''),
                (string) ($row['jenis_kelamin'] ?? ''),
                (string) ($row['tempat_lahir'] ?? ''),
                $tglLahirFormatted,
                (string) ($row['alamat'] ?? ''),
                (string) ($row['rt'] ?? ''),
                (string) ($row['rw'] ?? ''),
                (string) ($row['kelurahan'] ?? ''),
                (string) ($row['kecamatan'] ?? ''),
                (string) ($row['kode_pos'] ?? ''),
                (string) ($row['no_hp'] ?? ''),
                (string) ($row['email'] ?? ''),
                (string) ($row['kategori'] ?? ''),
                $row['desil'] !== null && $row['desil'] !== '' ? (string) $row['desil'] : '',
                (string) ($row['status'] ?? ''),
                (string) ($row['pekerjaan'] ?? ''),
                (string) ($row['penanggung_jawab'] ?? ''),
                (string) ($row['keterangan'] ?? ''),
                $tglRegFormatted,
            ];

            $cells = [];
            foreach ($values as $index => $value) {
                if ($value === '') {
                    continue;
                }
                $ref = $this->columnLetter($index).$rowNumber;
                if (($index === 0 || $index === 16) && ctype_digit($value)) {
                    $cells[] = '<c r="'.$ref.'"><v>'.$value.'</v></c>';
                } else {
                    $styleAttr = in_array($index, self::TEXT_COLUMN_INDEXES, true) ? ' s="3"' : '';
                    $cells[] = '<c r="'.$ref.'"'.$styleAttr.' t="inlineStr"><is><t xml:space="preserve">'
                        .htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8')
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
            1 => [true, 'PETUNJUK PENGISIAN TEMPLATE MIGRASI MUSTAHIK — BAZNAS KOTA KEDIRI'],
            3 => [false, '1. Isi data mustahik pada sheet "Data Mustahik" mulai baris ke-2 (1 baris = 1 orang mustahik).'],
            4 => [false, '2. Kolom WAJIB diisi: Nama dan Kategori (pilih: fakir, miskin, atau lainnya).'],
            5 => [false, '   Catatan Asnaf: jika data SIMBA bertuliskan amil / muallaf / gharim / fisabilillah / riqab / ibnu sabil, sistem otomatis memetakannya ke kategori "lainnya" (nama asnaf asli boleh ditulis di kolom Keterangan).'],
            6 => [false, '3. Format Text (@): kolom NRM, NIK, Tgl Lahir, RT, RW, Kode Pos, No HP, dan Tgl Registrasi sudah diformat Text agar NIK/NRM tidak berubah menjadi +15, angka 0 di depan tidak hilang, dan tanggal tetap aman.'],
            7 => [false, '4. NRM (opsional): format resmi SIMBA = kode BAZNAS Kota Kediri (35713001) + NIK 16 digit, contoh 357130013573030308880004 (24 digit). Jika NRM dikosongkan dan NIK terisi 16 digit, sistem otomatis membentuk NRM = 35713001 + NIK.'],
            8 => [false, '5. NIK: disarankan diisi tepat 16 digit angka sesuai KTP. Boleh dikosongkan hanya jika data lama belum memiliki NIK. NIK/NRM yang sudah terdaftar di sistem tidak akan diimpor ulang (anti-duplikat).'],
            9 => [false, '6. Jenis Kelamin (opsional): isi LAKI-LAKI atau PEREMPUAN (huruf L / P juga diterima).'],
            10 => [false, '7. Tgl Lahir (opsional): format dd/mm/yyyy contoh 17/06/1984 (format tanggal Excel / yyyy-mm-dd juga diterima).'],
            11 => [false, '8. Kelurahan, Kecamatan, Kode Pos (opsional): cukup isi Kelurahan Kota Kediri (daftar 46 kelurahan ada di sheet "Referensi Wilayah"), maka Kecamatan & Kode Pos akan dilengkapi otomatis bila dikosongkan.'],
            12 => [false, '9. Desil (opsional): isi angka 1 s.d. 10 sesuai tingkat kesejahteraan / DTKS.'],
            13 => [false, '10. Status (opsional): isi aktif atau nonaktif (jika dikosongkan otomatis menjadi aktif).'],
            14 => [false, '11. Penanggung Jawab (opsional): nama kepala keluarga, wali, atau pendamping mustahik.'],
            15 => [false, '12. Tgl Registrasi (opsional): tanggal pendaftaran dari SIMBA (dd/mm/yyyy atau yyyy-mm-dd), bila diisi akan tersimpan sebagai Tgl Registrasi mustahik di sistem.'],
            16 => [false, '13. Batas aman: maksimal 5.000 baris per file, ukuran file maksimal 5 MB, format wajib .xlsx (CSV juga tetap didukung).'],
            18 => [true, 'CONTOH ISIAN 1 BARIS:'],
            19 => [false, 'No: 1 | NRM: 357130013573030308880004 (atau kosongkan agar otomatis 35713001+NIK) | Nama: SRI WAHYUNI | NIK: 3573030308880004 | JK: PEREMPUAN | Tempat Lahir: KEDIRI | Tgl Lahir: 03/08/1988 | Alamat: JL. DANDANGAN GG. MANDIRI | RT: 04 | RW: 09 | Kelurahan: KEL. DANDANGAN | Kecamatan: KEC. KOTA | Kode Pos: 64122 | No HP: 081358428899 | Email: (kosong) | Kategori: miskin | Desil: 2 | Status: aktif | Pekerjaan: MENGURUS RUMAH TANGGA | Penanggung Jawab: HAMDAN KHAIRO | Keterangan: Program RUTILAHU | Tgl Registrasi: 21/01/2025'],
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
            .'<dimension ref="A1:A19"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="16"/>'
            .'<cols><col min="1" max="1" width="130" customWidth="1"/></cols>'
            .'<sheetData>'.implode('', $rows).'</sheetData>'
            .'<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    private function wilayahSheetXml(): string
    {
        $headers = ['Kecamatan', 'Kelurahan', 'Kode Pos'];
        $headerCells = [];
        foreach ($headers as $idx => $label) {
            $ref = $this->columnLetter($idx).'1';
            $headerCells[] = '<c r="'.$ref.'" s="2" t="inlineStr"><is><t>'
                .htmlspecialchars($label, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                .'</t></is></c>';
        }

        $rows = ['<row r="1" ht="22" customHeight="1">'.implode('', $headerCells).'</row>'];
        $rowNumber = 1;

        foreach (WilayahKediri::DATA as $kecamatan => $kelurahans) {
            foreach ($kelurahans as $kelurahan => $kodePos) {
                $rowNumber++;
                $values = [$kecamatan, $kelurahan, $kodePos];
                $cells = [];
                foreach ($values as $idx => $val) {
                    $ref = $this->columnLetter($idx).$rowNumber;
                    $styleAttr = $idx === 2 ? ' s="3"' : '';
                    $cells[] = '<c r="'.$ref.'"'.$styleAttr.' t="inlineStr"><is><t>'
                        .htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                        .'</t></is></c>';
                }
                $rows[] = '<row r="'.$rowNumber.'">'.implode('', $cells).'</row>';
            }
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:C'.$rowNumber.'"/>'
            .'<sheetViews><sheetView workbookViewId="0">'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            .'<selection pane="bottomLeft" activeCell="A2" sqref="A2"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols>'
            .'<col min="1" max="1" width="20" customWidth="1"/>'
            .'<col min="2" max="2" width="24" customWidth="1"/>'
            .'<col min="3" max="3" width="12" customWidth="1" style="3"/>'
            .'</cols>'
            .'<sheetData>'.implode('', $rows).'</sheetData>'
            .'<autoFilter ref="A1:C1"/>'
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
