<?php

namespace Tests\Feature;

use App\Enums\AmilTipeEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\MetodePembayaranEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPermohonanEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Models\AmilOperasional;
use App\Models\AuditLog;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\HibahOperasional;
use App\Models\Muzaki;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use App\Services\AmilOperasionalExcelService;
use App\Services\HibahOperasionalExcelService;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class AmilAndHibahOperasionalTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        return User::factory()->create([
            'name' => 'Superadmin BAZNAS',
            'role' => RoleEnum::SUPERADMIN,
            'is_active' => true,
        ]);
    }

    private function assertValidXlsxBinary(string $binary): void
    {
        $this->assertTrue(str_starts_with($binary, "PK\x03\x04"));
        $tmp = tempnam(sys_get_temp_dir(), 'chk_ops_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $ct = (string) $zip->getFromName('[Content_Types].xml');
        $this->assertStringContainsString('application/vnd.openxmlformats-package.relationships+xml', $ct);
        $this->assertStringNotContainsString('spreadsheetml.relationships+xml', $ct);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_ends_with($name, '.xml') || str_ends_with($name, '.rels')) {
                $dom = new DOMDocument;
                $this->assertTrue(@$dom->loadXML((string) $zip->getFromIndex($i)), "Invalid XML: {$name}");
            }
        }
        $zip->close();
        @unlink($tmp);
    }

    public function test_rbac_controls_sidebar_and_crud_permissions_for_amil_and_hibah_operasional(): void
    {
        $superadmin = $this->superadmin();
        $admin = User::factory()->create(['role' => RoleEnum::ADMIN, 'is_active' => true]);
        $staffPlain = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'amil_tipe' => AmilTipeEnum::BAZNAS,
            'is_active' => true,
            'permissions' => [],
        ]);
        $upz = User::factory()->create(['role' => RoleEnum::MUZAKI_UPZ, 'is_active' => true]);
        $mustahik = User::factory()->create(['role' => RoleEnum::MUSTAHIK, 'is_active' => true]);

        // 1. Staff tanpa izin RBAC & akun portal ditolak
        foreach ([$staffPlain, $upz, $mustahik] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('admin.amil-operasional.index'))->assertForbidden();
            $this->actingAs($unauthorized)->get(route('admin.hibah-operasional.index'))->assertForbidden();
            $this->actingAs($unauthorized)->post(route('admin.amil-operasional.store'), [])->assertForbidden();
            $this->actingAs($unauthorized)->post(route('admin.hibah-operasional.store'), [])->assertForbidden();
        }

        // Sidebar disembunyikan bagi Staff tanpa izin RBAC
        $this->actingAs($staffPlain)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.amil-operasional.index'))
            ->assertDontSee(route('admin.hibah-operasional.index'));

        // 2. Superadmin & Admin melihat modul dan dapat mengatur checklist RBAC di form Amil
        foreach ([$superadmin, $admin] as $manager) {
            $this->actingAs($manager)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee(route('admin.amil-operasional.index'))
                ->assertSee(route('admin.hibah-operasional.index'));

            $this->actingAs($manager)
                ->get(route('amils.edit', $staffPlain))
                ->assertOk()
                ->assertSee('Amil Operasional (Kas Keluar)')
                ->assertSee('Hibah / APBD Operasional')
                ->assertSee('view_amil_operasional')
                ->assertSee('view_hibah_operasional');
        }

        // 3. Admin memberi izin RBAC parsial ke Staff (hanya View + Create Amil Operasional)
        $this->actingAs($admin)->put(route('amils.update', $staffPlain), [
            'name' => $staffPlain->name,
            'email' => $staffPlain->email,
            'amil_tipe' => AmilTipeEnum::BAZNAS->value,
            'is_active' => '1',
            'permissions' => [
                PermissionEnum::VIEW_AMIL_OPERASIONAL->value,
                PermissionEnum::CREATE_AMIL_OPERASIONAL->value,
            ],
        ])->assertRedirect(route('amils.index'));

        $staffPlain->refresh();

        // Sidebar kini menampilkan Amil Operasional saja (Hibah tetap tersembunyi)
        $this->actingAs($staffPlain)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('admin.amil-operasional.index'))
            ->assertDontSee(route('admin.hibah-operasional.index'));

        // Staff bisa melihat & menambah Amil Operasional, tetapi ditolak hapus / Hibah Operasional
        $this->actingAs($staffPlain)->get(route('admin.amil-operasional.index'))->assertOk();
        $this->actingAs($staffPlain)->get(route('admin.amil-operasional.create'))->assertOk();
        $this->actingAs($staffPlain)->get(route('admin.hibah-operasional.index'))->assertForbidden();

        $this->actingAs($staffPlain)->post(route('admin.amil-operasional.store'), [
            'tanggal' => '2026-05-01',
            'uraian' => 'INPUT OLEH STAFF RBAC',
            'penerima' => 'TOKO ATK',
            'sumber_amil' => AmilOperasional::SUMBER_INFAK,
            'kategori_sdm' => AmilOperasional::KATEGORI_NON_SDM,
            'nominal' => '150000',
        ])->assertRedirect(route('admin.amil-operasional.index'));

        $created = AmilOperasional::where('uraian', 'INPUT OLEH STAFF RBAC')->firstOrFail();
        $this->actingAs($staffPlain)->get(route('admin.amil-operasional.edit', $created))->assertForbidden();
        $this->actingAs($staffPlain)->delete(route('admin.amil-operasional.destroy', $created))->assertForbidden();
    }

    public function test_amil_operasional_crud_supports_decimals_audit_and_excel_roundtrip(): void
    {
        $superadmin = $this->superadmin();

        // Create
        $this->actingAs($superadmin)->post(route('admin.amil-operasional.store'), [
            'tanggal' => '2026-02-27',
            'uraian' => 'BIAYA ADMINISTRASI BANK - JATIM 017',
            'penerima' => 'BANK JATIM SYARIAH',
            'sumber_amil' => AmilOperasional::SUMBER_INFAK,
            'kategori_sdm' => AmilOperasional::KATEGORI_NON_SDM,
            'nominal' => '4421,94',
            'keterangan' => 'Auto debit bank',
        ])->assertRedirect(route('admin.amil-operasional.index'));

        $item = AmilOperasional::firstOrFail();
        $this->assertSame('4421.94', $item->nominal);
        $this->assertTrue(AuditLog::where('model_type', AmilOperasional::class)->where('model_id', $item->id)->where('action', 'created')->exists());

        // Index & Rekap
        $this->actingAs($superadmin)
            ->get(route('admin.amil-operasional.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('BIAYA ADMINISTRASI BANK - JATIM 017')
            ->assertSee('4.421,94');

        // Update
        $this->actingAs($superadmin)->put(route('admin.amil-operasional.update', $item), [
            'tanggal' => '2026-02-27',
            'uraian' => 'BIAYA ADMIN BANK JATIM SYARIAH (REVISI)',
            'penerima' => 'BANK JATIM SYARIAH',
            'sumber_amil' => AmilOperasional::SUMBER_ZAKAT,
            'kategori_sdm' => AmilOperasional::KATEGORI_SDM,
            'nominal' => '500000',
        ])->assertRedirect(route('admin.amil-operasional.index'));

        $item->refresh();
        $this->assertSame('ZAKAT', $item->sumber_amil);
        $this->assertSame('SDM', $item->kategori_sdm);

        // Export .xlsx & round-trip preview
        $exportRes = $this->actingAs($superadmin)->get(route('admin.amil-operasional.export'));
        $exportRes->assertOk();
        $this->assertValidXlsxBinary($exportRes->getContent());

        $tmpFile = tempnam(sys_get_temp_dir(), 'amil_rt_');
        $this->assertNotFalse($tmpFile);
        file_put_contents($tmpFile, $exportRes->getContent());
        $uploaded = new UploadedFile($tmpFile, 'amil.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($superadmin)
            ->post(route('admin.amil-operasional.import.preview'), ['file' => $uploaded])
            ->assertOk()
            ->assertSee('BIAYA ADMIN BANK JATIM SYARIAH (REVISI)');
        @unlink($tmpFile);

        // Delete (SoftDelete)
        $this->actingAs($superadmin)->delete(route('admin.amil-operasional.destroy', $item))
            ->assertRedirect(route('admin.amil-operasional.index'));
        $this->assertSoftDeleted('amil_operasionals', ['id' => $item->id]);
    }

    public function test_hibah_operasional_crud_tracks_kas_masuk_kas_keluar_saldo_and_excel_roundtrip(): void
    {
        $superadmin = $this->superadmin();

        // Kas Masuk (Penghimpunan) — kategori_sdm otomatis null
        $this->actingAs($superadmin)->post(route('admin.hibah-operasional.store'), [
            'jenis_transaksi' => HibahOperasional::JENIS_KAS_MASUK,
            'sumber_dana' => HibahOperasional::SUMBER_HIBAH,
            'tanggal' => '2026-04-22',
            'kategori_kegiatan' => 'KAS MASUK DANA HIBAH',
            'uraian' => 'KAS MASUK DANA HIBAH',
            'nama_penerima' => 'PEMERINTAH KOTA KEDIRI',
            'nominal' => '100.000.000',
            'kategori_sdm' => 'SDM', // harus terabaikan karena kas_masuk
        ])->assertRedirect(route('admin.hibah-operasional.index'));

        $masuk = HibahOperasional::firstOrFail();
        $this->assertNull($masuk->kategori_sdm);

        // Kas Keluar tanpa kategori_sdm ditolak validasi
        $this->actingAs($superadmin)->post(route('admin.hibah-operasional.store'), [
            'jenis_transaksi' => HibahOperasional::JENIS_KAS_KELUAR,
            'sumber_dana' => HibahOperasional::SUMBER_APBD,
            'tanggal' => '2026-07-01',
            'uraian' => 'BULAN JULI',
            'nominal' => '10000000',
        ])->assertSessionHasErrors('kategori_sdm');

        // Kas Keluar valid
        $this->actingAs($superadmin)->post(route('admin.hibah-operasional.store'), [
            'jenis_transaksi' => HibahOperasional::JENIS_KAS_KELUAR,
            'sumber_dana' => HibahOperasional::SUMBER_HIBAH,
            'tanggal' => '2026-07-01',
            'kategori_kegiatan' => 'HAK KEUANGAN AMIL',
            'sub_kegiatan' => 'PIMPINAN',
            'uraian' => 'BULAN JULI',
            'nama_penerima' => 'PIMPINAN BAZNAS KOTA KEDIRI',
            'nominal' => '10000000',
            'kategori_sdm' => HibahOperasional::KATEGORI_SDM,
        ])->assertRedirect(route('admin.hibah-operasional.index'));

        // Cek ringkasan saldo (100jt - 10jt = 90jt)
        $this->actingAs($superadmin)
            ->get(route('admin.hibah-operasional.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Rp 100.000.000')
            ->assertSee('Rp 10.000.000')
            ->assertSee('Rp 90.000.000');

        // Export .xlsx & round-trip parse
        $exportRes = $this->actingAs($superadmin)->get(route('admin.hibah-operasional.export'));
        $exportRes->assertOk();
        $this->assertValidXlsxBinary($exportRes->getContent());

        $tmpFile = tempnam(sys_get_temp_dir(), 'hibah_rt_');
        $this->assertNotFalse($tmpFile);
        file_put_contents($tmpFile, $exportRes->getContent());
        $parsed = app(HibahOperasionalExcelService::class)->parseXlsx($tmpFile);
        @unlink($tmpFile);

        $this->assertSame(2, $parsed['summary']['total_rows']);
        $this->assertSame(2, $parsed['summary']['duplicate_rows']);
        $this->assertSame(100000000.0, $parsed['summary']['total_masuk']);
        $this->assertSame(10000000.0, $parsed['summary']['total_keluar']);
    }

    public function test_imports_real_mas_soni_2026_excel_files_when_present(): void
    {
        $amilFile = 'C:/Users/ASUS/Downloads/DATA OPERASIONAL 2026.xlsx';
        $hibahFile = 'C:/Users/ASUS/Downloads/HIBAH OPERASIONAL 2026.xlsx';

        if (! is_file($amilFile) || ! is_file($hibahFile)) {
            $this->markTestSkipped('File Excel Mas Soni tidak tersedia di Downloads.');
        }

        $superadmin = $this->superadmin();

        $amilImport = app(AmilOperasionalExcelService::class)->importXlsx($amilFile, $superadmin->id);
        $this->assertSame(339, $amilImport['imported']);
        $this->assertSame(821515628.48, $amilImport['total_nominal']);

        // Import ulang dengan skipDuplicates=true tidak menduplikasi data
        $amilReimport = app(AmilOperasionalExcelService::class)->importXlsx($amilFile, $superadmin->id, true);
        $this->assertSame(0, $amilReimport['imported']);
        $this->assertSame(339, $amilReimport['skipped_duplicates']);

        $hibahImport = app(HibahOperasionalExcelService::class)->importXlsx($hibahFile, $superadmin->id);
        $this->assertSame(22, $hibahImport['imported']);
        $this->assertSame(100000000.0, $hibahImport['total_masuk']);
        $this->assertSame(100000000.0, $hibahImport['total_keluar']);
    }

    public function test_sidebar_grouping_pengaturan_visibility_and_queue_badges(): void
    {
        $superadmin = $this->superadmin();
        $staffPlain = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'amil_tipe' => AmilTipeEnum::BAZNAS,
            'is_active' => true,
            'permissions' => [],
        ]);

        // Saat antrean kosong, tidak ada badge yang dirender di sidebar
        $emptyRes = $this->actingAs($superadmin)->get(route('dashboard'));
        $emptyRes->assertOk();
        $emptyHtml = $emptyRes->getContent();
        $this->assertStringNotContainsString('data-sidebar-badge=', $emptyHtml);

        // Struktur grup & urutan menu sidebar Superadmin
        $this->assertMatchesRegularExpression('/<nav\b[\s\S]*?<\/nav>/', $emptyHtml);
        preg_match('/<nav\b[\s\S]*?<\/nav>/', $emptyHtml, $navMatch);
        $navHtml = $navMatch[0];

        $this->assertStringNotContainsString('Master &amp; Lainnya', $navHtml);
        $this->assertStringNotContainsString('Master & Lainnya', $navHtml);
        $this->assertStringNotContainsString('Profil Saya', $navHtml);
        // Profil Saya tetap tersedia di dropdown header kanan atas
        $emptyRes->assertSee(route('profile.edit'));

        $posManajemen = strpos($navHtml, 'Manajemen Data');
        $posProgram = strpos($navHtml, route('programs.index'));
        $posTransaksi = strpos($navHtml, 'Transaksi ZIS');
        $posOps = strpos($navHtml, 'Operasional Lembaga');
        $posPengaturan = strpos($navHtml, 'Pengaturan');
        $posAmil = strpos($navHtml, route('amils.index'));
        $posCms = strpos($navHtml, route('landing-cms.index'));
        $posAudit = strpos($navHtml, route('admin.audit-logs.index'));

        $this->assertNotFalse($posManajemen);
        $this->assertNotFalse($posProgram);
        $this->assertNotFalse($posTransaksi);
        $this->assertNotFalse($posOps);
        $this->assertNotFalse($posPengaturan);
        $this->assertNotFalse($posAmil);
        $this->assertNotFalse($posCms);
        $this->assertNotFalse($posAudit);

        $this->assertTrue($posManajemen < $posProgram && $posProgram < $posTransaksi);
        $this->assertTrue($posTransaksi < $posOps && $posOps < $posPengaturan);
        $this->assertTrue($posPengaturan < $posAmil && $posAmil < $posCms && $posCms < $posAudit);

        // Staff tanpa izin RBAC tidak melihat menu Program, Amil, CMS, Audit Log, maupun grup Pengaturan
        $staffRes = $this->actingAs($staffPlain)->get(route('dashboard'));
        $staffRes->assertOk();
        preg_match('/<nav\b[\s\S]*?<\/nav>/', $staffRes->getContent(), $staffNavMatch);
        $staffNav = $staffNavMatch[0];
        $this->assertStringNotContainsString(route('programs.index'), $staffNav);
        $this->assertStringNotContainsString(route('amils.index'), $staffNav);
        $this->assertStringNotContainsString(route('landing-cms.index'), $staffNav);
        $this->assertStringNotContainsString(route('admin.audit-logs.index'), $staffNav);
        $this->assertStringNotContainsString('Pengaturan', $staffNav);

        // Staff yang diberi izin VIEW_PROGRAMS melihat menu Program di dalam Manajemen Data
        $staffProgram = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'is_active' => true,
            'permissions' => [PermissionEnum::VIEW_PROGRAMS->value],
        ]);
        $staffProgramRes = $this->actingAs($staffProgram)->get(route('dashboard'));
        $staffProgramRes->assertOk();
        preg_match('/<nav\b[\s\S]*?<\/nav>/', $staffProgramRes->getContent(), $staffProgramNavMatch);
        $this->assertStringContainsString(route('programs.index'), $staffProgramNavMatch[0]);

        // Buat 1 data antrean untuk setiap kategori badge
        $program = Program::create(['nama' => 'Kediri Peduli Uji']);
        Permohonan::create([
            'reference_number' => 'PRQ-20261214-SIDE01',
            'nik' => '3571011205900011',
            'nama' => 'Pemohon Sidebar',
            'alamat' => 'Jl. Dhoho No. 1',
            'no_hp' => '081234567890',
            'program_id' => $program->id,
            'nominal_pengajuan' => 500000,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
        ]);

        Registration::create([
            'kode' => 'REG-MZK-20261214-SIDE01',
            'tipe' => 'muzaki',
            'kategori' => 'perorangan',
            'nik' => '3571011205900022',
            'data' => ['nama' => 'Calon Muzaki'],
            'status' => StatusRegistrasiEnum::PENDING_VERIFIKASI,
        ]);

        $upz = Muzaki::create([
            'nama' => 'UPZ Uji Sidebar',
            'jenis' => JenisMuzakiEnum::LEMBAGA,
            'no_hp' => '081299988877',
            'is_active' => true,
        ]);

        DonasiBatch::create([
            'uploaded_by' => $superadmin->id,
            'muzaki_upz_id' => $upz->id,
            'file_name' => 'batch-sidebar.xlsx',
            'file_path' => 'batch_kas_masuk/batch-sidebar.xlsx',
            'file_hash' => hash('sha256', 'batch-sidebar'),
            'total_rows' => 1,
            'total_transactions' => 1,
            'total_amount' => 250000,
            'status' => DonasiBatch::STATUS_PENDING,
        ]);

        Donasi::create([
            'muzaki_id' => $upz->id,
            'created_by' => $superadmin->id,
            'jumlah' => 250000,
            'jenis_dana' => JenisDanaEnum::ZAKAT_MAAL->value,
            'tanggal' => now()->toDateString(),
            'metode' => MetodePembayaranEnum::TRANSFER->value,
            'status' => DonationStatusEnum::APPROVED->value,
            'wa_sent_at' => null,
        ]);

        $queuedRes = $this->actingAs($superadmin)->get(route('dashboard'));
        $queuedRes->assertOk();
        $queuedHtml = $queuedRes->getContent();
        foreach (['permohonans', 'registrasi', 'batch', 'wa'] as $badgeKey) {
            $this->assertMatchesRegularExpression(
                '/data-sidebar-badge="' . preg_quote($badgeKey, '/') . '"[^>]*>\s*1\s*<\/span>/',
                $queuedHtml,
                "Badge {$badgeKey} harus tampil dengan angka 1."
            );
        }
    }
}
