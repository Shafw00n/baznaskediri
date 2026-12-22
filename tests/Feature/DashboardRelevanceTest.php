<?php

namespace Tests\Feature;

use App\Enums\AsnafEnum;
use App\Enums\BidangEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\KategoriMustahikEnum;
use App\Enums\MetodePembayaranEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusMustahikEnum;
use App\Enums\StatusPermohonanEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Models\AmilOperasional;
use App\Models\Aset;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\HibahOperasional;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\Registration;
use App\Models\SuratMasuk;
use App\Models\SuratPermohonan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRelevanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_period_filter_keeps_kpi_and_asnaf_consistent_and_shows_all_queues(): void
    {
        $superadmin = User::factory()->create([
            'role' => RoleEnum::SUPERADMIN,
            'is_active' => true,
        ]);

        $upzUser = User::factory()->create([
            'name' => 'Drs. H. Ahmad Fauzi, M.Pd',
            'role' => RoleEnum::MUZAKI_UPZ,
            'is_active' => true,
        ]);

        $muzaki = Muzaki::create([
            'nama' => 'Drs. H. Ahmad Fauzi, M.Pd',
            'jenis' => JenisMuzakiEnum::INDIVIDU,
            'no_hp' => '081234567890',
            'is_active' => true,
        ]);

        $upz = Muzaki::create([
            'nama' => 'UPZ Dinas Pendidikan',
            'jenis' => JenisMuzakiEnum::LEMBAGA,
            'is_active' => true,
        ]);

        // Buat 3 mustahik aktif, tetapi hanya 1 yang menerima penyaluran tahun ini
        $recipientCurrent = Mustahik::create([
            'nama' => 'Mustahik Penerima Kini',
            'kategori' => KategoriMustahikEnum::FAKIR,
            'status' => StatusMustahikEnum::AKTIF,
        ]);
        $recipientLastYear = Mustahik::create([
            'nama' => 'Mustahik Tahun Lalu',
            'kategori' => KategoriMustahikEnum::MISKIN,
            'status' => StatusMustahikEnum::AKTIF,
        ]);
        Mustahik::create([
            'nama' => 'Mustahik Belum Disalurkan',
            'kategori' => KategoriMustahikEnum::MISKIN,
            'status' => StatusMustahikEnum::AKTIF,
        ]);

        // Donasi approved tahun ini + 1 pending mandiri dari UPZ user (created_by = akun donatur sendiri)
        Donasi::create([
            'muzaki_id' => $muzaki->id,
            'created_by' => $superadmin->id,
            'verified_by' => $superadmin->id,
            'jumlah' => 3900000,
            'jenis_dana' => JenisDanaEnum::ZAKAT_MAAL->value,
            'tanggal' => now()->toDateString(),
            'metode' => MetodePembayaranEnum::TRANSFER->value,
            'status' => DonationStatusEnum::APPROVED->value,
        ]);

        Donasi::create([
            'muzaki_id' => $muzaki->id,
            'created_by' => $upzUser->id,
            'jumlah' => 100000,
            'jenis_dana' => JenisDanaEnum::ISTT->value,
            'tanggal' => now()->toDateString(),
            'metode' => MetodePembayaranEnum::MIDTRANS->value,
            'status' => DonationStatusEnum::PENDING->value,
        ]);

        // Penyaluran tahun ini: Rp 500.000 Fakir, tahun lalu: Rp 278.000.000 Miskin
        Penyaluran::create([
            'mustahik_id' => $recipientCurrent->id,
            'jumlah' => 500000,
            'asnaf' => AsnafEnum::FAKIR->value,
            'jenis_bantuan' => 'Santunan Fakir',
            'tanggal' => now()->toDateString(),
            'status' => DonationStatusEnum::APPROVED->value,
            'verified_by' => $superadmin->id,
        ]);

        Penyaluran::create([
            'mustahik_id' => $recipientLastYear->id,
            'jumlah' => 278000000,
            'asnaf' => AsnafEnum::MISKIN->value,
            'jenis_bantuan' => 'Bantuan Miskin',
            'tanggal' => now()->subYear()->toDateString(),
            'status' => DonationStatusEnum::APPROVED->value,
            'verified_by' => $superadmin->id,
        ]);

        // Antrean batch, registrasi, permohonan
        $program = Program::create(['nama' => 'Kediri Peduli']);
        Permohonan::create([
            'reference_number' => 'PRQ-20261221-DASH1',
            'nik' => '3571011205900099',
            'nama' => 'Pemohon Dash',
            'alamat' => 'Jl. Dhoho',
            'no_hp' => '081234567891',
            'program_id' => $program->id,
            'nominal_pengajuan' => 500000,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
        ]);
        Registration::create([
            'kode' => 'REG-20261221-DASH1',
            'tipe' => 'muzaki',
            'kategori' => 'perorangan',
            'nik' => '3571011205900088',
            'data' => ['nama' => 'Calon Muzaki Dash'],
            'status' => StatusRegistrasiEnum::PENDING_VERIFIKASI,
        ]);
        DonasiBatch::create([
            'uploaded_by' => $upzUser->id,
            'muzaki_upz_id' => $upz->id,
            'file_name' => 'batch.xlsx',
            'file_path' => 'batch_kas_masuk/batch.xlsx',
            'file_hash' => hash('sha256', 'dash-batch'),
            'total_rows' => 1,
            'total_transactions' => 1,
            'total_amount' => 100000,
            'status' => DonasiBatch::STATUS_PENDING,
        ]);

        // Modul operasional & administrasi
        AmilOperasional::create([
            'tanggal' => now()->toDateString(),
            'uraian' => 'ATK Kantor',
            'penerima' => 'Toko ATK',
            'sumber_amil' => AmilOperasional::SUMBER_INFAK,
            'kategori_sdm' => AmilOperasional::KATEGORI_NON_SDM,
            'nominal' => 450000,
        ]);
        HibahOperasional::create([
            'jenis_transaksi' => HibahOperasional::JENIS_KAS_MASUK,
            'sumber_dana' => HibahOperasional::SUMBER_HIBAH,
            'tanggal' => now()->toDateString(),
            'uraian' => 'Pencairan Hibah',
            'nominal' => 50000000,
        ]);
        SuratMasuk::create([
            'no_agenda' => 1,
            'status_proses' => 'SUDAH',
            'tanggal_penerimaan' => now()->toDateString(),
            'asal_surat' => 'Pemkot Kediri',
            'perihal' => 'Koordinasi',
        ]);
        Aset::create([
            'no_urut' => '0001',
            'no_aset' => '0001/KOM/01/04/03/HBH/2026',
            'nama_barang' => 'PC Kerja',
            'kategori_aset_kode' => '01',
            'kategori_aset' => 'Aset Tetap (AT)',
            'kelompok_barang_kode' => '04',
            'kelompok_barang' => 'Inventaris Kantor',
            'jenis_barang_kode' => '03',
            'jenis_barang' => 'Komputer',
            'type_barang_kode' => 'KOM',
            'golongan_barang' => 'CPU Kantor',
            'sumber_dana_kode' => 'HBH',
            'sumber_dana' => 'APBD / Hibah Kota Kediri',
            'harga' => 10000000,
            'tahun' => 2026,
            'kondisi' => 'Baik',
        ]);

        // Default periode tahun_ini: hanya data 2026 yang dihitung (KPI & Asnaf = Rp 500.000 Fakir, sinkron)
        $resYear = $this->actingAs($superadmin)->get(route('dashboard'))->assertOk();
        $resYear->assertSee('Rp 3.900.000')
            ->assertSee('Rp 500.000')
            ->assertSee('100% (Rp 500.000)')
            ->assertDontSee('100% (Rp 278.000.000)')
            ->assertSee('mustahik penerima', false)
            ->assertSee('Batch kas masuk UPZ')
            ->assertSee('Verifikasi registrasi portal')
            ->assertSee('Antrean kontrol WA donatur')
            ->assertSee('Portal UPZ (Mandiri)')
            ->assertSee('Operasional Lembaga &amp; Administrasi', false)
            ->assertSee('Rp 450.000')
            ->assertSee('Rp 50.000.000')
            ->assertSee('Rp 10.000.000');

        // Verifikasi viewData lebih presisi
        $viewDash = $resYear->viewData('dashboard');
        $this->assertSame(500000.0, $viewDash['zis']['totalPenyaluran']);
        $this->assertSame(1, $viewDash['zis']['mustahikTerbantu']);
        $this->assertSame(1, $viewDash['zis']['muzakiPerorangan']);
        $this->assertSame(1, $viewDash['zis']['muzakiLembaga']);
        $this->assertSame(3, $viewDash['zis']['totalMustahikAktif']);
        $this->assertCount(1, $viewDash['asnafDistribution']);
        $this->assertSame('Fakir', $viewDash['asnafDistribution'][0]['label']);
        $this->assertSame(500000.0, $viewDash['asnafDistribution'][0]['amount']);
        $this->assertSame(5, $viewDash['queues']['total']); // 1 permohonan + 1 donasi pending + 1 batch + 1 registrasi + 1 wa

        // Saat periode = semua, angka Dana Disalurkan & Asnaf konsisten Rp 278.500.000
        $resAll = $this->actingAs($superadmin)->get(route('dashboard', ['periode' => 'semua']))->assertOk();
        $resAll->assertSee('Rp 278.500.000')
            ->assertSee('Rp 278.000.000');
        $allDash = $resAll->viewData('dashboard');
        $this->assertSame(278500000.0, $allDash['zis']['totalPenyaluran']);
        $this->assertSame(2, $allDash['zis']['mustahikTerbantu']);
    }

    public function test_dashboard_adapts_sections_per_bidang_rbac(): void
    {
        $bidang1 = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENGUMPULAN,
            'is_active' => true,
            'permissions' => BidangEnum::PENGUMPULAN->defaultPermissions(),
        ]);

        $bidang4 = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::ADMINISTRASI_SDM_UMUM,
            'is_active' => true,
            'permissions' => BidangEnum::ADMINISTRASI_SDM_UMUM->defaultPermissions(),
        ]);

        SuratPermohonan::create([
            'no_proposal' => '001',
            'status_selesai' => 'BELUM',
            'kategori_proposal' => 'PERORANGAN',
            'nama_diusulkan' => 'Bu Siti Bidang 4',
            'program_nama' => 'Kediri Peduli',
            'tanggal_masuk' => now()->toDateString(),
            'nominal' => 2500000,
            'keterangan' => 'In Progress',
        ]);

        // Bidang I melihat ZIS & Batch UPZ, tetapi tidak melihat Operasional/Arsip/Aset
        $res1 = $this->actingAs($bidang1)->get(route('dashboard'))->assertOk();
        $res1->assertSee('Zakat &amp; Infak Terkumpul', false)
            ->assertSee('Batch kas masuk UPZ')
            ->assertDontSee('Operasional Lembaga &amp; Administrasi', false)
            ->assertDontSee('Inventaris Aset');

        // Bidang IV fokus ke Operasional, Arsip Surat, Aset & Proposal Terbaru, tanpa tombol Tambah Penerimaan/Penyaluran ZIS
        $res4 = $this->actingAs($bidang4)->get(route('dashboard'))->assertOk();
        $res4->assertSee('Operasional Lembaga &amp; Administrasi', false)
            ->assertSee('Arsip Surat Permohonan Terbaru')
            ->assertSee('Bu Siti Bidang 4')
            ->assertDontSee('+ Tambah Penerimaan')
            ->assertDontSee('+ Tambah Penyaluran');
    }
}
