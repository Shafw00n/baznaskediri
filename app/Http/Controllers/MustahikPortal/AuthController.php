<?php

namespace App\Http\Controllers\MustahikPortal;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Support\PiiCrypto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isMustahik()) {
            return redirect()->route('portal-mustahik.dashboard');
        }

        return view('portal-mustahik.login');
    }

    /**
     * Login Mustahik memakai Email, No. HP, atau NIK (16 digit) + Kata Sandi.
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => 'required|string|max:255',
            'password' => 'required|string',
        ], [
            'login.required' => 'Email, No. HP, atau NIK wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $loginValue = trim($validated['login']);
        $phoneHash = PiiCrypto::hashPhone($loginValue);
        $idHash = PiiCrypto::hashId($loginValue);

        $user = User::where('role', RoleEnum::MUSTAHIK)
            ->where(function ($query) use ($loginValue, $phoneHash, $idHash) {
                $query->where('email', $loginValue);

                if ($phoneHash !== null) {
                    $query->orWhereHas('mustahik', fn ($q) => $q->where('no_hp_hash', $phoneHash));
                }

                if ($idHash !== null) {
                    $query->orWhereHas('mustahik', fn ($q) => $q->where('nik_hash', $idHash))
                        ->orWhereHas('registrations', fn ($q) => $q->where('nik_hash', $idHash));
                }
            })
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            app(AuditService::class)->logAuthEvent('login_failed', $user, $request, 'mustahik', [
                'reason' => 'invalid_credentials',
            ]);

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Email / No. HP / NIK atau kata sandi salah.']);
        }

        if (! $user->is_active) {
            app(AuditService::class)->logAuthEvent('login_blocked_inactive', $user, $request, 'mustahik', [
                'reason' => 'account_inactive',
            ]);

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi BAZNAS Kota Kediri.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        app(AuditService::class)->logAuthEvent('login_success', $user, $request, 'mustahik');

        return redirect()->intended(route('portal-mustahik.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal-mustahik.login');
    }
}
