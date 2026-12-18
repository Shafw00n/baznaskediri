<?php

namespace App\Rules;

use App\Support\PiiCrypto;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Validasi keunikan untuk kolom terenkripsi menggunakan blind index (*_hash).
 */
class UniqueEncrypted implements ValidationRule
{
    public function __construct(
        private string $table,
        private string $hashColumn,
        private string $type = PiiCrypto::TYPE_ID,
        private int|string|null $ignoreId = null,
        private ?string $message = null
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || trim((string) $value) === '') {
            return;
        }

        $hash = PiiCrypto::blindIndex((string) $value, $this->type);

        if ($hash === null) {
            return;
        }

        $query = DB::table($this->table)->where($this->hashColumn, $hash);

        if ($this->ignoreId !== null) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if ($query->exists()) {
            $fail($this->message ?? __('validation.unique', ['attribute' => $attribute]));
        }
    }
}
