<?php

namespace Tests\Feature;

use App\Enums\JenisMuzakiEnum;
use App\Enums\RoleEnum;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\User;
use Database\Seeders\LandingPageSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function muzakiAccount(): array
    {
        $muzaki = Muzaki::create([
            'nama' => 'H. Ridwan',
            'jenis' => JenisMuzakiEnum::INDIVIDU,
            'no_hp' => '081234567800',
            'email' => 'ridwan@example.com',
            'alamat' => 'Jl. Dhoho No. 15',
            'alamat_rumah' => 'Jl. Dhoho No. 15',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'H. Ridwan',
            'email' => 'ridwan@example.com',
            'password' => Hash::make('SandiLama123'),
            'remember_token' => 'old-remember-token-1234567890',
            'role' => RoleEnum::MUZAKI_UPZ,
            'muzaki_id' => $muzaki->id,
            'is_active' => true,
        ]);

        return [$user, $muzaki];
    }

    private function mustahikAccount(): array
    {
        $mustahik = Mustahik::create([
            'nama' => 'Bu Fatimah',
            'nik' => '3571015001900055',
            'no_hp' => '081234567855',
            'alamat' => 'Jl. Banjaran No. 9',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        $user = User::factory()->create([
            'name' => 'Bu Fatimah',
            'email' => 'fatimah@example.com',
            'password' => Hash::make('SandiLama123'),
            'remember_token' => 'old-mustahik-token-1234567890',
            'role' => RoleEnum::MUSTAHIK,
            'mustahik_id' => $mustahik->id,
            'is_active' => true,
        ]);

        return [$user, $mustahik];
    }

    public function test_muzaki_can_update_regular_profile_without_password_but_email_change_requires_current_password(): void
    {
        [$user, $muzaki] = $this->muzakiAccount();

        // Update data non-kredensial (nama/no_hp/alamat) tetap ramah tanpa wajib ketik password
        $this->actingAs($user)->put(route('muzaki-upz.profil.update'), [
            'nama' => 'H. Ridwan Baru',
            'email' => 'ridwan@example.com',
            'no_hp' => '081234567801',
            'alamat_rumah' => 'Jl. Dhoho No. 20',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('H. Ridwan Baru', $user->fresh()->name);

        // Mengubah email tanpa current_password -> ditolak
        $this->actingAs($user)->put(route('muzaki-upz.profil.update'), [
            'nama' => 'H. Ridwan Baru',
            'email' => 'hacker@example.com',
            'no_hp' => '081234567801',
            'alamat_rumah' => 'Jl. Dhoho No. 20',
        ])->assertSessionHasErrors('current_password');

        $this->assertSame('ridwan@example.com', $user->fresh()->email);

        // Mengubah email dengan current_password salah -> ditolak
        $this->actingAs($user)->put(route('muzaki-upz.profil.update'), [
            'nama' => 'H. Ridwan Baru',
            'email' => 'hacker@example.com',
            'no_hp' => '081234567801',
            'alamat_rumah' => 'Jl. Dhoho No. 20',
            'current_password' => 'SalahNih123',
        ])->assertSessionHasErrors('current_password');

        $this->assertSame('ridwan@example.com', $user->fresh()->email);

        // Mengubah email dengan current_password benar -> berhasil + token/session diputar
        $oldRemember = $user->fresh()->remember_token;
        $this->actingAs($user)->put(route('muzaki-upz.profil.update'), [
            'nama' => 'H. Ridwan Baru',
            'email' => 'ridwan.baru@example.com',
            'no_hp' => '081234567801',
            'alamat_rumah' => 'Jl. Dhoho No. 20',
            'current_password' => 'SandiLama123',
        ])->assertRedirect()->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('ridwan.baru@example.com', $user->email);
        $this->assertSame('ridwan.baru@example.com', $muzaki->fresh()->email);
        $this->assertNotSame($oldRemember, $user->remember_token);
    }

    public function test_password_minimum_8_characters_enforced_across_portals_and_registrations(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');

        [$muzakiUser] = $this->muzakiAccount();
        [$mustahikUser] = $this->mustahikAccount();

        // 7 karakter ditolak pada ubah sandi Muzaki & Mustahik
        $this->actingAs($muzakiUser)->put(route('muzaki-upz.profil.update'), [
            'nama' => 'H. Ridwan',
            'email' => 'ridwan@example.com',
            'no_hp' => '081234567800',
            'alamat_rumah' => 'Jl. Dhoho No. 15',
            'current_password' => 'SandiLama123',
            'password' => 'Pendek7',
            'password_confirmation' => 'Pendek7',
        ])->assertSessionHasErrors('password');

        $this->actingAs($mustahikUser)->put(route('portal-mustahik.profil.update'), [
            'name' => 'Bu Fatimah',
            'no_hp' => '081234567855',
            'alamat' => 'Jl. Banjaran No. 9',
            'current_password' => 'SandiLama123',
            'password' => 'Pendek7',
            'password_confirmation' => 'Pendek7',
        ])->assertSessionHasErrors('password');

        // 7 karakter ditolak pada registrasi Muzaki & Mustahik
        auth()->logout();
        $this->post(route('muzaki-upz.register.store'), [
            'kategori' => 'perorangan',
            'nama' => 'Pendaftar Pendek',
            'email' => 'pendek.muz@example.com',
            'no_hp' => '081234567891',
            'password' => 'Pendek7',
            'password_confirmation' => 'Pendek7',
            'nik' => '3571011203850091',
            'jenis_kelamin' => 'L',
            'alamat_rumah' => 'Jl. Dhoho No. 1',
            'accept_terms' => '1',
        ])->assertSessionHasErrors('password');

        $this->post(route('portal-mustahik.register.store'), [
            'nama' => 'Mustahik Pendek',
            'nik' => '3571011203850092',
            'no_hp' => '081234567892',
            'email' => 'pendek.mus@example.com',
            'password' => 'Pendek7',
            'password_confirmation' => 'Pendek7',
            'jenis_kelamin' => 'P',
            'alamat' => 'Jl. Dhoho No. 2',
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'kk' => UploadedFile::fake()->image('kk.jpg'),
            'sktm' => UploadedFile::fake()->image('sktm.jpg'),
            'accept_terms' => '1',
        ])->assertSessionHasErrors('password');
    }

    public function test_changing_password_rotates_session_and_invalidates_other_device_sessions_while_keeping_current_user(): void
    {
        [$mustahikUser] = $this->mustahikAccount();

        config(['session.driver' => 'database']);

        // Simulasikan sesi aktif dari perangkat lain di tabel sessions
        DB::table('sessions')->insert([
            'id' => 'other-device-session-xyz',
            'user_id' => $mustahikUser->id,
            'ip_address' => '10.0.0.99',
            'user_agent' => 'OtherBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => now()->timestamp,
        ]);

        $oldRemember = $mustahikUser->remember_token;

        $this->actingAs($mustahikUser)->put(route('portal-mustahik.profil.update'), [
            'name' => 'Bu Fatimah',
            'no_hp' => '081234567855',
            'alamat' => 'Jl. Banjaran No. 9',
            'current_password' => 'SandiLama123',
            'password' => 'SandiBaru88',
            'password_confirmation' => 'SandiBaru88',
        ])->assertRedirect()->assertSessionHas('success');

        $mustahikUser->refresh();
        $this->assertTrue(Hash::check('SandiBaru88', $mustahikUser->password));
        $this->assertNotSame($oldRemember, $mustahikUser->remember_token);
        $this->assertAuthenticatedAs($mustahikUser);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session-xyz']);
    }
}
