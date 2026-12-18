<?php

namespace App\Services;

use App\Enums\RoleEnum;
use App\Models\User;
use App\Support\PiiCrypto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

class WhatsAppPasswordResetService
{
    public const PORTAL_MUSTAHIK = 'mustahik';

    public const PORTAL_MUZAKI_UPZ = 'muzaki_upz';

    public function __construct(
        private WaNotificationService $wa,
        private AuditService $audit,
        private AccountSecurityService $accountSecurity,
    ) {}

    /**
     * Metadata & konfigurasi tampilan per portal pengguna.
     *
     * @return array<string, mixed>
     */
    public function portalMeta(string $portal): array
    {
        return match ($portal) {
            self::PORTAL_MUZAKI_UPZ => [
                'portal' => self::PORTAL_MUZAKI_UPZ,
                'role' => RoleEnum::MUZAKI_UPZ,
                'label' => 'Portal Muzaki UPZ',
                'badge' => 'UPZ',
                'login_label' => 'Email atau No. WhatsApp / HP',
                'login_placeholder' => 'nama@email.com atau 08123456789',
                'login_route' => 'muzaki-upz.login',
                'request_route' => 'muzaki-upz.password.request',
                'wa_route' => 'muzaki-upz.password.wa',
                'reset_route' => 'muzaki-upz.password.reset',
                'update_route' => 'muzaki-upz.password.update',
            ],
            default => [
                'portal' => self::PORTAL_MUSTAHIK,
                'role' => RoleEnum::MUSTAHIK,
                'label' => 'Portal Mustahik',
                'badge' => 'Mustahik',
                'login_label' => 'Email, No. HP, atau NIK (16 Digit)',
                'login_placeholder' => 'nama@email.com / 08xxx / NIK 16 digit',
                'login_route' => 'portal-mustahik.login',
                'request_route' => 'portal-mustahik.password.request',
                'wa_route' => 'portal-mustahik.password.wa',
                'reset_route' => 'portal-mustahik.password.reset',
                'update_route' => 'portal-mustahik.password.update',
            ],
        };
    }

    /**
     * Cari akun pengguna sesuai portal & pengenal login (email, no HP, atau NIK).
     */
    public function findPortalUserByIdentifier(string $portal, string $identifier): ?User
    {
        $loginValue = trim($identifier);
        if ($loginValue === '') {
            return null;
        }

        $phoneHash = PiiCrypto::hashPhone($loginValue);
        $idHash = PiiCrypto::hashId($loginValue);
        $meta = $this->portalMeta($portal);

        return User::where('role', $meta['role'])
            ->where(function ($query) use ($portal, $loginValue, $phoneHash, $idHash) {
                $query->where('email', $loginValue);

                if ($portal === self::PORTAL_MUSTAHIK) {
                    if ($phoneHash !== null) {
                        $query->orWhereHas('mustahik', fn ($q) => $q->where('no_hp_hash', $phoneHash));
                    }

                    if ($idHash !== null) {
                        $query->orWhereHas('mustahik', fn ($q) => $q->where('nik_hash', $idHash))
                            ->orWhereHas('registrations', fn ($q) => $q->where('nik_hash', $idHash));
                    }

                    return;
                }

                if ($phoneHash !== null) {
                    $query->orWhereHas('muzaki', fn ($q) => $q->where('no_hp_hash', $phoneHash));
                }
            })
            ->first();
    }

    public function resolveWhatsAppPhone(User $user): ?string
    {
        $raw = null;
        if ($user->isMustahik()) {
            $raw = $user->mustahik?->no_hp;
        } elseif ($user->isMuzakiUpz()) {
            $raw = $user->muzaki?->no_hp;
        }

        if (empty($raw)) {
            $registration = $user->registrations()->latest('id')->first();
            $data = is_array($registration?->data) ? $registration->data : [];
            $raw = $data['no_hp'] ?? null;
        }

        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';

        return strlen($digits) >= 8 ? (string) $raw : null;
    }

    public function resolveNikLast4(User $user): ?string
    {
        $rawNik = null;
        if ($user->isMustahik()) {
            $rawNik = $user->mustahik?->nik;
        } elseif ($user->isMuzakiUpz()) {
            $rawNik = $user->muzaki?->nik;
        }

        if (empty($rawNik)) {
            $registration = $user->registrations()->latest('id')->first();
            $rawNik = $registration?->nik;
        }

        $digits = preg_replace('/\D+/', '', (string) $rawNik) ?? '';

        return strlen($digits) === 16 ? substr($digits, -4) : null;
    }

