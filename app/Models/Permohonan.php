<?php

namespace App\Models;

use App\Enums\StatusPermohonanEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permohonan extends Model
{
protected $fillable = [
        'reference_number',
        'mustahik_id',
        'nik',
        'nama',
        'alamat',
        'no_hp',
        'email',
        'program_id',
        'keterangan',
        'status',
        'rejection_reason',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'status' => StatusPermohonanEnum::class,
        'verified_at' => 'datetime',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function mustahik(): BelongsTo
    {
        return $this->belongsTo(Mustahik::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(PermohonanFile::class);
    }
}

