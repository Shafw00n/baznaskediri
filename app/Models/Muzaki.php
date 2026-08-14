<?php

namespace App\Models;

use App\Enums\JenisMuzakiEnum;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Muzaki extends Model
{
    use HasAuditLog, SoftDeletes;

    protected $fillable = [
        'nama',
        'alamat',
        'kontak',
        'jenis',
        'npwp',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat_rumah',
        'alamat_kerja',
        'no_hp',
        'email',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected $casts = [
        'jenis' => JenisMuzakiEnum::class,
        'jenis_kelamin' => 'App\Enums\JenisKelaminEnum',
        'tanggal_lahir' => 'date',
        'is_active' => 'boolean',
    ];

    public function donasis(): HasMany
    {
        return $this->hasMany(Donasi::class);
    }
}