    /**
     * Proses permintaan reset kata sandi via WhatsApp tanpa membocorkan eksistensi akun.
     *
     * @return array{ok: bool, code: string}
     */
    public function requestReset(string $portal, string $identifier, Request $request): array
    {
        if (! $this->wa->isEnabled()) {
            return ['ok' => false, 'code' => 'gateway_disabled'];
        }

        $user = $this->findPortalUserByIdentifier($portal, $identifier);
        if (! $user) {
            return ['ok' => true, 'code' => 'sent_neutral'];
        }

        if (! $user->is_active) {
            $this->audit->logAuthEvent('password_reset_blocked_inactive', $user, $request, $portal);

            return ['ok' => true, 'code' => 'sent_neutral'];
        }

        $phone = $this->resolveWhatsAppPhone($user);
        if ($phone === null) {
            $this->audit->logAuthEvent('password_reset_no_phone', $user, $request, $portal);

            return ['ok' => true, 'code' => 'sent_neutral'];
        }

        $broker = Password::broker();
        if ($broker->getRepository()->recentlyCreatedToken($user)) {
            $this->audit->logAuthEvent('password_reset_throttled', $user, $request, $portal);

            return ['ok' => true, 'code' => 'sent_neutral'];
        }

        $meta = $this->portalMeta($portal);
        $expiresMinutes = (int) config('auth.passwords.' . config('auth.defaults.passwords', 'users') . '.expire', 60);
        $token = $broker->createToken($user);

        $resetUrl = route($meta['reset_route'], [
            'token' => $token,
            'u' => $user->id,
        ]);

        $sent = $this->wa->sendPasswordResetLink(
            $phone,
            $user->name,
            $resetUrl,
            $meta['label'],
            $expiresMinutes
        );

        if (! $sent) {
            $broker->deleteToken($user);
            $this->audit->logAuthEvent('password_reset_wa_failed', $user, $request, $portal, [
                'gateway' => $this->wa->driverName(),
            ]);

            return ['ok' => true, 'code' => 'sent_neutral'];
        }

        $this->audit->logAuthEvent('password_reset_wa_sent', $user, $request, $portal, [
            'gateway' => $this->wa->driverName(),
        ]);

        return ['ok' => true, 'code' => 'sent_neutral'];
    }

    /**
     * Validasi akses form reset menggunakan token & ID user sesuai portal.
     *
     * @return array{user: User, requires_nik_last4: bool}|null
     */
    public function validateResetAccess(string $portal, string $token, int $userId): ?array
    {
        if ($token === '' || $userId <= 0) {
            return null;
        }

        $meta = $this->portalMeta($portal);
        $user = User::where('role', $meta['role'])->find($userId);

        if (! $user || ! $user->is_active || ! Password::broker()->tokenExists($user, $token)) {
            return null;
        }

        return [
            'user' => $user,
            'requires_nik_last4' => $this->resolveNikLast4($user) !== null,
        ];
    }

    /**
     * Simpan kata sandi baru, hapus token sekali pakai, putar sesi lain, dan catat audit.
     *
     * @return array{ok: bool, reason?: string}
     */
    public function completeReset(
        string $portal,
        string $token,
        int $userId,
        string $newPassword,
        ?string $nikLast4,
        Request $request
    ): array {
        $access = $this->validateResetAccess($portal, $token, $userId);
        if ($access === null) {
            return ['ok' => false, 'reason' => 'invalid_token'];
        }

        /** @var User $user */
        $user = $access['user'];
        $expectedLast4 = $this->resolveNikLast4($user);
        $attemptKey = 'wa-reset-nik:' . $user->id . ':' . sha1($token);

        if ($expectedLast4 !== null) {
            $provided = preg_replace('/\D+/', '', (string) $nikLast4) ?? '';
            if (strlen($provided) !== 4 || ! hash_equals($expectedLast4, $provided)) {
                RateLimiter::hit($attemptKey, 3600);
                if (RateLimiter::attempts($attemptKey) >= 5) {
                    Password::broker()->deleteToken($user);
                    RateLimiter::clear($attemptKey);
                    $this->audit->logAuthEvent('password_reset_token_revoked_nik_mismatch', $user, $request, $portal);

                    return ['ok' => false, 'reason' => 'token_revoked'];
                }

                return ['ok' => false, 'reason' => 'nik_mismatch'];
            }
        }

        $user->password = Hash::make($newPassword);
        $user->must_change_password = false;
        $user->save();

        Password::broker()->deleteToken($user);
        RateLimiter::clear($attemptKey);

        $this->accountSecurity->rotateSessionAfterCredentialChange($user, $request);
        $this->audit->logAuthEvent('password_reset_wa_completed', $user, $request, $portal);

        return ['ok' => true];
    }
}
