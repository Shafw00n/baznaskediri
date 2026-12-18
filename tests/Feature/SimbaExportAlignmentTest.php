<?php

namespace Tests\Feature;

use App\Enums\AsnafEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\KategoriMustahikEnum;
use App\Enums\MetodePembayaranEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusMustahikEnum;
use App\Models\Donasi;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
use App\Models\User;
use App\Services\KasKeluarImportService;
use App\Services\KasKeluarTemplateWriter;
use App\Services\KasMasukImportService;
use App\Services\MustahikImportService;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class SimbaExportAlignmentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Admin SIMBA',
            'role' => RoleEnum::ADMIN,
            'is_active' => true,
        ]);
    }

    /**
     * @return array{sheets: array<int, string>, stylesXml: string, rows: array<int, array<string, string>>, sheet1Xml: string}
     */
    private function inspectXlsxBinary(string $binary): array
    {
        $this->assertTrue(str_starts_with($binary, "PK\x03\x04"), 'XLSX binary must start with PK zip header without leading whitespace or BOM.');

        $tmp = tempnam(sys_get_temp_dir(), 'chk_simba_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);

        $contentTypesXml = (string) $zip->getFromName('[Content_Types].xml');
        $this->assertStringContainsString('application/vnd.openxmlformats-package.relationships+xml', $contentTypesXml);
        $this->assertStringNotContainsString('spreadsheetml.relationships+xml', $contentTypesXml);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = (string) $zip->getNameIndex($i);
            if (str_ends_with($entryName, '.xml') || str_ends_with($entryName, '.rels')) {
                $partXml = (string) $zip->getFromIndex($i);
                $dom = new DOMDocument;
                $this->assertTrue(@$dom->loadXML($partXml), "Invalid XML inside ZIP entry: {$entryName}");
            }
        }

        $wbRelsDom = new DOMDocument;
        $this->assertTrue($wbRelsDom->loadXML((string) $zip->getFromName('xl/_rels/workbook.xml.rels')));
        $relIds = [];
        foreach ($wbRelsDom->getElementsByTagName('Relationship') as $rel) {
            $id = $rel->getAttribute('Id');
            $this->assertNotContains($id, $relIds, "Duplicate relationship Id: {$id}");
            $relIds[] = $id;
        }

        $workbookXml = (string) $zip->getFromName('xl/workbook.xml');
        $stylesXml = (string) $zip->getFromName('xl/styles.xml');
        $sheet1Xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $wbDom = new DOMDocument;
        $wbDom->loadXML($workbookXml);
        $sheets = [];
        foreach ($wbDom->getElementsByTagName('sheet') as $sh) {
            $sheets[] = $sh->getAttribute('name');
            $rId = $sh->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
            $this->assertContains($rId, $relIds, "Missing workbook relationship for sheet {$sh->getAttribute('name')}");
        }

        $sDom = new DOMDocument;
        $sDom->loadXML($sheet1Xml);
        $rows = [];
        foreach ($sDom->getElementsByTagName('row') as $rowEl) {
            $rNum = (int) $rowEl->getAttribute('r');
            $cells = [];
            foreach ($rowEl->getElementsByTagName('c') as $cEl) {
                $col = preg_replace('/\d+/', '', $cEl->getAttribute('r'));
                $type = $cEl->getAttribute('t');
                if ($type === 'inlineStr') {
                    $cells[$col] = $cEl->textContent;
                } else {
                    $cells[$col] = $cEl->textContent;
                }
            }
            $rows[$rNum] = $cells;
        }

        return compact('sheets', 'stylesXml', 'rows', 'sheet1Xml');
    }

    private function binaryToUploadedFile(string $binary, string $name): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'rt_simba_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $binary);

        return new UploadedFile(
            $tmp,
            $name,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_kas_masuk_export_simba_matches_official_template_and_round_trips(): void
    {
        $admin = $this->admin();
        $muzaki = Muzaki::create([
            'nama' => 'Bagian Adm. Pemerintahan',
            'npwz' => '357130010000012',
            'jenis' => JenisMuzakiEnum::LEMBAGA,
            'is_active' => true,
        ]);

        Donasi::create([
            'muzaki_id' => $muzaki->id,
            'jumlah' => 470000,
            'jenis_dana' => JenisDanaEnum::ISTT->value,
            'tanggal' => '2026-01-02',
            'periode' => 'JANUARI 2026',
            'metode' => MetodePembayaranEnum::TRANSFER->value,
            'status' => DonationStatusEnum::APPROVED->value,
        ]);

        Donasi::create([
            'muzaki_id' => $muzaki->id,
            'jumlah' => 150000,
            'jenis_dana' => JenisDanaEnum::ZAKAT_MAAL->value,
            'tanggal' => '2026-02-05',
            'metode' => MetodePembayaranEnum::TRANSFER->value,
            'status' => DonationStatusEnum::APPROVED->value,
            'catatan' => 'Zakat Penghasilan',
        ]);

        $res = $this->actingAs($admin)->get(route('donasis.export', ['format' => 'simba']));
        $res->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $res->headers->get('content-disposition'));

        $binary = $res->getContent();
        $parsedXlsx = $this->inspectXlsxBinary($binary);

        $this->assertSame(['Kas Masuk'], $parsedXlsx['sheets']);
        $this->assertSame([
            'A' => 'No', 'B' => 'tgl_transaksi', 'C' => 'NPWZ', 'D' => 'nama',
            'E' => 'zakat', 'F' => 'zakat fitrah', 'G' => 'ist', 'H' => 'istt',
            'I' => 'dskl', 'J' => 'fidyah', 'K' => 'Keterangan', 'L' => 'Periode',
        ], $parsedXlsx['rows'][1]);

        // Kolom B (tgl_transaksi), C (NPWZ), L (Periode) bertipe Text (style="3")
        $this->assertStringContainsString('<col min="2" max="2" width="14" customWidth="1" style="3"/>', $parsedXlsx['sheet1Xml']);
        $this->assertStringContainsString('<col min="3" max="3" width="22" customWidth="1" style="3"/>', $parsedXlsx['sheet1Xml']);
        $this->assertStringContainsString('<col min="12" max="12" width="16" customWidth="1" style="3"/>', $parsedXlsx['sheet1Xml']);

        // Pastikan baris tidak mengisi nilai 0 ke kolom kosong dan urutan terbaru dulu
        $rowFeb = $parsedXlsx['rows'][2];
        $this->assertSame('05/02/2026', $rowFeb['B']);
        $this->assertSame('357130010000012', $rowFeb['C']);
        $this->assertSame('150000', $rowFeb['E']);
        $this->assertArrayNotHasKey('H', $rowFeb);
        $this->assertSame('FEBRUARI 2026', $rowFeb['L']);

        // Round-trip langsung dengan KasMasukImportService
        $reimport = app(KasMasukImportService::class)->parse($this->binaryToUploadedFile($binary, 'kas-masuk-simba.xlsx'));
        $this->assertSame(0, $reimport['summary']['error_rows']);
        $this->assertSame(2, $reimport['summary']['total_transactions']);
        $this->assertSame(620000.0, (float) $reimport['summary']['total_amount']);
    }

    public function test_mustahik_export_simba_and_lengkap_work_cleanly(): void
    {
        $admin = $this->admin();
        Mustahik::create([
            'nrm' => '357130013571015207780005',
            'nik' => '3571015207780005',
            'nama' => 'TRIMAH',
            'jenis_kelamin' => 'PEREMPUAN',
            'tempat_lahir' => 'LAMPUNG',
            'tanggal_lahir' => '1973-07-12',
            'pekerjaan' => 'MENGURUS RUMAH TANGGA',
            'alamat' => 'JL. KH. AGUS SALIM GG. VII',
            'rt' => '02',
            'rw' => '06',
            'kelurahan' => 'KEL. BANDAR KIDUL',
            'kecamatan' => 'KEC. MOJOROTO',
            'kode_pos' => '64118',
            'no_hp' => '081234567890',
            'kategori' => KategoriMustahikEnum::MISKIN->value,
            'status' => StatusMustahikEnum::AKTIF->value,
        ]);

        // 1. Format SIMBA upload Perorangan (12 kolom Template Migrasi Mustahik Perorangan)
        $resSimba = $this->actingAs($admin)->get(route('mustahiks.export', ['format' => 'simba']));
        $resSimba->assertOk();
        $insp = $this->inspectXlsxBinary($resSimba->getContent());

        $this->assertSame([
            'A' => 'Tanggal registrasi', 'B' => 'Nama lengkap', 'C' => 'NIK',
            'D' => 'tempat lahir', 'E' => 'tanggal lahir', 'F' => 'jenis kelamin',
            'G' => 'pekerjaan', 'H' => 'alamat', 'I' => 'telepon',
            'J' => 'handphone', 'K' => 'email', 'L' => 'keterangan',
        ], $insp['rows'][1]);

        $r2 = $insp['rows'][2];
        $this->assertSame('TRIMAH', $r2['B']);
        $this->assertSame('3571015207780005', $r2['C']);
        $this->assertSame('12/07/1973', $r2['E']);
        $this->assertSame('Wanita', $r2['F']);
        $this->assertStringContainsString('RT. 02', $r2['H']);
        $this->assertStringContainsString('KEL. BANDAR KIDUL', $r2['H']);
        $this->assertStringContainsString('KEC. MOJOROTO', $r2['H']);
        $this->assertStringContainsString('KOTA KEDIRI', $r2['H']);

        // 2. Format Lengkap (22 kolom internal termasuk NRM) bisa dibaca balik oleh MustahikImportService
        $resLengkap = $this->actingAs($admin)->get(route('mustahiks.export', ['format' => 'xlsx_lengkap']));
        $resLengkap->assertOk();
        $recheck = app(MustahikImportService::class)->parse($this->binaryToUploadedFile($resLengkap->getContent(), 'mustahik-lengkap.xlsx'));
        $this->assertSame(1, $recheck['summary']['total_rows']);
    }

    public function test_kas_keluar_export_simba_matches_2017_template_and_round_trips(): void
    {
        $admin = $this->admin();
        $mustahik = Mustahik::create([
            'nrm' => '357130020000000000000090',
            'nama' => 'PEMERINTAH KOTA KEDIRI',
            'kategori' => KategoriMustahikEnum::LAINNYA->value,
            'status' => StatusMustahikEnum::AKTIF->value,
        ]);

        Penyaluran::create([
            'mustahik_id' => $mustahik->id,
            'kategori_program' => 'Bidang Kemanusiaan',
            'jenis_bantuan' => 'Santunan Anak Yatim',
            'sumber_dana' => 'zakat',
            'asnaf' => AsnafEnum::RIQAB->value,
            'jumlah' => 350000,
            'tanggal' => '2026-03-13',
            'keterangan' => 'Zakat Riqab',
            'status' => DonationStatusEnum::APPROVED->value,
        ]);

        Penyaluran::create([
            'mustahik_id' => $mustahik->id,
            'kategori_program' => 'Bidang Kemanusiaan',
            'jenis_bantuan' => 'Respon Darurat Bencana',
            'sumber_dana' => 'ist',
            'asnaf' => AsnafEnum::LAINNYA->value,
            'jumlah' => 7000000,
            'tanggal' => '2026-01-19',
            'keterangan' => 'Dana Terikat',
            'status' => DonationStatusEnum::APPROVED->value,
        ]);

        $res = $this->actingAs($admin)->get(route('penyalurans.export', ['format' => 'simba']));
        $res->assertOk();
        $binary = $res->getContent();
        $insp = $this->inspectXlsxBinary($binary);

        $this->assertSame([
            'A' => 'No', 'B' => 'Tanggal', 'C' => 'NRM', 'D' => 'Nama',
            'E' => 'Penerima Manfaat', 'F' => 'Fakir Miskin', 'G' => 'Riqab',
            'H' => 'Gharimin', 'I' => 'Muallaf', 'J' => 'Fisabilillah',
            'K' => 'Ibnu Sabil', 'L' => 'IST', 'M' => 'ISTT', 'N' => 'Keterangan',
        ], $insp['rows'][1]);

        $this->assertStringContainsString('<col min="2" max="2" width="14" customWidth="1" style="3"/>', $insp['sheet1Xml']);
        $this->assertStringContainsString('<col min="3" max="3" width="28" customWidth="1" style="3"/>', $insp['sheet1Xml']);

        // Ordered by tanggal asc -> Row 2 is 19/01/2026 (IST = 7000000), Row 3 is 13/03/2026 (Riqab = 350000)
        $this->assertSame('19/01/2026', $insp['rows'][2]['B']);
        $this->assertSame('357130020000000000000090', $insp['rows'][2]['C']);
        $this->assertSame('7000000', $insp['rows'][2]['L']);
        $this->assertArrayNotHasKey('F', $insp['rows'][2]);

        $this->assertSame('13/03/2026', $insp['rows'][3]['B']);
        $this->assertSame('350000', $insp['rows'][3]['G']);

        // Round-trip balik ke KasKeluarImportService (termasuk format wide 2017)
        $reimport = app(KasKeluarImportService::class)->parse($this->binaryToUploadedFile($binary, 'kas-keluar-simba.xlsx'));
        $this->assertSame(2, $reimport['summary']['total_rows']);
        $this->assertSame(0, $reimport['summary']['error_rows']);
        $this->assertSame(7350000.0, (float) $reimport['summary']['total_amount']);

        // Pastikan export CSV juga tidak error dengan enum AsnafEnum
        $csvRes = $this->actingAs($admin)->get(route('penyalurans.export', ['format' => 'csv']));
        $csvRes->assertOk();
        $this->assertStringContainsString('357130020000000000000090', $csvRes->streamedContent());

        // Laporan juga bisa ekspor SIMBA Kas Masuk & Kas Keluar Excel
        $this->actingAs($admin)->get(route('laporan.export', [
            'dari' => '2026-01-01',
            'sampai' => '2026-12-31',
            'format' => 'simba_kas_keluar',
        ]))->assertOk();
    }

    public function test_muzaki_export_honors_tab_filter_and_marks_id_columns_as_text(): void
    {
        $admin = $this->admin();
        Muzaki::create([
            'nama' => 'Budi Individu',
            'npwz' => '357130010000111',
            'jenis' => JenisMuzakiEnum::INDIVIDU,
            'is_active' => true,
        ]);
        Muzaki::create([
            'nama' => 'Dinas Pendidikan Lembaga',
            'npwz' => '357130020000022',
            'jenis' => JenisMuzakiEnum::LEMBAGA,
            'is_active' => true,
        ]);

        $res = $this->actingAs($admin)->get(route('muzakis.export', ['tab' => 'lembaga']));
        $res->assertOk();
        $insp = $this->inspectXlsxBinary($res->getContent());

        $this->assertCount(2, $insp['rows']); // header + 1 lembaga
        $this->assertSame('Dinas Pendidikan Lembaga', $insp['rows'][2]['D']);
        $this->assertSame('357130020000022', $insp['rows'][2]['F']);
        $this->assertStringContainsString('<col min="6" max="6" width="20" customWidth="1" style="3"/>', $insp['sheet1Xml']);
    }

    public function test_ooxml_package_sanitizes_control_chars_and_validates_kas_keluar_template(): void
    {
        $admin = $this->admin();
        $muzaki = Muzaki::create([
            'nama' => "CV Maju & Lancar\x0B <Cabang>",
            'npwz' => '357130020000099',
            'jenis' => JenisMuzakiEnum::LEMBAGA,
            'is_active' => true,
        ]);

        Donasi::create([
            'muzaki_id' => $muzaki->id,
            'jumlah' => 250000,
            'jenis_dana' => JenisDanaEnum::ZAKAT_MAAL->value,
            'tanggal' => '2026-04-10',
            'metode' => MetodePembayaranEnum::TRANSFER->value,
            'status' => DonationStatusEnum::APPROVED->value,
            'catatan' => "Baris 1\nBaris 2\x00\x0B Legal & Aman",
        ]);

        $res = $this->actingAs($admin)->get(route('donasis.export', ['format' => 'simba']));
        $res->assertOk();
        $insp = $this->inspectXlsxBinary($res->getContent());
        $this->assertSame('CV Maju & Lancar <Cabang>', $insp['rows'][2]['D']);
        $this->assertSame("Baris 1\nBaris 2 Legal & Aman", $insp['rows'][2]['K']);

        $tplBinary = app(KasKeluarTemplateWriter::class)->build([
            [
                'no' => 1,
                'tanggal' => '2026-04-10',
                'nrm' => '357130020000000000000090',
                'mustahik' => "Lembaga A & B\x0B",
                'kategori_program' => 'Kemanusiaan',
                'jenis_bantuan' => 'Bantuan <Darurat>',
                'asnaf' => 'lainnya',
                'sumber_dana' => 'zakat',
                'jumlah' => 100000,
                'keterangan' => "Catatan\x00 bersih",
            ],
        ]);
        $tplInsp = $this->inspectXlsxBinary($tplBinary);
        $this->assertSame('Lembaga A & B', $tplInsp['rows'][2]['D']);
        $this->assertSame('Bantuan <Darurat>', $tplInsp['rows'][2]['F']);
    }
}
