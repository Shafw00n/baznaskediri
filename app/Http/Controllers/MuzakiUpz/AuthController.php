<?php

namespace App\Http\Controllers\MuzakiUpz;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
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

        // Find the muzaki_upz user by email or by phone (linked muzaki.no_hp)
        $user = User::where('role', RoleEnum::MUZAKI_UPZ)
            ->where(function ($query) use ($loginValue) {
                $query->where('email', $loginValue)
                    ->orWhereHas('muzaki', function ($q) use ($loginValue) {
                        $q->where('no_hp', $loginValue);
                    });
            })
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Email/No. HP atau password salah.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi BAZNAS Kota Kediri.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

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
