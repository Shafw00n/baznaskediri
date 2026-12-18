<?php

namespace App\Traits;

use App\Models\AuditLog;
use App\Support\PiiCrypto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

trait HasAuditLog
{
    public static function bootHasAuditLog(): void
    {
        static::created(function (Model $model): void {
            static::recordAudit('created', $model, $model->toArray());
        });

        static::updated(function (Model $model): void {
            $diff = AuditLog::buildUpdateDiff($model);
            if ($diff !== []) {
                static::recordAudit('updated', $model, $diff);
            }
        });

        static::deleted(function (Model $model): void {
            $isForce = method_exists($model, 'isForceDeleting') && $model->isForceDeleting();
            static::recordAudit(
                $isForce ? 'force_deleted' : 'deleted',
                $model,
                ['before' => $model->toArray()]
            );
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model): void {
                static::recordAudit('restored', $model, [
                    'after' => ['status_hapus' => 'Dipulihkan'],
                ]);
            });
        }
    }

    /**
     * @param  array<string, mixed>|null  $changes
     */
    private static function recordAudit(string $action, Model $model, ?array $changes = null): void
    {
        try {
            AuditLog::create([
                'user_id' => auth()->id(),
                'model_type' => get_class($model),
                'model_id' => $model->getKey(),
                'action' => $action,
                'changes' => PiiCrypto::redactSensitive($changes ?? []),
            ]);
        } catch (\Throwable $e) {
            Log::warning("AuditLog {$action} failed: " . $e->getMessage());
        }
    }
}
