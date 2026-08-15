<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Notifikasi WhatsApp via Fonnte (API unofficial).
 * HOLD: aktif hanya jika WA_NOTIF_ENABLED=true + WA_FONNTE_TOKEN terisi di .env.
 */
class WaNotificationService
{
    private const FONNTE_ENDPOINT = 'https://api.fonnte.com/send';

    public function sendDonationThanks(string $phone, string $nama, float $jumlah, string $jenisDana): bool
    {
        $message = "Assalamu'alaikum {$nama} 🙏\n"
            . "Terima kasih telah berdonasi di BAZNAS Kota Kediri.\n"
            . "Donasi {$jenisDana}: Rp " . number_format($jumlah, 0, ',', '.') . "\n"
            . "Semoga menjadi amal jariyah dan berkah. 🤲\n"
            . "- BAZNAS Kota Kediri";

        return $this->send($phone, $message);
    }

    public function sendBirthdayWish(string $phone, string $nama): bool
    {
        $message = "Assalamu'alaikum {$nama} 🌟\n"
            . "Selamat ulang tahun! 🎂\n"
            . "Semoga panjang umur, sehat, dan selalu dalam lindungan Allah.\n"
            . "Terima kasih atas dukungan Anda untuk BAZNAS Kota Kediri. 🤲\n"
            . "- BAZNAS Kota Kediri";

        return $this->send($phone, $message);
    }

    public function send(string $target, string $message): bool
    {
        if (! $this->enabled()) {
            Log::info('WA notif di-skip (WA_NOTIF_ENABLED=false). Target: ' . $target);

            return false;
        }

        $token = env('WA_FONNTE_TOKEN');

        if (! $token) {
            Log::warning('WA_FONNTE_TOKEN kosong — pesan tidak terkirim. Target: ' . $target);

            return false;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders(['Authorization' => $token])
                ->post(self::FONNTE_ENDPOINT, [
                    'target' => $target,
                    'message' => $message,
                ]);

            if ($response->successful()) {
                Log::info('WA terkirim ke ' . $target);

                return true;
            }

            Log::error('WA gagal ke ' . $target . ': ' . $response->body());

            return false;
        } catch (\Throwable $e) {
            Log::error('WA exception ke ' . $target . ': ' . $e->getMessage());

            return false;
        }
    }

    private function enabled(): bool
    {
        $flag = env('WA_NOTIF_ENABLED', false);

        return $flag === true || $flag === 'true' || $flag === 1 || $flag === '1';
    }
}