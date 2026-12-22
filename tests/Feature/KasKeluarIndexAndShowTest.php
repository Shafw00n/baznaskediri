<?php

namespace Tests\Feature;

use App\Enums\AsnafEnum;
use App\Enums\BidangEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\KategoriMustahikEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusMustahikEnum;
use App\Models\Mustahik;
use App\Models\Penyaluran;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasKeluarIndexAndShowTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        return User::factory()->create([
            'role' => RoleEnum::SUPERADMIN,
            'is_active' => true,
        ]);
    }

    public function test_kas_keluar_index_and_show_support_rich_filters_summary_nrm_search_and_clean_text(): void
    {
        $superadmin = $this->superadmin();

        $programRutilahu = Program::create(['nama' => 'RUTILAHU', 'status' => 'aktif']);
        $programBeasiswa = Program::create(['nama' => 'Beasiswa', 'status' => 'aktif']);

        $m1 = Mustahik::create([
            'nrm' => '357130010001',
            'nama' => 'Siti Mojoroto',
            'nik' => '3571011001800001',
            'kecamatan' => 'KEC. MOJOROTO',
            'kelurahan' => 'KEL. LIRBOYO',
            'kategori' => KategoriMustahikEnum::FAKIR->value,
            'status' => StatusMustahikEnum::AKTIF->value,
        ]);

        $m2 = Mustahik::create([
            'nrm' => '357130010002',
            'nama' => 'Budi Kota',
            'nik' => '3571022002800002',
            'kecamatan' => 'KEC. KOTA',
            'kelurahan' => '12345',
            'kategori' => KategoriMustahikEnum::MISKIN->value,
            'status' => StatusMustahikEnum::AKTIF->value,
        ]);

        $p1 = Penyaluran::create([
            'mustahik_id' => $m1->id,
            'program_id' => $programRutilahu->id,
            'jumlah' => 1500000,
            'jenis_bantuan' => 'Bedah Rumah',
            'kategori_program' => 'RUTILAHU',
            'sumber_dana' => 'zakat',
            'asnaf' => AsnafEnum::FAKIR->value,
            'tanggal' => '2026-12-01',
            'status' => DonationStatusEnum::APPROVED->value,
        ]);

        Penyaluran::create([
            'mustahik_id' => $m2->id,
            'program_id' => $programBeasiswa->id,
            'jumlah' => 3000000,
            'jenis_bantuan' => 'Bantuan Biaya Sekolah',
            'kategori_program' => 'Beasiswa',
            'sumber_dana' => 'istt',
            'asnaf' => AsnafEnum::FISABILILLAH->value,
            'tanggal' => '2026-12-10',
            'status' => DonationStatusEnum::PENDING->value,
        ]);

        $resAll = $this->actingAs($superadmin)
            ->get(route('penyalurans.index'))
            ->assertOk();

        $resAll->assertSee('Daftar Transaksi Kas Keluar')
            ->assertSee('Jumlah Transaksi')
            ->assertSee('Total Penyaluran')
            ->assertSee('Disetujui')
            ->assertSee('Rp 4.500.000')
            ->assertSee('Rp 1.500.000')
            ->assertSee('Infak Sedekah Tidak Terikat (ISTT)')
            ->assertSee('Zakat')
            ->assertSee('RUTILAHU')
            ->assertSee('Beasiswa')
            ->assertSee('Asnaf Fakir')
            ->assertSee('Asnaf Fisabilillah')
            ->assertSee('KEL. LIRBOYO, KEC. MOJOROTO')
            ->assertSee('KEC. KOTA')
            ->assertSee('SPJ')
            ->assertSee('Kwitansi')
            ->assertDontSee('&bull;', false)
            ->assertDontSee('Z→A');

        // Filter sumber_dana
        $this->actingAs($superadmin)
            ->get(route('penyalurans.index', ['sumber_dana' => 'istt']))
            ->assertOk()
            ->assertSee('Budi Kota')
            ->assertDontSee('Siti Mojoroto');

        // Filter asnaf
        $this->actingAs($superadmin)
            ->get(route('penyalurans.index', ['asnaf' => AsnafEnum::FAKIR->value]))
            ->assertOk()
            ->assertSee('Siti Mojoroto')
            ->assertDontSee('Budi Kota');

        // Filter kategori_program
        $this->actingAs($superadmin)
            ->get(route('penyalurans.index', ['kategori_program' => 'Beasiswa']))
            ->assertOk()
            ->assertSee('Budi Kota')
            ->assertDontSee('Siti Mojoroto');

        // Filter status
        $this->actingAs($superadmin)
            ->get(route('penyalurans.index', ['status' => DonationStatusEnum::PENDING->value]))
            ->assertOk()
            ->assertSee('Budi Kota')
            ->assertDontSee('Siti Mojoroto');

        // Filter rentang tanggal
        $this->actingAs($superadmin)
            ->get(route('penyalurans.index', ['dari' => '2026-12-05', 'sampai' => '2026-12-15']))
            ->assertOk()
            ->assertSee('Budi Kota')
            ->assertDontSee('Siti Mojoroto');

        // Cari berdasarkan NRM terenkripsi (nrm_hash)
        $this->actingAs($superadmin)
            ->get(route('penyalurans.index', ['search' => '357130010001']))
            ->assertOk()
            ->assertSee('Siti Mojoroto')
            ->assertDontSee('Budi Kota');

        // Cari berdasarkan nomor transaksi berformat dd/mm/yy/kk/1/...
        $txCode = '01/12/26/kk/1/' . str_pad((string) $p1->id, 7, '0', STR_PAD_LEFT);
        $this->actingAs($superadmin)
            ->get(route('penyalurans.index', ['search' => $txCode]))
            ->assertOk()
            ->assertSee('Siti Mojoroto')
            ->assertDontSee('Budi Kota');

        // Sorting jumlah menurun
        $this->actingAs($superadmin)
            ->get(route('penyalurans.index', ['sort' => 'jumlah', 'dir' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['Budi Kota', 'Siti Mojoroto']);

        // Detail view menampilkan program, sumber dana, asnaf, NRM, dan tombol SPJ/Kwitansi
        $this->actingAs($superadmin)
            ->get(route('penyalurans.show', $p1))
            ->assertOk()
            ->assertSee('Detail Transaksi Kas Keluar')
            ->assertSee('RUTILAHU')
            ->assertSee('Zakat, Asnaf Fakir')
            ->assertSee('NRM 357130010001')
            ->assertSee('Cetak SPJ')
            ->assertSee('Cetak Kwitansi');
    }

    public function test_kas_keluar_rbac_hides_export_and_edit_without_permissions(): void
    {
        $bidangTiga = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PERENCANAAN_KEUANGAN,
            'is_active' => true,
            'permissions' => BidangEnum::PERENCANAAN_KEUANGAN->defaultPermissions(),
        ]);

        $viewOnly = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENDISTRIBUSIAN,
            'is_active' => true,
            'permissions' => [PermissionEnum::VIEW_PENYALURAN->value],
        ]);

        $mustahik = Mustahik::create([
            'nrm' => '357130010099',
            'nama' => 'Contoh Mustahik',
            'kategori' => KategoriMustahikEnum::MISKIN->value,
            'status' => StatusMustahikEnum::AKTIF->value,
        ]);

        Penyaluran::create([
            'mustahik_id' => $mustahik->id,
            'jumlah' => 500000,
            'jenis_bantuan' => 'Sembako',
            'kategori_program' => 'Kediri Peduli',
            'sumber_dana' => 'zakat',
            'asnaf' => AsnafEnum::MISKIN->value,
            'tanggal' => '2026-12-15',
            'status' => DonationStatusEnum::APPROVED->value,
        ]);

        // Bidang III boleh melihat + ekspor, tidak boleh tambah/edit
        $this->actingAs($bidangTiga)
            ->get(route('penyalurans.index'))
            ->assertOk()
            ->assertSee('Export SIMBA (.xlsx)')
            ->assertDontSee('Tambah Penyaluran')
            ->assertDontSee('Import Excel')
            ->assertDontSee('title="Edit penyaluran"', false);

        // Staff hanya VIEW_PENYALURAN tidak melihat Export maupun Edit
        $this->actingAs($viewOnly)
            ->get(route('penyalurans.index'))
            ->assertOk()
            ->assertDontSee('Export SIMBA (.xlsx)')
            ->assertDontSee('title="Edit penyaluran"', false);
    }
}
