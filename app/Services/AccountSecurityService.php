<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AccountSecurityService
{
    /**
     * Putar session ID, remember_token, dan hapus sesi database di perangkat lain
     * setelah perubahan kata sandi atau email login, tanpa mengeluarkan pengguna saat ini.
     */
    public function rotateSessionAfterCredentialChange(User $user, Request $request): void
    {
        $user->setRememberToken(Str::random(60));
        $user->saveQuietly();

        if (! $request->hasSession()) {
            return;
        }

        $request->session()->regenerate(true);
        $currentSessionId = $request->session()->getId();

        if (config('session.driver') === 'database') {
            $table = (string) config('session.table', 'sessions');
            if ($table !== '' && Schema::hasTable($table)) {
                DB::table($table)
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $currentSessionId)
                    ->delete();
            }
        }
    }
}
