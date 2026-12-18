<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use App\Services\WaNotificationService;
use App\Services\WhatsAppPasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppPasswordResetController extends Controller
{
    public function __construct(
        private WhatsAppPasswordResetService $resetService,
        private WaNotificationService $waService,
    ) {}

    public function showRequestForm(Request $request): View
    {
        $portal = (string) $request->route('portal', WhatsAppPasswordResetService::PORTAL_MUSTAHIK);
        $meta = $this->resetService->portalMeta($portal);
        $settings = LandingPageSetting::allAsArray();

        return view('auth.wa-forgot-password', [
            'meta' => $meta,
            'settings' => $settings,
            'waEnabled' => $this->waService->isEnabled(),
        ]);
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $portal = (string) $request->route('portal', WhatsAppPasswordResetService::PORTAL_MUSTAHIK);

        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
        ], [
            'login.required' => 'Identitas akun wajib diisi.',
        ]);

        $result = $this->resetService->requestReset($portal, $validated['login'], $request);

        if ($result['code'] === 'gateway_disabled') {
            return back()
                ->withInput($request->only('login'))
                ->withErrors([
                    'login' => 'Layanan pengiriman WhatsApp otomatis sedang tidak aktif. Silakan hubungi WhatsApp resmi BAZNAS Kota Kediri di bawah.',
                ]);
        }

        return back()->with(
            'status',
            'Jika akun terdaftar dan memiliki nomor WhatsApp aktif, tautan atur ulang kata sandi telah dikirim ke WhatsApp Anda.'
        );
    }

    public function showResetForm(Request $request): View
    {
        $portal = (string) $request->route('portal', WhatsAppPasswordResetService::PORTAL_MUSTAHIK);
        $token = (string) $request->route('token', '');
        $meta = $this->resetService->portalMeta($portal);
        $userId = (int) $request->query('u', 0);

        $access = $this->resetService->validateResetAccess($portal, $token, $userId);
        $settings = LandingPageSetting::allAsArray();

        return view('auth.wa-reset-password', [
            'meta' => $meta,
            'settings' => $settings,
            'token' => $token,
            'userId' => $userId,
            'tokenValid' => $access !== null,
            'requiresNikLast4' => (bool) ($access['requires_nik_last4'] ?? false),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $portal = (string) $request->route('portal', WhatsAppPasswordResetService::PORTAL_MUSTAHIK);
        $meta = $this->resetService->portalMeta($portal);

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'u' => ['required', 'integer', 'min:1'],
            'nik_last4' => ['nullable', 'digits:4'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nik_last4.digits' => 'Masukkan tepat 4 digit angka terakhir NIK Anda.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $access = $this->resetService->validateResetAccess($portal, $validated['token'], (int) $validated['u']);
        if ($access !== null && $access['requires_nik_last4'] && empty($validated['nik_last4'])) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['nik_last4' => '4 digit terakhir NIK wajib diisi untuk verifikasi kepemilikan akun.']);
        }

        $result = $this->resetService->completeReset(
            $portal,
            $validated['token'],
            (int) $validated['u'],
            $validated['password'],
            $validated['nik_last4'] ?? null,
            $request
        );

        if (! $result['ok']) {
            if (($result['reason'] ?? '') === 'nik_mismatch') {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['nik_last4' => '4 digit terakhir NIK tidak cocok dengan data akun Anda.']);
            }

            if (($result['reason'] ?? '') === 'token_revoked') {
                return redirect()->route($meta['request_route'])
                    ->withErrors(['login' => 'Tautan dibatalkan karena verifikasi 4 digit NIK gagal 5 kali. Silakan ajukan tautan baru.']);
            }

            return redirect()->route($meta['request_route'])
                ->withErrors(['login' => 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa. Silakan ajukan ulang.']);
        }

        return redirect()->route($meta['login_route'])
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk menggunakan kata sandi baru Anda.');
    }
}
