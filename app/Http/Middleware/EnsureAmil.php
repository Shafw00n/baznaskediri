<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAmil
{
    /**
     * Hanya role backoffice (superadmin/admin/staff) yang boleh mengakses area admin.
     * Akun portal (Mustahik / Muzaki UPZ) diarahkan kembali ke portalnya masing-masing.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAmilRole()) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        if ($user->is_active === false) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi BAZNAS Kota Kediri.']);
        }

        return $next($request);
    }
}
