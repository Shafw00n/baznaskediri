<?php

namespace Tests\Feature;

use App\Enums\FileTypeEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPermohonanEnum;
use App\Models\Mustahik;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\User;
use Database\Seeders\LandingPageSettingSeeder;
use Database\Seeders\ProgramBaznasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BaznasProgramAndAnnualRuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_four_official_programs_with_requirements_and_landing_detail(): void
    {
        $this->seed([LandingPageSettingSeeder::class, ProgramBaznasSeeder::class]);

        $rutilahu = Program::where('slug', 'rutilahu')->first();
        $pengobatan = Program::where('slug', 'bantuan-pengobatan')->first();
        $fakir = Program::where('slug', 'bantuan-biaya-hidup-bulanan-fakir')->first();
        $usaha = Program::where('slug', 'bantuan-modal-usaha')->first();

        $this->assertNotNull($rutilahu);
        $this->assertNotNull($pengobatan);
        $this->assertNotNull($fakir);
        $this->assertNotNull($usaha);

        $this->assertFalse($rutilahu->is_recurring);
        $this->assertTrue($rutilahu->requiresExtraDoc('bukti_desil'));
        $this->assertTrue($rutilahu->requiresExtraDoc('foto_kondisi'));
        $this->assertTrue($rutilahu->requiresExtraDoc('rab'));

        $this->assertTrue($fakir->is_recurring);
        $this->assertEquals(200000.0, (float) $fakir->nominal_referensi);

        $this->get(route('landing.program.show', $rutilahu->slug))
            ->assertOk()
            ->assertSee('Warga Kota Kediri')
            ->assertSee('RAB Rehabilitasi Rutilahu');

        $this->get(route('landing.program.show', $fakir->slug))
            ->assertOk()
            ->assertSee('200.000/bulan');
    }

    public function test_rutilahu_requires_desil_multi_photos_and_rab_uploads(): void
    {
        $this->seed([LandingPageSettingSeeder::class, ProgramBaznasSeeder::class]);
        Storage::fake('private');

        $rutilahu = Program::where('slug', 'rutilahu')->firstOrFail();

        // Missing bukti_desil, foto_kondisi, rab fails validation
        $this->post(route('public.permohonan.store'), [
            'nik' => '3571011203850055',
            'nama' => 'Pak Joko Rutilahu',
            'alamat' => 'Jl. Semeru No. 12',
            'no_hp' => '081234567855',
            'program_id' => $rutilahu->id,
            'nominal_pengajuan' => 15000000,
            'surat_permohonan' => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm.jpg'),
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'kk' => UploadedFile::fake()->image('kk.jpg'),
            'accept_terms' => '1',
        ])->assertSessionHasErrors(['bukti_desil', 'foto_kondisi', 'rab']);

        // Complete upload with 2 condition photos + desil + rab succeeds
        $this->post(route('public.permohonan.store'), [
            'nik' => '3571011203850055',
            'nama' => 'Pak Joko Rutilahu',
            'alamat' => 'Jl. Semeru No. 12',
            'no_hp' => '081234567855',
            'program_id' => $rutilahu->id,
            'nominal_pengajuan' => 15000000,
            'surat_permohonan' => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm.jpg'),
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'kk' => UploadedFile::fake()->image('kk.jpg'),
            'bukti_desil' => UploadedFile::fake()->image('desil.png'),
            'rab' => UploadedFile::fake()->create('rab.pdf', 100, 'application/pdf'),
            'foto_kondisi' => [
                UploadedFile::fake()->image('depan.jpg'),
                UploadedFile::fake()->image('atap-roboh.jpg'),
            ],
            'accept_terms' => '1',
        ])->assertRedirect();

        $permohonan = Permohonan::latest('id')->firstOrFail();
        $files = $permohonan->files()->get();

        // 4 base docs + 1 desil + 1 rab + 2 photos = 8 files
        $this->assertCount(8, $files);
        $this->assertCount(2, $files->where('file_type', FileTypeEnum::FOTO_KONDISI));
        $this->assertNotNull($files->firstWhere('file_type', FileTypeEnum::BUKTI_DESIL));
        $this->assertNotNull($files->firstWhere('file_type', FileTypeEnum::RAB));

        // Program non-RUTILAHU juga wajib bukti_desil dan foto_kondisi (dokumen_lainnya tetap opsional)
        $pengobatan = Program::where('slug', 'bantuan-pengobatan')->firstOrFail();
        $this->post(route('public.permohonan.store'), [
            'nik' => '3571011203850056',
            'nama' => 'Pak Pengobatan',
            'alamat' => 'Jl. Wilis No. 3',
            'no_hp' => '081234567856',
            'program_id' => $pengobatan->id,
            'nominal_pengajuan' => 1500000,
            'surat_permohonan' => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm.jpg'),
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'kk' => UploadedFile::fake()->image('kk.jpg'),
            'accept_terms' => '1',
        ])->assertSessionHasErrors(['bukti_desil', 'foto_kondisi']);
    }

    public function test_mustahik_limited_to_one_regular_application_per_year_except_recurring_fakir(): void
    {
        $this->seed([LandingPageSettingSeeder::class, ProgramBaznasSeeder::class]);
        Storage::fake('private');

        $usaha = Program::where('slug', 'bantuan-modal-usaha')->firstOrFail();
        $pengobatan = Program::where('slug', 'bantuan-pengobatan')->firstOrFail();
        $fakir = Program::where('slug', 'bantuan-biaya-hidup-bulanan-fakir')->firstOrFail();

        $mustahik = Mustahik::create([
            'nama' => 'Bu Aminah',
            'nik' => '3571015001900077',
            'no_hp' => '081234567877',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);
        $user = User::create([
            'name' => 'Bu Aminah',
            'email' => 'aminah.limit@example.com',
            'password' => Hash::make('secret123'),
            'role' => RoleEnum::MUSTAHIK,
            'mustahik_id' => $mustahik->id,
            'is_active' => true,
        ]);

        // 1. First regular application (Modal Usaha) succeeds
        $this->actingAs($user)->post(route('portal-mustahik.ajukan.store'), [
            'nama' => 'Bu Aminah',
            'nik' => '3571015001900077',
            'no_hp' => '081234567877',
            'alamat' => 'Jl. Penanggungan No. 5',
            'program_id' => $usaha->id,
            'nominal_pengajuan' => 2500000,
            'surat_permohonan' => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm.jpg'),
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'kk' => UploadedFile::fake()->image('kk.jpg'),
            'bukti_desil' => UploadedFile::fake()->image('desil.jpg'),
            'foto_kondisi' => [UploadedFile::fake()->image('warung.jpg')],
            'accept_terms' => '1',
        ])->assertRedirect();

        // 2. Second regular application (Bantuan Pengobatan) within 1 year MUST be blocked
        $this->actingAs($user)->post(route('portal-mustahik.ajukan.store'), [
            'nama' => 'Bu Aminah',
            'nik' => '3571015001900077',
            'no_hp' => '081234567877',
            'alamat' => 'Jl. Penanggungan No. 5',
            'program_id' => $pengobatan->id,
            'nominal_pengajuan' => 1500000,
            'surat_permohonan' => UploadedFile::fake()->create('surat2.pdf', 50, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm2.jpg'),
            'ktp' => UploadedFile::fake()->image('ktp2.jpg'),
            'kk' => UploadedFile::fake()->image('kk2.jpg'),
            'bukti_desil' => UploadedFile::fake()->image('desil2.jpg'),
            'foto_kondisi' => [UploadedFile::fake()->image('sakit.jpg')],
            'accept_terms' => '1',
        ])->assertSessionHasErrors('program_id');

        // Also blocked via public submission form
        auth()->logout();
        $this->post(route('public.permohonan.store'), [
            'nik' => '3571015001900077',
            'nama' => 'Bu Aminah',
            'alamat' => 'Jl. Penanggungan No. 5',
            'no_hp' => '081234567877',
            'program_id' => $pengobatan->id,
            'nominal_pengajuan' => 1500000,
            'surat_permohonan' => UploadedFile::fake()->create('surat2.pdf', 50, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm2.jpg'),
            'ktp' => UploadedFile::fake()->image('ktp2.jpg'),
            'kk' => UploadedFile::fake()->image('kk2.jpg'),
            'bukti_desil' => UploadedFile::fake()->image('desil3.jpg'),
            'foto_kondisi' => [UploadedFile::fake()->image('sakit.jpg')],
            'accept_terms' => '1',
        ])->assertSessionHasErrors('program_id');

        // 3. Admin approves the first one; a second pending one (e.g., race/admin direct) cannot also be approved
        $first = Permohonan::firstOrFail();
        $admin = User::factory()->create(['role' => RoleEnum::ADMIN, 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('permohonans.verify', $first), [
                'decision' => 'approved',
                'nominal_disetujui' => 2000000,
                'auto_kas_keluar' => '0',
            ])->assertRedirect();
        $this->assertSame(StatusPermohonanEnum::APPROVED, $first->fresh()->status);

        $duplicatePending = Permohonan::create([
            'reference_number' => 'PRQ-20261207-RACE01',
            'mustahik_id' => $mustahik->id,
            'nik' => '3571015001900077',
            'nama' => 'Bu Aminah',
            'alamat' => 'Jl. Penanggungan No. 5',
            'no_hp' => '081234567877',
            'program_id' => $pengobatan->id,
            'nominal_pengajuan' => 1000000,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
        ]);

        $this->actingAs($admin)
            ->post(route('permohonans.verify', $duplicatePending), [
                'decision' => 'approved',
                'nominal_disetujui' => 1000000,
                'auto_kas_keluar' => '0',
            ])->assertSessionHas('error');
        $this->assertSame(StatusPermohonanEnum::PENDING_VERIFIKASI, $duplicatePending->fresh()->status);

        // 4. Recurring Fakir monthly living aid IS exempt and can be submitted & approved multiple times!
        $fakirMustahik = Mustahik::create([
            'nama' => 'Mbah Karto',
            'nik' => '3571010101400088',
            'no_hp' => '081234567888',
            'kategori' => 'fakir',
            'status' => 'aktif',
        ]);

        // Month 1 approved
        $fakirOne = Permohonan::create([
            'reference_number' => 'PRQ-20261107-FAKIR01',
            'mustahik_id' => $fakirMustahik->id,
            'nik' => '3571010101400088',
            'nama' => 'Mbah Karto',
            'alamat' => 'Jl. Mojoroto No. 9',
            'no_hp' => '081234567888',
            'program_id' => $fakir->id,
            'nominal_pengajuan' => 200000,
            'nominal_disetujui' => 200000,
            'status' => StatusPermohonanEnum::PROCESSED->value,
        ]);
        $this->assertNotNull($fakirOne);

        // Month 2 submission for same recurring Fakir program succeeds!
        $this->post(route('public.permohonan.store'), [
            'nik' => '3571010101400088',
            'nama' => 'Mbah Karto',
            'alamat' => 'Jl. Mojoroto No. 9',
            'no_hp' => '081234567888',
            'program_id' => $fakir->id,
            'nominal_pengajuan' => 200000,
            'surat_permohonan' => UploadedFile::fake()->create('surat-fakir.pdf', 50, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm-fakir.jpg'),
            'ktp' => UploadedFile::fake()->image('ktp-fakir.jpg'),
            'kk' => UploadedFile::fake()->image('kk-fakir.jpg'),
            'bukti_desil' => UploadedFile::fake()->image('desil-fakir.jpg'),
            'foto_kondisi' => [UploadedFile::fake()->image('kondisi-fakir.jpg')],
            'accept_terms' => '1',
        ])->assertRedirect();

        $fakirTwo = Permohonan::where('program_id', $fakir->id)->latest('id')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('permohonans.verify', $fakirTwo), [
                'decision' => 'approved',
                'nominal_disetujui' => 200000,
                'auto_kas_keluar' => '0',
            ])->assertRedirect();
        $this->assertSame(StatusPermohonanEnum::APPROVED, $fakirTwo->fresh()->status);

        // 5. Rejected regular application does NOT lock out re-submission
        $otherMustahik = Mustahik::create([
            'nama' => 'Pak Darsono',
            'nik' => '3571010101700099',
            'no_hp' => '081234567890',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);
        Permohonan::create([
            'reference_number' => 'PRQ-20261207-REJ001',
            'mustahik_id' => $otherMustahik->id,
            'nik' => '3571010101700099',
            'nama' => 'Pak Darsono',
            'alamat' => 'Jl. Pesantren No. 1',
            'no_hp' => '081234567890',
            'program_id' => $pengobatan->id,
            'nominal_pengajuan' => 500000,
            'status' => StatusPermohonanEnum::REJECTED->value,
        ]);

        $this->post(route('public.permohonan.store'), [
            'nik' => '3571010101700099',
            'nama' => 'Pak Darsono',
            'alamat' => 'Jl. Pesantren No. 1',
            'no_hp' => '081234567890',
            'program_id' => $pengobatan->id,
            'nominal_pengajuan' => 500000,
            'surat_permohonan' => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm.jpg'),
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'kk' => UploadedFile::fake()->image('kk.jpg'),
            'bukti_desil' => UploadedFile::fake()->image('desil.jpg'),
            'foto_kondisi' => [UploadedFile::fake()->image('sakit.jpg')],
            'accept_terms' => '1',
        ])->assertRedirect();
    }

    public function test_assessment_only_assigns_single_program(): void
    {
        $this->seed(ProgramBaznasSeeder::class);

        $admin = User::factory()->create(['role' => RoleEnum::ADMIN, 'is_active' => true]);
        $rutilahu = Program::where('slug', 'rutilahu')->firstOrFail();
        $usaha = Program::where('slug', 'bantuan-modal-usaha')->firstOrFail();

        $mustahik = Mustahik::create([
            'nama' => 'Pak Assessment',
            'nik' => '3571010101800012',
            'no_hp' => '081234567812',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);
        // Simulate legacy multi-program state
        $mustahik->programs()->sync([$rutilahu->id, $usaha->id]);
        $this->assertCount(2, $mustahik->programs()->get());

        // Assessment form should no longer use multi-select checkboxes
        $this->actingAs($admin)
            ->get(route('mustahiks.assessment', $mustahik))
            ->assertOk()
            ->assertDontSee('program_ids[]')
            ->assertSee('program_id');

        // Saving assessment with single program_id replaces old multiple assignments
        $this->actingAs($admin)
            ->post(route('mustahiks.assessment.store', $mustahik), [
                'status' => 'aktif',
                'kategori' => 'miskin',
                'desil' => 2,
                'program_submitted' => '1',
                'program_id' => $usaha->id,
            ])->assertRedirect(route('mustahiks.show', $mustahik));

        $assigned = $mustahik->programs()->get();
        $this->assertCount(1, $assigned);
        $this->assertSame($usaha->id, $assigned->first()->id);
    }
}
