<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HibahOperasional extends Model
{
    use HasAuditLog, SoftDeletes;

    public const JENIS_KAS_MASUK = 'kas_masuk';

    public const JENIS_KAS_KELUAR = 'kas_keluar';

    public const SUMBER_HIBAH = 'HIBAH';

    public const SUMBER_APBD = 'APBD';

    public const KATEGORI_SDM = 'SDM';

    public const KATEGORI_NON_SDM = 'NON SDM';

    protected $fillable = [
        'jenis_transaksi',
        'sumber_dana',
        'tanggal',
        'kategori_kegiatan',
        'sub_kegiatan',
        'uraian',
        'nama_penerima',
        'nominal',
        'kategori_sdm',
        'keterangan',
        'bukti_file',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nominal' => 'decimal:2',
    ];

    /**
     * @return array<string, string>
     */
    public static function jenisOptions(): array
    {
        return [
            self::JENIS_KAS_MASUK => 'Kas Masuk (Penghimpunan)',
            self::JENIS_KAS_KELUAR => 'Kas Keluar (Operasional)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function sumberDanaOptions(): array
    {
        return [
            self::SUMBER_HIBAH => 'Hibah Pemkot Kediri',
            self::SUMBER_APBD => 'APBD Kota Kediri',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function kategoriSdmOptions(): array
    {
        return [
            self::KATEGORI_SDM => 'SDM',
            self::KATEGORI_NON_SDM => 'NON SDM',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
