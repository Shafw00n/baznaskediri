<?php

namespace App\Models;

use App\Support\AsetReference;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Aset extends Model
{
    use HasAuditLog, SoftDeletes;

    protected $fillable = [
        'no_urut',
        'no_aset',
        'nama_barang',
        'merk_barang',
        'nama_toko',
        'kategori_aset_kode',
        'kategori_aset',
        'kelompok_barang_kode',
        'kelompok_barang',
        'jenis_barang_kode',
        'jenis_barang',
        'type_barang_kode',
        'golongan_barang',
        'sumber_dana_kode',
        'sumber_dana',
        'harga',
        'tanggal_pembelian',
        'tahun',
        'kondisi',
        'penanggung_jawab',
        'bukti_kwitansi_link',
        'bukti_kwitansi_file',
        'surat_pj_link',
        'surat_pj_file',
        'keterangan',
        'created_by',
    ];

    protected $casts = [
        'harga' => 'decimal:2',
        'tanggal_pembelian' => 'date',
        'tahun' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function kondisiBadgeClass(): string
    {
        return match (strtoupper((string) $this->kondisi)) {
            'BARU' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800',
            'BAIK' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
            'RUSAK RINGAN' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
            'RUSAK BERAT' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
            default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-neutral-800 dark:text-neutral-300 dark:border-neutral-700',
        };
    }

    /**
     * Format nomor urut berikutnya (mis. '0046').
     */
    public static function nextNoUrut(): string
    {
        return AsetReference::formatNoUrut(static::withTrashed()->max('no_urut'));
    }
}
