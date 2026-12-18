<?php

namespace Tests\Feature;

use App\Enums\KategoriMustahikEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusMustahikEnum;
use App\Models\Mustahik;
use App\Models\User;
use App\Services\MustahikImportService;
use App\Services\MustahikTemplateWriter;
use App\Support\WilayahKediri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class MustahikExcelMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Admin BAZNAS',
            'role' => RoleEnum::ADMIN,
            'is_active' => true,
        ]);
    }

    private function buildXlsx(array $rows): UploadedFile
    {
        $binary = app(MustahikTemplateWriter::class)->build();
        $path = tempnam(sys_get_temp_dir(), 'mst_imp_');
        $this->assertNotFalse($path);
        file_put_contents($path, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');

        $rowXml = '';
        foreach ($rows as $idx => $cells) {
            $rNum = $idx + 2;
            $cellXml = '';
            foreach ($cells as $colIndex => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $colLetter = $this->colLetter((int) $colIndex);
                $cellXml .= '<c r="'.$colLetter.$rNum.'" t="inlineStr"><is><t>'
                    .htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                    .'</t></is></c>';
            }
            $rowXml .= '<row r="'.$rNum.'">'.$cellXml.'</row>';
        }

        $zip->addFromString('xl/worksheets/sheet1.xml', str_replace('</sheetData>', $rowXml.'</sheetData>', $sheetXml));
        $zip->close();

        return new UploadedFile(
            $path,
            'migrasi-mustahik.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    private function colLetter(int $index): string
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

    public function test_admin_can_open_migrate_page_and_download_excel_template_with_text_columns(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('mustahiks.index'))
            ->assertOk()
            ->assertSee('Import Excel')
            ->assertSee(route('mustahiks.migrate'));

        $this->actingAs($admin)->get(route('mustahiks.migrate'))
            ->assertOk()
            ->assertSee('Migrasi / Import Excel Data Mustahik')
            ->assertSee(route('mustahiks.migrate.template'));

        $res = $this->actingAs($admin)->get(route('mustahiks.migrate.template'));
        $res->assertOk();
        $this->assertStringContainsString(
            MustahikTemplateWriter::FILE_NAME,
            (string) $res->headers->get('content-disposition')
        );

        $binary = app(MustahikTemplateWriter::class)->build();
        $tmpPath = tempnam(sys_get_temp_dir(), 'mst_chk_');
        $this->assertNotFalse($tmpPath);
        file_put_contents($tmpPath, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmpPath) === true);
        $stylesXml = (string) $zip->getFromName('xl/styles.xml');
        $workbookXml = (string) $zip->getFromName('xl/workbook.xml');
        $sheet1Xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet2Xml = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
        $sheet3Xml = (string) $zip->getFromName('xl/worksheets/sheet3.xml');
        $zip->close();
        @unlink($tmpPath);

        $this->assertStringContainsString('<xf numFmtId="49"', $stylesXml);
        $this->assertStringContainsString('Data Mustahik', $workbookXml);
        $this->assertStringContainsString('Petunjuk Pengisian', $workbookXml);
        $this->assertStringContainsString('Referensi Wilayah', $workbookXml);
        $this->assertStringContainsString('KEL. DANDANGAN', $sheet3Xml);
        $this->assertStringContainsString('PETUNJUK PENGISIAN TEMPLATE MIGRASI MUSTAHIK', $sheet2Xml);

        // Kolom NRM (2), NIK (4), Tgl Lahir (7), RT (9), RW (10), Kode Pos (13), No HP (14) bertipe Text (style="3")
        $this->assertStringContainsString('<col min="2" max="2" width="28" customWidth="1" style="3"/>', $sheet1Xml);
        $this->assertStringContainsString('<col min="4" max="4" width="20" customWidth="1" style="3"/>', $sheet1Xml);
        $this->assertStringContainsString('<col min="7" max="7" width="14" customWidth="1" style="3"/>', $sheet1Xml);
        $this->assertStringContainsString('<col min="9" max="9" width="8" customWidth="1" style="3"/>', $sheet1Xml);
        $this->assertStringContainsString('<col min="10" max="10" width="8" customWidth="1" style="3"/>', $sheet1Xml);
        $this->assertStringContainsString('<col min="13" max="13" width="12" customWidth="1" style="3"/>', $sheet1Xml);
        $this->assertStringContainsString('<col min="14" max="14" width="16" customWidth="1" style="3"/>', $sheet1Xml);
    }

    public function test_unauthorized_users_cannot_access_mustahik_migration_endpoints(): void
    {
        foreach ([RoleEnum::MUZAKI_UPZ, RoleEnum::MUSTAHIK] as $role) {
            $nonAmil = User::factory()->create([
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($nonAmil)->get(route('mustahiks.migrate'))->assertForbidden();
            $this->actingAs($nonAmil)->get(route('mustahiks.migrate.template'))->assertForbidden();
            $this->actingAs($nonAmil)->post(route('mustahiks.migrate.preview'))->assertForbidden();
            $this->actingAs($nonAmil)->post(route('mustahiks.migrate.import'))->assertForbidden();
        }
    }

    public function test_admin_can_preview_and_commit_excel_mustahik_with_wilayah_autofill_and_duplicate_checks(): void
    {
        Storage::fake('private');
        $admin = $this->admin();

        Mustahik::create([
            'nama' => 'Sudah Terdaftar',
            'nik' => '3571011111111111',
            'kategori' => KategoriMustahikEnum::FAKIR->value,
            'status' => StatusMustahikEnum::AKTIF->value,
        ]);

        // Kolom: 0:No, 1:NRM, 2:Nama, 3:NIK, 4:JK, 5:TmpLahir, 6:TglLahir, 7:Alamat,
        // 8:RT, 9:RW, 10:Kelurahan, 11:Kecamatan, 12:KodePos, 13:NoHP, 14:Email,
        // 15:Kategori, 16:Desil, 17:Status, 18:Pekerjaan, 19:PenanggungJawab, 20:Keterangan
        $file = $this->buildXlsx([
            // Baris 2: Valid lengkap dengan Kelurahan pendek -> auto isi Kecamatan & Kode Pos, NRM kosong -> auto 35713001 + NIK (24 digit)
            ['1', '', 'Siti Aminah', '3573030308880004', 'P', 'Kediri', '03/08/1988', 'Jl. Dandangan 12', '04', '09', 'Dandangan', '', '', '+6281358428899', '', 'miskin', '2', 'aktif', 'Pedagang Kecil', 'Ahmad', 'RUTILAHU'],
            // Baris 3: Valid dengan NRM SIMBA & alias asnaf fisabilillah -> dipetakan ke lainnya
            ['2', '357130025010099', 'Budi Santoso', '3571011203800001', 'LAKI-LAKI', 'Kediri', '31048', 'Bujel Gg. IV', '05', '02', 'KEL. BUJEL', 'KEC. MOJOROTO', '64119', '085851926771', '', 'fisabilillah', '3', '', 'Buruh', '', 'SIMBA lama'],
            // Baris 4: Error NIK duplikat DB
            ['3', '', 'Duplikat DB', '3571011111111111', 'L', '', '', '', '', '', '', '', '', '', '', 'fakir', '1', 'aktif', '', '', ''],
            // Baris 5: Error NIK rusak notasi ilmiah
            ['4', '', 'Notasi Ilmiah', '3.57101E+15', 'L', '', '', '', '', '', '', '', '', '', '', 'fakir', '1', 'aktif', '', '', ''],
        ]);

        $previewRes = $this->actingAs($admin)->post(route('mustahiks.migrate.preview'), [
            'excel_file' => $file,
        ]);

        $previewRes->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('357130013573030308880004')
            ->assertSee('Budi Santoso')
            ->assertSee('NIK sudah terdaftar di database.')
            ->assertSee('notasi ilmiah Excel')
            ->assertSee('dipetakan otomatis ke');

        $meta = session('mustahik_migrate_import');
        $this->assertIsArray($meta);
        $this->assertArrayHasKey('preview_path', $meta);
        Storage::disk('private')->assertExists($meta['preview_path']);

        $this->actingAs($admin)->post(route('mustahiks.migrate.import'), [
            'selected_json' => json_encode([2, 3, 4, 5]),
        ])->assertRedirect(route('mustahiks.index'))
            ->assertSessionHas('success');

        Storage::disk('private')->assertMissing($meta['preview_path']);

        $siti = Mustahik::whereNik('3573030308880004')->first();
        $this->assertNotNull($siti);
        $this->assertSame('Siti Aminah', $siti->nama);
        $this->assertSame('PEREMPUAN', $siti->jenis_kelamin);
        $this->assertSame('1988-08-03', $siti->tanggal_lahir?->format('Y-m-d'));
        $this->assertSame('04', $siti->rt);
        $this->assertSame('09', $siti->rw);
        $this->assertSame('KEL. DANDANGAN', $siti->kelurahan);
        $this->assertSame('KEC. KOTA', $siti->kecamatan);
        $this->assertSame('64122', $siti->kode_pos);
        $this->assertSame('081358428899', $siti->no_hp);
        $this->assertSame(KategoriMustahikEnum::MISKIN, $siti->kategori);
        $this->assertSame('357130013573030308880004', $siti->nrm);
        $this->assertSame(24, strlen((string) $siti->nrm));
        $this->assertSame($siti->id, Mustahik::whereNrm('357130013573030308880004')->value('id'));

        $budi = Mustahik::whereNrm('357130025010099')->first();
        $this->assertNotNull($budi);
        $this->assertSame('1985-01-01', $budi->tanggal_lahir?->format('Y-m-d'));
        $this->assertSame(KategoriMustahikEnum::LAINNYA, $budi->kategori);
        $this->assertSame(StatusMustahikEnum::AKTIF, $budi->status);
    }

    public function test_legacy_csv_upload_still_works_on_mustahik_migrate(): void
    {
        Storage::fake('private');
        $admin = $this->admin();

        $csvContent = "nama,kategori,status,desil,alamat,no_hp,nik\n"
            ."Slamet Raharjo,fakir,aktif,1,Jl. Veteran 5,081234567890,3571031504700002\n";

        $csvFile = UploadedFile::fake()->createWithContent('mustahik.csv', $csvContent);

        $this->actingAs($admin)->post(route('mustahiks.migrate.preview'), [
            'csv_file' => $csvFile,
        ])->assertOk()->assertSee('Slamet Raharjo');

        $this->actingAs($admin)->post(route('mustahiks.migrate.import'), [
            'selected_json' => json_encode([2]),
        ])->assertRedirect(route('mustahiks.index'));

        $this->assertNotNull(Mustahik::whereNik('3571031504700002')->first());
    }

    public function test_simba_concatenated_address_splitter_handles_all_patterns(): void
    {
        $service = app(\App\Services\MustahikImportService::class);

        $r1 = $service->splitConcatenatedAlamat('BOTOLENGKET RT. 01 RW. 05 KEL. BUJEL KEC. MOJOROTO KOTA KEDIRI');
        $this->assertSame('BOTOLENGKET', $r1['alamat']);
        $this->assertSame('01', $r1['rt']);
        $this->assertSame('05', $r1['rw']);
        $this->assertSame('KEL. BUJEL', $r1['kelurahan']);
        $this->assertSame('KEC. MOJOROTO', $r1['kecamatan']);
        $this->assertSame('64119', $r1['kode_pos']);

        $r2 = $service->splitConcatenatedAlamat('GG. BALEKAMBANG RT. 07 RW. 04 KEL. BATU TULIS KEC. BOGOR SELATAN BOGOR');
        $this->assertSame('GG. BALEKAMBANG', $r2['alamat']);
        $this->assertSame('07', $r2['rt']);
        $this->assertSame('04', $r2['rw']);
        $this->assertSame('KEL. BATU TULIS', $r2['kelurahan']);
        $this->assertSame('KEC. BOGOR SELATAN BOGOR', $r2['kecamatan']);
        $this->assertNull($r2['kode_pos']);

        $r3 = $service->splitConcatenatedAlamat('JL. KEMAMG NO. 142 RT. 09 RW. 03 KEL. WONOSARI KEC. PRABUMULIH UTARA SUMATERA SELATAN');
        $this->assertSame('JL. KEMAMG NO. 142', $r3['alamat']);
        $this->assertSame('09', $r3['rt']);
        $this->assertSame('03', $r3['rw']);
        $this->assertSame('KEL. WONOSARI', $r3['kelurahan']);
        $this->assertSame('KEC. PRABUMULIH UTARA SUMATERA SELATAN', $r3['kecamatan']);

        $r4 = $service->splitConcatenatedAlamat('JL. BABAKAN IRIGASI RT. 02 RW. 03 KEL. BABAKAN TAROGONG BANDUNG');
        $this->assertSame('JL. BABAKAN IRIGASI', $r4['alamat']);
        $this->assertSame('02', $r4['rt']);
        $this->assertSame('03', $r4['rw']);
        $this->assertSame('KEL. BABAKAN TAROGONG BANDUNG', $r4['kelurahan']);
        $this->assertNull($r4['kecamatan']);

        $r5 = $service->splitConcatenatedAlamat('JL. SUNAN DRAJAT NO. 15 RT. 02 RW. 04 KEL. REJOMULYO KEC. KOTA KEDIRI');
        $this->assertSame('JL. SUNAN DRAJAT NO. 15', $r5['alamat']);
        $this->assertSame('02', $r5['rt']);
        $this->assertSame('04', $r5['rw']);
        $this->assertSame('KEL. REJOMULYO', $r5['kelurahan']);
        $this->assertSame('KEC. KOTA', $r5['kecamatan']);
        $this->assertSame('64129', $r5['kode_pos']);
    }

    public function test_raw_simba_export_can_be_converted_to_template_xlsx_and_imported_directly(): void
    {
        Storage::fake('private');
        $admin = $this->admin();

        // Bangun CSV export gaya SIMBA: tanpa kolom Kategori, dengan Alamat ter-concat & Telepon=0 + Handphone
        $simbaCsv = "No,Nama,NIK,Tempat Lahir,Tgl Lahir,Jenis Kelamin,Pekerjaan,Alamat,Telepon,Handphone,Email,Catatan\n"
            ."1,Ratna Dewi,3571024201890001,KEDIRI,1989-08-03,wanita,PENSIUNAN,\"BOTOLENGKET RT. 01 RW. 05 KEL. BUJEL KEC. MOJOROTO KOTA KEDIRI\",0,,,\n"
            ."2,Andi Saputra,3571021605850002,KEDIRI,1985-05-16,pria,KARYAWAN BAZNAS,\"JL. SUNAN DRAJAT NO. 15 RT. 02 RW. 04 KEL. REJOMULYO KEC. KOTA KEDIRI\",085735078123,,,\n";

        $simbaFile = UploadedFile::fake()->createWithContent('export-simba.csv', $simbaCsv);

        // 1. Endpoint Konversi -> mengunduh .xlsx sesuai template resmi dengan kolom ter-split
        $convertRes = $this->actingAs($admin)->post(route('mustahiks.migrate.convert'), [
            'excel_file' => $simbaFile,
            'default_kategori' => 'miskin',
        ]);
        $convertRes->assertOk();
        $this->assertStringContainsString(
            MustahikTemplateWriter::CONVERTED_FILE_NAME,
            (string) $convertRes->headers->get('content-disposition')
        );

        $xlsxBinary = $convertRes->streamedContent();
        $tmpConverted = tempnam(sys_get_temp_dir(), 'simba_conv_');
        $this->assertNotFalse($tmpConverted);
        file_put_contents($tmpConverted, $xlsxBinary);

        $convertedUpload = new UploadedFile(
            $tmpConverted,
            'Hasil_Konversi_SIMBA_Mustahik.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        // 2. Hasil konversi .xlsx bisa langsung diupload ke preview tanpa perlu edit lagi
        $this->actingAs($admin)->post(route('mustahiks.migrate.preview'), [
            'excel_file' => $convertedUpload,
        ])->assertOk()
            ->assertSee('Ratna Dewi')
            ->assertSee('357130013571024201890001')
            ->assertSee('KEL. BUJEL')
            ->assertSee('KEL. REJOMULYO');

        // 3. Commit impor & pastikan seluruh field SIMBA terpecah sempurna di database
        $this->actingAs($admin)->post(route('mustahiks.migrate.import'), [
            'selected_json' => json_encode([2, 3]),
        ])->assertRedirect(route('mustahiks.index'));

        $ratna = Mustahik::whereNik('3571024201890001')->first();
        $this->assertNotNull($ratna);
        $this->assertSame('357130013571024201890001', $ratna->nrm);
        $this->assertSame('BOTOLENGKET', $ratna->alamat);
        $this->assertSame('01', $ratna->rt);
        $this->assertSame('05', $ratna->rw);
        $this->assertSame('KEL. BUJEL', $ratna->kelurahan);
        $this->assertSame('KEC. MOJOROTO', $ratna->kecamatan);
        $this->assertSame('64119', $ratna->kode_pos);
        $this->assertSame('PEREMPUAN', $ratna->jenis_kelamin);
        $this->assertNull($ratna->no_hp); // Telepon "0" diabaikan

        $andi = Mustahik::whereNik('3571021605850002')->first();
        $this->assertNotNull($andi);
        $this->assertSame('JL. SUNAN DRAJAT NO. 15', $andi->alamat);
        $this->assertSame('02', $andi->rt);
        $this->assertSame('04', $andi->rw);
        $this->assertSame('KEL. REJOMULYO', $andi->kelurahan);
        $this->assertSame('KEC. KOTA', $andi->kecamatan);
        $this->assertSame('64129', $andi->kode_pos);
        $this->assertSame('LAKI-LAKI', $andi->jenis_kelamin);
        $this->assertSame('085735078123', $andi->no_hp);
    }

    public function test_wilayah_kediri_normalization_does_not_strip_valid_initial_letters(): void
    {
        $this->assertSame('KEL. KAMPUNG DALEM', WilayahKediri::normalizeKelurahan('KAMPUNG DALEM'));
        $this->assertSame('KEL. LIRBOYO', WilayahKediri::normalizeKelurahan('LIRBOYO'));
        $this->assertSame('KEL. KETAMI', WilayahKediri::normalizeKelurahan('KETAMI'));
        $this->assertSame('KEL. NGAMPEL', WilayahKediri::normalizeKelurahan('KEL.NGAMPEL'));
        $this->assertSame('KEL. NGADIREJO', WilayahKediri::normalizeKelurahan('KEL NGADIREJO'));
        $this->assertSame('KEL. NGRONGGO', WilayahKediri::normalizeKelurahan('NGRONGGO'));
        $this->assertSame('KEC. KOTA', WilayahKediri::normalizeKecamatan('KOTA'));
        $this->assertSame('KEC. KOTA', WilayahKediri::normalizeKecamatan('KEC KOTA'));
        $this->assertSame('KEC. KOTA', WilayahKediri::getKecamatanByKelurahan('KAMPUNG DALEM'));
        $this->assertSame('KEC. MOJOROTO', WilayahKediri::getKecamatanByKelurahan('NGAMPEL'));
    }

    public function test_simba_real_world_dirty_formats_split_decode_and_preserve_tgl_registrasi(): void
    {
        Storage::fake('private');
        $admin = $this->admin();
        $service = app(MustahikImportService::class);

        // Variasi pola nyata dari export SIMBA 2025
        $doubleKel = $service->splitConcatenatedAlamat('JL. HASYIM ASY&#039;ARI GG. KENANGA NO. 17 B RT. 01 RW. 08 KEL. BANJARMLATI KEL. MOJOROTO KOTA KEDIRI');
        $this->assertSame("JL. HASYIM ASY'ARI GG. KENANGA NO. 17 B", $doubleKel['alamat']);
        $this->assertSame('01', $doubleKel['rt']);
        $this->assertSame('08', $doubleKel['rw']);
        $this->assertSame('KEL. BANJARMLATI', $doubleKel['kelurahan']);
        $this->assertSame('KEC. MOJOROTO', $doubleKel['kecamatan']);

        $balaiDesa = $service->splitConcatenatedAlamat('JL. P. KEMERDEKAAN GG. BALAI DESA RT.03 RW.04 KEL. NGRONGGO KEC. KOTA KOTA KEDIRI');
        $this->assertSame('JL. P. KEMERDEKAAN GG. BALAI DESA', $balaiDesa['alamat']);
        $this->assertSame('KEL. NGRONGGO', $balaiDesa['kelurahan']);
        $this->assertSame('KEC. KOTA', $balaiDesa['kecamatan']);

        $rtRwSlash = $service->splitConcatenatedAlamat('DK NGAWINAN RT/RW 003/002 BULU SEMEN');
        $this->assertSame('DK NGAWINAN', $rtRwSlash['alamat']);
        $this->assertSame('003', $rtRwSlash['rt']);
        $this->assertSame('002', $rtRwSlash['rw']);

        $rwTypo = $service->splitConcatenatedAlamat('BANDAR KIDUL II/15 B RT. 05 TW. 01 KEL. BANDAR KIDUL KEC. MOJOROTO KOTA KEDIRI');
        $this->assertSame('05', $rwTypo['rt']);
        $this->assertSame('01', $rwTypo['rw']);
        $this->assertSame('KEL. BANDAR KIDUL', $rwTypo['kelurahan']);

        $noSpaceKel = $service->splitConcatenatedAlamat('JL. BUNGA GG. MENUR NO. 13 RT. 28 RW. 04 KEL.NGAMPEL KEC. MOJOROTO KOTA KEDIRI');
        $this->assertSame('KEL. NGAMPEL', $noSpaceKel['kelurahan']);
        $this->assertSame('KEC. MOJOROTO', $noSpaceKel['kecamatan']);

        $ringinanom = $service->splitConcatenatedAlamat('RINGIN ANOM III RT. 05 RW. 02 KEL. RINGINANOM KEC. KOTA KEDIRI');
        $this->assertSame('KEL. RINGIN ANOM', $ringinanom['kelurahan']);
        $this->assertSame('KEC. KOTA', $ringinanom['kecamatan']);

        $unprefixed = $service->splitConcatenatedAlamat('JL. RAYA PAGUT 115 B RT 18/7 BLABAK PESANTREN');
        $this->assertSame('JL. RAYA PAGUT 115 B', $unprefixed['alamat']);
        $this->assertSame('18', $unprefixed['rt']);
        $this->assertSame('7', $unprefixed['rw']);
        $this->assertSame('KEL. BLABAK', $unprefixed['kelurahan']);
        $this->assertSame('KEC. PESANTREN', $unprefixed['kecamatan']);

        $kabHomonym = $service->splitConcatenatedAlamat('DUSUN BANGUN MULYO DESA POJOK KEC. WATES');
        $this->assertSame('DESA POJOK', $kabHomonym['kelurahan']);
        $this->assertSame('KEC. WATES', $kabHomonym['kecamatan']);

        // Uji upload SIMBA ber-HTML-entity, Telepon angka urut (226), dan Tgl Registrasi -> created_at
        $simbaCsv = "Tgl Registrasi,NRM,Nama,NIK,Tempat Lahir,Tgl Lahir,Jenis Kelamin,Pekerjaan,Alamat,Telepon,Handphone,Email,Catatan\n"
            ."2025-01-21,357130013571011122334455,SAMSUL MA&#039;ARIF,3571011122334455,KEDIRI,1980-05-10,pria,WIRASWASTA,\"JL. HASYIM ASY&#039;ARI RT. 02 RW. 03 KEL. BANJARMLATI KEL. MOJOROTO KOTA KEDIRI\",226,,,\n";

        $file = UploadedFile::fake()->createWithContent('simba-2025.csv', $simbaCsv);

        $this->actingAs($admin)->post(route('mustahiks.migrate.preview'), [
            'excel_file' => $file,
            'default_kategori' => 'lainnya',
        ])->assertOk()->assertSee("SAMSUL MA'ARIF");

        $this->actingAs($admin)->post(route('mustahiks.migrate.import'), [
            'selected_json' => json_encode([2]),
        ])->assertRedirect(route('mustahiks.index'));

        $saved = Mustahik::whereNik('3571011122334455')->first();
        $this->assertNotNull($saved);
        $this->assertSame("SAMSUL MA'ARIF", $saved->nama);
        $this->assertSame("JL. HASYIM ASY'ARI", $saved->alamat);
        $this->assertSame('KEL. BANJARMLATI', $saved->kelurahan);
        $this->assertSame('KEC. MOJOROTO', $saved->kecamatan);
        $this->assertNull($saved->no_hp); // Telepon "226" dibuang
        $this->assertSame('2025-01-21', $saved->created_at?->format('Y-m-d'));
    }

    public function test_simba_2024_edge_cases_split_and_normalize_cleanly(): void
    {
        $service = app(MustahikImportService::class);

        // 1. RT/RW/006/001 format
        $r1 = $service->splitConcatenatedAlamat('JL.TAMAN KEMUNING RT/RW/006/001 KEL. TAMANAN KEC. MOJOROTO KOTA KEDIRI');
        $this->assertSame('JL.TAMAN KEMUNING', $r1['alamat']);
        $this->assertSame('006', $r1['rt']);
        $this->assertSame('001', $r1['rw']);
        $this->assertSame('KEL. TAMANAN', $r1['kelurahan']);
        $this->assertSame('KEC. MOJOROTO', $r1['kecamatan']);
        $this->assertSame('64116', $r1['kode_pos']);

        // 2. Placeholder kosong RT. RW.
        $r2 = $service->splitConcatenatedAlamat('DESA BANGKOK KEC. GURAH KAB. KEDIRI RT. RW. KAB. KEDIRI');
        $this->assertNull($r2['rt']);
        $this->assertNull($r2['rw']);
        $this->assertSame('DESA BANGKOK', $r2['kelurahan']);
        $this->assertSame('KEC. GURAH KAB. KEDIRI', $r2['kecamatan']);

        // 3. Multi-digit RT sebelum KEC berulang
        $r3 = $service->splitConcatenatedAlamat('BANJARAN GANG CARIK 21/83 BANJARAN KEC. KOTA RT.02 RW.09 KEL. BANJARAN KEC. KOTA KOTA KEDIRI');
        $this->assertSame('02', $r3['rt']);
        $this->assertSame('09', $r3['rw']);
        $this->assertSame('KEL. BANJARAN', $r3['kelurahan']);
        $this->assertSame('KEC. KOTA', $r3['kecamatan']);

        // 4. Singkatan KOTA KDR & double KOTA KOTA KEDIRI tanpa KEC.
        $r4 = $service->splitConcatenatedAlamat('BANJARAN 1/263 RT. 04 RW. 09 KEL. BANJARAN KEC. KOTA KOTA KDR');
        $this->assertSame('KEL. BANJARAN', $r4['kelurahan']);
        $this->assertSame('KEC. KOTA', $r4['kecamatan']);
        $this->assertSame('64124', $r4['kode_pos']);

        $r5 = $service->splitConcatenatedAlamat('JL. RAYA NO. 1 RT.01 RW.01 KEL. BANARAN KOTA KOTA KEDIRI');
        $this->assertSame('KEL. BANARAN', $r5['kelurahan']);
        $this->assertSame('KEC. PESANTREN', $r5['kecamatan']);
        $this->assertSame('64133', $r5['kode_pos']);

        // 5. Pemisah titik & spasi sebelum titik (JLN..KEL..KEC..)
        $r6 = $service->splitConcatenatedAlamat('JL.RAUNG.MANGGA.KEL.BANJARMLATI.KEC.MOJOROTO');
        $this->assertSame('JL.RAUNG.MANGGA', $r6['alamat']);
        $this->assertSame('KEL. BANJARMLATI', $r6['kelurahan']);
        $this->assertSame('KEC. MOJOROTO', $r6['kecamatan']);
        $this->assertSame('64119', $r6['kode_pos']);

        $r7 = $service->splitConcatenatedAlamat('JL.MEDANG KAMULAN.KEL .BALOWERTI.KEC.KOTA KEDIRI');
        $this->assertSame('KEL. BALOWERTI', $r7['kelurahan']);
        $this->assertSame('KEC. KOTA', $r7['kecamatan']);

        // 6. DESA ... RT ... KEL. ... KEC. tidak rusak oleh perbaikan KEL->KEC
        $r8 = $service->splitConcatenatedAlamat('DESA PESANTREN RT.05 RW.01 KEL. PESANTREN KEC. PESANTREN KOTA KEDIRI');
        $this->assertSame('DESA PESANTREN', $r8['alamat']);
        $this->assertSame('05', $r8['rt']);
        $this->assertSame('01', $r8['rw']);
        $this->assertSame('KEL. PESANTREN', $r8['kelurahan']);
        $this->assertSame('KEC. PESANTREN', $r8['kecamatan']);

        $r9 = $service->splitConcatenatedAlamat('DESA TANJUNG PAGU RT.03 RW.02 KEL. MOJOROTO KEC. MOJOROTO KOTA KEDIRI');
        $this->assertSame('DESA TANJUNG PAGU', $r9['alamat']);
        $this->assertSame('KEL. MOJOROTO', $r9['kelurahan']);
        $this->assertSame('KEC. MOJOROTO', $r9['kecamatan']);

        // 7. Tail Kota Kediri tanpa prefix & typo kelurahan & 5-digit kode pos di RT/RW
        $r10 = $service->splitConcatenatedAlamat('DSN BARAN KENITEN BAWANG PESANTREN KOTA KEDIRI');
        $this->assertSame('DSN BARAN KENITEN', $r10['alamat']);
        $this->assertSame('KEL. BAWANG', $r10['kelurahan']);
        $this->assertSame('KEC. PESANTREN', $r10['kecamatan']);
        $this->assertSame('64136', $r10['kode_pos']);

        $r11 = $service->splitConcatenatedAlamat('JL. RAYA RT.01 RW.02 KECBANDARKIDUL MANINSRENGGO');
        $this->assertStringContainsString('BANDAR KIDUL', (string) $r11['kelurahan']);

        $r12 = $service->splitConcatenatedAlamat('DSN. MOJO RT/RW 64162 MOJO KAB. KEDIRI MOJO KEDIRI');
        $this->assertNull($r12['rt']);
        $this->assertSame('64162', $r12['kode_pos']);
    }

    public function test_simba_mustahik_kelompok_lembaga_imports_cleanly(): void
    {
        Storage::fake('private');
        $admin = $this->admin();

        $kelompokCsv = "Tgl Registrasi,NRM,Nama,Ketua,Bidang Usaha,Alamat,Telepon,Handphone,Email,Jml Anggota,Keterangan\n"
            ."2026-09-22,357130020000000000000091,BENCANA NTT,BAZNAS PROPINSI,BAZNAS,MIDTRANS BADAN AMIL ZAKAT NASIONAL,0,,,10,\n"
            ."2026-05-20,357130023571012505840007,FAHRUR ROZI,FAHRUR ROZI,YAYASAN,PP AL MAHRUSIYAH 3 NGAMPEL KOTA KEDIRI,,,,10,\n";

        $file = UploadedFile::fake()->createWithContent('mustahik-kelompok.csv', $kelompokCsv);

        $this->actingAs($admin)->post(route('mustahiks.migrate.preview'), [
            'excel_file' => $file,
        ])->assertOk()
            ->assertSee('BENCANA NTT')
            ->assertSee('FAHRUR ROZI')
            ->assertSee('KEL. NGAMPEL');

        $this->actingAs($admin)->post(route('mustahiks.migrate.import'), [
            'selected_json' => json_encode([2, 3]),
        ])->assertRedirect(route('mustahiks.index'));

        $ntt = Mustahik::whereNrm('357130020000000000000091')->first();
        $this->assertNotNull($ntt);
        $this->assertSame(KategoriMustahikEnum::LAINNYA, $ntt->kategori);
        $this->assertSame('BAZNAS PROPINSI', $ntt->penanggung_jawab);
        $this->assertSame('Lembaga - BAZNAS', $ntt->pekerjaan);
        $this->assertSame('Lembaga (Jml Anggota: 10)', $ntt->keterangan);
        $this->assertNull($ntt->no_hp);

        $fahrur = Mustahik::whereNrm('357130023571012505840007')->first();
        $this->assertNotNull($fahrur);
        $this->assertSame('PP AL MAHRUSIYAH 3', $fahrur->alamat);
        $this->assertSame('KEL. NGAMPEL', $fahrur->kelurahan);
        $this->assertSame('KEC. MOJOROTO', $fahrur->kecamatan);
    }
}
