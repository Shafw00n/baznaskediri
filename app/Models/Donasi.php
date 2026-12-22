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
    /**
     * Token HMAC untuk URL tanda terima publik (mencegah penelusuran ID berurutan / IDOR).
     */
    public function receiptToken(): string
    {
        return substr(hash_hmac('sha256', 'donasi-receipt:'.$this->getKey(), (string) config('app.key')), 0, 40);
    }

    public function successUrl(): string
    {
        return route('public.bayar-zis.success', ['donasi' => $this->getKey(), 'token' => $this->receiptToken()]);
    }

    use HasAuditLog, SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'muzaki_id',
        'created_by',
        'batch_id',
        'jumlah',
        'jenis_dana',
        'tanggal',
        'periode',
        'metode',
        'bukti_file',
        'status',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'catatan',
        'wa_status',
        'wa_sent_at',
        'wa_error',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
        'jenis_dana' => JenisDanaEnum::class,
        'metode' => 'App\Enums\MetodePembayaranEnum',
        'status' => DonationStatusEnum::class,
        'verified_at' => 'datetime',
        'wa_sent_at' => 'datetime',
    ];

    public function muzaki(): BelongsTo
    {
        return $this->belongsTo(Muzaki::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(DonasiBatch::class, 'batch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}