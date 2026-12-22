<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim pesan WhatsApp multi-gateway (Fonnte / Wablas).
 * Atur WA_DRIVER=fonnte atau WA_DRIVER=wablas dan WA_NOTIF_ENABLED=true di .env.
 */
class WaNotificationService
{
    public function driver(): string
    {
        $driver = strtolower(trim((string) config('services.whatsapp.driver', 'fonnte')));

        return in_array($driver, ['fonnte', 'wablas'], true) ? $driver : 'fonnte';
    }

    public function driverName(): string
    {
        return $this->driver() === 'wablas' ? 'Wablas' : 'Fonnte';
    }

    public function isEnabled(): bool
    {
        return $this->enabled();
    }

    public function hasGatewayCredentials(): bool
    {
        if ($this->driver() === 'wablas') {
            return trim((string) config('services.wablas.token')) !== ''
                && trim((string) config('services.wablas.url', 'https://sby.wablas.com/api/v2/send-message')) !== '';
        }

        return trim((string) config('services.fonnte.token')) !== ''
            && trim((string) config('services.fonnte.url', 'https://api.fonnte.com/send')) !== '';
    }

    public function buildDonationThanksMessage(
        string $nama,
        float $jumlah,
        string $jenisDana,
        ?\DateTimeInterface $tanggal = null
    ): string {
        $tanggalLabel = $tanggal
            ? \Illuminate\Support\Carbon::instance($tanggal)->locale('id')->translatedFormat('j F Y')
            : now()->locale('id')->translatedFormat('j F Y');

        $nominal = 'Rp ' . number_format($jumlah, 0, ',', '.');

        $jenisLower = strtolower($jenisDana);
        $sebutan = str_contains($jenisLower, 'zakat')
            ? 'zakat'
            : (str_contains($jenisLower, 'infaq') || str_contains($jenisLower, 'infak') || str_contains($jenisLower, 'sedekah')
                ? 'infaq/sedekah'
                : 'donasi');

        return "Assalamualaikum warahmatullahi wabarakatuh _{$nama}_\n\n"
            . "Alhamdulillah, kami ucapkan terima kasih atas kepercayaan Bapak/Ibu yg telah memberikan _{$jenisDana}_ kepada BAZNAS Kota Kediri pada _{$tanggalLabel}_ sebesar _{$nominal}_.\n\n"
            . "Semoga Allah meridhoi atas amal ibadah kita semua.\n\n"
            . "ﺁﺟَﺮَﻙ ﺍﻟﻠﻪُ ﻓِﻴْﻤَﺎ ﺍَﻋْﻄَﻴْﺖَ ﻭَﺑَﺎﺭَﻙَ ﻓِﻴْﻤَﺎ ﺍَﺑْﻘَﻴْﺖَ ﻭَﺟَﻌَﻠَﻪُ ﻟَﻚَ ﻃَﻬُﻮْﺭًﺍ\n\n"
            . "_Aajaraka Allahu fiima a’thayta, wa baaraka fiima abqayta wa ja’alahu laka thahuran_.\n\n"
            . "*“Semoga Allah memberikan pahala atas {$sebutan} yang Bapak/Ibu tunaikan, dan semoga Allah memberikan berkah atas harta yang Bapak/Ibu miliki dan menjadikannya sebagai pembersih harta bagi Bapak, ibu dan keluarga .”*\n\n"
            . "*Aamiin Ya Rabbal Alamin* 🤲🏻";
    }

    public function buildWhatsAppWebUrl(string $phone, string $message): ?string
    {
        $normalized = $this->normalizePhone($phone);
        if ($normalized === '' || strlen($normalized) < 9) {
            return null;
        }

        return 'https://wa.me/' . $normalized . '?text=' . rawurlencode($message);
    }

