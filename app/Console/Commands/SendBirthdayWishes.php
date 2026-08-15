<?php

namespace App\Console\Commands;

use App\Models\Muzaki;
use App\Services\WaNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendBirthdayWishes extends Command
{
    protected $signature = 'wa:birthday-wishes';

    protected $description = 'Kirim ucapan ulang tahun via WhatsApp ke muzaki yang tanggal lahirlahnya hari ini';

    public function handle(WaNotificationService $wa): int
    {
        $muzakis = Muzaki::query()
            ->whereNotNull('no_hp')
            ->where('is_active', true)
            ->whereMonth('tanggal_lahir', now()->month)
            ->whereDay('tanggal_lahir', now()->day)
            ->get();

        $sent = 0;

        foreach ($muzakis as $muzaki) {
            if ($wa->sendBirthdayWish($muzaki->no_hp, $muzaki->nama)) {
                $sent++;
            }
        }

        Log::info('Birthday wishes: ' . $sent . ' terkirim dari ' . $muzakis->count() . ' muzaki.');
        $this->info('Birthday wishes: ' . $sent . ' terkirim dari ' . $muzakis->count() . ' muzaki.');

        return self::SUCCESS;
    }
}