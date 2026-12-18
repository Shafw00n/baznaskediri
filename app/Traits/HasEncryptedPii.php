<?php

namespace App\Traits;

use App\Support\PiiCrypto;
use Illuminate\Database\Eloquent\Model;

/**
 * Otomatis menyinkronkan kolom blind index (*_hash) setiap kali model disimpan.
 *
 * Model wajib mendefinisikan method statis:
 * protected static function piiBlindIndexMap(): array
 *   contoh: ['nik' => ['column' => 'nik_hash', 'type' => PiiCrypto::TYPE_ID]]
 */
trait HasEncryptedPii
{
    public static function bootHasEncryptedPii(): void
    {
        static::saving(function (Model $model): void {
            $model->syncPiiBlindIndexes();
        });
    }

    public function syncPiiBlindIndexes(): void
    {
        foreach (static::piiBlindIndexMap() as $attribute => $config) {
            $hashColumn = $config['column'];
            $type = $config['type'] ?? PiiCrypto::TYPE_ID;

            $plain = $this->getAttribute($attribute);
            $hash = PiiCrypto::blindIndex($plain === null ? null : (string) $plain, $type);

            $this->setAttribute($hashColumn, $hash);
        }
    }

    /**
     * @return array<string, array{column: string, type: string}>
     */
    protected static function piiBlindIndexMap(): array
    {
        return [];
    }
}
