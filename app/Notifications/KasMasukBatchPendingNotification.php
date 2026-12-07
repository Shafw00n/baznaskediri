<?php

namespace App\Notifications;

use App\Models\DonasiBatch;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class KasMasukBatchPendingNotification extends Notification
{
    use Queueable;

    public function __construct(
        public DonasiBatch $batch,
        public User $submittedBy
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'batch_id' => $this->batch->id,
            'file_name' => $this->batch->file_name,
            'muzaki_upz' => $this->batch->muzakiUpz?->nama,
            'total_transactions' => $this->batch->total_transactions,
            'total_amount' => (float) $this->batch->total_amount,
            'submitted_by' => $this->submittedBy->name,
            'url' => route('admin.kas-masuk-batch.show', $this->batch),
        ];
    }
}
