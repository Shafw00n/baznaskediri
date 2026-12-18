<?php

namespace Tests\Feature;

use App\Enums\AsnafEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\KategoriMustahikEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusMustahikEnum;
use App\Models\AuditLog;
use App\Models\Donasi;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
use App\Models\Program;
use App\Models\User;
use App\Services\KasKeluarImportService;
use App\Services\KasKeluarTemplateWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class KasKeluarExcelMigrationTest extends TestCase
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

    private function staffOperator(): User
    {
        return User::factory()->create([
            'name' => 'Staff Penyaluran',
            'role' => RoleEnum::STAFF,
            'is_active' => true,
            'permissions' => [
                PermissionEnum::VIEW_PENYALURAN->value,
                PermissionEnum::CREATE_PENYALURAN->value,
            ],
        ]);
    }

    private function buildCustomXlsx(array $headers, array $rows): UploadedFile
    {
        $binary = app(KasKeluarTemplateWriter::class)->build();
        $path = tempnam(sys_get_temp_dir(), 'kk_test_');
        $this->assertNotFalse($path);
        file_put_contents($path, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);

        $headerCells = '';
        foreach ($headers as $idx => $lbl) {
            $col = $this->colLetter((int) $idx);
            $headerCells .= '<c r="'.$col.'1" t="inlineStr"><is><t>'
                .htmlspecialchars((string) $lbl, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                .'</t></is></c>';
        }
        $xmlRows = '<row r="1">'.$headerCells.'</row>';

        foreach ($rows as $idx => $cells) {
            $rNum = $idx + 2;
            $cellXml = '';
            foreach ($cells as $colIdx => $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                $col = $this->colLetter((int) $colIdx);
                $cellXml .= '<c r="'.$col.$rNum.'" t="inlineStr"><is><t>'
                    .htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                    .'</t></is></c>';
            }
            $xmlRows .= '<row r="'.$rNum.'">'.$cellXml.'</row>';
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$xmlRows.'</sheetData></worksheet>';

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return new UploadedFile(
            $path,
            'simba-kas-keluar.xlsx',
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

    public function test_admin_can_open_kas_keluar_migrate_page_and_download_template_with_text_columns(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('penyalurans.index'))
            ->assertOk()
            ->assertSee('Import Excel')
            ->assertSee(route('penyalurans.migrate'));

        $this->actingAs($admin)->get(route('penyalurans.migrate'))
            ->assertOk()
            ->assertSee('Migrasi / Import Excel Kas Keluar (Penyaluran)')
            ->assertSee(route('penyalurans.migrate.template'));

        $res = $this->actingAs($admin)->get(route('penyalurans.migrate.template'));
        $res->assertOk();
        $this->assertStringContainsString(
            KasKeluarTemplateWriter::FILE_NAME,
            (string) $res->headers->get('content-disposition')
        );

        $binary = app(KasKeluarTemplateWriter::class)->build();
        $tmpPath = tempnam(sys_get_temp_dir(), 'kk_chk_');
        file_put_contents($tmpPath, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmpPath) === true);
        $sheet1 = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet2 = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        @unlink($tmpPath);

        // Kolom Tanggal (col 2) & NRM (col 3) bertipe Text (style="3")
        $this->assertStringContainsString('<col min="2" max="2" width="14" customWidth="1" style="3"/>', $sheet1);
        $this->assertStringContainsString('<col min="3" max="3" width="28" customWidth="1" style="3"/>', $sheet1);
        // Header bersih tidak memuat Via, Penerima Manfaat, ataupun No Transaksi
        $this->assertStringNotContainsString('<t>Via</t>', $sheet1);
        $this->assertStringNotContainsString('Penerima Manfaat</t>', $sheet1);
        $this->assertStringNotContainsString('No Transaksi</t>', $sheet1);
        $this->assertStringContainsString('PETUNJUK PENGISIAN TEMPLATE MIGRASI KAS KELUAR', $sheet2);
    }

    public function test_unauthorized_users_cannot_access_kas_keluar_migration_endpoints(): void
    {
        foreach ([RoleEnum::MUZAKI_UPZ, RoleEnum::MUSTAHIK] as $role) {
            $nonAmil = User::factory()->create([
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($nonAmil)->get(route('penyalurans.migrate'))->assertForbidden();
            $this->actingAs($nonAmil)->get(route('penyalurans.migrate.template'))->assertForbidden();
            $this->actingAs($nonAmil)->post(route('penyalurans.migrate.convert'))->assertForbidden();
            $this->actingAs($nonAmil)->post(route('penyalurans.migrate.preview'))->assertForbidden();
            $this->actingAs($nonAmil)->post(route('penyalurans.migrate.import'))->assertForbidden();
        }
    }

    public function test_convert_raw_simba_removes_unused_columns_and_normalizes_prefixes(): void
    {
        $admin = $this->admin();

        $rawSimba = $this->buildCustomXlsx(
            ['Tanggal', 'Program', 'Kegiatan', 'Via', 'Mustahik', 'NRM', 'Asnaf', 'Sumber Dana', 'Jumlah', 'Penerima Manfaat', 'Keterangan'],
            [
                [
                    '2026-01-19',
                    'Penyaluran | Bidang Kemanusiaan',
                    'Penyaluran | Bidang Kemanusiaan | Bidang Kemanusiaan | Respon Darurat Bencana',
                    '1.1.01.01.03 Aktiva | Aset Lancar | Kas | Dana Infak Terikat',
                    'KNPI',
                    '357130023571300200000144',
                    'Riqob',
                    'Infak',
                    '7000000',
                    '1',
                    'Bantuan Darurat',
                ],
            ]
        );

        $res = $this->actingAs($admin)->post(route('penyalurans.migrate.convert'), [
            'excel_file' => $rawSimba,
        ]);

        $res->assertOk();
        $content = $res->streamedContent();
        $tmp = tempnam(sys_get_temp_dir(), 'kk_conv_');
        file_put_contents($tmp, $content);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $sheet1 = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertStringNotContainsString('Via</t>', $sheet1);
        $this->assertStringNotContainsString('Penerima Manfaat</t>', $sheet1);
        $this->assertStringContainsString('>Bidang Kemanusiaan<', $sheet1);
        $this->assertStringContainsString('>Respon Darurat Bencana<', $sheet1);
        $this->assertStringContainsString('>riqab<', $sheet1);
        $this->assertStringContainsString('>infaq<', $sheet1);
    }

    public function test_preview_and_commit_kas_keluar_from_simba_perorangan_and_lembaga(): void
    {
        Storage::fake('private');
        $admin = $this->admin();

        $rutilahu = Program::create([
            'nama' => 'RUTILAHU',
            'status' => StatusMustahikEnum::AKTIF->value,
        ]);

        $knpi = Mustahik::create([
            'nrm' => '357130023571300200000144',
            'nama' => 'KNPI',
            'kategori' => KategoriMustahikEnum::LAINNYA->value,
            'status' => StatusMustahikEnum::AKTIF->value,
        ]);

        $syifa = Mustahik::create([
            'nrm' => '357130013571020312130003',
            'nik' => '3571020312130003',
            'nama' => "MOHAMMAD SYIFA' NURROHMAN",
            'kategori' => KategoriMustahikEnum::MISKIN->value,
            'status' => StatusMustahikEnum::AKTIF->value,
        ]);

        // Raw SIMBA Perorangan format (memuat No Transaksi, entity &rsquo;, dan 1 baris NRM belum terdaftar)
        $file = $this->buildCustomXlsx(
            ['Tanggal', 'No Transaksi', 'Program', 'Kegiatan', 'Mustahik', 'NRM', 'Asnaf', 'Sumber Dana', 'Jumlah', 'Keterangan'],
            [
                [
                    '2026-01-07',
                    '07/01/26/kk/1/0000009',
                    'Penyaluran | Bidang Kemanusiaan',
                    'Penyaluran | Bidang Kemanusiaan | Bidang Kemanusiaan | Bantuan Perbaikan Rumah Tidak Layak Huni',
                    'MOHAMMAD SYIFA&rsquo; NURROHMAN ',
                    '357130013571020312130003',
                    'Miskin',
                    'Infak',
                    '200000',
                    'Tahap 1',
                ],
                [
                    '2026-03-13',
                    '13/03/26/kk/1/0000001',
                    'Penyaluran | Bidang Dakwah dan Advokasi',
                    'Penyaluran | Bidang Dakwah dan Advokasi | Bidang Dakwah dan Advokasi | Bantuan Kafalah/Mukafaah Dai',
                    'KNPI',
                    '357130023571300200000144',
                    'Riqob',
                    'Zakat',
                    '7000000',
                    '',
                ],
                [
                    '2026-05-01',
                    '01/05/26/kk/1/0000001',
                    'Penyaluran | Bidang Kemanusiaan',
                    'Penyaluran | Bidang Kemanusiaan | Bidang Kemanusiaan | Bantuan Biaya Hidup',
                    'BELUM TERDAFTAR',
                    '357130019999999999999999',
                    'Fakir',
                    'Zakat',
                    '200000',
                    '',
                ],
            ]
        );

        $previewRes = $this->actingAs($admin)->post(route('penyalurans.migrate.preview'), [
            'excel_file' => $file,
        ]);

        $previewRes->assertOk()
            ->assertSee('No Transaksi (dibuat otomatis oleh sistem SIMBAZNAS)')
            ->assertSee("MOHAMMAD SYIFA' NURROHMAN")
            ->assertSee('BELUM TERDAFTAR')
            ->assertSee('belum terdaftar di Master Mustahik');

        $meta = session(KasKeluarImportService::SESSION_KEY);
        $this->assertIsArray($meta);
        Storage::disk('private')->assertExists($meta['preview_path']);

        // Pastikan pengecekan saldo berjalan menolak jika skip_balance_check=0 dan kas masuk masih 0
        $this->actingAs($admin)->post(route('penyalurans.migrate.import'), [
            'selected_json' => json_encode([2, 3, 4]),
            'status_mode' => 'approved',
            'skip_balance_check' => '0',
        ])->assertSessionHasErrors('selected');

        // Mode migrasi historis (skip_balance_check = 1) berhasil mengimpor 2 baris valid (baris 4 error NRM dilewati)
        $this->actingAs($admin)->post(route('penyalurans.migrate.import'), [
            'selected_json' => json_encode([2, 3, 4]),
            'status_mode' => 'approved',
            'skip_balance_check' => '1',
        ])->assertRedirect(route('penyalurans.index'))
            ->assertSessionHas('success');

        Storage::disk('private')->assertMissing($meta['preview_path']);
        $this->assertSame(2, Penyaluran::count());

        $pSyifa = Penyaluran::where('mustahik_id', $syifa->id)->first();
        $this->assertNotNull($pSyifa);
        $this->assertSame($rutilahu->id, $pSyifa->program_id);
        $this->assertSame('Bidang Kemanusiaan', $pSyifa->kategori_program);
        $this->assertSame('Bantuan Perbaikan Rumah Tidak Layak Huni', $pSyifa->jenis_bantuan);
        $this->assertSame('infaq', $pSyifa->sumber_dana);
        $this->assertSame(AsnafEnum::MISKIN, $pSyifa->asnaf);
        $this->assertSame(200000.0, (float) $pSyifa->jumlah);
        $this->assertSame(DonationStatusEnum::APPROVED, $pSyifa->status);

        $pKnpi = Penyaluran::where('mustahik_id', $knpi->id)->first();
        $this->assertNotNull($pKnpi);
        $this->assertSame(AsnafEnum::RIQAB, $pKnpi->asnaf);
        $this->assertSame('zakat', $pKnpi->sumber_dana);
        $this->assertSame(7000000.0, (float) $pKnpi->jumlah);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'kas_keluar_batch_imported',
        ]);
    }

    public function test_staff_without_verify_permission_cannot_auto_approve_or_bypass_balance(): void
    {
        Storage::fake('private');
        $staff = $this->staffOperator();

        Mustahik::create([
            'nrm' => '357130013571020312130003',
            'nik' => '3571020312130003',
            'nama' => 'Test Staff Import',
            'kategori' => KategoriMustahikEnum::MISKIN->value,
            'status' => StatusMustahikEnum::AKTIF->value,
        ]);

        // Seed 1 donasi kecil agar terlihat jelas staff tetap hanya boleh pending
        $mz = Muzaki::create(['nama' => 'Donatur Test', 'jenis' => 'individu', 'is_active' => true]);
        Donasi::create([
            'muzaki_id' => $mz->id,
            'jumlah' => 1000000,
            'jenis_dana' => 'zakat_maal',
            'tanggal' => '2026-01-01',
            'metode' => 'transfer',
            'status' => DonationStatusEnum::APPROVED->value,
        ]);

        $file = $this->buildCustomXlsx(
            ['Tanggal', 'NRM', 'Mustahik', 'Program', 'Kegiatan', 'Asnaf', 'Sumber Dana', 'Jumlah', 'Keterangan'],
            [['2026-02-01', '357130013571020312130003', 'Test Staff Import', 'Bidang Kemanusiaan', 'Bantuan Biaya Hidup', 'miskin', 'zakat', '200000', '']]
        );

        $this->actingAs($staff)->post(route('penyalurans.migrate.preview'), [
            'excel_file' => $file,
        ])->assertOk();

        $this->actingAs($staff)->post(route('penyalurans.migrate.import'), [
            'selected_json' => json_encode([2]),
            'status_mode' => 'approved',
            'skip_balance_check' => '1',
        ])->assertRedirect(route('penyalurans.index'));

        $row = Penyaluran::first();
        $this->assertNotNull($row);
        $this->assertSame(DonationStatusEnum::PENDING, $row->status);
    }
}
