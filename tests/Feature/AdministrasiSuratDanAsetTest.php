<?php

namespace Tests\Feature;

use App\Enums\BidangEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPermohonanEnum;
use App\Models\Aset;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratPermohonan;
use App\Models\User;
use App\Services\ArsipSuratExcelService;
use App\Services\AsetExcelService;
use App\Support\SimpleXlsxReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdministrasiSuratDanAsetTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        return User::factory()->create([
            'role' => RoleEnum::SUPERADMIN,
            'is_active' => true,
        ]);
    }

    private function staffBidangEmpat(): User
    {
        return User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::ADMINISTRASI_SDM_UMUM,
            'is_active' => true,
            'permissions' => BidangEnum::ADMINISTRASI_SDM_UMUM->defaultPermissions(),
        ]);
    }

    public function test_rbac_controls_administrasi_surat_dan_umum_menu_and_routes(): void
    {
        $bidang1 = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENGUMPULAN,
            'is_active' => true,
            'permissions' => BidangEnum::PENGUMPULAN->defaultPermissions(),
        ]);
        $bidang4 = $this->staffBidangEmpat();

        // Bidang I tidak melihat menu Administrasi Surat dan Umum dan ditolak aksesnya
        $res1 = $this->actingAs($bidang1)->get(route('dashboard'))->assertOk();
        $this->assertStringNotContainsString(route('admin.administrasi.arsip-surat.index'), $res1->getContent());
        $this->assertStringNotContainsString(route('admin.administrasi.aset.index'), $res1->getContent());
        $this->actingAs($bidang1)->get(route('admin.administrasi.arsip-surat.index'))->assertForbidden();
        $this->actingAs($bidang1)->get(route('admin.administrasi.aset.index'))->assertForbidden();

        // Bidang IV otomatis memiliki akses menu & halaman
        $res4 = $this->actingAs($bidang4)->get(route('dashboard'))->assertOk();
        $res4->assertSee('Administrasi Surat dan Umum')
            ->assertSee(route('admin.administrasi.arsip-surat.index'))
            ->assertSee(route('admin.administrasi.aset.index'));

        $this->actingAs($bidang4)->get(route('admin.administrasi.arsip-surat.index'))->assertOk();
        $this->actingAs($bidang4)->get(route('admin.administrasi.aset.index'))->assertOk();
    }

    public function test_crud_surat_masuk_keluar_and_permohonan_manual_plus_pull_online(): void
    {
        Storage::fake('private');
        $staff = $this->staffBidangEmpat();
        $superadmin = $this->superadmin();

        // 1. Surat Masuk dengan upload file
        $this->actingAs($staff)->post(route('admin.administrasi.arsip-surat.masuk.store'), [
            'status_proses' => 'SUDAH',
            'tanggal_penerimaan' => '2026-12-20',
            'no_surat' => '001/TEST-SM/XII/2026',
            'asal_surat' => 'PEMKOT KEDIRI',
            'perihal' => 'Undangan Rapat Koordinasi',
            'berkas_file' => UploadedFile::fake()->create('surat_masuk.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_masuk']));

        $masuk = SuratMasuk::firstOrFail();
        $this->assertSame('PEMKOT KEDIRI', $masuk->asal_surat);
        Storage::disk('private')->assertExists($masuk->berkas_file);

        // 2. Surat Keluar
        $this->actingAs($staff)->post(route('admin.administrasi.arsip-surat.keluar.store'), [
            'status_proses' => 'SUDAH',
            'no_surat' => '99/BAZNAS/KDR/XII/2026',
            'tanggal_surat_keluar' => '2026-12-20',
            'tujuan' => 'Ketua UPZ Se-Kota Kediri',
            'perihal' => 'Laporan Penerimaan ZIS',
        ])->assertRedirect(route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_keluar']));

        $this->assertDatabaseHas('surat_keluars', ['no_surat' => '99/BAZNAS/KDR/XII/2026']);

        // 3. Surat Permohonan Manual Kantor
        $this->actingAs($staff)->post(route('admin.administrasi.arsip-surat.permohonan.store'), [
            'status_selesai' => 'BELUM',
            'kategori_proposal' => 'PERORANGAN',
            'program_nama' => 'Kediri Peduli',
            'jenis_proposal' => 'Rumah Tidak Layak Huni (Rutilahu)',
            'tanggal_masuk' => '2026-12-20',
            'nama_pemohon' => 'Pak Budi',
            'nama_diusulkan' => 'Bu Siti',
            'nik' => '3571011205800001',
            'alamat' => 'Jl. Dhoho No. 5',
            'rt' => '01',
            'rw' => '02',
            'kelurahan' => 'KEL. SETONO GEDONG',
            'kecamatan' => 'KEC. KOTA',
            'no_hp' => '081234567890',
            'nominal' => '20.000.000',
            'keterangan' => 'In Progress',
        ])->assertRedirect(route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan']));

        $manual = SuratPermohonan::whereNull('permohonan_id')->firstOrFail();
        $this->assertSame('Bu Siti', $manual->nama_diusulkan);
        $this->assertSame('3571011205800001', $manual->nik);
        $this->assertNotEmpty($manual->nik_hash);

        // 4. Tarik data dari Permohonan Online & anti-duplikasi
        $program = Program::create(['nama' => 'Kediri Sehat', 'status' => 'aktif']);
        $online = Permohonan::create([
            'reference_number' => 'PRQ-20261221-ONL01',
            'nik' => '3571021406920004',
            'nama' => 'Ahmad Online',
            'alamat' => 'Jl. Hayam Wuruk No. 9',
            'rt' => '03',
            'rw' => '04',
            'kelurahan' => 'KEL. DANDANGAN',
            'kecamatan' => 'KEC. KOTA',
            'no_hp' => '085611223344',
            'program_id' => $program->id,
            'nominal_pengajuan' => 1500000,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
        ]);

        $this->actingAs($staff)->post(route('admin.administrasi.arsip-surat.permohonan.pull-online'), [
            'permohonan_id' => $online->id,
        ])->assertRedirect(route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan']));

        $this->assertSame(1, SuratPermohonan::where('permohonan_id', $online->id)->count());

        // Tarik kedua kali tetap 1 record
        $this->actingAs($staff)->post(route('admin.administrasi.arsip-surat.permohonan.pull-online'), [
            'permohonan_id' => $online->id,
        ])->assertRedirect(route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan']));
        $this->assertSame(1, SuratPermohonan::where('permohonan_id', $online->id)->count());

        // Export multi-sheet .xlsx valid
        $exportRes = $this->actingAs($superadmin)->get(route('admin.administrasi.arsip-surat.export'));
        $exportRes->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'arsip_exp_');
        file_put_contents($tmp, $exportRes->getContent());
        $allSheets = SimpleXlsxReader::readAllSheetsRows($tmp);
        @unlink($tmp);

        $this->assertArrayHasKey('SURAT MASUK', $allSheets);
        $this->assertArrayHasKey('SURAT KELUAR', $allSheets);
        $this->assertArrayHasKey('PERMOHONAN MASUK', $allSheets);
    }

    public function test_crud_aset_numbering_labels_and_excel_roundtrip(): void
    {
        Storage::fake('private');
        $staff = $this->staffBidangEmpat();
        $superadmin = $this->superadmin();

        $this->actingAs($staff)->post(route('admin.administrasi.aset.store'), [
            'no_urut' => '0001',
            'nama_barang' => 'CPU KOMPUTER PELAKSANA BIDANG 4',
            'merk_barang' => 'RYZEN 5 RAM 16GB',
            'nama_toko' => 'GALAXY SOLUSINDO',
            'kategori_aset_kode' => '01',
            'kelompok_barang_kode' => '04',
            'jenis_barang_kode' => '03',
            'type_barang_kode' => 'KOM',
            'sumber_dana_kode' => 'HBH',
            'harga' => '12.350.000',
            'tanggal_pembelian' => '2025-12-10',
            'tahun' => 2025,
            'kondisi' => 'Baik',
            'penanggung_jawab' => 'Pelaksana Bidang 4',
            'bukti_kwitansi_file' => UploadedFile::fake()->image('kwitansi.jpg'),
        ])->assertRedirect(route('admin.administrasi.aset.index'));

        $aset = Aset::firstOrFail();
        $this->assertSame('0001/KOM/01/04/03/HBH/2025', $aset->no_aset);
        Storage::disk('private')->assertExists($aset->bukti_kwitansi_file);

        // Label cetak menampilkan Code 128 SVG & QR SVG + Nomor Aset
        $labelRes = $this->actingAs($staff)->get(route('admin.administrasi.aset.labels', ['id' => $aset->id]));
        $labelRes->assertOk()
            ->assertSee('INVENTARIS ASET')
            ->assertSee('0001/KOM/01/04/03/HBH/2025')
            ->assertSee('<svg', false);

        // Export Excel valid
        $exportRes = $this->actingAs($superadmin)->get(route('admin.administrasi.aset.export'));
        $exportRes->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'aset_exp_');
        file_put_contents($tmp, $exportRes->getContent());
        $sheets = SimpleXlsxReader::readAllSheetsRows($tmp);
        @unlink($tmp);

        $this->assertArrayHasKey('ARSIP ASET', $sheets);
        $this->assertCount(2, $sheets['ARSIP ASET']); // Header + 1 row
    }

    public function test_imports_real_mas_soni_arsip_and_aset_workbooks_when_present(): void
    {
        $arsipFile = 'C:/Users/ASUS/.gemini/antigravity/brain/6c7d1f17-04bb-4dfb-9f4e-8472ada1266a/scratch/arsip_surat.xlsx';
        $asetFile = 'C:/Users/ASUS/.gemini/antigravity/brain/6c7d1f17-04bb-4dfb-9f4e-8472ada1266a/scratch/penomoran_aset.xlsx';

        if (! is_file($arsipFile) || ! is_file($asetFile)) {
            $this->markTestSkipped('Workbook Google Sheets tidak tersedia di scratch.');
        }

        $superadmin = $this->superadmin();

        $arsipStats = app(ArsipSuratExcelService::class)->importWorkbook($arsipFile, $superadmin->id);
        $this->assertSame(52, $arsipStats['surat_masuk_imported']);
        $this->assertSame(127, $arsipStats['surat_keluar_imported']);
        $this->assertSame(45, $arsipStats['permohonan_imported']);

        $asetStats = app(AsetExcelService::class)->importWorkbook($asetFile, $superadmin->id);
        $this->assertSame(45, $asetStats['imported']);
    }
}
