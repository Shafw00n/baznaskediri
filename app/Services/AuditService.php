<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditService
{
    public function log(string $action, Model $model, ?array $changes = null): AuditLog
    {
        return AuditLog::create([
            'user_id' => auth()->id(),
            'model_type' => get_class($model),
            'model_id' => $model->getKey(),
            'action' => $action,
            'changes' => $changes ?? $model->getChanges(),
        ]);
    }

    /**
     * Catat aktivitas autentikasi (login berhasil, gagal, atau ditolak karena nonaktif).
     *
     * @param  array<string, mixed>  $extra
     */
    public function logAuthEvent(
        string $action,
        ?User $user,
        Request $request,
        string $portal = 'utama',
        array $extra = [],
    ): AuditLog {
        $changes = array_filter([
            'portal' => $portal,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'role' => $user?->role?->value,
            ...$extra,
        ], static fn ($value) => $value !== null && $value !== '');

        return AuditLog::create([
            'user_id' => $user?->id,
            'model_type' => User::class,
            'model_id' => $user?->id ?? 0,
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}