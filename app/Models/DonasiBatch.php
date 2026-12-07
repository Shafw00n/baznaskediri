<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DonasiBatch extends Model
{
    use HasAuditLog, SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'uploaded_by',
        'muzaki_upz_id',
        'file_name',
        'file_path',
        'file_hash',
        'total_rows',
        'total_transactions',
        'total_amount',
        'status',
        'catatan',
    ];

    protected $casts = [
        'total_rows' => 'integer',
        'total_transactions' => 'integer',
        'total_amount' => 'decimal:2',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function muzakiUpz(): BelongsTo
    {
        return $this->belongsTo(Muzaki::class, 'muzaki_upz_id');
    }

    public function donasis(): HasMany
    {
        return $this->hasMany(Donasi::class, 'batch_id');
    }
}
