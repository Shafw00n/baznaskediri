<?php

namespace App\Models;

use App\Casts\SafeEncryptedArray;
use App\Casts\SafeEncryptedString;
use App\Enums\StatusRegistrasiEnum;
use App\Support\PiiCrypto;
use App\Traits\HasEncryptedPii;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    use HasEncryptedPii;

    protected $hidden = [
        'nik_hash',
    ];

    protected $fillable = [
        'kode',
        'tipe',
        'kategori',
        'nik',
        'data',
        'status',
        'terms_accepted_at',
        'terms_version',
        'alasan_tolak',
        'verified_by',
        'verified_at',
        'muzaki_id',
        'mustahik_id',
        'user_id',
    ];

    protected static function piiBlindIndexMap(): array
    {
        return [
            'nik' => ['column' => 'nik_hash', 'type' => PiiCrypto::TYPE_ID],
        ];
    }

    protected $casts = [
        'tipe' => 'string',
        'kategori' => 'string',
        'nik' => SafeEncryptedString::class,
        'data' => SafeEncryptedArray::class,
        'status' => StatusRegistrasiEnum::class,
        'verified_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
    ];

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function muzaki(): BelongsTo
    {
        return $this->belongsTo(Muzaki::class);
    }

    public function mustahik(): BelongsTo
    {
        return $this->belongsTo(Mustahik::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}