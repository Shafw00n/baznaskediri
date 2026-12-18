<?php

namespace Tests\Feature;

use App\Enums\JenisMuzakiEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Models\AuditLog;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Registration;
use App\Models\User;
use App\Support\PiiCrypto;
use Database\Seeders\LandingPageSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class WhatsAppPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function seedMustahikUser(): User
    {
        $mustahik = Mustahik::create([
            'nama' => 'Bu Fatimah',
            'nik' => '3571015001900055',
            'no_hp' => '081234567855',
            'alamat' => 'Jl. Banjaran No. 9',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        return User::factory()->create([
            'name' => 'Bu Fatimah',
            'email' => 'fatimah@example.com',
            'password' => Hash::make('SandiLama123'),
            'remember_token' => 'old-remember-mustahik-999999',
            'role' => RoleEnum::MUSTAHIK,
            'mustahik_id' => $mustahik->id,
            'is_active' => true,
        ]);
    }

    private function seedMuzakiUpzUser(bool $withNik = false): User
    {
        $muzaki = Muzaki::create([
            'nama' => 'H. Ridwan',
            'jenis' => $withNik ? JenisMuzakiEnum::INDIVIDU : JenisMuzakiEnum::LEMBAGA,
            'nik' => $withNik ? '3571021504850077' : null,
            'no_hp' => '081333444555',
            'email' => 'ridwan@example.com',
            'alamat' => 'Jl. Dhoho No. 15',
            'alamat_rumah' => 'Jl. Dhoho No. 15',
            'is_active' => true,
        ]);

        return User::factory()->create([
            'name' => 'H. Ridwan',
            'email' => 'ridwan@example.com',
            'password' => Hash::make('SandiLama123'),
            'remember_token' => 'old-remember-muzaki-999999',
            'role' => RoleEnum::MUZAKI_UPZ,
            'muzaki_id' => $muzaki->id,
            'is_active' => true,
        ]);
    }

    public function test_login_pages_display_forgot_password_links(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $this->get(route('portal-mustahik.login'))
            ->assertOk()
            ->assertSee(route('portal-mustahik.password.request'))
            ->assertSee('Lupa kata sandi?');

        $this->get(route('muzaki-upz.login'))
            ->assertOk()
            ->assertSee(route('muzaki-upz.password.request'))
            ->assertSee('Lupa kata sandi?');
    }

    public function test_mustahik_can_request_and_complete_password_reset_via_whatsapp_without_email(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Mail::fake();
        config([
            'services.whatsapp.driver' => 'fonnte',
            'services.whatsapp.enabled' => true,
            'services.fonnte.url' => 'https://api.fonnte.com/send',
            'services.fonnte.token' => 'fonnte-test-token',
        ]);

        $capturedUrl = null;
        Http::fake(function (Request $request) use (&$capturedUrl) {
            if (preg_match('#https?://\S+/portal-mustahik/reset-password/[^\s]+#', (string) $request['message'], $m)) {
                $capturedUrl = $m[0];
            }

            return Http::response(['status' => true, 'id' => ['msg-wa-1']], 200);
        });

        $user = $this->seedMustahikUser();

        // Request reset using NIK (also tests lookup by NIK & anti-SMTP)
        $this->post(route('portal-mustahik.password.wa'), [
            'login' => '3571015001900055',
        ])->assertRedirect()
            ->assertSessionHas('status');

        Mail::assertNothingSent();
        $this->assertNotNull($capturedUrl);
        Http::assertSent(fn (Request $req) => $req['target'] === '6281234567855');

        // 60-second cooldown prevents duplicate WA sends
        $this->post(route('portal-mustahik.password.wa'), [
            'login' => 'fatimah@example.com',
        ])->assertRedirect()->assertSessionHas('status');
        Http::assertSentCount(1);

        // Open reset form
        $parsed = parse_url($capturedUrl);
        parse_str($parsed['query'] ?? '', $query);
        $token = basename((string) ($parsed['path'] ?? ''));

        $this->get($capturedUrl)
            ->assertOk()
            ->assertSee('4 Digit Terakhir NIK');

        // Wrong 4-digit NIK rejected
        $this->post(route('portal-mustahik.password.update'), [
            'token' => $token,
            'u' => $query['u'],
            'nik_last4' => '9999',
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertSessionHasErrors('nik_last4');

        // Insert another active session in DB to verify session rotation kills other sessions
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            'id' => 'other-device-session-' . Str::random(10),
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        // Correct 4-digit NIK resets password & invalidates token
        $this->post(route('portal-mustahik.password.update'), [
            'token' => $token,
            'u' => $query['u'],
            'nik_last4' => '0055',
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertRedirect(route('portal-mustahik.login'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('SandiBaru123', $user->password));
        $this->assertNotSame('old-remember-mustahik-999999', $user->remember_token);
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', $user->email)->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());

        // Token cannot be reused
        $this->get($capturedUrl)
            ->assertOk()
            ->assertSee('tidak valid atau sudah kedaluwarsa');

        $this->assertTrue(AuditLog::where('action', 'password_reset_wa_sent')->where('model_id', $user->id)->exists());
        $this->assertTrue(AuditLog::where('action', 'password_reset_wa_completed')->where('model_id', $user->id)->exists());
    }

    public function test_unverified_mustahik_registration_resolves_phone_and_supports_wablas_driver(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        config([
            'services.whatsapp.driver' => 'wablas',
            'services.whatsapp.enabled' => true,
            'services.wablas.url' => 'https://sby.wablas.com/api/v2/send-message',
            'services.wablas.token' => 'wb-tok',
            'services.wablas.secret_key' => 'wb-sec',
        ]);

        Http::fake([
            'https://sby.wablas.com/api/v2/send-message' => Http::response(['status' => true], 200),
        ]);

        $user = User::factory()->create([
            'name' => 'Ahmad Pending',
            'email' => 'ahmad.pending@example.com',
            'password' => Hash::make('SandiAwal123'),
            'role' => RoleEnum::MUSTAHIK,
            'mustahik_id' => null,
            'is_active' => true,
        ]);

        Registration::create([
            'kode' => 'REG-MST-20261212-ABC123',
            'tipe' => 'mustahik',
            'kategori' => 'perorangan',
            'nik' => '3571011205950044',
            'data' => ['no_hp' => '087711223344', 'nama_daftar' => 'Ahmad Pending'],
            'status' => StatusRegistrasiEnum::PENDING_VERIFIKASI,
            'user_id' => $user->id,
            'terms_accepted_at' => now(),
            'terms_version' => PiiCrypto::TERMS_VERSION,
        ]);

        $this->post(route('portal-mustahik.password.wa'), [
            'login' => '3571011205950044',
        ])->assertRedirect()->assertSessionHas('status');

        Http::assertSent(function (Request $req): bool {
            $body = $req->data();

            return $req->url() === 'https://sby.wablas.com/api/v2/send-message'
                && $req->hasHeader('Authorization', 'wb-tok.wb-sec')
                && ($body['data'][0]['phone'] ?? null) === '6287711223344';
        });
    }

    public function test_token_is_revoked_after_five_wrong_nik_attempts(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        config([
            'services.whatsapp.driver' => 'fonnte',
            'services.whatsapp.enabled' => true,
            'services.fonnte.token' => 'tok',
        ]);

        $capturedUrl = null;
        Http::fake(function (Request $request) use (&$capturedUrl) {
            if (preg_match('#https?://\S+/portal-mustahik/reset-password/[^\s]+#', (string) $request['message'], $m)) {
                $capturedUrl = $m[0];
            }

            return Http::response(['status' => true], 200);
        });

        $user = $this->seedMustahikUser();

        $this->post(route('portal-mustahik.password.wa'), ['login' => '081234567855']);
        $parsed = parse_url((string) $capturedUrl);
        parse_str($parsed['query'] ?? '', $query);
        $token = basename((string) ($parsed['path'] ?? ''));

        for ($i = 1; $i <= 4; $i++) {
            $this->post(route('portal-mustahik.password.update'), [
                'token' => $token,
                'u' => $query['u'],
                'nik_last4' => '1111',
                'password' => 'SandiBaru123',
                'password_confirmation' => 'SandiBaru123',
            ])->assertSessionHasErrors('nik_last4');
        }

        // 5th failed attempt revokes token completely
        $this->post(route('portal-mustahik.password.update'), [
            'token' => $token,
            'u' => $query['u'],
            'nik_last4' => '1111',
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertRedirect(route('portal-mustahik.password.request'))
            ->assertSessionHasErrors('login');

        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', $user->email)->count());
    }

    public function test_muzaki_upz_can_reset_password_via_whatsapp_and_rejects_cross_role_and_anti_enumeration(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        config([
            'services.whatsapp.driver' => 'fonnte',
            'services.whatsapp.enabled' => true,
            'services.fonnte.token' => 'tok',
        ]);

        $capturedUrl = null;
        Http::fake(function (Request $request) use (&$capturedUrl) {
            if (preg_match('#https?://\S+/muzaki-upz/reset-password/[^\s]+#', (string) $request['message'], $m)) {
                $capturedUrl = $m[0];
            }

            return Http::response(['status' => true], 200);
        });

        $admin = User::factory()->create([
            'email' => 'admin.utama@example.com',
            'role' => RoleEnum::ADMIN,
            'is_active' => true,
        ]);

        // Cross-role: admin email in public WA reset does NOT trigger WA or token (anti-enumeration)
        $this->post(route('portal-mustahik.password.wa'), ['login' => $admin->email])
            ->assertRedirect()->assertSessionHas('status');
        $this->post(route('muzaki-upz.password.wa'), ['login' => 'tidakada@example.com'])
            ->assertRedirect()->assertSessionHas('status');
        Http::assertNothingSent();
        $this->assertSame(0, DB::table('password_reset_tokens')->count());

        // Lembaga Muzaki UPZ without NIK resets cleanly via WA
        $muzakiUser = $this->seedMuzakiUpzUser(withNik: false);
        $this->post(route('muzaki-upz.password.wa'), ['login' => '081333444555'])
            ->assertRedirect()->assertSessionHas('status');

        $this->assertNotNull($capturedUrl);
        $parsed = parse_url($capturedUrl);
        parse_str($parsed['query'] ?? '', $query);
        $token = basename((string) ($parsed['path'] ?? ''));

        $this->get($capturedUrl)
            ->assertOk()
            ->assertDontSee('4 Digit Terakhir NIK');

        $this->post(route('muzaki-upz.password.update'), [
            'token' => $token,
            'u' => $query['u'],
            'password' => 'MuzakiBaru99',
            'password_confirmation' => 'MuzakiBaru99',
        ])->assertRedirect(route('muzaki-upz.login'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('MuzakiBaru99', $muzakiUser->fresh()->password));
    }

    public function test_returns_clear_fallback_message_when_whatsapp_gateway_disabled(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        config(['services.whatsapp.enabled' => false]);
        Http::fake();

        $this->seedMustahikUser();

        $this->post(route('portal-mustahik.password.wa'), [
            'login' => 'fatimah@example.com',
        ])->assertSessionHasErrors('login');

        Http::assertNothingSent();
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }
}
