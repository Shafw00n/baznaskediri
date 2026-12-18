<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlHardeningTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function adminGetRoutes(): array
    {
        return [
            'landing-cms' => ['/admin/landing-cms'],
            'permohonans' => ['/permohonans'],
            'verifikasi registrasi' => ['/verifikasi/registrasi'],
            'muzakis create' => ['/muzakis/create'],
            'muzakis import' => ['/muzakis/import'],
            'donasis' => ['/donasis'],
            'laporan' => ['/laporan'],
        ];
    }

    #[DataProvider('adminGetRoutes')]
    public function test_mustahik_and_muzaki_portal_users_cannot_open_admin_pages(string $uri): void
    {
        $mustahik = User::factory()->create(['role' => RoleEnum::MUSTAHIK, 'is_active' => true]);
        $this->actingAs($mustahik)->get($uri)->assertForbidden();

        $muzaki = User::factory()->create(['role' => RoleEnum::MUZAKI_UPZ, 'is_active' => true]);
        $this->actingAs($muzaki)->get($uri)->assertForbidden();
    }

    public function test_portal_users_cannot_post_to_landing_cms(): void
    {
        $mustahik = User::factory()->create(['role' => RoleEnum::MUSTAHIK, 'is_active' => true]);

        $this->actingAs($mustahik)->post('/admin/landing-cms', ['hero_title' => 'HACKED'])->assertForbidden();
    }

    public function test_staff_cannot_open_landing_cms_but_admin_can(): void
    {
        $staff = User::factory()->create(['role' => RoleEnum::STAFF, 'is_active' => true]);
        $this->actingAs($staff)->get('/admin/landing-cms')->assertForbidden();

        $admin = User::factory()->create(['role' => RoleEnum::ADMIN, 'is_active' => true]);
        $this->actingAs($admin)->get('/admin/landing-cms')->assertOk();
    }

    public function test_deactivated_amil_with_existing_session_is_kicked_out(): void
    {
        $staff = User::factory()->create(['role' => RoleEnum::STAFF, 'is_active' => false]);

        $this->actingAs($staff)->get('/donasis')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
