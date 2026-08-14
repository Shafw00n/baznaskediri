<?php

namespace App\Listeners;

use App\Events\PermohonanSubmitted;
use App\Models\AuditLog;

class SendPermohonanConfirmation
{
    /**
     * Handle the event.
     */
    public function handle(PermohonanSubmitted $event): void
    {
        AuditLog::create([
            'user_id' => null,
            'model_type' => get_class($event->permohonan),
            'model_id' => $event->permohonan->getKey(),
            'action' => 'permohonan_submitted',
            'changes' => $event->permohonan->toArray(),
        ]);
    }
}