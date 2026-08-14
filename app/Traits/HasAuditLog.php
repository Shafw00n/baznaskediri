<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;

trait HasAuditLog
{
    public static function bootHasAuditLog(): void
    {
        static::created(function ($model) {
            try {
                AuditLog::create([
                    'user_id' => auth()->id(),
                    'model_type' => get_class($model),
                    'model_id' => $model->getKey(),
                    'action' => 'created',
                    'changes' => $model->toArray(),
                ]);
            } catch (\Exception $e) {
                Log::warning('AuditLog create failed: ' . $e->getMessage());
            }
        });

        static::updated(function ($model) {
            try {
                AuditLog::create([
                    'user_id' => auth()->id(),
                    'model_type' => get_class($model),
                    'model_id' => $model->getKey(),
                    'action' => 'updated',
                    'changes' => $model->getChanges(),
                ]);
            } catch (\Exception $e) {
                Log::warning('AuditLog update failed: ' . $e->getMessage());
            }
        });
    }
}
