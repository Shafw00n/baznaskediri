<?php

namespace App\Models;

use App\Enums\StatusMustahikEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $fillable = [
        'nama',
        'deskripsi',
        'status',
    ];

    protected $casts = [
        'status' => StatusMustahikEnum::class,
    ];

    public function penyalurans(): HasMany
    {
        return $this->hasMany(Penyaluran::class);
    }
}