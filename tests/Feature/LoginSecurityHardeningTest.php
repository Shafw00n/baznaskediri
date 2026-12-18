<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_user_cannot_login_on_main_login_and_is_audited(): void
    {
        $user = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'is_active' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'Akun Anda dinonaktifkan. Hubungi BAZNAS Kota Kediri.',
        ]);

        $log = AuditLog::where('action', 'login_blocked_inactive')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame(User::class, $log->model_type);
        $this->assertSame($user->id, $log->model_id);
        $this->assertSame('utama', $log->changes['portal'] ?? null);
        $this->assertSame('account_inactive', $log->changes['reason'] ?? null);
        $this->assertNotEmpty($log->changes['ip'] ?? null);
    }

    public function test_active_user_login_writes_login_success_audit_log(): void
    {
        $user = User::factory()->create([
            'role' => RoleEnum::STAFF,
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));

        $log = AuditLog::where('action', 'login_success')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($user->id, $log->model_id);
        $this->assertSame('utama', $log->changes['portal'] ?? null);
        $this->assertSame('staff', $log->changes['role'] ?? null);
        $this->assertNotEmpty($log->changes['ip'] ?? null);
        $this->assertSame('Login Berhasil', $log->actionMeta()['label']);
    }

    public function test_failed_login_writes_login_failed_audit_log_for_known_and_unknown_email(): void
    {
        $user = User::factory()->create([
            'role' => RoleEnum::ADMIN,
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $knownLog = AuditLog::where('action', 'login_failed')->latest('id')->first();
        $this->assertNotNull($knownLog);
        $this->assertSame($user->id, $knownLog->user_id);
        $this->assertSame($user->id, $knownLog->model_id);
        $this->assertSame('utama', $knownLog->changes['portal'] ?? null);

        $this->post('/login', [
            'email' => 'tidak-terdaftar@example.com',
            'password' => 'wrong-password',
        ]);

        $unknownLog = AuditLog::where('action', 'login_failed')->latest('id')->first();
        $this->assertNotNull($unknownLog);
        $this->assertNull($unknownLog->user_id);
        $this->assertSame(0, $unknownLog->model_id);
        $this->assertSame('utama', $unknownLog->changes['portal'] ?? null);
        $this->assertSame('Login Gagal', $unknownLog->actionMeta()['label']);
    }

    public function test_portal_muzaki_upz_and_mustahik_logins_write_audit_logs(): void
    {
        $muzakiUser = User::factory()->create([
            'role' => RoleEnum::MUZAKI_UPZ,
            'is_active' => true,
        ]);

        $this->post(route('muzaki-upz.login.store'), [
            'login' => $muzakiUser->email,
            'password' => 'wrong-password',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login_failed',
            'user_id' => $muzakiUser->id,
            'model_type' => User::class,
            'model_id' => $muzakiUser->id,
        ]);

        $this->post(route('muzaki-upz.login.store'), [
            'login' => $muzakiUser->email,
            'password' => 'password',
        ])->assertRedirect(route('muzaki-upz.dashboard'));

        $muzakiSuccess = AuditLog::where('action', 'login_success')
            ->where('user_id', $muzakiUser->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($muzakiSuccess);
        $this->assertSame('muzaki_upz', $muzakiSuccess->changes['portal'] ?? null);

        $this->post(route('muzaki-upz.logout'));

        $mustahikUser = User::factory()->create([
            'role' => RoleEnum::MUSTAHIK,
            'is_active' => false,
        ]);

        $this->post(route('portal-mustahik.login.store'), [
            'login' => $mustahikUser->email,
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        $mustahikBlocked = AuditLog::where('action', 'login_blocked_inactive')
            ->where('user_id', $mustahikUser->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($mustahikBlocked);
        $this->assertSame('mustahik', $mustahikBlocked->changes['portal'] ?? null);
    }

    public function test_security_headers_are_attached_on_http_and_hsts_only_on_https(): void
    {
        $httpResponse = $this->get('/login');
        $httpResponse->assertOk();
        $httpResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $httpResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $httpResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $httpResponse->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $httpResponse->assertHeaderMissing('Strict-Transport-Security');

        $httpsResponse = $this->get('https://localhost/login');
        $httpsResponse->assertOk();
        $httpsResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $httpsResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }
}
