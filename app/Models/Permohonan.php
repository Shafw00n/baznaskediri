<?php

namespace App\Models;

use App\Casts\SafeEncryptedString;
use App\Enums\StatusPermohonanEnum;
use App\Support\PiiCrypto;
use App\Traits\HasEncryptedPii;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Permohonan extends Model
{
    use HasEncryptedPii;

    protected $hidden = [
        'nik_hash',
        'no_hp_hash',
        'email_hash',
    ];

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
        'terms_accepted_at',
        'terms_version',
        'rejection_reason',
        'verified_by',
        'verified_at',
    ];

    protected static function piiBlindIndexMap(): array
    {
        return [
            'nik' => ['column' => 'nik_hash', 'type' => PiiCrypto::TYPE_ID],
            'no_hp' => ['column' => 'no_hp_hash', 'type' => PiiCrypto::TYPE_PHONE],
            'email' => ['column' => 'email_hash', 'type' => PiiCrypto::TYPE_EMAIL],
        ];
    }

    protected $casts = [
        'nominal_pengajuan' => 'decimal:2',
        'nominal_disetujui' => 'decimal:2',
        'status' => StatusPermohonanEnum::class,
        'verified_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
        'nik' => SafeEncryptedString::class,
        'no_hp' => SafeEncryptedString::class,
        'email' => SafeEncryptedString::class,
        'alamat' => SafeEncryptedString::class,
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

    public function suratPermohonan(): HasOne
    {
        return $this->hasOne(SuratPermohonan::class, 'permohonan_id');
    }
}

