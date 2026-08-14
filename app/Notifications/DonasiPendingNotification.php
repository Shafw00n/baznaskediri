<?php

namespace App\Notifications;

use App\Models\Donasi;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DonasiPendingNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Donasi $donasi,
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
            'donasi_id' => $this->donasi->id,
            'muzaki' => $this->donasi->muzaki?->nama,
            'jumlah' => (float) $this->donasi->jumlah,
            'jenis_dana' => $this->donasi->jenis_dana?->value,
            'submitted_by' => $this->submittedBy->name,
            'url' => route('donasis.show', $this->donasi),
        ];
    }
}