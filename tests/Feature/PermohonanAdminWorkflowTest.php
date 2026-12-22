<?php

namespace Tests\Feature;

use App\Enums\AsnafEnum;
use App\Enums\BidangEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\KategoriMustahikEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPermohonanEnum;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\SuratPermohonan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermohonanAdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        return User::factory()->create([
            'role' => RoleEnum::SUPERADMIN,
            'is_active' => true,
        ]);
    }

    private function staffBidangDua(): User
    {
        return User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENDISTRIBUSIAN,
            'is_active' => true,
            'permissions' => BidangEnum::PENDISTRIBUSIAN->defaultPermissions(),
        ]);
    }

    private function readOnlyPermohonanViewer(): User
    {
        return User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENDISTRIBUSIAN,
            'is_active' => true,
            'permissions' => [PermissionEnum::VIEW_PERMOHONANS->value],
        ]);
    }

    public function test_index_supports_filters_sorting_wilayah_nominal_and_rbac_buttons(): void
    {
        $superadmin = $this->superadmin();
        $bidangDua = $this->staffBidangDua();
        $viewer = $this->readOnlyPermohonanViewer();

        $programSehat = Program::create(['nama' => 'Kediri Sehat', 'status' => 'aktif']);
        $programCerdas = Program::create(['nama' => 'Kediri Cerdas', 'status' => 'aktif']);

        $p1 = Permohonan::create([
            'reference_number' => 'PRQ-20261221-A01',
            'nik' => '3571011111110001',
            'nama' => 'Siti Mojoroto',
            'alamat' => 'Jl. KH Wachid Hasyim No. 1',
            'rt' => '02',
            'rw' => '05',
            'kelurahan' => 'KEL. LIRBOYO',
            'kecamatan' => 'KEC. MOJOROTO',
            'no_hp' => '081234567801',
            'program_id' => $programSehat->id,
            'nominal_pengajuan' => 1250000,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
        ]);

        $p2 = Permohonan::create([
            'reference_number' => 'PRQ-20261221-B02',
            'nik' => '3571022222220002',
            'nama' => 'Budi Kota',
            'alamat' => 'Jl. Banjaran II No. 8',
            'rt' => '01',
            'rw' => '03',
            'kelurahan' => 'KEL. BANJARAN',
            'kecamatan' => 'KEC. KOTA',
            'no_hp' => '081234567802',
            'program_id' => $programCerdas->id,
            'nominal_pengajuan' => 3500000,
            'status' => StatusPermohonanEnum::VERIFIED->value,
        ]);

        $p3 = Permohonan::create([
            'reference_number' => 'PRQ-20261221-C03',
            'nik' => '3571033333330003',
            'nama' => 'Wati Pesantren',
            'alamat' => 'Jl. Letjen Sutoyo No. 15',
            'rt' => '04',
            'rw' => '01',
            'kelurahan' => 'KEL. BANGSAL',
            'kecamatan' => 'KEC. PESANTREN',
            'no_hp' => '081234567803',
            'program_id' => $programSehat->id,
            'nominal_pengajuan' => 5000000,
            'nominal_disetujui' => 4500000,
            'status' => StatusPermohonanEnum::PROCESSED->value,
        ]);

        $this->actingAs($superadmin)
            ->post(route('admin.administrasi.arsip-surat.permohonan.pull-online'), [
                'permohonan_id' => $p2->id,
            ])
            ->assertRedirect(route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan']));

        // Tampilan index untuk superadmin menampilkan tombol arsip, wilayah, nominal, dan aksi
        $resAll = $this->actingAs($superadmin)->get(route('permohonans.index'))->assertOk();
        $resAll->assertSee('Arsip Permohonan Kantor')
            ->assertSee('+ Input Proposal Kantor')
            ->assertSee('Verifikasi')
            ->assertSee('Siti Mojoroto')
            ->assertSee('Budi Kota')
            ->assertSee('Wati Pesantren')
            ->assertSee('KEL. LIRBOYO')
            ->assertSee('KEC. MOJOROTO')
            ->assertSee('Rp 1.250.000')
            ->assertSee('Rp 3.500.000')
            ->assertSee('Rp 4.500.000');

        // Filter program_id
        $this->actingAs($superadmin)
            ->get(route('permohonans.index', ['program_id' => $programCerdas->id]))
            ->assertOk()
            ->assertSee('Budi Kota')
            ->assertDontSee('Siti Mojoroto')
            ->assertDontSee('Wati Pesantren');

        // Filter kecamatan
        $this->actingAs($superadmin)
            ->get(route('permohonans.index', ['kecamatan' => 'KEC. MOJOROTO']))
            ->assertOk()
            ->assertSee('Siti Mojoroto')
            ->assertDontSee('Budi Kota')
            ->assertDontSee('Wati Pesantren');

        // Filter status
        $this->actingAs($superadmin)
            ->get(route('permohonans.index', ['status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value]))
            ->assertOk()
            ->assertSee('Siti Mojoroto')
            ->assertDontSee('Budi Kota')
            ->assertDontSee('Wati Pesantren');

        // Pencarian nomor referensi
        $this->actingAs($superadmin)
            ->get(route('permohonans.index', ['q' => 'PRQ-20261221-C03']))
            ->assertOk()
            ->assertSee('Wati Pesantren')
            ->assertDontSee('Siti Mojoroto')
            ->assertDontSee('Budi Kota');

        // Urutkan berdasarkan nominal_pengajuan menurun
        $this->actingAs($superadmin)
            ->get(route('permohonans.index', ['sort' => 'nominal_pengajuan', 'dir' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['Wati Pesantren', 'Budi Kota', 'Siti Mojoroto']);

        // Bidang II boleh melihat/verifikasi permohonan, tapi tombol arsip surat kantor tidak tampil
        $resBidangDua = $this->actingAs($bidangDua)->get(route('permohonans.index'))->assertOk();
        $resBidangDua->assertSee('Verifikasi')
            ->assertDontSee('Arsip Permohonan Kantor')
            ->assertDontSee('+ Input Proposal Kantor');

        // Viewer tanpa VERIFY_PERMOHONANS hanya melihat Lihat Detail dan ditolak saat verifikasi
        $this->actingAs($viewer)
            ->get(route('permohonans.index'))
            ->assertOk()
            ->assertSee('Lihat Detail')
            ->assertDontSee('Arsip Permohonan Kantor');

        $this->actingAs($viewer)
            ->post(route('permohonans.verify', $p1), ['decision' => 'rejected'])
            ->assertForbidden();
    }

    public function test_show_displays_wilayah_and_office_archive_sync_workflow(): void
    {
        $superadmin = $this->superadmin();
        $program = Program::create(['nama' => 'Kediri Peduli', 'status' => 'aktif']);

        $permohonan = Permohonan::create([
            'reference_number' => 'PRQ-20261221-SHW1',
            'nik' => '3571011908910005',
            'nama' => 'Hendra Bandar',
            'alamat' => 'Jl. Veteran No. 12',
            'rt' => '04',
            'rw' => '07',
            'kelurahan' => 'KEL. BANDAR LOR',
            'kecamatan' => 'KEC. MOJOROTO',
            'kode_pos' => '64114',
            'no_hp' => '081234567895',
            'program_id' => $program->id,
            'nominal_pengajuan' => 2000000,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
        ]);

        $resBefore = $this->actingAs($superadmin)
            ->get(route('permohonans.show', $permohonan))
            ->assertOk();

        $resBefore->assertSee('Alamat & Wilayah')
            ->assertSee('Jl. Veteran No. 12')
            ->assertSee('KEL. BANDAR LOR')
            ->assertSee('KEC. MOJOROTO')
            ->assertSee('64114')
            ->assertSee('Belum Masuk Buku Arsip Permohonan Kantor')
            ->assertSee(route('admin.administrasi.arsip-surat.permohonan.pull-online'));

        $this->actingAs($superadmin)
            ->post(route('admin.administrasi.arsip-surat.permohonan.pull-online'), [
                'permohonan_id' => $permohonan->id,
            ])
            ->assertRedirect(route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan']));

        $surat = SuratPermohonan::where('permohonan_id', $permohonan->id)->firstOrFail();

        $this->actingAs($superadmin)
            ->get(route('permohonans.show', $permohonan))
            ->assertOk()
            ->assertSee('Tercatat di Arsip Permohonan Kantor')
            ->assertSee($surat->no_proposal);
    }

    public function test_verify_approved_with_auto_kas_keluar_persists_explicit_sumber_dana_and_asnaf(): void
    {
        $bidangDua = $this->staffBidangDua();
        $program = Program::create(['nama' => 'Kediri Takwa', 'status' => 'aktif']);

        $permohonan = Permohonan::create([
            'reference_number' => 'PRQ-20261221-VER1',
            'nik' => '3571011505900007',
            'nama' => 'Slamet Kampungdalem',
            'alamat' => 'Jl. Dhoho Gang III No. 4',
            'rt' => '02',
            'rw' => '06',
            'kelurahan' => 'KEL. KAMPUNGDALEM',
            'kecamatan' => 'KEC. KOTA',
            'kode_pos' => '64126',
            'no_hp' => '081299887766',
            'program_id' => $program->id,
            'nominal_pengajuan' => 3000000,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
        ]);

        $this->actingAs($bidangDua)
            ->post(route('permohonans.verify', $permohonan), [
                'decision' => 'approved',
                'nominal_disetujui' => 2750000,
                'kategori' => KategoriMustahikEnum::LAINNYA->value,
                'asnaf' => AsnafEnum::FISABILILLAH->value,
                'sumber_dana' => 'istt',
                'auto_kas_keluar' => '1',
            ])
            ->assertRedirect();

        $permohonan->refresh();
        $statusValue = $permohonan->status instanceof \BackedEnum
            ? $permohonan->status->value
            : $permohonan->status;

        $this->assertSame(StatusPermohonanEnum::PROCESSED->value, $statusValue);
        $this->assertSame(2750000.0, (float) $permohonan->nominal_disetujui);
        $this->assertNotNull($permohonan->mustahik_id);

        $mustahik = $permohonan->mustahik;
        $this->assertNotNull($mustahik);
        $this->assertSame('KEC. KOTA', $mustahik->kecamatan);
        $this->assertSame('KEL. KAMPUNGDALEM', $mustahik->kelurahan);
        $this->assertSame('02', $mustahik->rt);
        $this->assertSame('06', $mustahik->rw);

        $penyaluran = Penyaluran::where('mustahik_id', $mustahik->id)->firstOrFail();
        $this->assertSame('istt', $penyaluran->sumber_dana);
        $this->assertSame(AsnafEnum::FISABILILLAH, $penyaluran->asnaf);
        $this->assertSame(2750000.0, (float) $penyaluran->jumlah);
        $this->assertSame(DonationStatusEnum::APPROVED, $penyaluran->status);
    }

    public function test_convert_to_mustahik_preserves_kecamatan_kelurahan_rt_rw(): void
    {
        $bidangDua = $this->staffBidangDua();
        $program = Program::create(['nama' => 'Kediri Makmur', 'status' => 'aktif']);

        $permohonan = Permohonan::create([
            'reference_number' => 'PRQ-20261221-CNV1',
            'nik' => '3571032004850008',
            'nama' => 'Sutrisno Tinalan',
            'alamat' => 'Jl. Mayjend Panjaitan No. 20',
            'rt' => '05',
            'rw' => '09',
            'kelurahan' => 'KEL. TINALAN',
            'kecamatan' => 'KEC. PESANTREN',
            'kode_pos' => '64132',
            'no_hp' => '085712345678',
            'program_id' => $program->id,
            'nominal_pengajuan' => 1750000,
            'nominal_disetujui' => 1750000,
            'status' => StatusPermohonanEnum::APPROVED->value,
        ]);

        $this->actingAs($bidangDua)
            ->post(route('permohonans.convert', $permohonan), [
                'kategori' => KategoriMustahikEnum::FAKIR->value,
            ])
            ->assertRedirect();

        $permohonan->refresh();
        $statusValue = $permohonan->status instanceof \BackedEnum
            ? $permohonan->status->value
            : $permohonan->status;

        $this->assertSame(StatusPermohonanEnum::PROCESSED->value, $statusValue);
        $this->assertNotNull($permohonan->mustahik_id);

        $mustahik = $permohonan->mustahik;
        $this->assertNotNull($mustahik);
        $this->assertSame('KEC. PESANTREN', $mustahik->kecamatan);
        $this->assertSame('KEL. TINALAN', $mustahik->kelurahan);
        $this->assertSame('05', $mustahik->rt);
        $this->assertSame('09', $mustahik->rw);
    }
}
