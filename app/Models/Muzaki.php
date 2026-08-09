<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Muzaki extends Model
{
    protected $fillable = [
        'nama',
        'alamat',
        'kontak',
        'jenis',
    ];

    public function donasis(): HasMany
    {
        return $this->hasMany(Donasi::class);
    }
}
