<?php

namespace App\Models;

use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Donasi extends Model
{
    use HasAuditLog, SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'muzaki_id',
        'created_by',
        'jumlah',
        'jenis_dana',
        'tanggal',
        'metode',
        'bukti_file',
        'status',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'catatan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
        'jenis_dana' => JenisDanaEnum::class,
        'metode' => 'App\Enums\MetodePembayaranEnum',
        'status' => DonationStatusEnum::class,
        'verified_at' => 'datetime',
    ];

    public function muzaki(): BelongsTo
    {
        return $this->belongsTo(Muzaki::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}