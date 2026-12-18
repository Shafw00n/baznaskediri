<?php

namespace App\Casts;

use App\Support\PiiCrypto;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<array<mixed>|null, array<mixed>|string|null>
 */
class SafeEncryptedArray implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        return PiiCrypto::decryptArray($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            if (PiiCrypto::isEncrypted($value)) {
                return $value;
            }

            $decoded = json_decode($value, true);

            return PiiCrypto::encryptArray(is_array($decoded) ? $decoded : []);
        }

        return PiiCrypto::encryptArray(is_array($value) ? $value : (array) $value);
    }
}
