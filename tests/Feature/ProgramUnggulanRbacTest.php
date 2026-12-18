<?php

namespace Tests\Feature;

use App\Enums\AmilTipeEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Models\Program;
use App\Models\User;
use Database\Seeders\LandingPageSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgramUnggulanRbacTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        return User::factory()->create(['role' => RoleEnum::SUPERADMIN]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => RoleEnum::ADMIN]);
    }

    private function staff(array $permissions = []): User
    {
        return User::factory()->create([
            'role' => RoleEnum::STAFF,
            'amil_tipe' => AmilTipeEnum::BAZNAS,
            'permissions' => $permissions,
        ]);
    }

    public function test_superadmin_can_create_edit_and_delete_program_with_media(): void
    {
        Storage::fake('public');
        $superadmin = $this->superadmin();

        $createRes = $this->actingAs($superadmin)->post(route('programs.store'), [
            'nama' => 'Kediri Sehat',
            'deskripsi' => 'Layanan kesehatan gratis bagi dhuafa.',
            'informasi_lengkap' => "Syarat: KTP Kota Kediri & SKTM.\nManfaat: Bantuan pengobatan.",
            'status' => 'aktif',
            'gambar' => UploadedFile::fake()->image('poster-sehat.jpg', 800, 600),
            'video' => UploadedFile::fake()->create('profil-sehat.mp4', 512, 'video/mp4'),
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);

        $createRes->assertRedirect(route('programs.index'));

        $program = Program::where('nama', 'Kediri Sehat')->first();
        $this->assertNotNull($program);
        $this->assertSame('kediri-sehat', $program->slug);
        $this->assertNotNull($program->gambar_path);
        $this->assertNotNull($program->video_path);
        Storage::disk('public')->assertExists($program->gambar_path);
        Storage::disk('public')->assertExists($program->video_path);

        // Edit & ganti gambar
        $oldImage = $program->gambar_path;
        $this->actingAs($superadmin)->get(route('programs.edit', $program))->assertStatus(200);

        $updateRes = $this->actingAs($superadmin)->put(route('programs.update', $program), [
            'nama' => 'Kediri Sehat Plus',
            'deskripsi' => 'Ringkasan baru.',
            'informasi_lengkap' => 'Detail baru.',
            'status' => 'aktif',
            'gambar' => UploadedFile::fake()->image('poster-baru.png', 800, 600),
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ]);
        $updateRes->assertRedirect(route('programs.index'));

        $program->refresh();
        $this->assertSame('kediri-sehat-plus', $program->slug);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($program->gambar_path);

        // Hapus program beserta file medianya
        $gambar = $program->gambar_path;
        $video = $program->video_path;
        $this->actingAs($superadmin)->delete(route('programs.destroy', $program))
            ->assertRedirect(route('programs.index'));

        $this->assertDatabaseMissing('programs', ['id' => $program->id]);
        Storage::disk('public')->assertMissing($gambar);
        Storage::disk('public')->assertMissing($video);
    }

    public function test_non_superadmin_cannot_manage_program_without_rbac_grant(): void
    {
        $admin = $this->admin();
        $staff = $this->staff();
        $program = Program::create([
            'nama' => 'Kediri Makmur',
            'deskripsi' => 'Bantuan UMKM',
            'status' => 'aktif',
        ]);

        // Staf tanpa izin VIEW_PROGRAMS ditolak mengakses daftar program; Admin & staf berizin VIEW_PROGRAMS boleh melihat
        $staffViewer = $this->staff([PermissionEnum::VIEW_PROGRAMS->value]);

        $this->actingAs($staff)->get(route('programs.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('programs.index'))->assertStatus(200);
        $this->actingAs($staffViewer)->get(route('programs.index'))->assertStatus(200);

        // Tidak boleh create/edit/update/delete tanpa izin RBAC dari Superadmin
        foreach ([$admin, $staff, $staffViewer] as $actor) {
            $this->actingAs($actor)->post(route('programs.store'), [
                'nama' => 'Ilegal Program',
                'status' => 'aktif',
            ])->assertForbidden();

            $this->actingAs($actor)->get(route('programs.edit', $program))->assertForbidden();

            $this->actingAs($actor)->put(route('programs.update', $program), [
                'nama' => 'Diubah Ilegal',
                'status' => 'aktif',
            ])->assertForbidden();

            $this->actingAs($actor)->delete(route('programs.destroy', $program))->assertForbidden();
        }
    }

    public function test_only_superadmin_can_grant_program_rbac_permissions(): void
    {
        $superadmin = $this->superadmin();
        $admin = $this->admin();
        $staff = $this->staff();

        // Admin biasa mencoba memberi izin create_program & update_program ke staff -> harus difilter
        $this->actingAs($admin)->put(route('amils.update', $staff), [
            'name' => $staff->name,
            'email' => $staff->email,
            'amil_tipe' => 'baznas',
            'is_active' => '1',
            'permissions' => [
                PermissionEnum::CREATE_PROGRAM->value,
                PermissionEnum::UPDATE_PROGRAM->value,
                PermissionEnum::DELETE_MUZAKI->value,
            ],
        ])->assertRedirect(route('amils.index'));

        $staff->refresh();
        $this->assertFalse($staff->hasPermission(PermissionEnum::CREATE_PROGRAM));
        $this->assertFalse($staff->hasPermission(PermissionEnum::UPDATE_PROGRAM));
        $this->assertTrue($staff->hasPermission(PermissionEnum::DELETE_MUZAKI));

        // Superadmin memberikan izin create_program & update_program ke staff -> berhasil
        $this->actingAs($superadmin)->put(route('amils.update', $staff), [
            'name' => $staff->name,
            'email' => $staff->email,
            'amil_tipe' => 'baznas',
            'is_active' => '1',
            'permissions' => [
                PermissionEnum::CREATE_PROGRAM->value,
                PermissionEnum::UPDATE_PROGRAM->value,
            ],
        ])->assertRedirect(route('amils.index'));

        $staff->refresh();
        $this->assertTrue($staff->hasPermission(PermissionEnum::CREATE_PROGRAM));
        $this->assertTrue($staff->hasPermission(PermissionEnum::UPDATE_PROGRAM));
        $this->assertFalse($staff->hasPermission(PermissionEnum::DELETE_PROGRAM));

        // Staff yang sudah diberi RBAC sekarang bisa membuat & mengedit program + media
        Storage::fake('public');
        $this->actingAs($staff)->post(route('programs.store'), [
            'nama' => 'Program RBAC Staff',
            'deskripsi' => 'Dibuat staff berizin',
            'status' => 'aktif',
            'gambar' => UploadedFile::fake()->image('rbac.jpg'),
        ])->assertRedirect(route('programs.index'));

        $program = Program::where('nama', 'Program RBAC Staff')->firstOrFail();
        $this->actingAs($staff)->delete(route('programs.destroy', $program))->assertForbidden();
    }

    public function test_landing_program_card_links_to_detail_page_with_media_and_info(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('public');

        $imagePath = UploadedFile::fake()->image('rutilahu.jpg')->store('programs/images', 'public');

        $program = Program::create([
            'nama' => 'RUTILAHU',
            'deskripsi' => 'Renovasi rumah tidak layak huni di Kota Kediri.',
            'informasi_lengkap' => 'Informasi lengkap syarat penerima manfaat RUTILAHU BAZNAS Kota Kediri.',
            'gambar_path' => $imagePath,
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'status' => 'aktif',
        ]);

        $nonaktif = Program::create([
            'nama' => 'Program Nonaktif',
            'status' => 'nonaktif',
        ]);

        $detailUrl = route('landing.program.show', $program->slug);

        // Kartu di beranda mengarah ke halaman detail program, bukan langsung ke mustahik
        $landingRes = $this->get(route('landing'));
        $landingRes->assertStatus(200)
            ->assertSee($detailUrl)
            ->assertSee('Lihat Detail &amp; Dokumentasi', false);

        // Halaman detail program menampilkan foto, video embed YouTube, dan informasi lengkap
        $showRes = $this->get($detailUrl);
        $showRes->assertStatus(200)
            ->assertSee('RUTILAHU')
            ->assertSee('Informasi lengkap syarat penerima manfaat RUTILAHU BAZNAS Kota Kediri.')
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ')
            ->assertSee($program->gambar_url)
            ->assertSee(route('public.permohonan.create', ['program_id' => $program->id]));

        // Program nonaktif tidak dapat diakses publik
        $this->get(route('landing.program.show', $nonaktif->slug))->assertNotFound();
    }
}
