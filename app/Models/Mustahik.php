<?php

namespace App\Models;

use App\Casts\SafeEncryptedArray;
use App\Casts\SafeEncryptedString;
use App\Enums\KategoriMustahikEnum;
use App\Enums\StatusMustahikEnum;
use App\Support\PiiCrypto;
use App\Traits\HasAuditLog;
use App\Traits\HasEncryptedPii;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mustahik extends Model
{
    use HasAuditLog, HasEncryptedPii, SoftDeletes;

    protected $hidden = [
        'nik_hash',
        'nrm_hash',
        'no_hp_hash',
        'email_hash',
    ];

    protected $fillable = [
        'nrm',
        'nama',
        'alamat',
        'kecamatan',
        'kelurahan',
        'rt',
        'rw',
        'kode_pos',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'pekerjaan',
        'penanggung_jawab',
        'kontak',
        'kategori',
        'status',
        'desil',
        'no_hp',
        'email',
        'nik',
        'keterangan',
        'assessed_at',
        'assessed_by',
        'assessment_notes',
        'bukti_assessment',
        'dokumen_persyaratan',
    ];

    public const NRM_PREFIX = '35713001';

    protected static function booted(): void
    {
        static::creating(function (Mustahik $mustahik) {
            if (empty($mustahik->nrm)) {
                $generated = static::generateNrmFromNik($mustahik->nik);
                if ($generated !== null) {
                    $mustahik->nrm = $generated;
                }
            }

            $mustahik->syncPiiBlindIndexes();
        });

        static::created(function (Mustahik $mustahik) {
            if (empty($mustahik->nrm)) {
                $nrm = self::NRM_PREFIX
                    . ($mustahik->created_at?->format('ymd') ?? now()->format('ymd'))
                    . str_pad((string) $mustahik->id, 4, '0', STR_PAD_LEFT);

                $mustahik->forceFill([
                    'nrm' => $nrm,
                    'nrm_hash' => PiiCrypto::hashId($nrm),
                ])->saveQuietly();
            }
        });
    }

    /**
     * Format NRM resmi SIMBA BAZNAS Kota Kediri: [35713001] + [NIK 16 digit] (24 digit).
     */
    public static function generateNrmFromNik(?string $nik): ?string
    {
        $digits = trim((string) $nik);

        if (! preg_match('/^\d{16}$/', $digits)) {
            return null;
        }

        return self::NRM_PREFIX . $digits;
    }

    protected static function piiBlindIndexMap(): array
    {
        return [
            'nik' => ['column' => 'nik_hash', 'type' => PiiCrypto::TYPE_ID],
            'nrm' => ['column' => 'nrm_hash', 'type' => PiiCrypto::TYPE_ID],
            'no_hp' => ['column' => 'no_hp_hash', 'type' => PiiCrypto::TYPE_PHONE],
            'email' => ['column' => 'email_hash', 'type' => PiiCrypto::TYPE_EMAIL],
        ];
    }

    protected $casts = [
        'kategori' => KategoriMustahikEnum::class,
        'status' => StatusMustahikEnum::class,
        'desil' => 'integer',
        'bukti_assessment' => 'array',
        'dokumen_persyaratan' => SafeEncryptedArray::class,
        'assessed_at' => 'datetime',
        'tanggal_lahir' => 'date',
        'nik' => SafeEncryptedString::class,
        'nrm' => SafeEncryptedString::class,
        'no_hp' => SafeEncryptedString::class,
        'kontak' => SafeEncryptedString::class,
        'email' => SafeEncryptedString::class,
        'alamat' => SafeEncryptedString::class,
    ];

    public function scopeWhereNik($query, ?string $nik)
    {
        $hash = PiiCrypto::hashId($nik);

        return $hash === null ? $query->whereRaw('1 = 0') : $query->where('nik_hash', $hash);
    }

    public function scopeWhereNrm($query, ?string $nrm)
    {
        $hash = PiiCrypto::hashId($nrm);

        return $hash === null ? $query->whereRaw('1 = 0') : $query->where('nrm_hash', $hash);
    }

    public function getAlamatLengkapAttribute(): string
    {
        $parts = [];
        if (! empty($this->alamat)) {
            $parts[] = $this->alamat;
        }
        if (! empty($this->rt) || ! empty($this->rw)) {
            $rt = $this->rt ? 'RT ' . str_pad($this->rt, 2, '0', STR_PAD_LEFT) : '';
            $rw = $this->rw ? 'RW ' . str_pad($this->rw, 2, '0', STR_PAD_LEFT) : '';
            $parts[] = trim("{$rt} {$rw}");
        }
        if (! empty($this->kelurahan)) {
            $parts[] = $this->kelurahan;
        }
        if (! empty($this->kecamatan)) {
            $parts[] = $this->kecamatan;
        }
        $parts[] = 'Kota Kediri';
        if (! empty($this->kode_pos)) {
            $parts[] = $this->kode_pos;
        }

        return implode(', ', array_filter($parts));
    }

    public function scopeKelurahan($query, ?string $kelurahan)
    {
        if ($kelurahan) {
            return $query->where('kelurahan', $kelurahan);
        }
        return $query;
    }

    public function scopeKecamatan($query, ?string $kecamatan)
    {
        if ($kecamatan) {
            return $query->where('kecamatan', $kecamatan);
        }
        return $query;
    }

    public function penyalurans(): HasMany
    {
        return $this->hasMany(Penyaluran::class);
    }

    public function permohonans(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}