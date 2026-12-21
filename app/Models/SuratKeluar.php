<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratKeluar extends Model
{
    use HasAuditLog, SoftDeletes;

    protected $fillable = [
        'no_agenda',
        'status_proses',
        'no_surat',
        'tanggal_surat_keluar',
        'tujuan',
        'perihal',
        'link_berkas',
        'berkas_file',
        'created_by',
    ];

    protected $casts = [
        'no_agenda' => 'integer',
        'tanggal_surat_keluar' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
