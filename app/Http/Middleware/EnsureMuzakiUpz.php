<?php

namespace App\Http\Middleware;

use App\Enums\RoleEnum;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMuzakiUpz
{
    /**
     * Ensure the authenticated user has the muzaki_upz role.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->user()->role !== RoleEnum::MUZAKI_UPZ) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized.'], 403);
            }

            return redirect()->route('muzaki-upz.login')
                ->with('error', 'Silakan login sebagai Muzaki UPZ.');
        }

        if (! $request->user()->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('muzaki-upz.login')
                ->with('error', 'Akun Anda dinonaktifkan. Hubungi BAZNAS Kota Kediri.');
        }

        // Wajib ganti kata sandi (akun baru hasil sosialisasi) sebelum akses portal.
        if ($request->user()->must_change_password
            && ! $request->routeIs('muzaki-upz.profil', 'muzaki-upz.profil.update', 'muzaki-upz.logout')) {
            return redirect()->route('muzaki-upz.profil')
                ->with('error', 'Demi keamanan, silakan ganti kata sandi Anda terlebih dahulu sebelum mengakses portal.');
        }

        return $next($request);
    }
}
