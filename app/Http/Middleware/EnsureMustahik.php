<?php

namespace App\Http\Middleware;

use App\Enums\RoleEnum;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMustahik
{
    /**
     * Ensure the authenticated user has the mustahik portal role.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->user()->role !== RoleEnum::MUSTAHIK) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized.'], 403);
            }

            return redirect()->route('portal-mustahik.login')
                ->with('error', 'Silakan login sebagai Mustahik terlebih dahulu.');
        }

        if (! $request->user()->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal-mustahik.login')
                ->with('error', 'Akun Anda dinonaktifkan. Hubungi BAZNAS Kota Kediri.');
        }

        return $next($request);
    }
}
