<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratMasuk extends Model
{
    use HasAuditLog, SoftDeletes;

    protected $fillable = [
        'no_agenda',
        'status_proses',
        'tanggal_penerimaan',
        'no_surat',
        'tanggal_surat',
        'asal_surat',
        'perihal',
        'keterangan_disposisi',
        'no_hp',
        'jam_pengajuan',
        'yang_mengajukan',
        'link_berkas',
        'berkas_file',
        'created_by',
    ];

    protected $casts = [
        'no_agenda' => 'integer',
        'tanggal_penerimaan' => 'date',
        'tanggal_surat' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
