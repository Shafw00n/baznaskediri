<?php

namespace App\Models;

use App\Enums\JenisMuzakiEnum;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Muzaki extends Model
{
    use HasAuditLog, SoftDeletes;

    protected $fillable = [
        'no_registrasi',
        'npwz',
        'nama',
        'alamat',
        'kontak',
        'jenis',
        'npwp',
        'nik',
        'nip',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat_rumah',
        'alamat_kerja',
        'lembaga_instansi',
        'no_hp',
        'email',
        'is_active',
    ];

    /**
     * Nomor urut NPWZ terakhir pada daftar migrasi perorangan (daftar_muzaki.xlsx).
     */
    private const NPWZ_MIGRATION_LAST_SEQ = 553;

    protected static function booted(): void
    {
        static::creating(function (Muzaki $muzaki) {
            if (empty($muzaki->npwz)) {
                $muzaki->npwz = static::generateNpwz();
            }
            if (empty($muzaki->no_registrasi)) {
                $muzaki->no_registrasi = 'R'.$muzaki->npwz;
            }
        });
    }

    /**
     * Generate NPWZ berikutnya: prefix 35713001 + urutan 7 digit,
     * lanjut dari nomor terakhir daftar_muzaki.xlsx (357130010000553).
     */
    private static function generateNpwz(): string
    {
        $prefix = '35713001';

        $lastSeq = (int) static::withTrashed()
            ->where('npwz', 'like', $prefix.'%')
            ->selectRaw('MAX(CAST(SUBSTRING(npwz, 9) AS UNSIGNED)) AS seq')
            ->value('seq');

        $seq = max($lastSeq, self::NPWZ_MIGRATION_LAST_SEQ) + 1;
        $candidate = $prefix.str_pad((string) $seq, 7, '0', STR_PAD_LEFT);

        while (static::withTrashed()->where('npwz', $candidate)->exists()) {
            $seq++;
            $candidate = $prefix.str_pad((string) $seq, 7, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    protected $attributes = [
        'is_active' => true,
    ];

    protected $casts = [
        'jenis' => JenisMuzakiEnum::class,
        'jenis_kelamin' => 'App\Enums\JenisKelaminEnum',
        'tanggal_lahir' => 'date',
        'is_active' => 'boolean',
    ];

    public function donasis(): HasMany
    {
        return $this->hasMany(Donasi::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }
}