<?php

namespace App\Models;

use App\Enums\KategoriMustahikEnum;
use App\Enums\StatusMustahikEnum;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mustahik extends Model
{
    use HasAuditLog, SoftDeletes;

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
    ];

    protected static function booted(): void
    {
        static::created(function (Mustahik $mustahik) {
            if (empty($mustahik->nrm)) {
                $mustahik->forceFill([
                    'nrm' => '3571300'
                        . ($mustahik->created_at?->format('ymd') ?? now()->format('ymd'))
                        . str_pad((string) $mustahik->id, 4, '0', STR_PAD_LEFT),
                ])->saveQuietly();
            }
        });
    }

    protected $casts = [
        'kategori' => KategoriMustahikEnum::class,
        'status' => StatusMustahikEnum::class,
        'desil' => 'integer',
        'bukti_assessment' => 'array',
        'assessed_at' => 'datetime',
        'tanggal_lahir' => 'date',
    ];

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

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}