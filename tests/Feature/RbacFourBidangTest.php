<?php

namespace Tests\Feature;

use App\Enums\BidangEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPermohonanEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Models\AmilOperasional;
use App\Models\Donasi;
use App\Models\HibahOperasional;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacFourBidangTest extends TestCase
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

    private function amilBidang(BidangEnum $bidang): User
    {
        return User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => $bidang,
            'is_active' => true,
            'permissions' => $bidang->defaultPermissions(),
        ]);
    }

    public function test_data_amil_excludes_upz_and_mustahik_and_enforces_admin_hierarchy(): void
    {
        $superadmin = $this->superadmin();
        $adminA = User::factory()->create(['name' => 'Admin Pertama', 'role' => RoleEnum::ADMIN, 'is_active' => true]);
        $adminB = User::factory()->create(['name' => 'Admin Kedua', 'role' => RoleEnum::ADMIN, 'is_active' => true]);
        $staff = User::factory()->create([
            'name' => 'Staf Pengumpulan',
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENGUMPULAN,
            'is_active' => true,
            'permissions' => BidangEnum::PENGUMPULAN->defaultPermissions(),
        ]);
        $upz = User::factory()->create(['name' => 'Mitra UPZ Kecamatan', 'role' => RoleEnum::MUZAKI_UPZ, 'is_active' => true]);
        $mustahik = User::factory()->create(['name' => 'Akun Mustahik Portal', 'role' => RoleEnum::MUSTAHIK, 'is_active' => true]);

        // Data Amil hanya menampilkan admin & staff internal — UPZ & Mustahik tidak boleh muncul
        $res = $this->actingAs($superadmin)->get(route('amils.index'));
        $res->assertOk()
            ->assertSee('Admin Pertama')
            ->assertSee('Staf Pengumpulan')
            ->assertDontSee('Mitra UPZ Kecamatan')
            ->assertDontSee('Akun Mustahik Portal');

        // Filter berdasarkan Bidang bekerja
        $this->actingAs($superadmin)
            ->get(route('amils.index', ['bidang' => BidangEnum::PENDISTRIBUSIAN->value]))
            ->assertOk()
            ->assertDontSee('Staf Pengumpulan');

        // Akses langsung edit/update/hapus akun non-amil atau superadmin ditolak 403
        foreach ([$superadmin, $upz, $mustahik] as $protectedTarget) {
            $this->actingAs($superadmin)->get(route('amils.edit', $protectedTarget))->assertForbidden();
            $this->actingAs($superadmin)->delete(route('amils.destroy', $protectedTarget))->assertForbidden();
        }

        // Admin biasa tidak boleh mengedit/menghapus sesama Admin dan tidak boleh menaikkan Staff ke Admin
        $this->actingAs($adminA)->get(route('amils.edit', $adminB))->assertForbidden();
        $this->actingAs($adminA)->put(route('amils.update', $adminB), [
            'name' => 'Hijacked',
            'email' => $adminB->email,
        ])->assertForbidden();
        $this->actingAs($adminA)->delete(route('amils.destroy', $adminB))->assertForbidden();

        $this->actingAs($adminA)->post(route('amils.store'), [
            'name' => 'Percobaan Admin',
            'email' => 'percobaan.admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => RoleEnum::ADMIN->value,
            'bidang' => BidangEnum::PENGUMPULAN->value,
        ])->assertRedirect(route('amils.index'));
        $this->assertSame(RoleEnum::STAFF, User::where('email', 'percobaan.admin@example.com')->firstOrFail()->role);

        // Superadmin dapat membuat akun dengan role Admin secara sah dan memfilter checkbox dengan implied view_*
        $this->actingAs($superadmin)->post(route('amils.store'), [
            'name' => 'Manajer Bidang',
            'email' => 'manajer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => RoleEnum::ADMIN->value,
            'bidang' => BidangEnum::ADMINISTRASI_SDM_UMUM->value,
        ])->assertRedirect(route('amils.index'));
        $this->assertSame(RoleEnum::ADMIN, User::where('email', 'manajer@example.com')->firstOrFail()->role);
    }

    public function test_four_bidang_strict_isolation_and_implied_view_permissions(): void
    {
        $superadmin = $this->superadmin();
        $bidang1 = $this->amilBidang(BidangEnum::PENGUMPULAN);
        $bidang2 = $this->amilBidang(BidangEnum::PENDISTRIBUSIAN);
        $bidang3 = $this->amilBidang(BidangEnum::PERENCANAAN_KEUANGAN);
        $bidang4 = $this->amilBidang(BidangEnum::ADMINISTRASI_SDM_UMUM);

        $program = Program::create(['nama' => 'Program Uji Bidang', 'status' => 'aktif']);
        $muzaki = Muzaki::create(['nama' => 'Muzaki Uji', 'jenis' => 'individu']);
        $mustahik = Mustahik::create(['nama' => 'Mustahik Uji', 'kategori' => 'fakir', 'status' => 'aktif']);
        $donasi = Donasi::create([
            'muzaki_id' => $muzaki->id,
            'jumlah' => 250000,
            'jenis_dana' => 'zakat_maal',
            'tanggal' => now()->toDateString(),
        ]);
        $penyaluran = Penyaluran::create([
            'mustahik_id' => $mustahik->id,
            'jumlah' => 100000,
            'jenis_bantuan' => 'santunan',
            'tanggal' => now()->toDateString(),
        ]);
        $permohonan = Permohonan::create([
            'reference_number' => 'PRQ-20261214-RBAC01',
            'nik' => '3571011205900077',
            'nama' => 'Pemohon Uji',
            'alamat' => 'Jl. Dhoho No. 10',
            'no_hp' => '081234567891',
            'program_id' => $program->id,
            'nominal_pengajuan' => 300000,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
        ]);
        $registration = Registration::create([
            'kode' => 'REG-MZK-20261214-RBAC01',
            'tipe' => 'muzaki',
            'kategori' => 'perorangan',
            'nik' => '3571011205900088',
            'data' => ['nama' => 'Pendaftar Uji'],
            'status' => StatusRegistrasiEnum::PENDING_VERIFIKASI,
        ]);

        // Bidang I (Pengumpulan): akses Muzakki, Kas Masuk, Batch, WA, Laporan; terisolasi dari Bidang II & IV
        $this->actingAs($bidang1)->get(route('muzakis.index'))->assertOk();
        $this->actingAs($bidang1)->get(route('muzakis.create'))->assertOk();
        $this->actingAs($bidang1)->get(route('donasis.index'))->assertOk();
        $this->actingAs($bidang1)->get(route('donasis.show', $donasi))->assertOk();
        $this->actingAs($bidang1)->get(route('admin.kas-masuk-batch.index'))->assertOk();
        $this->actingAs($bidang1)->get(route('admin.wa-kontrol'))->assertOk();
        $this->actingAs($bidang1)->get(route('laporan.index'))->assertOk();

        $this->actingAs($bidang1)->get(route('mustahiks.index'))->assertForbidden();
        $this->actingAs($bidang1)->get(route('penyalurans.index'))->assertForbidden();
        $this->actingAs($bidang1)->get(route('penyalurans.export'))->assertForbidden();
        $this->actingAs($bidang1)->get(route('permohonans.index'))->assertForbidden();
        $this->actingAs($bidang1)->get(route('verifikasi.registrasi.index'))->assertForbidden();
        $this->actingAs($bidang1)->get(route('admin.amil-operasional.index'))->assertForbidden();
        $this->actingAs($bidang1)->get(route('admin.hibah-operasional.index'))->assertForbidden();
        $this->actingAs($bidang1)->get(route('programs.index'))->assertForbidden();

        // Bidang II (Pendistribusian): akses Mustahik, Kas Keluar, Permohonan, Program (view); terisolasi dari Kas Masuk & Operasional
        $this->actingAs($bidang2)->get(route('mustahiks.index'))->assertOk();
        $this->actingAs($bidang2)->get(route('penyalurans.index'))->assertOk();
        $this->actingAs($bidang2)->get(route('permohonans.index'))->assertOk();
        $this->actingAs($bidang2)->get(route('permohonans.show', $permohonan))->assertOk();
        $this->actingAs($bidang2)->get(route('programs.index'))->assertOk();
        $this->actingAs($bidang2)->get(route('laporan.index'))->assertOk();

        $this->actingAs($bidang2)->get(route('muzakis.index'))->assertForbidden();
        $this->actingAs($bidang2)->get(route('donasis.index'))->assertForbidden();
        $this->actingAs($bidang2)->get(route('donasis.export'))->assertForbidden();
        $this->actingAs($bidang2)->get(route('laporan.export'))->assertForbidden();
        $this->actingAs($bidang2)->get(route('admin.kas-masuk-batch.index'))->assertForbidden();
        $this->actingAs($bidang2)->get(route('admin.amil-operasional.index'))->assertForbidden();

        // Bidang III (Perencanaan & Keuangan): read-only seluruh aliran kas + ekspor laporan, tanpa hak mutasi CRUD
        foreach ([
            'muzakis.index',
            'mustahiks.index',
            'programs.index',
            'donasis.index',
            'penyalurans.index',
            'admin.amil-operasional.index',
            'admin.hibah-operasional.index',
            'laporan.index',
        ] as $routeName) {
            $this->actingAs($bidang3)->get(route($routeName))->assertOk();
        }
        $this->actingAs($bidang3)->get(route('muzakis.create'))->assertForbidden();
        $this->actingAs($bidang3)->get(route('donasis.create'))->assertForbidden();
        $this->actingAs($bidang3)->get(route('penyalurans.create'))->assertForbidden();
        $this->actingAs($bidang3)->get(route('admin.amil-operasional.create'))->assertForbidden();
        $this->actingAs($bidang3)->get(route('admin.hibah-operasional.create'))->assertForbidden();

        // Bidang IV (Administrasi, SDM & Umum): Operasional Lembaga, Permohonan, Registrasi; terisolasi dari Muzakki/Mustahik
        $this->actingAs($bidang4)->get(route('admin.amil-operasional.index'))->assertOk();
        $this->actingAs($bidang4)->get(route('admin.hibah-operasional.index'))->assertOk();
        $this->actingAs($bidang4)->get(route('permohonans.index'))->assertOk();
        $this->actingAs($bidang4)->get(route('verifikasi.registrasi.index'))->assertOk();
        $this->actingAs($bidang4)->get(route('verifikasi.registrasi.show', $registration))->assertOk();
        $this->actingAs($bidang4)->get(route('laporan.index'))->assertOk();

        $this->actingAs($bidang4)->get(route('muzakis.index'))->assertForbidden();
        $this->actingAs($bidang4)->get(route('mustahiks.index'))->assertForbidden();
        $this->actingAs($bidang4)->get(route('donasis.index'))->assertForbidden();
        $this->actingAs($bidang4)->get(route('penyalurans.index'))->assertForbidden();

        // Sidebar Bidang I hanya menampilkan grup yang diizinkan (tanpa Operasional Lembaga & Pengaturan)
        $sidebarHtml = $this->actingAs($bidang1)->get(route('dashboard'))->assertOk()->getContent();
        preg_match('/<nav\b[\s\S]*?<\/nav>/', $sidebarHtml, $navMatch);
        $nav1 = $navMatch[0];
        $this->assertStringContainsString(route('muzakis.index'), $nav1);
        $this->assertStringContainsString(route('donasis.index'), $nav1);
        $this->assertStringNotContainsString(route('mustahiks.index'), $nav1);
        $this->assertStringNotContainsString(route('penyalurans.index'), $nav1);
        $this->assertStringNotContainsString('Operasional Lembaga', $nav1);

        // Backend otomatis menambahkan izin view_* saat hanya action permission yang dikirim, dan Policy delete_* menghormati izin Staff
        $staffHapus = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENGUMPULAN,
            'is_active' => true,
            'permissions' => [],
        ]);
        $this->actingAs($superadmin)->put(route('amils.update', $staffHapus), [
            'name' => $staffHapus->name,
            'email' => $staffHapus->email,
            'role' => RoleEnum::STAFF->value,
            'bidang' => BidangEnum::PENGUMPULAN->value,
            'is_active' => '1',
            'permissions' => [
                PermissionEnum::DELETE_DONASI->value,
                PermissionEnum::DELETE_PENYALURAN->value,
                PermissionEnum::DELETE_MUSTAHIK->value,
            ],
        ])->assertRedirect(route('amils.index'));

        $staffHapus->refresh();
        $this->assertTrue($staffHapus->hasPermission(PermissionEnum::VIEW_DONASI));
        $this->assertTrue($staffHapus->hasPermission(PermissionEnum::VIEW_PENYALURAN));
        $this->assertTrue($staffHapus->hasPermission(PermissionEnum::VIEW_MUSTAHIKS));
        $this->assertTrue($staffHapus->can('delete', $donasi));
        $this->assertTrue($staffHapus->can('delete', $penyaluran));
        $this->assertTrue($staffHapus->can('delete', $mustahik));
        $this->assertFalse($staffHapus->can('create', Muzaki::class));
    }

    public function test_deleting_amil_with_transaction_history_falls_back_to_soft_delete_via_post_spoof(): void
    {
        $superadmin = $this->superadmin();
        $staffWithHistory = $this->amilBidang(BidangEnum::PENGUMPULAN);

        $muzaki = Muzaki::create(['nama' => 'Muzaki FK Guard', 'jenis' => 'individu']);
        Donasi::create([
            'muzaki_id' => $muzaki->id,
            'created_by' => $staffWithHistory->id,
            'jumlah' => 150000,
            'jenis_dana' => 'zakat_maal',
            'tanggal' => now()->toDateString(),
        ]);

        // Simulasikan submit form konfirmasi hapus (POST + _method=DELETE)
        $this->actingAs($superadmin)
            ->post(route('amils.destroy', $staffWithHistory), ['_method' => 'DELETE'])
            ->assertRedirect(route('amils.index'));

        $this->assertSoftDeleted('users', ['id' => $staffWithHistory->id]);
        $this->assertDatabaseHas('users', [
            'id' => $staffWithHistory->id,
            'is_active' => 0,
        ]);
    }

    public function test_mustahik_and_muzaki_index_hide_export_and_transaction_buttons_without_permissions(): void
    {
        $bidang2 = $this->amilBidang(BidangEnum::PENDISTRIBUSIAN);
        $bidang3 = $this->amilBidang(BidangEnum::PERENCANAAN_KEUANGAN);

        $mustahik = Mustahik::create([
            'nama' => 'Mustahik Uji Tombol',
            'nik' => '3571011203850091',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);
        $muzaki = Muzaki::create([
            'nama' => 'Muzaki Uji Tombol',
            'jenis' => 'individu',
            'is_active' => true,
        ]);

        // Bidang II punya CREATE_PENYALURAN tapi tidak punya EXPORT_DATA: tidak melihat tombol Export SIMBA / Excel Lengkap
        $res2 = $this->actingAs($bidang2)->get(route('mustahiks.index'))->assertOk();
        $res2->assertDontSee('Export SIMBA (.xlsx)')
            ->assertDontSee('Excel Lengkap')
            ->assertSee('Terima Dana')
            ->assertSee('MPZIS')
            ->assertDontSee('actionSelectMustahik');

        // Bidang III punya VIEW_MUSTAHIKS, VIEW_MUZAKIS & EXPORT_DATA (read-only): melihat ekspor, tapi tidak melihat tombol buat transaksi
        $res3Mustahik = $this->actingAs($bidang3)->get(route('mustahiks.index'))->assertOk();
        $res3Mustahik->assertSee('Export SIMBA (.xlsx)')
            ->assertSee('Excel Lengkap')
            ->assertDontSee('Import Excel')
            ->assertDontSee('+ Registrasi')
            ->assertDontSee('Terima Dana')
            ->assertDontSee('MPZIS');

        $res3Muzaki = $this->actingAs($bidang3)->get(route('muzakis.index'))->assertOk();
        $res3Muzaki->assertSee('Export to Excel')
            ->assertDontSee('+ Registrasi')
            ->assertDontSee('Catat ZIS');
    }
}
