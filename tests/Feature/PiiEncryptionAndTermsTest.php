<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AuditLog;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use App\Support\PiiCrypto;
use Database\Seeders\LandingPageSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PiiEncryptionAndTermsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_fields_are_encrypted_in_database_and_decrypted_on_models(): void
    {
        $mustahik = Mustahik::create([
            'nama' => 'Budi Mustahik',
            'nik' => '3571011203850011',
            'no_hp' => '081335974917',
            'email' => 'budi.mustahik@example.com',
            'alamat' => 'Jl. Dhoho No. 99 Kediri',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);
        $mustahik->refresh();

        $rawMustahik = DB::table('mustahiks')->where('id', $mustahik->id)->first();
        $this->assertNotSame('3571011203850011', $rawMustahik->nik);
        $this->assertNotSame('081335974917', $rawMustahik->no_hp);
        $this->assertNotSame('budi.mustahik@example.com', $rawMustahik->email);
        $this->assertNotSame('Jl. Dhoho No. 99 Kediri', $rawMustahik->alamat);
        $this->assertNotSame($mustahik->nrm, $rawMustahik->nrm);
        $this->assertTrue(PiiCrypto::isEncrypted($rawMustahik->nik));
        $this->assertTrue(PiiCrypto::isEncrypted($rawMustahik->no_hp));
        $this->assertTrue(PiiCrypto::isEncrypted($rawMustahik->nrm));
        $this->assertSame(PiiCrypto::hashId('3571011203850011'), $rawMustahik->nik_hash);
        $this->assertSame(PiiCrypto::hashPhone('+6281335974917'), $rawMustahik->no_hp_hash);

        $this->assertSame('3571011203850011', $mustahik->nik);
        $this->assertSame('081335974917', $mustahik->no_hp);
        $this->assertSame('budi.mustahik@example.com', $mustahik->email);
        $this->assertSame('Jl. Dhoho No. 99 Kediri', $mustahik->alamat);
        $this->assertNotEmpty($mustahik->nrm);

        $muzaki = Muzaki::create([
            'nama' => 'Ahmad Muzaki',
            'jenis' => 'individu',
            'nik' => '3571011203850022',
            'npwp' => '123456789012345',
            'nip' => '198503122010011002',
            'no_hp' => '081335974917',
            'email' => 'ahmad.muzaki@example.com',
            'alamat' => 'Jl. Brawijaya No. 12',
        ]);
        $muzaki->refresh();

        $rawMuzaki = DB::table('muzakis')->where('id', $muzaki->id)->first();
        $this->assertNotSame('3571011203850022', $rawMuzaki->nik);
        $this->assertNotSame($muzaki->npwz, $rawMuzaki->npwz);
        $this->assertNotSame('123456789012345', $rawMuzaki->npwp);
        $this->assertNotSame('198503122010011002', $rawMuzaki->nip);
        $this->assertNotSame('081335974917', $rawMuzaki->no_hp);
        $this->assertNotSame($muzaki->no_registrasi, $rawMuzaki->no_registrasi);
        $this->assertTrue(PiiCrypto::isEncrypted($rawMuzaki->npwz));
        $this->assertTrue(PiiCrypto::isEncrypted($rawMuzaki->nik));
        $this->assertTrue(PiiCrypto::isEncrypted($rawMuzaki->no_hp));
        $this->assertSame(PiiCrypto::hashId($muzaki->npwz), $rawMuzaki->npwz_hash);

        $this->assertSame('3571011203850022', $muzaki->nik);
        $this->assertStringStartsWith('35713001', $muzaki->npwz);
        $this->assertSame('R' . $muzaki->npwz, $muzaki->no_registrasi);

        // Audit logs must redact sensitive PII keys
        $audit = AuditLog::where('model_type', Muzaki::class)->where('model_id', $muzaki->id)->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertSame('[TERENKRIPSI]', $audit->changes['nik']);
        $this->assertSame('[TERENKRIPSI]', $audit->changes['no_hp']);
        $this->assertSame('[TERENKRIPSI]', $audit->changes['npwz']);
        $this->assertSame('Ahmad Muzaki', $audit->changes['nama']);
    }

    public function test_muzaki_upz_login_by_phone_and_duplicate_nik_checks_work_with_blind_index(): void
    {
        $muzaki = Muzaki::create([
            'nama' => 'Donatur UPZ',
            'jenis' => 'individu',
            'nik' => '3571011203850033',
            'no_hp' => '081335974917',
            'email' => 'donatur.upz@example.com',
            'is_active' => true,
        ]);

        User::create([
            'name' => $muzaki->nama,
            'email' => 'donatur.upz@example.com',
            'password' => Hash::make('password123'),
            'role' => RoleEnum::MUZAKI_UPZ,
            'muzaki_id' => $muzaki->id,
            'is_active' => true,
        ]);

        // Login with +62 format still matches stored 08 format via normalized phone blind index
        $loginRes = $this->post(route('muzaki-upz.login.store'), [
            'login' => '+6281335974917',
            'password' => 'password123',
        ]);
        $loginRes->assertRedirect(route('muzaki-upz.dashboard'));

        // Public cek-nik still resolves encrypted mustahik NIK
        Mustahik::create([
            'nama' => 'Mustahik Aktif',
            'nik' => '3571011203850044',
            'kategori' => 'fakir',
            'status' => 'aktif',
        ]);
        $cekRes = $this->getJson(route('public.permohonan.cek-nik', ['nik' => '3571011203850044']));
        $cekRes->assertOk()->assertJson(['nama' => 'M******* A****']);
        $this->assertStringNotContainsString('Mustahik Aktif', $cekRes->getContent());

        // Sequential NPWZ generation produces strictly higher distinct NPWZ
        $second = Muzaki::create([
            'nama' => 'Donatur Kedua',
            'jenis' => 'individu',
            'nik' => '3571011203850055',
        ]);
        $this->assertNotSame($muzaki->npwz, $second->npwz);
        $this->assertGreaterThan((int) substr($muzaki->npwz, 8), (int) substr($second->npwz, 8));
    }

    public function test_public_registration_requires_terms_consent_and_encrypts_registration_record(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        // Rute registrasi tanpa akun untuk Muzaki sekarang diarahkan ke Portal Muzaki
        $this->get(route('public.registrasi.form', ['tipe' => 'muzaki', 'kategori' => 'perorangan']))
            ->assertRedirect(route('muzaki-upz.register', ['kategori' => 'perorangan']));
        $this->post(route('public.registrasi.store'), [
            'tipe' => 'muzaki',
            'kategori' => 'perorangan',
        ])->assertRedirect(route('muzaki-upz.register', ['kategori' => 'perorangan']));

        $this->get(route('public.registrasi.form', ['tipe' => 'mustahik', 'kategori' => 'lembaga']))
            ->assertOk()
            ->assertSee('Syarat &amp; Ketentuan', false)
            ->assertSee('name="accept_terms"', false);

        // Missing accept_terms should fail validation
        $rejected = $this->post(route('public.registrasi.store'), [
            'tipe' => 'mustahik',
            'kategori' => 'lembaga',
            'nama_lembaga' => 'Yayasan Peduli Umat',
            'nama_pimpinan' => 'H. Ahmad',
            'nik' => '3571011203850066',
            'alamat' => 'Jl. Merdeka No. 1',
            'no_hp' => '081234567890',
        ]);
        $rejected->assertSessionHasErrors('accept_terms');
        $this->assertDatabaseCount('registrations', 0);

        // With accept_terms checked -> succeeds, stores consent timestamp, encrypts nik + data
        $accepted = $this->post(route('public.registrasi.store'), [
            'tipe' => 'mustahik',
            'kategori' => 'lembaga',
            'nama_lembaga' => 'Yayasan Peduli Umat',
            'nama_pimpinan' => 'H. Ahmad',
            'nik' => '3571011203850066',
            'alamat' => 'Jl. Merdeka No. 1',
            'no_hp' => '081234567890',
            'accept_terms' => '1',
        ]);

        $reg = Registration::latest('id')->first();
        $this->assertNotNull($reg);
        $accepted->assertRedirect(route('public.registrasi.track', $reg->kode));
        $this->assertNotNull($reg->terms_accepted_at);
        $this->assertSame(PiiCrypto::TERMS_VERSION, $reg->terms_version);

        $rawReg = DB::table('registrations')->where('id', $reg->id)->first();
        $this->assertTrue(PiiCrypto::isEncrypted($rawReg->nik));
        $this->assertTrue(PiiCrypto::isEncrypted($rawReg->data));
        $this->assertStringNotContainsString('3571011203850066', (string) $rawReg->data);
        $this->assertStringNotContainsString('081234567890', (string) $rawReg->data);
        $this->assertSame('3571011203850066', $reg->nik);
        $this->assertSame('081234567890', $reg->data['no_hp']);

        // Duplicate NIK registration must be rejected by UniqueEncrypted
        $dup = $this->post(route('public.registrasi.store'), [
            'tipe' => 'mustahik',
            'kategori' => 'lembaga',
            'nama_lembaga' => 'Yayasan Duplikat',
            'nik' => '3571011203850066',
            'alamat' => 'Jl. Merdeka No. 2',
            'no_hp' => '081234567891',
            'accept_terms' => '1',
        ]);
        $dup->assertSessionHasErrors('nik');
    }

    public function test_muzaki_upz_register_and_permohonan_require_terms_consent(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');

        $this->get(route('muzaki-upz.register'))
            ->assertOk()
            ->assertSee('name="accept_terms"', false);

        $upzRejected = $this->post(route('muzaki-upz.register.store'), [
            'nama' => 'Calon UPZ',
            'email' => 'calon.upz@example.com',
            'no_hp' => '081234567899',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'nik' => '3571011203850077',
            'jenis_kelamin' => 'L',
            'alamat_rumah' => 'Jl. Sudirman No. 5',
        ]);
        $upzRejected->assertSessionHasErrors('accept_terms');

        $upzAccepted = $this->post(route('muzaki-upz.register.store'), [
            'nama' => 'Calon UPZ',
            'email' => 'calon.upz@example.com',
            'no_hp' => '081234567899',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'nik' => '3571011203850077',
            'jenis_kelamin' => 'L',
            'alamat_rumah' => 'Jl. Sudirman No. 5',
            'accept_terms' => '1',
        ]);
        $reg = Registration::where('tipe', 'muzaki_upz')->latest('id')->first();
        $this->assertNotNull($reg);
        $upzAccepted->assertRedirect(route('muzaki-upz.register.success', ['kode' => $reg->kode]));
        $this->assertNotNull($reg->terms_accepted_at);

        $program = Program::create(['nama' => 'Kediri Peduli', 'status' => 'aktif']);

        $permohonanRejected = $this->post(route('public.permohonan.store'), [
            'nik' => '3571011203850088',
            'nama' => 'Pemohon Bantuan',
            'alamat' => 'Jl. Ahmad Yani No. 7',
            'no_hp' => '081299998888',
            'program_id' => $program->id,
            'nominal_pengajuan' => 1000000,
            'surat_permohonan' => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm.jpg'),
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'kk' => UploadedFile::fake()->image('kk.jpg'),
        ]);
        $permohonanRejected->assertSessionHasErrors('accept_terms');
    }
}
