<?php

namespace App\Models;

use App\Enums\FileTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermohonanFile extends Model
{
    protected $fillable = [
        'permohonan_id',
        'file_type',
        'file_path',
        'file_size',
        'mime_type',
    ];

    protected $casts = [
        'file_type' => FileTypeEnum::class,
        'file_size' => 'integer',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }
}
