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
use App\Models\AmilOperasional;
use App\Models\Aset;
use App\Models\Donasi;
use App\Models\HibahOperasional;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratPermohonan;
use App\Models\User;
use App\Support\SimpleXlsxReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportBidangTest extends TestCase
{
    use RefreshDatabase;

    public function test_laporan_adapts_tabs_per_bidang_and_enforces_module_export_rbac(): void
    {
        $superadmin = User::factory()->create(['role' => RoleEnum::SUPERADMIN, 'is_active' => true]);
        $bidang1 = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENGUMPULAN,
            'is_active' => true,
            'permissions' => BidangEnum::PENGUMPULAN->defaultPermissions(),
        ]);
        $bidang2 = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENDISTRIBUSIAN,
            'is_active' => true,
            'permissions' => BidangEnum::PENDISTRIBUSIAN->defaultPermissions(),
        ]);
        $bidang3 = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PERENCANAAN_KEUANGAN,
            'is_active' => true,
            'permissions' => BidangEnum::PERENCANAAN_KEUANGAN->defaultPermissions(),
        ]);
        $bidang4 = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::ADMINISTRASI_SDM_UMUM,
            'is_active' => true,
            'permissions' => BidangEnum::ADMINISTRASI_SDM_UMUM->defaultPermissions(),
        ]);

        // Seed data lintas 4 bidang untuk tanggal hari ini
        $today = now()->toDateString();
        $muzaki = Muzaki::create([
            'nama' => 'UPZ Dishub',
            'jenis' => JenisMuzakiEnum::LEMBAGA,
            'is_active' => true,
        ]);
        Donasi::create([
            'muzaki_id' => $muzaki->id,
            'jumlah' => 5000000,
            'jenis_dana' => JenisDanaEnum::ZAKAT_MAAL->value,
            'tanggal' => $today,
            'metode' => MetodePembayaranEnum::TRANSFER->value,
            'status' => DonationStatusEnum::APPROVED->value,
        ]);
        Donasi::create([
            'muzaki_id' => $muzaki->id,
            'jumlah' => 2000000,
            'jenis_dana' => JenisDanaEnum::ISTT->value,
            'tanggal' => $today,
            'metode' => MetodePembayaranEnum::QRIS->value,
            'status' => DonationStatusEnum::APPROVED->value,
        ]);

        $mustahik = Mustahik::create([
            'nama' => 'Warga Binaan',
            'kategori' => KategoriMustahikEnum::MISKIN,
            'status' => StatusMustahikEnum::AKTIF,
        ]);
        // Penyaluran tanpa program_id agar menguji fallback kategori_program != "Program dihapus"
        Penyaluran::create([
            'mustahik_id' => $mustahik->id,
            'program_id' => null,
            'kategori_program' => 'Kemanusiaan',
            'jenis_bantuan' => 'Bantuan Biaya Hidup',
            'sumber_dana' => 'zakat',
            'asnaf' => AsnafEnum::FAKIR->value,
            'jumlah' => 1500000,
            'tanggal' => $today,
            'status' => DonationStatusEnum::APPROVED->value,
        ]);

        AmilOperasional::create([
            'tanggal' => $today,
            'uraian' => 'Gaji Pelaksana',
            'penerima' => 'Pelaksana',
            'sumber_amil' => AmilOperasional::SUMBER_ZAKAT,
            'kategori_sdm' => AmilOperasional::KATEGORI_SDM,
            'nominal' => 500000,
        ]);
        AmilOperasional::create([
            'tanggal' => $today,
            'uraian' => 'Listrik Kantor',
            'penerima' => 'PLN',
            'sumber_amil' => AmilOperasional::SUMBER_INFAK,
            'kategori_sdm' => AmilOperasional::KATEGORI_NON_SDM,
            'nominal' => 200000,
        ]);
        HibahOperasional::create([
            'jenis_transaksi' => HibahOperasional::JENIS_KAS_MASUK,
            'sumber_dana' => HibahOperasional::SUMBER_HIBAH,
            'tanggal' => $today,
            'uraian' => 'Hibah Pemkot',
            'nominal' => 10000000,
        ]);
        HibahOperasional::create([
            'jenis_transaksi' => HibahOperasional::JENIS_KAS_KELUAR,
            'sumber_dana' => HibahOperasional::SUMBER_HIBAH,
            'tanggal' => $today,
            'uraian' => 'Rapat Koordinasi',
            'nominal' => 2500000,
            'kategori_sdm' => HibahOperasional::KATEGORI_NON_SDM,
        ]);
        SuratMasuk::create([
            'no_agenda' => 1,
            'status_proses' => 'SUDAH',
            'tanggal_penerimaan' => $today,
            'asal_surat' => 'Pemkot Kediri',
            'perihal' => 'Undangan',
        ]);
        SuratKeluar::create([
            'no_agenda' => 1,
            'status_proses' => 'SUDAH',
            'no_surat' => '01/BAZNAS/XII/2026',
            'tanggal_surat_keluar' => $today,
            'tujuan' => 'UPZ',
            'perihal' => 'Edaran',
        ]);
        SuratPermohonan::create([
            'no_proposal' => '001',
            'status_selesai' => 'BELUM',
            'kategori_proposal' => 'PERORANGAN',
            'nama_diusulkan' => 'Pak Edi',
            'tanggal_masuk' => $today,
            'nominal' => 3000000,
            'keterangan' => 'In Progress',
        ]);
        Aset::create([
            'no_urut' => '0001',
            'no_aset' => '0001/LPK/01/04/03/HBH/2026',
            'nama_barang' => 'Laptop Sekretariat',
            'kategori_aset_kode' => '01',
            'kategori_aset' => 'Aset Tetap (AT)',
            'kelompok_barang_kode' => '04',
            'kelompok_barang' => 'Inventaris Kantor',
            'jenis_barang_kode' => '03',
            'jenis_barang' => 'Komputer',
            'type_barang_kode' => 'LPK',
            'golongan_barang' => 'Laptop Kantor',
            'sumber_dana_kode' => 'HBH',
            'sumber_dana' => 'APBD / Hibah Kota Kediri',
            'harga' => 12000000,
            'tahun' => 2026,
            'kondisi' => 'Baru',
        ]);

        // 1. Bidang III / Superadmin: default tab keuangan + kalkulasi PSAK 109 + export workbook 4 sheet
        foreach ([$superadmin, $bidang3] as $financeUser) {
            $res = $this->actingAs($financeUser)->get(route('laporan.index'))->assertOk();
            $res->assertViewHas('tabMeta', fn (array $m) => $m['active'] === 'keuangan' && count($m['tabs']) === 4);
            $res->assertSee('Konsolidasi Kantong Dana (PSAK 109)')
                ->assertSee('Konsolidasi PSAK 109 (.xlsx)')
                ->assertSee('Rp 3.000.000') // 5jt zakat - 1.5jt penyaluran - 500rb amil zakat
                ->assertSee('Rp 1.800.000') // 2jt infak - 200rb amil infak
                ->assertSee('Rp 7.500.000'); // 10jt hibah - 2.5jt keluar

            $psakExport = $this->actingAs($financeUser)->get(route('laporan.export', ['format' => 'psak109']))->assertOk();
            $tmp = tempnam(sys_get_temp_dir(), 'psak_');
            file_put_contents($tmp, $psakExport->getContent());
            $sheets = SimpleXlsxReader::readAllSheetsRows($tmp);
            @unlink($tmp);
            $this->assertArrayHasKey('Konsolidasi PSAK 109', $sheets);
            $this->assertArrayHasKey('Realisasi Asnaf', $sheets);
            $this->assertArrayHasKey('Operasional & Administrasi', $sheets);
        }

        // 2. Bidang I: default ke tab pengumpulan, ditolak jika akses simba_kas_keluar / psak109
        $res1 = $this->actingAs($bidang1)->get(route('laporan.index', ['tab' => 'administrasi']))->assertOk();
        $res1->assertViewHas('tabMeta', fn (array $m) => $m['active'] === 'pengumpulan' && array_keys($m['tabs']) === ['pengumpulan']);
        $res1->assertSee('Perbandingan Muzaki Perorangan vs UPZ/Lembaga')
            ->assertSee('SIMBA Kas Masuk (.xlsx)')
            ->assertDontSee('SIMBA Kas Keluar (.xlsx)');
        $this->actingAs($bidang1)->get(route('laporan.export', ['format' => 'simba_kas_masuk']))->assertOk();
        $this->actingAs($bidang1)->get(route('laporan.export', ['format' => 'simba_kas_keluar']))->assertForbidden();
        $this->actingAs($bidang1)->get(route('laporan.export', ['format' => 'psak109']))->assertForbidden();

        // 3. Bidang II: default ke pendistribusian, realisasi Asnaf terfilter & label Kemanusiaan tampil (bukan "Program dihapus")
        $res2 = $this->actingAs($bidang2)->get(route('laporan.index'))->assertOk();
        $res2->assertViewHas('tabMeta', fn (array $m) => $m['active'] === 'pendistribusian' && array_keys($m['tabs']) === ['pendistribusian']);
        $res2->assertSee('Realisasi Penyaluran Per Asnaf')
            ->assertSee('Fakir')
            ->assertSee('Kemanusiaan')
            ->assertDontSee('Program dihapus');

        // 4. Bidang IV: default ke administrasi, melihat Amil/Hibah/Arsip/Aset, ditolak export kas/psak109
        $res4 = $this->actingAs($bidang4)->get(route('laporan.index'))->assertOk();
        $res4->assertViewHas('tabMeta', fn (array $m) => $m['active'] === 'administrasi' && array_keys($m['tabs']) === ['administrasi']);
        $res4->assertSee('Rekap Amil Operasional')
            ->assertSee('Rekap Hibah / APBD Operasional')
            ->assertSee('Rekap Arsip Surat &amp; Proposal', false)
            ->assertSee('Rekap Inventaris &amp; Nilai Aset', false)
            ->assertDontSee('SIMBA Kas Masuk (.xlsx)')
            ->assertDontSee('SIMBA Kas Keluar (.xlsx)');
        $this->actingAs($bidang4)->get(route('laporan.export', ['format' => 'simba_kas_masuk']))->assertForbidden();
        $this->actingAs($bidang4)->get(route('laporan.export', ['format' => 'psak109']))->assertForbidden();
    }
}
