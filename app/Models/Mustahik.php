<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mustahik extends Model
{
    protected $fillable = [
        'nama',
        'alamat',
        'kontak',
        'kategori',
        'status',
    ];

    public function penyalurans(): HasMany
    {
        return $this->hasMany(Penyaluran::class);
    }
}
