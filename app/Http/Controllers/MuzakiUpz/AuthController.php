<?php

namespace App\Http\Controllers\MuzakiUpz;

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
    /**
     * Display the Muzaki UPZ login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isMuzakiUpz()) {
            return redirect()->route('muzaki-upz.dashboard');
        }

        return view('muzaki-upz.login');
    }

    /**
     * Handle Muzaki UPZ login (email or phone + password).
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => 'required|string|max:255',
            'password' => 'required|string',
        ], [
            'login.required' => 'Email atau No. HP wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginValue = trim($validated['login']);

        $phoneHash = PiiCrypto::hashPhone($loginValue);

        // Find the muzaki_upz user by email or by phone (linked muzaki.no_hp_hash)
        $user = User::where('role', RoleEnum::MUZAKI_UPZ)
            ->where(function ($query) use ($loginValue, $phoneHash) {
                $query->where('email', $loginValue);
                if ($phoneHash !== null) {
                    $query->orWhereHas('muzaki', function ($q) use ($phoneHash) {
                        $q->where('no_hp_hash', $phoneHash);
                    });
                }
            })
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            app(AuditService::class)->logAuthEvent('login_failed', $user, $request, 'muzaki_upz', [
                'reason' => 'invalid_credentials',
            ]);

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Email/No. HP atau password salah.']);
        }

        if (! $user->is_active) {
            app(AuditService::class)->logAuthEvent('login_blocked_inactive', $user, $request, 'muzaki_upz', [
                'reason' => 'account_inactive',
            ]);

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi BAZNAS Kota Kediri.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        app(AuditService::class)->logAuthEvent('login_success', $user, $request, 'muzaki_upz');

        return redirect()->intended(route('muzaki-upz.dashboard'));
    }

    /**
     * Log out Muzaki UPZ user.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('muzaki-upz.login');
    }
}
