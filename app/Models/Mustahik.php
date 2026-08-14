<?php

namespace App\Models;

use App\Enums\KategoriMustahikEnum;
use App\Enums\StatusMustahikEnum;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mustahik extends Model
{
    use HasAuditLog, SoftDeletes;

    protected $fillable = [
        'nama',
        'alamat',
        'kontak',
        'kategori',
        'status',
        'desil',
        'no_hp',
        'email',
        'nik',
        'keterangan',
    ];

    protected $casts = [
        'kategori' => KategoriMustahikEnum::class,
        'status' => StatusMustahikEnum::class,
        'desil' => 'integer',
    ];

    public function penyalurans(): HasMany
    {
        return $this->hasMany(Penyaluran::class);
    }
}