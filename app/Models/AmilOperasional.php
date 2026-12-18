<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AmilOperasional extends Model
{
    use HasAuditLog, SoftDeletes;

    public const SUMBER_ZAKAT = 'ZAKAT';

    public const SUMBER_INFAK = 'INFAK';

    public const KATEGORI_SDM = 'SDM';

    public const KATEGORI_NON_SDM = 'Non SDM';

    protected $fillable = [
        'tanggal',
        'uraian',
        'penerima',
        'sumber_amil',
        'kategori_sdm',
        'nominal',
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
    public static function sumberOptions(): array
    {
        return [
            self::SUMBER_ZAKAT => 'Zakat (Hak Amil Zakat)',
            self::SUMBER_INFAK => 'Infak (Hak Amil Infak/Sedekah)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function kategoriSdmOptions(): array
    {
        return [
            self::KATEGORI_SDM => 'SDM',
            self::KATEGORI_NON_SDM => 'Non SDM',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
