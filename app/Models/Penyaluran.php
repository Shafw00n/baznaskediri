<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penyaluran extends Model
{
    protected $fillable = [
        'mustahik_id',
        'jumlah',
        'jenis_bantuan',
        'tanggal',
        'bukti_file',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
    ];

    public function mustahik(): BelongsTo
    {
        return $this->belongsTo(Mustahik::class);
    }
}
