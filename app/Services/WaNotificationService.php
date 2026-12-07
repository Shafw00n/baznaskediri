<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Notifikasi WhatsApp via Fonnte API (https://api.fonnte.com/send).
 * Aktif jika WA_NOTIF_ENABLED=true dan FONNTE_TOKEN terisi di .env.
 */
class WaNotificationService
{
    public function sendDonationThanks(
        string $phone,
        string $nama,
        float $jumlah,
        string $jenisDana,
        ?\DateTimeInterface $tanggal = null
    ): bool {
        $tanggal = $tanggal
            ? \Illuminate\Support\Carbon::instance($tanggal)->locale('id')->translatedFormat('j F Y')
            : now()->locale('id')->translatedFormat('j F Y');

        $nominal = 'Rp ' . number_format($jumlah, 0, ',', '.');

        $jenisLower = strtolower($jenisDana);
        $sebutan = str_contains($jenisLower, 'zakat')
            ? 'zakat'
            : (str_contains($jenisLower, 'infaq') || str_contains($jenisLower, 'infak') || str_contains($jenisLower, 'sedekah')
                ? 'infaq/sedekah'
                : 'donasi');

        $message = "Assalamualaikum warahmatullahi wabarakatuh _{$nama}_\n\n"
            . "Alhamdulillah, kami ucapkan terima kasih atas kepercayaan Bapak/Ibu yg telah memberikan _{$jenisDana}_ kepada BAZNAS Kota Kediri pada _{$tanggal}_ sebesar _{$nominal}_.\n\n"
            . "Semoga Allah meridhoi atas amal ibadah kita semua.\n\n"
            . "ﺁﺟَﺮَﻙ ﺍﻟﻠﻪُ ﻓِﻴْﻤَﺎ ﺍَﻋْﻄَﻴْﺖَ ﻭَﺑَﺎﺭَﻙَ ﻓِﻴْﻤَﺎ ﺍَﺑْﻘَﻴْﺖَ ﻭَﺟَﻌَﻠَﻪُ ﻟَﻚَ ﻃَﻬُﻮْﺭًﺍ\n\n"
            . "_Aajaraka Allahu fiima a’thayta, wa baaraka fiima abqayta wa ja’alahu laka thahuran_.\n\n"
            . "*“Semoga Allah memberikan pahala atas {$sebutan} yang Bapak/Ibu tunaikan, dan semoga Allah memberikan berkah atas harta yang Bapak/Ibu miliki dan menjadikannya sebagai pembersih harta bagi Bapak, ibu dan keluarga .”*\n\n"
            . "*Aamiin Ya Rabbal Alamin* 🤲🏻";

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

        try {
            return $this->sendNow($target, $message);
        } catch (\Throwable $e) {
            Log::error('WA gagal dikirim. Target: ' . $target . ' — ' . $e->getMessage());

            return false;
        }
    }

    public function sendNow(string $target, string $message): bool
    {
        $endpoint = trim((string) config('services.fonnte.url', 'https://api.fonnte.com/send'));
        $token = trim((string) config('services.fonnte.token'));

        if ($endpoint === '' || $token === '') {
            Log::warning('FONNTE_TOKEN / FONNTE_URL kosong — pesan tidak terkirim. Target: ' . $target);

            return false;
        }

        $phone = $this->normalizePhone($target);

        if ($phone === '') {
            Log::warning('Nomor WA tidak valid: ' . $target);

            return false;
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post($endpoint, [
                    'target' => $phone,
                    'message' => $message,
                    'countryCode' => '62',
                ]);

            $status = $response->json('status');
            $sent = $response->successful()
                && ($status === true || $status === 'true' || $status === 1 || $status === '1');

            if ($sent) {
                Log::info('WA Fonnte terkirim ke ' . $phone, [
                    'id' => $response->json('id'),
                ]);

                return true;
            }

            $body = $response->body();
            $reason = strtolower((string) $response->json('reason', ''));

            if ($response->status() === 402
                || $response->status() === 429
                || str_contains($reason, 'quota')
                || str_contains($reason, 'limit')
                || str_contains($reason, 'disconnected')
                || str_contains(strtolower($body), 'quota')) {
                Log::critical('WA Fonnte: kuota habis / device terputus', [
                    'http' => $response->status(),
                    'reason' => $response->json('reason'),
                    'body' => $body,
                ]);
            }

            Log::error('WA Fonnte gagal ke ' . $phone . ' [HTTP ' . $response->status() . ']: ' . $body);

            return false;
        } catch (\Throwable $e) {
            Log::error('WA Fonnte exception ke ' . $phone . ': ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Normalisasi nomor ke format internasional tanpa "+" (contoh: 628...).
     */
    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    private function enabled(): bool
    {
        return (bool) config('services.fonnte.enabled', false);
    }
}
