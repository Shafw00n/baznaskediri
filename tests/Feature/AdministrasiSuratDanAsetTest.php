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
use App\Support\SimpleXlsxWriter;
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

    public function test_arsip_surat_and_aset_templates_and_export_roundtrip_import(): void
    {
        $staff = $this->staffBidangEmpat();
        $superadmin = $this->superadmin();

        // 1. Halaman impor menampilkan tombol Unduh Template dan route template mengembalikan workbook valid
        $this->actingAs($staff)->get(route('admin.administrasi.arsip-surat.import'))
            ->assertOk()
            ->assertSee(route('admin.administrasi.arsip-surat.template'));
        $this->actingAs($staff)->get(route('admin.administrasi.aset.import'))
            ->assertOk()
            ->assertSee(route('admin.administrasi.aset.template'));

        $arsipTplRes = $this->actingAs($staff)->get(route('admin.administrasi.arsip-surat.template'));
        $arsipTplRes->assertOk();
        $arsipTplPath = tempnam(sys_get_temp_dir(), 'tpl_arsip_');
        file_put_contents($arsipTplPath, $arsipTplRes->getContent());
        $arsipTplSheets = SimpleXlsxReader::readAllSheetsRows($arsipTplPath);
        @unlink($arsipTplPath);

        $this->assertArrayHasKey('SURAT MASUK', $arsipTplSheets);
        $this->assertArrayHasKey('SURAT KELUAR', $arsipTplSheets);
        $this->assertArrayHasKey('PERMOHONAN MASUK', $arsipTplSheets);
        $this->assertArrayHasKey('PETUNJUK PENGISIAN', $arsipTplSheets);

        $asetTplRes = $this->actingAs($staff)->get(route('admin.administrasi.aset.template'));
        $asetTplRes->assertOk();
        $asetTplPath = tempnam(sys_get_temp_dir(), 'tpl_aset_');
        file_put_contents($asetTplPath, $asetTplRes->getContent());
        $asetTplSheets = SimpleXlsxReader::readAllSheetsRows($asetTplPath);
        @unlink($asetTplPath);

        $this->assertArrayHasKey('ARSIP ASET', $asetTplSheets);
        $this->assertArrayHasKey('ACUAN KODE & PETUNJUK', $asetTplSheets);

        // 2. Round-trip Export -> Delete -> Re-Import Arsip Surat
        SuratMasuk::create([
            'no_agenda' => 7,
            'status_proses' => 'SUDAH',
            'tanggal_penerimaan' => '2026-12-18',
            'no_surat' => '007/SM-RT/XII/2026',
            'tanggal_surat' => '2026-12-17',
            'asal_surat' => 'Dinas Sosial',
            'perihal' => 'Verifikasi DTKS',
            'keterangan_disposisi' => 'Bidang II',
            'no_hp' => '081234500001',
            'jam_pengajuan' => '09:15',
            'yang_mengajukan' => 'Pak Anton',
        ]);
        SuratKeluar::create([
            'no_agenda' => 11,
            'status_proses' => 'SUDAH',
            'no_surat' => '11/BAZNAS/KDR/XII/2026',
            'tanggal_surat_keluar' => '2026-12-19',
            'tujuan' => 'Camat Kota',
            'perihal' => 'Undangan Rakor UPZ',
        ]);
        SuratPermohonan::create([
            'no_proposal' => '046',
            'status_selesai' => 'BELUM',
            'kategori_proposal' => 'PERORANGAN',
            'jenis_proposal' => 'Rumah Tidak Layak Huni (Rutilahu)',
            'program_nama' => 'Kediri Peduli',
            'tanggal_masuk' => '2026-12-19',
            'nama_pemohon' => 'Pak Slamet',
            'nama_diusulkan' => 'Bu Aminah',
            'nik' => '3571015005750002',
            'ttl' => 'Kediri, 10-05-1975',
            'alamat' => 'Jl. Brawijaya No. 12',
            'rt' => '02',
            'rw' => '05',
            'kelurahan' => 'KEL. BANJARAN',
            'kecamatan' => 'KEC. KOTA',
            'pekerjaan' => 'Buruh Harian',
            'no_hp' => '085700011122',
            'jam_pengajuan' => '10:30',
            'nominal' => 17500000,
            'keterangan' => 'In Progress',
        ]);

        $arsipExpBinary = $this->actingAs($superadmin)->get(route('admin.administrasi.arsip-surat.export'))->assertOk()->getContent();
        SuratMasuk::query()->forceDelete();
        SuratKeluar::query()->forceDelete();
        SuratPermohonan::query()->forceDelete();

        $arsipUploadPath = tempnam(sys_get_temp_dir(), 'rt_arsip_').'.xlsx';
        file_put_contents($arsipUploadPath, $arsipExpBinary);
        $uploadedArsip = new UploadedFile($arsipUploadPath, 'arsip-roundtrip.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($staff)->post(route('admin.administrasi.arsip-surat.import.commit'), ['file' => $uploadedArsip])
            ->assertRedirect(route('admin.administrasi.arsip-surat.index'));

        $this->assertDatabaseHas('surat_masuks', ['no_surat' => '007/SM-RT/XII/2026', 'no_agenda' => 7]);
        $this->assertDatabaseHas('surat_keluars', ['no_surat' => '11/BAZNAS/KDR/XII/2026', 'no_agenda' => 11]);
        $restoredPermohonan = SuratPermohonan::where('no_proposal', '046')->firstOrFail();
        $this->assertSame('Bu Aminah', $restoredPermohonan->nama_diusulkan);
        $this->assertSame('Kediri, 10-05-1975', $restoredPermohonan->ttl);
        $this->assertSame('Buruh Harian', $restoredPermohonan->pekerjaan);
        $this->assertSame(17500000.0, (float) $restoredPermohonan->nominal);

        // Impor ulang tidak menduplikasi
        $secondArsipStats = app(ArsipSuratExcelService::class)->importWorkbook($arsipUploadPath, $staff->id);
        @unlink($arsipUploadPath);
        $this->assertSame(0, $secondArsipStats['surat_masuk_imported']);
        $this->assertSame(1, $secondArsipStats['surat_masuk_skipped']);
        $this->assertSame(0, $secondArsipStats['surat_keluar_imported']);
        $this->assertSame(1, $secondArsipStats['permohonan_skipped']);

        // 3. Round-trip Export -> Delete -> Re-Import Penomoran Aset + baris custom sesuai template
        Aset::create([
            'no_urut' => '0009',
            'no_aset' => '0009/LPK/01/04/03/AML/2026',
            'nama_barang' => 'LAPTOP OPERASIONAL',
            'merk_barang' => 'THINKPAD L14',
            'nama_toko' => 'TOKO JAYA',
            'kategori_aset_kode' => '01',
            'kategori_aset' => 'Aset Tetap (AT)',
            'kelompok_barang_kode' => '04',
            'kelompok_barang' => 'Inventaris Kantor',
            'jenis_barang_kode' => '03',
            'jenis_barang' => 'Komputer',
            'type_barang_kode' => 'LPK',
            'golongan_barang' => 'Laptop Kantor',
            'sumber_dana_kode' => 'AML',
            'sumber_dana' => 'Dana Amil Operasional',
            'harga' => 9500000,
            'tanggal_pembelian' => '2026-12-15',
            'tahun' => 2026,
            'kondisi' => 'Baru',
            'penanggung_jawab' => 'Sekretariat',
        ]);

        $asetExpBinary = $this->actingAs($superadmin)->get(route('admin.administrasi.aset.export'))->assertOk()->getContent();
        Aset::query()->forceDelete();

        $asetUploadPath = tempnam(sys_get_temp_dir(), 'rt_aset_').'.xlsx';
        file_put_contents($asetUploadPath, $asetExpBinary);
        $uploadedAset = new UploadedFile($asetUploadPath, 'aset-roundtrip.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($staff)->post(route('admin.administrasi.aset.import.commit'), ['file' => $uploadedAset])
            ->assertRedirect(route('admin.administrasi.aset.index'));

        $this->assertDatabaseHas('asets', ['no_aset' => '0009/LPK/01/04/03/AML/2026', 'nama_barang' => 'LAPTOP OPERASIONAL', 'type_barang_kode' => 'LPK']);
        @unlink($asetUploadPath);

        // Uji file custom format template dengan No. Aset berformat PRI
        $customAsetXlsx = SimpleXlsxWriter::buildWorkbook([[
            'name' => 'ARSIP ASET',
            'headers' => ['No', 'No. Urut', 'Nama Barang', 'Merk Barang', 'Nama Toko Pembelian', 'Jenis Aset', 'Kelompok Barang', 'Jenis Barang', 'Golongan Barang', 'Sumber Dana', 'Harga', 'Tanggal Pembelian', 'Tahun', 'No. Aset', 'Status / Kondisi', 'Penanggung Jawab', 'Bukti Kwitansi', 'Surat PJ', 'Keterangan'],
            'widths' => array_fill(0, 19, 20),
            'textColumns' => [1, 11, 12, 13],
            'numericColumns' => [0, 10],
            'rows' => [
                [1, '0010', 'PRINTER EPSON', 'L6490', '', '', '', '', '', '', 6200000, '20/12/2026', '2026', '0010/PRI/01/04/03/Z/2026', 'Baik', 'Staf', '', '', ''],
            ],
        ]]);
        $customPath = tempnam(sys_get_temp_dir(), 'cust_aset_');
        file_put_contents($customPath, $customAsetXlsx);
        $customStats = app(AsetExcelService::class)->importWorkbook($customPath, $staff->id);
        @unlink($customPath);
        $this->assertSame(1, $customStats['imported']);
        $this->assertDatabaseHas('asets', ['no_aset' => '0010/PRI/01/04/03/Z/2026', 'type_barang_kode' => 'PRI', 'sumber_dana_kode' => 'Z']);
    }
}
