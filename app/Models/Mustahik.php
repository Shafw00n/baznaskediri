<?php

namespace App\Models;

use App\Enums\KategoriMustahikEnum;
use App\Enums\StatusMustahikEnum;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
        'assessed_at',
        'bukti_assessment',
    ];

    protected $casts = [
        'kategori' => KategoriMustahikEnum::class,
        'status' => StatusMustahikEnum::class,
        'desil' => 'integer',
        'bukti_assessment' => 'array',
        'assessed_at' => 'datetime',
    ];

    public function penyalurans(): HasMany
    {
        return $this->hasMany(Penyaluran::class);
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class);
    }
}