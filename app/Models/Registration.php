<?php

namespace App\Models;

use App\Enums\StatusRegistrasiEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    protected $fillable = [
        'kode',
        'tipe',
        'kategori',
        'nik',
        'data',
        'status',
        'alasan_tolak',
        'verified_by',
        'verified_at',
        'muzaki_id',
        'mustahik_id',
    ];

    protected $casts = [
        'tipe' => 'string',
        'kategori' => 'string',
        'data' => 'array',
        'status' => StatusRegistrasiEnum::class,
        'verified_at' => 'datetime',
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
}