    public function sendDonationThanks(
        string $phone,
        string $nama,
        float $jumlah,
        string $jenisDana,
        ?\DateTimeInterface $tanggal = null
    ): bool {
        $message = $this->buildDonationThanksMessage($nama, $jumlah, $jenisDana, $tanggal);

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

    /**
     * Kirim tautan atur ulang kata sandi portal pengguna melalui WhatsApp (tanpa email SMTP).
     */
    public function sendPasswordResetLink(
        string $phone,
        string $nama,
        string $resetUrl,
        string $portalLabel,
        int $expiresMinutes = 60
    ): bool {
        $message = "Assalamu'alaikum {$nama},\n\n"
            . "Kami menerima permintaan atur ulang kata sandi untuk akun *{$portalLabel}* BAZNAS Kota Kediri.\n\n"
            . "Silakan buka tautan berikut untuk membuat kata sandi baru (berlaku {$expiresMinutes} menit):\n"
            . "{$resetUrl}\n\n"
            . "Demi keamanan akun Anda, *jangan bagikan tautan ini kepada siapa pun*, termasuk pihak yang mengaku petugas.\n"
            . "Abaikan pesan ini apabila Anda tidak merasa meminta atur ulang kata sandi.\n\n"
            . "- BAZNAS Kota Kediri";

        return $this->send($phone, $message);
    }

    public function send(string $target, string $message): bool
    {
        if (! $this->enabled()) {
            Log::info("WA notif [{$this->driverName()}] di-skip (WA_NOTIF_ENABLED=false). Target: {$target}");

            return false;
        }

        try {
            return $this->sendNow($target, $message);
        } catch (\Throwable $e) {
            Log::error("WA [{$this->driverName()}] gagal dikirim ke {$target} — {$e->getMessage()}");

            return false;
        }
    }

    public function sendNow(string $target, string $message): bool
    {
        $phone = $this->normalizePhone($target);
        if ($phone === '') {
            Log::warning('Nomor WA tidak valid: ' . $target);

            return false;
        }

        if ($this->driver() === 'wablas') {
            return $this->sendViaWablas($phone, $message);
        }

        return $this->sendViaFonnte($phone, $message);
    }

    private function sendViaFonnte(string $phone, string $message): bool
    {
        $endpoint = trim((string) config('services.fonnte.url', 'https://api.fonnte.com/send'));
        $token = trim((string) config('services.fonnte.token'));

        if ($endpoint === '' || $token === '') {
            Log::warning('FONNTE_TOKEN / FONNTE_URL kosong — pesan tidak terkirim. Target: ' . $phone);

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

            return $this->handleGatewayResponse('Fonnte', $phone, $response);
        } catch (\Throwable $e) {
            Log::error('WA Fonnte exception ke ' . $phone . ': ' . $e->getMessage());

            return false;
        }
    }

    private function sendViaWablas(string $phone, string $message): bool
    {
        $endpoint = $this->resolveWablasEndpoint(
            trim((string) config('services.wablas.url', 'https://sby.wablas.com/api/v2/send-message'))
        );
        $token = trim((string) config('services.wablas.token'));
        $secretKey = trim((string) config('services.wablas.secret_key'));

        if ($endpoint === '' || $token === '') {
            Log::warning('WABLAS_TOKEN / WABLAS_URL kosong — pesan tidak terkirim. Target: ' . $phone);

            return false;
        }

        $authorization = $secretKey !== '' ? "{$token}.{$secretKey}" : $token;
        $isV2 = str_contains(strtolower($endpoint), '/api/v2/');

        try {
            $client = Http::timeout(15)->withHeaders([
                'Authorization' => $authorization,
            ]);

            $response = $isV2
                ? $client->asJson()->post($endpoint, [
                    'data' => [[
                        'phone' => $phone,
                        'message' => $message,
                    ]],
                ])
                : $client->asForm()->post($endpoint, [
                    'phone' => $phone,
                    'message' => $message,
                ]);

            return $this->handleGatewayResponse('Wablas', $phone, $response);
        } catch (\Throwable $e) {
            Log::error('WA Wablas exception ke ' . $phone . ': ' . $e->getMessage());

            return false;
        }
    }

    private function resolveWablasEndpoint(string $configured): string
    {
        if ($configured === '') {
            return 'https://sby.wablas.com/api/v2/send-message';
        }

        $parsedPath = parse_url($configured, PHP_URL_PATH);
        if ($parsedPath === null || $parsedPath === '' || $parsedPath === '/') {
            return rtrim($configured, '/') . '/api/v2/send-message';
        }

        return $configured;
    }

    private function handleGatewayResponse(string $provider, string $phone, Response $response): bool
    {
        $status = $response->json('status');
        $sent = $response->successful()
            && ($status === true || $status === 'true' || $status === 1 || $status === '1');

        if ($sent) {
            Log::info("WA {$provider} terkirim ke {$phone}", [
                'id' => $response->json('id') ?? $response->json('data.messages.0.id'),
            ]);

            return true;
        }

        $body = $response->body();
        $reason = strtolower((string) ($response->json('reason') ?? $response->json('message') ?? ''));

        if ($response->status() === 402
            || $response->status() === 429
            || str_contains($reason, 'quota')
            || str_contains($reason, 'limit')
            || str_contains($reason, 'expired')
            || str_contains($reason, 'disconnected')
            || str_contains(strtolower($body), 'quota')
            || str_contains(strtolower($body), 'expired')) {
            Log::critical("WA {$provider}: kuota habis / masa aktif habis / device terputus", [
                'http' => $response->status(),
                'reason' => $response->json('reason') ?? $response->json('message'),
                'body' => $body,
            ]);
        }

        Log::error("WA {$provider} gagal ke {$phone} [HTTP {$response->status()}]: {$body}");

        return false;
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
        if ($this->driver() === 'wablas') {
            return (bool) config('services.whatsapp.enabled', false);
        }

        $fonnteOverride = config('services.fonnte.enabled');
        if ($fonnteOverride !== null) {
            return (bool) $fonnteOverride;
        }

        return (bool) config('services.whatsapp.enabled', false);
    }
}
