<?php

namespace Tests\Feature;

use App\Enums\BidangEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\RoleEnum;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\Muzaki;
use App\Models\User;
use App\Notifications\DonasiPendingNotification;
use App\Notifications\KasMasukBatchPendingNotification;
use App\Services\KasMasukTemplateWriter;
use Database\Seeders\LandingPageSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class UpzMassalBatchSyncTest extends TestCase
{
    use RefreshDatabase;

    private function buildKasMasukXlsx(array $rows, string $fileName = 'setoran-karyawan-rsud.xlsx'): UploadedFile
    {
        $binary = app(KasMasukTemplateWriter::class)->build();
        $path = tempnam(sys_get_temp_dir(), 'kas_sync_');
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

        $updatedSheet = str_replace('</sheetData>', $rowXml.'</sheetData>', $sheetXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $updatedSheet);
        $zip->close();

        return new UploadedFile(
            $path,
            $fileName,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    private function makeUpzLembagaUser(string $nama, string $instansi, string $npwz): User
    {
        $muzaki = Muzaki::create([
            'npwz' => $npwz,
            'nama' => $nama,
            'jenis' => JenisMuzakiEnum::LEMBAGA,
            'lembaga_instansi' => $instansi,
            'email' => strtolower(str_replace([' ', '.'], '', $npwz)).'@upz.test',
            'no_hp' => '0812'.substr($npwz, -8),
            'is_active' => true,
        ]);

        return User::factory()->create([
            'name' => $nama,
            'email' => $muzaki->email,
            'password' => Hash::make('password123'),
            'role' => RoleEnum::MUZAKI_UPZ,
            'muzaki_id' => $muzaki->id,
            'is_active' => true,
        ]);
    }

    public function test_end_to_end_sync_between_upz_representative_massal_upload_and_admin_batch_verification(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');
        Notification::fake();

        $admin = User::factory()->create(['role' => RoleEnum::SUPERADMIN, 'is_active' => true]);
        $bidangSatu = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENGUMPULAN,
            'is_active' => true,
            'permissions' => BidangEnum::PENGUMPULAN->defaultPermissions(),
        ]);
        $bidangDua = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENDISTRIBUSIAN,
            'is_active' => true,
            'permissions' => BidangEnum::PENDISTRIBUSIAN->defaultPermissions(),
        ]);

        $upzUser = $this->makeUpzLembagaUser('Bendahara UPZ RSUD Gambiran', 'RSUD Gambiran Kota Kediri', '357130010000901');
        $otherUpzUser = $this->makeUpzLembagaUser('Bendahara UPZ Lain', 'Instansi Lain', '357130010000902');

        $xlsx = $this->buildKasMasukXlsx([
            ['1', '2026-12-01', '', 'Karyawan Satu', '3571011001900001', '081234560001', '250000', '', '', '', '', '', 'Zakat profesi Des', '12/2026'],
            ['2', '2026-12-01', '', 'Karyawan Dua', '3571012002900002', '081234560002', '', '', '100000', '', '', '', 'Infak kantor', '12/2026'],
        ]);

        // 1. Perwakilan UPZ preview & commit dengan catatan pengiriman
        $this->actingAs($upzUser)
            ->post(route('muzaki-upz.massal.preview'), ['file' => $xlsx])
            ->assertOk()
            ->assertSee('Karyawan Satu')
            ->assertSee('Karyawan Dua');

        $this->actingAs($upzUser)
            ->post(route('muzaki-upz.massal.commit'), [
                'selected' => [2, 3],
                'catatan' => 'Transfer payroll Desember 2026 Bank Jatim',
            ])
            ->assertRedirect(route('muzaki-upz.massal.index'));

        $batch = DonasiBatch::latest('id')->firstOrFail();
        $this->assertSame($upzUser->muzaki_id, $batch->muzaki_upz_id);
        $this->assertSame('Transfer payroll Desember 2026 Bank Jatim', $batch->catatan);
        $this->assertSame(DonasiBatch::STATUS_PENDING, $batch->status);

        // Notifikasi terkirim ke Admin/Superadmin DAN Staff Bidang I (VERIFY_DONASI), bukan Bidang II
        Notification::assertSentTo($admin, KasMasukBatchPendingNotification::class);
        Notification::assertSentTo($bidangSatu, KasMasukBatchPendingNotification::class);
        Notification::assertNotSentTo($bidangDua, KasMasukBatchPendingNotification::class);

        $karyawanSatu = Muzaki::whereNik('3571011001900001')->firstOrFail();
        $karyawanDua = Muzaki::whereNik('3571012002900002')->firstOrFail();
        $this->assertSame('RSUD Gambiran Kota Kediri', $karyawanSatu->lembaga_instansi);
        $this->assertSame('RSUD Gambiran Kota Kediri', $karyawanDua->lembaga_instansi);

        // 2. Portal UPZ tersinkron: Dashboard, Riwayat Kas Masuk, dan Rincian Batch
        $this->actingAs($upzUser)
            ->get(route('muzaki-upz.dashboard'))
            ->assertOk()
            ->assertSee('Status Upload Massal Sekantor')
            ->assertSee('setoran-karyawan-rsud.xlsx');

        $this->actingAs($upzUser)
            ->get(route('muzaki-upz.riwayat'))
            ->assertOk()
            ->assertSee('Karyawan Satu')
            ->assertSee('Karyawan Dua')
            ->assertSee('Dari Batch #' . $batch->id);

        $this->actingAs($upzUser)
            ->get(route('muzaki-upz.massal.show', $batch))
            ->assertOk()
            ->assertSee('Transfer payroll Desember 2026 Bank Jatim')
            ->assertSee('Karyawan Satu')
            ->assertSee('Karyawan Dua')
            ->assertSee($karyawanSatu->npwz)
            ->assertSee('2 transaksi');

        // IDOR check: UPZ instansi lain ditolak melihat batch ini
        $this->actingAs($otherUpzUser)
            ->get(route('muzaki-upz.massal.show', $batch))
            ->assertForbidden();

        // 3. Admin / Bidang I memantau & menyaring di Batch Kas Masuk lalu memverifikasi per baris
        $this->actingAs($bidangSatu)
            ->get(route('admin.kas-masuk-batch.index'))
            ->assertOk()
            ->assertSee('Verifikasi Batch Kas Masuk')
            ->assertSee('Kiriman Perwakilan UPZ')
            ->assertSee('RSUD Gambiran Kota Kediri')
            ->assertSee('Transfer payroll Desember 2026 Bank Jatim')
            ->assertSee('Rp 350.000');

        // Filter sumber = upz tampil, admin tidak tampil
        $this->actingAs($bidangSatu)
            ->get(route('admin.kas-masuk-batch.index', ['sumber' => 'upz']))
            ->assertOk()
            ->assertSee('setoran-karyawan-rsud.xlsx')
            ->assertSee('RSUD Gambiran Kota Kediri');

        $this->actingAs($bidangSatu)
            ->get(route('admin.kas-masuk-batch.index', ['sumber' => 'admin']))
            ->assertOk()
            ->assertDontSee('setoran-karyawan-rsud.xlsx')
            ->assertSee('Belum ada batch input massal UPZ maupun import admin yang sesuai filter.');

        // Pencarian berdasarkan nama pegawai sekantor di dalam batch
        $this->actingAs($bidangSatu)
            ->get(route('admin.kas-masuk-batch.index', ['q' => 'Karyawan Dua']))
            ->assertOk()
            ->assertSee('setoran-karyawan-rsud.xlsx')
            ->assertSee('RSUD Gambiran Kota Kediri');

        $donasiSatu = Donasi::where('batch_id', $batch->id)->where('muzaki_id', $karyawanSatu->id)->firstOrFail();
        $donasiDua = Donasi::where('batch_id', $batch->id)->where('muzaki_id', $karyawanDua->id)->firstOrFail();

        $this->actingAs($bidangSatu)
            ->get(route('admin.kas-masuk-batch.show', $batch))
            ->assertOk()
            ->assertSee('RSUD Gambiran Kota Kediri')
            ->assertSee('Karyawan Satu')
            ->assertSee('Karyawan Dua')
            ->assertDontSee('&bull;', false);

        // Setujui baris pertama -> status batch menjadi partial
        $this->actingAs($bidangSatu)
            ->post(route('admin.kas-masuk-batch.verify', $batch), [
                'decision' => 'approved',
                'selected_json' => json_encode([(string) $donasiSatu->id]),
            ])
            ->assertRedirect(route('admin.kas-masuk-batch.show', $batch));

        $batch->refresh();
        $this->assertSame(DonasiBatch::STATUS_PARTIAL, $batch->status);

        // Tolak baris kedua -> status batch final menjadi approved (karena ada transaksi approved & 0 pending)
        $this->actingAs($bidangSatu)
            ->post(route('admin.kas-masuk-batch.verify', $batch), [
                'decision' => 'rejected',
                'selected' => [$donasiDua->id],
                'rejection_reason' => 'Nominal bukti transfer tidak cocok',
            ])
            ->assertRedirect(route('admin.kas-masuk-batch.show', $batch));

        $batch->refresh();
        $this->assertSame(DonasiBatch::STATUS_APPROVED, $batch->status);

        // 4. Perwakilan UPZ langsung melihat hasil verifikasi per baris & alasan penolakan di Portal UPZ
        $this->actingAs($upzUser)
            ->get(route('muzaki-upz.massal.show', $batch))
            ->assertOk()
            ->assertSee('Masuk Kas BAZNAS')
            ->assertSee('Ditolak')
            ->assertSee('Nominal bukti transfer tidak cocok');

        $this->actingAs($upzUser)
            ->get(route('muzaki-upz.riwayat'))
            ->assertOk()
            ->assertSee('Masuk Kas BAZNAS')
            ->assertSee('Nominal bukti transfer tidak cocok');
    }

    public function test_manual_collective_upz_entry_notifies_bidang_satu_and_alerts_batch_page(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');
        Notification::fake();

        $bidangSatu = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENGUMPULAN,
            'is_active' => true,
            'permissions' => BidangEnum::PENGUMPULAN->defaultPermissions(),
        ]);

        $upzUser = $this->makeUpzLembagaUser('Bendahara Dinas Pendidikan', 'Dinas Pendidikan Kota Kediri', '357130010000905');

        $this->actingAs($upzUser)
            ->post(route('muzaki-upz.bayar.store'), [
                'untuk' => 'lain',
                'npwz' => '357130018880001',
                'nama' => 'Pegawai Kolektif',
                'jenis_dana' => JenisDanaEnum::ZAKAT_MAAL->value,
                'jumlah' => 120000,
                'tanggal' => '2026-12-18',
                'metode' => 'transfer',
                'bukti_file' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertRedirect(route('muzaki-upz.bayar'));

        Notification::assertSentTo($bidangSatu, DonasiPendingNotification::class);

        $this->actingAs($bidangSatu)
            ->get(route('admin.kas-masuk-batch.index'))
            ->assertOk()
            ->assertSee('1 setoran satuan/manual')
            ->assertSee('Lihat Setoran Pending');
    }
}
