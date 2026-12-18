<?php

namespace Tests\Feature;

use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\MetodePembayaranEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Models\AuditLog;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\Muzaki;
use App\Models\User;
use App\Services\KasMasukTemplateWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class AdminKasMasukImportTest extends TestCase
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

    private function staffWithCreateOnly(): User
    {
        return User::factory()->create([
            'name' => 'Operator Penghimpunan',
            'role' => RoleEnum::STAFF,
            'permissions' => [
                PermissionEnum::VIEW_DONASI->value,
                PermissionEnum::CREATE_DONASI->value,
            ],
            'is_active' => true,
        ]);
    }

    private function buildXlsx(array $rows): UploadedFile
    {
        $binary = app(KasMasukTemplateWriter::class)->build();
        $path = tempnam(sys_get_temp_dir(), 'adm_imp_');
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
                $colLetter = chr(65 + $colIndex);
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
            'rekap-penghimpunan.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_admin_can_view_import_button_and_download_official_template(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('donasis.index'))
            ->assertOk()
            ->assertSee('Import Excel')
            ->assertSee(route('donasis.import'));

        $this->actingAs($admin)->get(route('donasis.import'))
            ->assertOk()
            ->assertSee('Import Excel Penghimpunan (Kas Masuk)')
            ->assertSee('maksimal 5.000 baris');

        $res = $this->actingAs($admin)->get(route('donasis.import.template'));
        $res->assertOk();
        $this->assertStringContainsString(
            'Format_Import_Penghimpunan_Kas_Masuk.xlsx',
            (string) $res->headers->get('content-disposition')
        );

        $binary = app(KasMasukTemplateWriter::class)->build();
        $tmpPath = tempnam(sys_get_temp_dir(), 'tpl_chk_');
        $this->assertNotFalse($tmpPath);
        file_put_contents($tmpPath, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmpPath) === true);
        $stylesXml = (string) $zip->getFromName('xl/styles.xml');
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmpPath);

        $this->assertStringContainsString('<xf numFmtId="49"', $stylesXml);
        $this->assertStringContainsString('<col min="2" max="2" width="14" customWidth="1" style="3"/>', $sheetXml);
        $this->assertStringContainsString('<col min="3" max="3" width="20" customWidth="1" style="3"/>', $sheetXml);
        $this->assertStringContainsString('<col min="5" max="5" width="20" customWidth="1" style="3"/>', $sheetXml);
        $this->assertStringContainsString('<col min="6" max="6" width="16" customWidth="1" style="3"/>', $sheetXml);
        $this->assertStringContainsString('<col min="14" max="14" width="16" customWidth="1" style="3"/>', $sheetXml);
    }

    public function test_non_creator_cannot_access_admin_kas_masuk_import_and_unverified_staff_cannot_auto_approve(): void
    {
        Storage::fake('private');

        $nonAmil = User::factory()->create([
            'role' => RoleEnum::MUZAKI_UPZ,
            'is_active' => true,
        ]);

        $this->actingAs($nonAmil)->get(route('donasis.import'))->assertForbidden();
        $this->actingAs($nonAmil)->get(route('donasis.import.template'))->assertForbidden();
        $this->actingAs($nonAmil)->post(route('donasis.import.preview'))->assertForbidden();

        // Staff dengan CREATE_DONASI tanpa VERIFY_DONASI dipaksa status=pending meski kirim status_mode=approved
        $operator = $this->staffWithCreateOnly();
        $file = $this->buildXlsx([
            ['1', '2026-05-01', '', 'Hamba Allah', '', '081234560001', '150000'],
        ]);

        $this->actingAs($operator)->post(route('donasis.import.preview'), [
            'excel_file' => $file,
        ])->assertOk()->assertSee('Hamba Allah');

        $this->actingAs($operator)->post(route('donasis.import.commit'), [
            'selected' => [2],
            'metode' => MetodePembayaranEnum::TUNAI->value,
            'status_mode' => 'approved',
        ])->assertRedirect(route('donasis.index'));

        $donasi = Donasi::latest('id')->firstOrFail();
        $this->assertSame(DonationStatusEnum::PENDING, $donasi->status);
        $this->assertNull($donasi->verified_by);
    }

    public function test_admin_can_preview_and_commit_mixed_penghimpunan_rows_with_auto_npwz_and_audit_log(): void
    {
        Storage::fake('private');
        $admin = $this->admin();

        $byNpwz = Muzaki::create([
            'nama' => 'Drs. Hasanuddin',
            'npwz' => '357130010000901',
            'jenis' => JenisMuzakiEnum::INDIVIDU,
        ]);
        $byNik = Muzaki::create([
            'nama' => 'Siti Aminah',
            'nik' => '3571015002800009',
            'jenis' => JenisMuzakiEnum::INDIVIDU,
        ]);

        // Kolom: No(0), tgl_transaksi(1), NPWZ(2), nama(3), NIK(4), No HP(5), zakat(6), zakat fitrah(7), ist(8)
        $file = $this->buildXlsx([
            ['1', '2026-05-10', '357130010000901', 'Drs. Hasanuddin', '', '', '500000', '', '100000'],
            ['2', '10/05/2026', '', 'Siti Aminah', '3571015002800009', '', '250000'],
            ['3', '2026-05-10', '', 'Bapak Baru Penghimpunan', '', '081234567777', '300000'],
            ['4', '2026-05-10', '', 'Baris Invalid Nominal', '', '', '-500'],
        ]);

        $this->actingAs($admin)->post(route('donasis.import.preview'), [
            'excel_file' => $file,
        ])->assertOk()
            ->assertSee('Terdaftar: Drs. Hasanuddin')
            ->assertSee('Terdaftar: Siti Aminah')
            ->assertSee('Muzaki baru — NPWZ otomatis')
            ->assertSee('Nominal negatif pada kolom zakat');

        // Session hanya menyimpan path staging, bukan ribuan array baris
        $sessionMeta = session('admin_kas_masuk_import');
        $this->assertIsArray($sessionMeta);
        $this->assertArrayHasKey('preview_path', $sessionMeta);
        Storage::disk('private')->assertExists($sessionMeta['preview_path']);

        $this->actingAs($admin)->post(route('donasis.import.commit'), [
            'selected' => [2, 3, 4, 5],
            'metode' => MetodePembayaranEnum::TRANSFER->value,
            'status_mode' => 'approved',
        ])->assertRedirect(route('donasis.index'))
            ->assertSessionHas('success');

        // Temp preview file dibersihkan setelah commit
        Storage::disk('private')->assertMissing($sessionMeta['preview_path']);

        $newMuzaki = Muzaki::where('nama', 'Bapak Baru Penghimpunan')->first();
        $this->assertNotNull($newMuzaki);
        $this->assertStringStartsWith('35713001', (string) $newMuzaki->npwz);

        $batch = DonasiBatch::latest('id')->firstOrFail();
        $this->assertNull($batch->muzaki_upz_id);
        $this->assertSame(DonasiBatch::STATUS_APPROVED, $batch->status);
        $this->assertSame(4, $batch->total_transactions);
        $this->assertEquals(1150000.0, (float) $batch->total_amount);

        // Terhubung ke muzaki yang tepat + langsung approved
        $this->assertSame(2, Donasi::where('muzaki_id', $byNpwz->id)->count());
        $this->assertSame(1, Donasi::where('muzaki_id', $byNik->id)->where('jenis_dana', JenisDanaEnum::ZAKAT_MAAL->value)->count());
        $this->assertSame(1, Donasi::where('muzaki_id', $newMuzaki->id)->where('status', DonationStatusEnum::APPROVED->value)->count());

        $this->assertDatabaseHas('audit_logs', [
            'model_type' => DonasiBatch::class,
            'model_id' => $batch->id,
            'action' => 'kas_masuk_batch_imported',
        ]);

        // Halaman Batch Admin menampilkan label Import Admin untuk batch non-UPZ
        $this->actingAs($admin)->get(route('admin.kas-masuk-batch.index'))
            ->assertOk()
            ->assertSee('Import Admin');
    }

    public function test_bulk_import_handles_over_1000_rows_without_session_bloat_or_errors_and_rejects_above_max(): void
    {
        Storage::fake('private');
        $admin = $this->admin();

        // Uji skala besar 1.250 baris (melewati batas lama 1.000 baris) + 50 muzaki baru
        $rows = [];
        $existingMuzakiIds = [];
        for ($m = 1; $m <= 50; $m++) {
            $npwz = '35713001999'.str_pad((string) $m, 4, '0', STR_PAD_LEFT);
            $muzaki = Muzaki::create([
                'nama' => 'Muzaki Skala '.$m,
                'npwz' => $npwz,
                'jenis' => JenisMuzakiEnum::INDIVIDU,
            ]);
            $existingMuzakiIds[] = $npwz;
        }

        for ($i = 0; $i < 1200; $i++) {
            $npwz = $existingMuzakiIds[$i % 50];
            $rows[] = [(string) ($i + 1), '2026-05-'.str_pad((string) (($i % 28) + 1), 2, '0', STR_PAD_LEFT), $npwz, 'Muzaki Skala '.(($i % 50) + 1), '', '', '10000'];
        }
        // Tambah 50 muzaki baru tanpa NPWZ sekaligus menguji alokasi O(N) NPWZ berurutan
        for ($j = 1; $j <= 50; $j++) {
            $rows[] = [(string) (1200 + $j), '2026-05-15', '', 'Muzaki Baru Massal '.$j, '', '', '20000'];
        }

        $file = $this->buildXlsx($rows);
        $this->actingAs($admin)->post(route('donasis.import.preview'), [
            'excel_file' => $file,
        ])->assertOk()->assertSee('1.250');

        $selected = range(2, 1251);
        $this->actingAs($admin)->post(route('donasis.import.commit'), [
            'selected_json' => json_encode($selected),
            'metode' => MetodePembayaranEnum::TRANSFER->value,
            'status_mode' => 'approved',
        ])->assertRedirect(route('donasis.index'))
            ->assertSessionHas('success');

        $this->assertSame(1250, Donasi::count());
        $this->assertSame(100, Muzaki::count());

        $batch = DonasiBatch::latest('id')->firstOrFail();
        $this->assertSame(1250, $batch->total_transactions);
        $this->assertEquals(13000000.0, (float) $batch->total_amount);

        // Pastikan file melebihi 5.000 baris ditolak rapi oleh validasi
        $tooManyRows = [];
        for ($k = 1; $k <= 5001; $k++) {
            $tooManyRows[] = [(string) $k, '2026-05-01', '357130019990001', 'Test Max', '', '', '10000'];
        }
        $oversizedFile = $this->buildXlsx($tooManyRows);
        $this->actingAs($admin)->post(route('donasis.import.preview'), [
            'excel_file' => $oversizedFile,
        ])->assertSessionHasErrors('excel_file');

        $auditCount = AuditLog::where('action', 'kas_masuk_batch_imported')->count();
        $this->assertSame(1, $auditCount);
    }
}
