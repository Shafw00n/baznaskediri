<?php

namespace App\Models;

use App\Enums\AsnafEnum;
use App\Enums\DonationStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasAuditLog;

class Penyaluran extends Model
{
    use SoftDeletes, HasAuditLog;

    protected $fillable = [
        'mustahik_id',
        'jumlah',
        'jenis_bantuan',
        'tanggal_penyaluran',
        'bukti_file',
        'kategori_program',
        'sumber_dana',
        'asnaf',
        'program_id',
        'keterangan',
        'status',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'tanggal_penyaluran' => 'date',
        'jumlah' => 'decimal:2',
        'asnaf' => AsnafEnum::class,
        'status' => DonationStatusEnum::class,
        'verified_at' => 'datetime',
    ];

    public function mustahik(): BelongsTo
    {
        return $this->belongsTo(Mustahik::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
