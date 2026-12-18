<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class PiiCrypto
{
    public const TYPE_ID = 'id';

    public const TYPE_PHONE = 'phone';

    public const TYPE_EMAIL = 'email';

    public const TERMS_VERSION = '1.0';

    /**
     * Atribut sensitif yang harus di-redact sebelum ditulis ke audit_logs.
     *
     * @var array<int, string>
     */
    public const SENSITIVE_AUDIT_KEYS = [
        'nik',
        'nik_hash',
        'no_hp',
        'no_hp_hash',
        'kontak',
        'npwz',
        'npwz_hash',
        'npwp',
        'npwp_hash',
        'nip',
        'nrm',
        'nrm_hash',
        'no_registrasi',
        'no_registrasi_hash',
        'email',
        'email_hash',
        'alamat',
        'alamat_rumah',
        'alamat_kerja',
        'password',
        'password_hash',
        'data',
        'dokumen_persyaratan',
    ];

    public static function hashId(?string $value): ?string
    {
        return self::blindIndex($value, self::TYPE_ID);
    }

    public static function hashPhone(?string $value): ?string
    {
        return self::blindIndex($value, self::TYPE_PHONE);
    }

    public static function hashEmail(?string $value): ?string
    {
        return self::blindIndex($value, self::TYPE_EMAIL);
    }

    /**
     * Hasilkan blind index deterministik (HMAC-SHA256) untuk pencarian exact & constraint UNIQUE.
     */
    public static function blindIndex(?string $value, string $type = self::TYPE_ID): ?string
    {
        $normalized = self::normalize($value, $type);

        if ($normalized === null) {
            return null;
        }

        return hash_hmac('sha256', $type . ':' . $normalized, self::blindIndexKey());
    }

    public static function normalize(?string $value, string $type = self::TYPE_ID): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        return match ($type) {
            self::TYPE_EMAIL => mb_strtolower($trimmed, 'UTF-8'),
            self::TYPE_PHONE => self::normalizePhone($trimmed),
            default => strtoupper($trimmed),
        };
    }

    public static function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public static function encryptString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (trim($value) === '') {
            return null;
        }

        if (self::isEncrypted($value)) {
            return $value;
        }

        return Crypt::encryptString($value);
    }

    public static function decryptString(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            // Kompatibilitas mundur bila terdapat baris plaintext sebelum migrasi selesai.
            return $value;
        }
    }

    /**
     * @param  array<mixed>|null  $value
     */
    public static function encryptArray(?array $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return Crypt::encryptString($json === false ? '{}' : $json);
    }

    /**
     * @return array<mixed>|null
     */
    public static function decryptArray(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $raw = (string) $value;
        $plain = self::decryptString($raw);

        if ($plain === null || $plain === '') {
            return [];
        }

        $decoded = json_decode($plain, true);

        return is_array($decoded) ? $decoded : [];
    }

    public static function isEncrypted(?string $value): bool
    {
        if ($value === null || strlen($value) < 60) {
            return false;
        }

        $decoded = base64_decode($value, true);

        if ($decoded === false) {
            return false;
        }

        $payload = json_decode($decoded, true);

        if (! is_array($payload)
            || ! isset($payload['iv'], $payload['value'], $payload['mac'])
            || ! is_string($payload['iv'])
            || ! is_string($payload['value'])
            || ! is_string($payload['mac'])) {
            return false;
        }

        try {
            Crypt::decryptString($value);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }

    /**
     * Redact field PII sebelum dicatat ke audit_logs agar plaintext tidak bocor di log DB.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function redactSensitive(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_AUDIT_KEYS, true)) {
                $sanitized[$key] = ($value === null || $value === '') ? null : '[TERENKRIPSI]';

                continue;
            }

            $sanitized[$key] = is_array($value) ? self::redactSensitive($value) : $value;
        }

        return $sanitized;
    }

    private static function blindIndexKey(): string
    {
        $configured = (string) config('app.pii_blind_index_key', '');
        if ($configured !== '') {
            return self::decodeKeyMaterial($configured);
        }

        $appKey = self::decodeKeyMaterial((string) config('app.key', ''));

        return hash_hmac('sha256', 'simbaznas-pii-blind-index-v1', $appKey, true);
    }

    private static function decodeKeyMaterial(string $key): string
    {
        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $key;
    }
}
