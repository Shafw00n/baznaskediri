<?php

namespace App\Models;

use App\Casts\SafeEncryptedString;
use App\Support\PiiCrypto;
use App\Traits\HasAuditLog;
use App\Traits\HasEncryptedPii;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratPermohonan extends Model
{
    use HasAuditLog, HasEncryptedPii, SoftDeletes;

    protected $hidden = [
        'nik_hash',
        'no_hp_hash',
    ];

    protected $fillable = [
        'permohonan_id',
        'mustahik_id',
        'no_proposal',
        'status_selesai',
        'kategori_proposal',
        'jenis_proposal',
        'program_nama',
        'tanggal_masuk',
        'jam_pengajuan',
        'nama_instansi',
        'pimpinan_organisasi',
        'nama_pemohon',
        'nama_diusulkan',
        'nik',
        'ttl',
        'alamat',
        'rt',
        'rw',
        'kelurahan',
        'kecamatan',
        'alamat_lengkap',
        'pekerjaan',
        'no_hp',
        'nominal',
        'keterangan',
        'tanggal_realisasi',
        'link_berkas',
        'berkas_file',
        'created_by',
    ];

    protected $casts = [
        'tanggal_masuk' => 'date',
        'nominal' => 'decimal:2',
        'nik' => SafeEncryptedString::class,
        'no_hp' => SafeEncryptedString::class,
    ];

    /**
     * @return array<string, array{column: string, type: string}>
     */
    protected static function piiBlindIndexMap(): array
    {
        return [
            'nik' => ['column' => 'nik_hash', 'type' => PiiCrypto::TYPE_ID],
            'no_hp' => ['column' => 'no_hp_hash', 'type' => PiiCrypto::TYPE_PHONE],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function keteranganOptions(): array
    {
        return [
            'In Progress',
            'Need Approval',
            'Pending',
            'Selesai',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function programOptions(): array
    {
        return [
            'Kediri Peduli',
            'Kediri Sehat',
            'Kediri Cerdas',
            'Kediri Taqwa',
            'Kediri Makmur',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function mustahik(): BelongsTo
    {
        return $this->belongsTo(Mustahik::class, 'mustahik_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
