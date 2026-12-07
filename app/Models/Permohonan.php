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
        'kecamatan',
        'kelurahan',
        'rt',
        'rw',
        'kode_pos',
        'jenis_kelamin',
        'no_hp',
        'email',
        'program_id',
        'nominal_pengajuan',
        'nominal_disetujui',
        'keterangan',
        'status',
        'rejection_reason',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'nominal_pengajuan' => 'decimal:2',
        'nominal_disetujui' => 'decimal:2',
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

