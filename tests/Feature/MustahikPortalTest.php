<?php

namespace Tests\Feature;

use App\Enums\DonationStatusEnum;
use App\Enums\FileTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPermohonanEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Models\Mustahik;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\LandingPageSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MustahikPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_mustahik_registers_logs_in_automatically_submits_and_reviews_aid_application(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');

        $program = Program::create([
            'nama' => 'Kediri Peduli',
            'deskripsi' => 'Bantuan sosial mustahik',
            'status' => 'aktif',
        ]);

        // 1. Register rejected without accept_terms and required documents (KTP, KK, SKTM)
        $this->post(route('portal-mustahik.register.store'), [
            'nama' => 'Siti Mustahik',
            'nik' => '3571015001900001',
            'no_hp' => '081234567801',
            'email' => 'siti.mustahik@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'jenis_kelamin' => 'P',
            'alamat' => 'Jl. Dhoho No. 10',
        ])->assertSessionHasErrors(['accept_terms', 'ktp', 'kk', 'sktm']);

        // 2. Register with accept_terms & proof docs -> auto login & redirect to dashboard
        $regRes = $this->post(route('portal-mustahik.register.store'), [
            'nama' => 'Siti Mustahik',
            'nik' => '3571015001900001',
            'no_hp' => '081234567801',
            'email' => 'siti.mustahik@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'jenis_kelamin' => 'P',
            'kecamatan' => 'KEC. KOTA',
            'kelurahan' => 'KEL. DANDANGAN',
            'alamat' => 'Jl. Dhoho No. 10',
            'ktp' => UploadedFile::fake()->image('ktp-daftar.jpg'),
            'kk' => UploadedFile::fake()->image('kk-daftar.jpg'),
            'sktm' => UploadedFile::fake()->create('sktm-daftar.pdf', 80, 'application/pdf'),
            'accept_terms' => '1',
        ]);
        $regRes->assertRedirect(route('portal-mustahik.dashboard'));

        $user = User::where('email', 'siti.mustahik@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(RoleEnum::MUSTAHIK, $user->role);
        $this->assertFalse($user->hasPermission(PermissionEnum::VIEW_MUSTAHIKS));
        $this->assertAuthenticatedAs($user);

        // Dashboard shows pending verification status
        $this->get(route('portal-mustahik.dashboard'))
            ->assertOk()
            ->assertSee('Siti Mustahik')
            ->assertSee('Pendaftaran Menunggu Verifikasi Admin');

        // 3. Submit new aid application from inside portal reusing saved KTP & KK
        $applyRes = $this->post(route('portal-mustahik.ajukan.store'), [
            'nama' => 'Siti Mustahik',
            'nik' => '3571015001900001',
            'no_hp' => '081234567801',
            'jenis_kelamin' => 'P',
            'kecamatan' => 'KEC. KOTA',
            'kelurahan' => 'KEL. DANDANGAN',
            'alamat' => 'Jl. Dhoho No. 10',
            'program_id' => $program->id,
            'nominal_pengajuan' => 1500000,
            'keterangan' => 'Biaya sekolah anak',
            'surat_permohonan' => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm.jpg'),
            'bukti_desil' => UploadedFile::fake()->image('desil.jpg'),
            'foto_kondisi' => [UploadedFile::fake()->image('rumah.jpg')],
            'accept_terms' => '1',
        ]);

        $permohonan = Permohonan::latest('id')->first();
        $this->assertNotNull($permohonan);
        $registration = Registration::where('user_id', $user->id)->first();
        $this->assertNotNull($registration);
        $savedFiles = $permohonan->files()->get();
        $this->assertCount(6, $savedFiles);
        $this->assertSame($registration->data['dokumen']['ktp'], $savedFiles->firstWhere('file_type', FileTypeEnum::KTP)->file_path);
        $this->assertSame($registration->data['dokumen']['kk'], $savedFiles->firstWhere('file_type', FileTypeEnum::KK)->file_path);
        $applyRes->assertRedirect(route('portal-mustahik.permohonan.show', $permohonan));

        // 4. Dashboard & detail show the submitted application
        $this->get(route('portal-mustahik.dashboard'))
            ->assertOk()
            ->assertSee($permohonan->reference_number)
            ->assertSee('Kediri Peduli')
            ->assertSee('1.500.000');

        $this->get(route('portal-mustahik.permohonan.show', $permohonan))
            ->assertOk()
            ->assertSee($permohonan->reference_number)
            ->assertSee('Biaya sekolah anak')
            ->assertSee('Menunggu Verifikasi');

        // 5. Admin approves registration -> auto-links mustahik_id & NRM
        $admin = User::factory()->create([
            'role' => RoleEnum::ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('verifikasi.registrasi.verify', $registration), ['decision' => 'approved'])
            ->assertRedirect();

        $user->refresh();
        $this->assertNotNull($user->mustahik_id);
        $this->assertNotEmpty($user->mustahik->nrm);
        $this->assertIsArray($user->mustahik->dokumen_persyaratan);
        $this->assertArrayHasKey('ktp', $user->mustahik->dokumen_persyaratan);
        $this->assertArrayHasKey('kk', $user->mustahik->dokumen_persyaratan);
        $this->assertArrayHasKey('sktm', $user->mustahik->dokumen_persyaratan);
        Storage::disk('private')->assertExists($user->mustahik->dokumen_persyaratan['ktp']);
        Storage::disk('private')->assertExists($user->mustahik->dokumen_persyaratan['kk']);
        Storage::disk('private')->assertExists($user->mustahik->dokumen_persyaratan['sktm']);

        // 6. Admin approves aid & creates penyaluran -> mustahik sees approved & disbursement
        $permohonan->update([
            'mustahik_id' => $user->mustahik_id,
            'nominal_disetujui' => 1250000,
            'status' => StatusPermohonanEnum::PROCESSED->value,
        ]);
        Penyaluran::create([
            'mustahik_id' => $user->mustahik_id,
            'program_id' => $program->id,
            'jumlah' => 1250000,
            'jenis_bantuan' => 'Tunai',
            'tanggal' => now()->toDateString(),
            'status' => DonationStatusEnum::APPROVED->value,
        ]);

        $this->actingAs($user)
            ->get(route('portal-mustahik.dashboard'))
            ->assertOk()
            ->assertSee($user->mustahik->nrm)
            ->assertSee('1.250.000')
            ->assertSee('Tersalurkan');
    }

    public function test_mustahik_cannot_access_other_mustahik_application_or_admin_dashboard(): void
    {
        $mustahikA = Mustahik::create([
            'nama' => 'Mustahik A',
            'nik' => '3571015001900011',
            'no_hp' => '081234567811',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);
        $userA = User::create([
            'name' => 'Mustahik A',
            'email' => 'mustahik.a@example.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnum::MUSTAHIK,
            'mustahik_id' => $mustahikA->id,
            'is_active' => true,
        ]);

        $otherPermohonan = Permohonan::create([
            'reference_number' => 'PRQ-20261207-OTHER001',
            'nik' => '3571015001900099',
            'nama' => 'Mustahik B',
            'alamat' => 'Jl. Lain No. 2',
            'no_hp' => '081234567899',
            'nominal_pengajuan' => 500000,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
        ]);

        // Cannot view other mustahik's application
        $this->actingAs($userA)
            ->get(route('portal-mustahik.permohonan.show', $otherPermohonan))
            ->assertForbidden();

        // Admin /dashboard redirects mustahik back to portal-mustahik.dashboard
        $this->actingAs($userA)
            ->get(route('dashboard'))
            ->assertRedirect(route('portal-mustahik.dashboard'));

        // Login via NIK works through encrypted blind index
        auth()->logout();
        $this->post(route('portal-mustahik.login.store'), [
            'login' => '3571015001900011',
            'password' => 'secret123',
        ])->assertRedirect(route('portal-mustahik.dashboard'));
    }

    public function test_existing_mustahik_registering_links_automatically_and_sees_prior_applications(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');

        $existing = Mustahik::create([
            'nama' => 'Pak Slamet',
            'nik' => '3571015001900022',
            'kategori' => 'fakir',
            'status' => 'aktif',
        ]);
        $prior = Permohonan::create([
            'reference_number' => 'PRQ-20261207-PRIOR001',
            'mustahik_id' => $existing->id,
            'nik' => '3571015001900022',
            'nama' => 'Pak Slamet',
            'alamat' => 'Jl. Veteran No. 5',
            'no_hp' => '081234567822',
            'nominal_pengajuan' => 2000000,
            'status' => StatusPermohonanEnum::APPROVED->value,
            'nominal_disetujui' => 1750000,
        ]);

        $this->post(route('portal-mustahik.register.store'), [
            'nama' => 'Pak Slamet',
            'nik' => '3571015001900022',
            'no_hp' => '081234567822',
            'email' => 'pak.slamet@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Veteran No. 5',
            'ktp' => UploadedFile::fake()->image('ktp-slamet.jpg'),
            'kk' => UploadedFile::fake()->image('kk-slamet.jpg'),
            'sktm' => UploadedFile::fake()->image('sktm-slamet.jpg'),
            'accept_terms' => '1',
        ])->assertRedirect(route('portal-mustahik.dashboard'));

        $existing->refresh();
        $this->assertIsArray($existing->dokumen_persyaratan);
        $this->assertArrayHasKey('ktp', $existing->dokumen_persyaratan);
        $this->assertArrayHasKey('kk', $existing->dokumen_persyaratan);
        $this->assertArrayHasKey('sktm', $existing->dokumen_persyaratan);

        $this->get(route('portal-mustahik.dashboard'))
            ->assertOk()
            ->assertSee($existing->nrm)
            ->assertSee($prior->reference_number)
            ->assertSee('1.750.000');
    }

    public function test_rejected_mustahik_account_is_blocked_from_ajukan_bantuan(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $user = User::create([
            'name' => 'Mustahik Ditolak',
            'email' => 'ditolak@example.com',
            'password' => Hash::make('Password123'),
            'role' => RoleEnum::MUSTAHIK,
            'is_active' => true,
        ]);

        Registration::create([
            'kode' => 'REG-TEST-REJECTED',
            'user_id' => $user->id,
            'tipe' => 'mustahik',
            'kategori' => 'perorangan',
            'nik' => '3571019999000011',
            'data' => [
                'nama' => 'Mustahik Ditolak',
                'no_hp' => '081234560000',
                'alamat' => 'Jl. Melati No. 1',
            ],
            'status' => StatusRegistrasiEnum::REJECTED,
            'alasan_tolak' => 'Domisili di luar Kota Kediri.',
        ]);

        $program = Program::create([
            'nama' => 'Bantuan Pengobatan',
            'slug' => 'bantuan-pengobatan',
            'status' => 'aktif',
        ]);

        $this->actingAs($user);

        $this->get(route('portal-mustahik.dashboard'))
            ->assertOk()
            ->assertSee('Pengajuan Dinonaktifkan')
            ->assertSee('Domisili di luar Kota Kediri.')
            ->assertDontSee('Ajukan Bantuan Sekarang');

        $this->get(route('portal-mustahik.ajukan'))
            ->assertRedirect(route('portal-mustahik.dashboard'))
            ->assertSessionHas('error');

        $this->post(route('portal-mustahik.ajukan.store'), [
            'program_id' => $program->id,
            'nominal_pengajuan' => 500000,
        ])->assertRedirect(route('portal-mustahik.dashboard'))
            ->assertSessionHas('error');
    }

    public function test_mustahik_public_pages_exclude_ibnu_sabil_and_smart_link_programs(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $program = Program::create([
            'nama' => 'Bantuan Modal Usaha',
            'slug' => 'bantuan-modal-usaha',
            'status' => 'aktif',
        ]);

        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Khusus Ibnu Sabil (musafir)');

        $this->get(route('landing.mustahik'))
            ->assertOk()
            ->assertSee('Penanganan Khusus Ibnu Sabil (Musafir di Kota Kediri)')
            ->assertSee('https://wa.me/6281234567890')
            ->assertSee('1 pengajuan bantuan dalam 1 tahun terakhir')
            ->assertSee('Lampiran Desil terbaru (wajib)')
            ->assertSee(route('portal-mustahik.register'));

        $this->get(route('public.registrasi.pilih'))
            ->assertOk()
            ->assertSee('Catatan Ibnu Sabil (Musafir)');

        $this->get(route('public.registrasi.form', ['tipe' => 'mustahik', 'kategori' => 'lembaga']))
            ->assertOk()
            ->assertSee('KTP Penanggung Jawab')
            ->assertSee('Akta / SK Lembaga')
            ->assertDontSee('Scan SKTM');

        $this->get(route('portal-mustahik.register'))
            ->assertOk()
            ->assertSee('Khusus Warga Kota Kediri (Bukan Ibnu Sabil / Musafir)')
            ->assertSee('https://wa.me/6281234567890');

        $this->get(route('public.permohonan.create'))
            ->assertOk()
            ->assertSee('Khusus Warga Kota Kediri (Bukan Ibnu Sabil / Musafir)');

        $mustahikUser = User::create([
            'name' => 'Mustahik Aktif',
            'email' => 'aktif@example.com',
            'password' => Hash::make('Password123'),
            'role' => RoleEnum::MUSTAHIK,
            'is_active' => true,
        ]);

        $this->actingAs($mustahikUser);

        $this->get(route('landing.mustahik'))
            ->assertOk()
            ->assertSee(route('portal-mustahik.ajukan', ['program_id' => $program->id]));

        $this->get(route('portal-mustahik.ajukan'))
            ->assertOk()
            ->assertSee('Pengajuan Online Dikhususkan Warga Kota Kediri (Non-Ibnu Sabil)')
            ->assertSee('https://wa.me/6281234567890');
    }

    public function test_mustahik_dashboard_aggregates_status_counts_and_synced_penyaluran_summary(): void
    {
        $mustahik = Mustahik::create([
            'nama' => 'Shofwan Uji',
            'nik' => '3571010108050099',
            'no_hp' => '081335125499',
            'alamat' => 'Jl. Penanggungan',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        $user = User::create([
            'name' => 'Shofwan Uji',
            'email' => 'shofwan.uji@example.com',
            'password' => Hash::make('Password123'),
            'role' => RoleEnum::MUSTAHIK,
            'mustahik_id' => $mustahik->id,
            'is_active' => true,
        ]);

        $program = Program::create([
            'nama' => 'Kediri Sehat',
            'slug' => 'kediri-sehat',
            'status' => 'aktif',
        ]);

        Permohonan::create([
            'reference_number' => 'PRQ-20261222-WAIT',
            'mustahik_id' => $mustahik->id,
            'nik' => $mustahik->nik,
            'nama' => $mustahik->nama,
            'alamat' => $mustahik->alamat,
            'no_hp' => $mustahik->no_hp,
            'program_id' => $program->id,
            'nominal_pengajuan' => 400000,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
        ]);

        Permohonan::create([
            'reference_number' => 'PRQ-20261222-REJ',
            'mustahik_id' => $mustahik->id,
            'nik' => $mustahik->nik,
            'nama' => $mustahik->nama,
            'alamat' => $mustahik->alamat,
            'no_hp' => $mustahik->no_hp,
            'program_id' => $program->id,
            'nominal_pengajuan' => 600000,
            'status' => StatusPermohonanEnum::REJECTED->value,
            'rejection_reason' => 'Berkas belum sesuai',
        ]);

        Penyaluran::create([
            'mustahik_id' => $mustahik->id,
            'program_id' => $program->id,
            'jumlah' => 500000,
            'jenis_bantuan' => 'Tunai',
            'tanggal' => now()->toDateString(),
            'status' => DonationStatusEnum::APPROVED->value,
        ]);
        Penyaluran::create([
            'mustahik_id' => $mustahik->id,
            'program_id' => $program->id,
            'jumlah' => 300000,
            'jenis_bantuan' => 'Tunai',
            'tanggal' => now()->toDateString(),
            'status' => DonationStatusEnum::PENDING->value,
        ]);

        $this->actingAs($user)
            ->get(route('portal-mustahik.dashboard'))
            ->assertOk()
            ->assertSee('Termasuk 1 pengajuan ditolak')
            ->assertSee('1 menunggu, 0 terverifikasi')
            ->assertSee('1 kali penyaluran disetujui')
            ->assertSee('Rp 500.000')
            ->assertSee('Lengkapi Profil &amp; Berkas (KTP/KK)', false);
    }
}
