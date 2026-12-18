<?php

namespace Tests\Feature;

use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\Muzaki;
use App\Models\Registration;
use App\Models\User;
use App\Services\KasMasukTemplateWriter;
use Database\Seeders\LandingPageSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class MuzakiSeparationAndMassalTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::factory()->create([
            'role' => RoleEnum::ADMIN,
            'is_active' => true,
        ]);
    }

    private function makeMuzakiUser(JenisMuzakiEnum $jenis, array $muzakiOverrides = []): User
    {
        $muzaki = Muzaki::create(array_merge([
            'nama' => $jenis === JenisMuzakiEnum::LEMBAGA ? 'UPZ Dinas Pendidikan Kota Kediri' : 'Budi Santoso',
            'jenis' => $jenis,
            'lembaga_instansi' => $jenis === JenisMuzakiEnum::LEMBAGA ? 'Dinas Pendidikan Kota Kediri' : null,
            'no_hp' => '081234567890',
            'email' => $jenis === JenisMuzakiEnum::LEMBAGA ? 'upz.disdik@example.com' : 'budi.muzaki@example.com',
            'alamat' => 'Jl. Basuki Rahmat No. 1, Kediri',
            'is_active' => true,
        ], $muzakiOverrides));

        return User::factory()->create([
            'name' => $jenis === JenisMuzakiEnum::LEMBAGA ? 'Bendahara Disdik' : 'Budi Santoso',
            'email' => $muzaki->email,
            'password' => Hash::make('password123'),
            'role' => RoleEnum::MUZAKI_UPZ,
            'muzaki_id' => $muzaki->id,
            'is_active' => true,
        ]);
    }

    private function buildKasMasukXlsx(array $rows): UploadedFile
    {
        $binary = app(KasMasukTemplateWriter::class)->build();
        $path = tempnam(sys_get_temp_dir(), 'kas_test_');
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
            'setoran-anggota-april.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_public_registration_choice_page_removes_no_account_perorangan_and_redirects_legacy_urls(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $response = $this->get(route('public.registrasi.pilih'));

        $response->assertOk()
            ->assertSee('Muzaki Perorangan')
            ->assertSee('Muzaki Lembaga / Instansi (Bendahara UPZ)')
            ->assertSee('Perorangan (Akun Portal Mustahik)')
            ->assertSee('Lembaga / Yayasan Sosial')
            ->assertDontSee('Perorangan (Tanpa Akun)');

        $this->get(route('public.registrasi.form', ['tipe' => 'muzaki', 'kategori' => 'perorangan']))
            ->assertRedirect(route('muzaki-upz.register', ['kategori' => 'perorangan']));
        $this->get(route('public.registrasi.form', ['tipe' => 'muzaki', 'kategori' => 'lembaga']))
            ->assertRedirect(route('muzaki-upz.register', ['kategori' => 'lembaga']));
        $this->get(route('public.registrasi.form', ['tipe' => 'mustahik', 'kategori' => 'perorangan']))
            ->assertRedirect(route('portal-mustahik.register'));
    }

    public function test_muzaki_perorangan_registration_and_approval_creates_independent_individu_without_lembaga(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $response = $this->post(route('muzaki-upz.register.store'), [
            'kategori' => 'perorangan',
            'nama' => 'Haji Sulaiman',
            'email' => 'sulaiman.kaya@example.com',
            'no_hp' => '081234567891',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'nik' => '3571011203850077',
            'nip' => '198503122010011001',
            'lembaga_instansi' => 'Harusnya Terhapus',
            'jenis_kelamin' => 'L',
            'alamat_rumah' => 'Jl. Dhoho No. 10, Kota Kediri',
            'accept_terms' => '1',
        ]);

        $reg = Registration::latest('id')->first();
        $this->assertNotNull($reg);
        $this->assertStringStartsWith('REG-MUZ-', $reg->kode);
        $this->assertSame('perorangan', $reg->kategori);
        $this->assertNull($reg->data['lembaga_instansi']);
        $this->assertNull($reg->data['nip']);
        $response->assertRedirect(route('muzaki-upz.register.success', ['kode' => $reg->kode]));

        $this->actingAs($this->adminUser())
            ->post(route('verifikasi.registrasi.verify', $reg), ['decision' => 'approved'])
            ->assertRedirect(route('verifikasi.registrasi.show', $reg));

        $reg->refresh();
        $this->assertSame(StatusRegistrasiEnum::APPROVED, $reg->status);
        $muzaki = Muzaki::findOrFail($reg->muzaki_id);
        $this->assertSame(JenisMuzakiEnum::INDIVIDU, $muzaki->jenis);
        $this->assertSame('Haji Sulaiman', $muzaki->nama);
        $this->assertNull($muzaki->lembaga_instansi);
        $this->assertNull($muzaki->nip);
    }

    public function test_muzaki_lembaga_registration_requires_instansi_and_creates_lembaga_account_on_approval(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $missingLembaga = $this->post(route('muzaki-upz.register.store'), [
            'kategori' => 'lembaga',
            'nama' => 'Rina Bendahara',
            'email' => 'rina.bendahara@example.com',
            'no_hp' => '081234567892',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'nik' => '3571011203850088',
            'jenis_kelamin' => 'P',
            'alamat_rumah' => 'Jl. PK Bangsa No. 12, Kota Kediri',
            'accept_terms' => '1',
        ]);
        $missingLembaga->assertSessionHasErrors('lembaga_instansi');

        $ok = $this->post(route('muzaki-upz.register.store'), [
            'kategori' => 'lembaga',
            'nama' => 'Rina Bendahara',
            'email' => 'rina.bendahara@example.com',
            'no_hp' => '081234567892',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'nik' => '3571011203850088',
            'nip' => '199001012015032001',
            'lembaga_instansi' => 'RSUD Gambiran Kota Kediri',
            'jenis_kelamin' => 'P',
            'alamat_rumah' => 'Jl. Kapten Tendean No. 16, Kota Kediri',
            'accept_terms' => '1',
        ]);

        $reg = Registration::latest('id')->first();
        $this->assertNotNull($reg);
        $this->assertStringStartsWith('REG-UPZ-', $reg->kode);
        $this->assertSame('lembaga', $reg->kategori);
        $ok->assertRedirect(route('muzaki-upz.register.success', ['kode' => $reg->kode]));

        $this->actingAs($this->adminUser())
            ->post(route('verifikasi.registrasi.verify', $reg), ['decision' => 'approved'])
            ->assertRedirect(route('verifikasi.registrasi.show', $reg));

        $reg->refresh();
        $muzaki = Muzaki::findOrFail($reg->muzaki_id);
        $this->assertSame(JenisMuzakiEnum::LEMBAGA, $muzaki->jenis);
        $this->assertSame('RSUD Gambiran Kota Kediri', $muzaki->nama);
        $this->assertSame('RSUD Gambiran Kota Kediri', $muzaki->lembaga_instansi);
        $this->assertSame('Rina Bendahara', $muzaki->kontak);

        $user = User::where('email', 'rina.bendahara@example.com')->firstOrFail();
        $this->assertSame('Rina Bendahara', $user->name);
        $this->assertSame($muzaki->id, $user->muzaki_id);
    }

    public function test_individual_muzaki_cannot_access_massal_or_pay_for_others_while_lembaga_sees_massal(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');

        $individuUser = $this->makeMuzakiUser(JenisMuzakiEnum::INDIVIDU);
        $lembagaUser = $this->makeMuzakiUser(JenisMuzakiEnum::LEMBAGA);

        // Perorangan tidak melihat Input Massal di dashboard & bayar, serta ditolak (403) saat akses endpoint massal
        $this->actingAs($individuUser)->get(route('muzaki-upz.dashboard'))
            ->assertOk()
            ->assertSee('Muzaki Perorangan')
            ->assertDontSee('Input Massal');

        $this->actingAs($individuUser)->get(route('muzaki-upz.bayar'))
            ->assertOk()
            ->assertDontSee('Anggota / Muzaki Lain');

        $this->actingAs($individuUser)->get(route('muzaki-upz.massal.index'))->assertForbidden();
        $this->actingAs($individuUser)->get(route('muzaki-upz.massal.template'))->assertForbidden();
        $this->actingAs($individuUser)->post(route('muzaki-upz.massal.commit'), ['selected' => [2]])->assertForbidden();

        // Lembaga tetap melihat Input Massal dan Setoran Atas Nama
        $this->actingAs($lembagaUser)->get(route('muzaki-upz.dashboard'))
            ->assertOk()
            ->assertSee('Input Massal Anggota');

        $this->actingAs($lembagaUser)->get(route('muzaki-upz.bayar'))
            ->assertOk()
            ->assertSee('Anggota / Muzaki Lain');

        // Jika akun perorangan mengirim payload untuk='lain', controller memaksa tercatat untuk diri sendiri
        $this->actingAs($individuUser)->post(route('muzaki-upz.bayar.store'), [
            'untuk' => 'lain',
            'npwz' => '357130019999999',
            'nama' => 'Orang Lain',
            'jenis_dana' => JenisDanaEnum::INFAQ->value,
            'jumlah' => 100000,
            'tanggal' => '2026-04-01',
            'metode' => 'transfer',
            'bukti_file' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect(route('muzaki-upz.bayar'))
            ->assertSessionHas('success');

        $donasi = Donasi::latest('id')->firstOrFail();
        $this->assertSame($individuUser->muzaki_id, $donasi->muzaki_id);
    }

    public function test_lembaga_bendahara_can_upload_massal_without_npwz_to_auto_register_new_members(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');
        $this->adminUser();

        $lembagaUser = $this->makeMuzakiUser(JenisMuzakiEnum::LEMBAGA, [
            'nama' => 'UPZ Sekretariat Daerah',
            'lembaga_instansi' => 'Sekretariat Daerah Kota Kediri',
        ]);

        // Kolom sesuai KasMasukTemplateWriter::HEADERS (No, tgl_transaksi, NPWZ, nama, NIK, No HP, zakat, ...)
        $xlsxFile = $this->buildKasMasukXlsx([
            ['1', '2026-04-01', '', 'Ahmad Fauzi', '3571012203900012', '081234509876', '250000'],
        ]);

        $previewRes = $this->actingAs($lembagaUser)->post(route('muzaki-upz.massal.preview'), [
            'file' => $xlsxFile,
        ]);

        $previewRes->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Anggota baru — NPWZ otomatis');

        $commitRes = $this->actingAs($lembagaUser)->post(route('muzaki-upz.massal.commit'), [
            'selected' => [2],
        ]);
        $commitRes->assertRedirect(route('muzaki-upz.massal.index'));

        $member = Muzaki::whereNik('3571012203900012')->first();
        $this->assertNotNull($member);
        $this->assertSame('Ahmad Fauzi', $member->nama);
        $this->assertSame(JenisMuzakiEnum::INDIVIDU, $member->jenis);
        $this->assertSame('Sekretariat Daerah Kota Kediri', $member->lembaga_instansi);
        $this->assertNotEmpty($member->npwz);
        $this->assertStringStartsWith('35713001', $member->npwz);
        $this->assertSame('081234509876', $member->no_hp);

        $batch = DonasiBatch::latest('id')->first();
        $this->assertNotNull($batch);
        $this->assertSame(1, $batch->total_transactions);
        $this->assertEquals(250000.0, (float) $batch->total_amount);

        $this->assertDatabaseHas('donasis', [
            'muzaki_id' => $member->id,
            'batch_id' => $batch->id,
            'jenis_dana' => JenisDanaEnum::ZAKAT_MAAL->value,
            'status' => DonationStatusEnum::PENDING->value,
        ]);
    }

    public function test_muzaki_kuitansi_and_print_receipt_features_are_removed(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $this->assertFalse(Route::has('muzaki-upz.kuitansi'));

        $muzakiUser = $this->makeMuzakiUser(JenisMuzakiEnum::INDIVIDU);
        $donasi = Donasi::create([
            'muzaki_id' => $muzakiUser->muzaki_id,
            'created_by' => $muzakiUser->id,
            'jumlah' => 250000,
            'jenis_dana' => JenisDanaEnum::ZAKAT_MAAL,
            'tanggal' => '2026-04-10',
            'metode' => 'transfer',
            'status' => DonationStatusEnum::APPROVED,
        ]);

        $this->actingAs($muzakiUser)->get('/muzaki-upz/kuitansi/'.$donasi->id)->assertNotFound();

        $this->actingAs($muzakiUser)->get(route('muzaki-upz.dashboard'))
            ->assertOk()
            ->assertDontSee('Kuitansi')
            ->assertDontSee('/muzaki-upz/kuitansi');

        $this->actingAs($muzakiUser)->get(route('muzaki-upz.riwayat'))
            ->assertOk()
            ->assertDontSee('Kuitansi')
            ->assertDontSee('Bukti Setor')
            ->assertDontSee('/muzaki-upz/kuitansi');

        $this->get($donasi->successUrl())
            ->assertOk()
            ->assertDontSee('Cetak Bukti');
    }
}
