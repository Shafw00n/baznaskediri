<?php

namespace App\Models;

use App\Casts\SafeEncryptedString;
use App\Enums\JenisMuzakiEnum;
use App\Support\PiiCrypto;
use App\Traits\HasAuditLog;
use App\Traits\HasEncryptedPii;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Muzaki extends Model
{
    use HasAuditLog, HasEncryptedPii, SoftDeletes;

    protected $hidden = [
        'nik_hash',
        'npwz_hash',
        'npwp_hash',
        'no_registrasi_hash',
        'no_hp_hash',
        'email_hash',
    ];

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
            $muzaki->syncPiiBlindIndexes();
        });
    }

    /**
     * Generate NPWZ berikutnya: prefix 35713001 + urutan 7 digit,
     * lanjut dari nomor terakhir daftar_muzaki.xlsx (357130010000553).
     */
    private static function generateNpwz(): string
    {
        $nextSeq = static::nextNpwzSequence();

        return static::allocateNpwz($nextSeq);
    }

    /**
     * Hitung nomor urut NPWZ berikutnya satu kali (O(N)) agar aman dipakai untuk impor ribuan baris.
     */
    public static function nextNpwzSequence(): int
    {
        $prefix = '35713001';
        $lastSeq = self::NPWZ_MIGRATION_LAST_SEQ;

        static::withTrashed()
            ->whereNotNull('npwz')
            ->select(['id', 'npwz'])
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($prefix, &$lastSeq): void {
                foreach ($rows as $row) {
                    $npwz = (string) $row->npwz;
                    if (str_starts_with($npwz, $prefix)) {
                        $suffix = substr($npwz, strlen($prefix));
                        if (ctype_digit($suffix)) {
                            $lastSeq = max($lastSeq, (int) $suffix);
                        }
                    }
                }
            });

        return $lastSeq + 1;
    }

    /**
     * Alokasikan satu NPWZ unik dengan memajukan cursor urutan (dipakai berulang saat batch import).
     */
    public static function allocateNpwz(int &$nextSeq): string
    {
        $prefix = '35713001';
        do {
            $candidate = $prefix.str_pad((string) $nextSeq, 7, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (static::withTrashed()->where('npwz_hash', PiiCrypto::hashId($candidate))->exists());

        return $candidate;
    }

    protected static function piiBlindIndexMap(): array
    {
        return [
            'nik' => ['column' => 'nik_hash', 'type' => PiiCrypto::TYPE_ID],
            'npwz' => ['column' => 'npwz_hash', 'type' => PiiCrypto::TYPE_ID],
            'npwp' => ['column' => 'npwp_hash', 'type' => PiiCrypto::TYPE_ID],
            'no_registrasi' => ['column' => 'no_registrasi_hash', 'type' => PiiCrypto::TYPE_ID],
            'no_hp' => ['column' => 'no_hp_hash', 'type' => PiiCrypto::TYPE_PHONE],
            'email' => ['column' => 'email_hash', 'type' => PiiCrypto::TYPE_EMAIL],
        ];
    }

    protected $attributes = [
        'is_active' => true,
    ];

    protected $casts = [
        'jenis' => JenisMuzakiEnum::class,
        'jenis_kelamin' => 'App\Enums\JenisKelaminEnum',
        'tanggal_lahir' => 'date',
        'is_active' => 'boolean',
        'nik' => SafeEncryptedString::class,
        'npwz' => SafeEncryptedString::class,
        'npwp' => SafeEncryptedString::class,
        'nip' => SafeEncryptedString::class,
        'no_registrasi' => SafeEncryptedString::class,
        'no_hp' => SafeEncryptedString::class,
        'kontak' => SafeEncryptedString::class,
        'email' => SafeEncryptedString::class,
        'alamat' => SafeEncryptedString::class,
        'alamat_rumah' => SafeEncryptedString::class,
        'alamat_kerja' => SafeEncryptedString::class,
    ];

    public function scopeWhereNik($query, ?string $nik)
    {
        $hash = PiiCrypto::hashId($nik);

        return $hash === null ? $query->whereRaw('1 = 0') : $query->where('nik_hash', $hash);
    }

    public function scopeWhereNpwz($query, ?string $npwz)
    {
        $hash = PiiCrypto::hashId($npwz);

        return $hash === null ? $query->whereRaw('1 = 0') : $query->where('npwz_hash', $hash);
    }

    /**
     * @param  array<int, string>  $npwzList
     */
    public function scopeWhereNpwzIn($query, array $npwzList)
    {
        $hashes = array_values(array_filter(array_map(
            fn ($v) => PiiCrypto::hashId((string) $v),
            $npwzList
        )));

        return $hashes === [] ? $query->whereRaw('1 = 0') : $query->whereIn('npwz_hash', $hashes);
    }

    public function scopeWhereNpwp($query, ?string $npwp)
    {
        $hash = PiiCrypto::hashId($npwp);

        return $hash === null ? $query->whereRaw('1 = 0') : $query->where('npwp_hash', $hash);
    }

    public function scopeWhereNoRegistrasi($query, ?string $noRegistrasi)
    {
        $hash = PiiCrypto::hashId($noRegistrasi);

        return $hash === null ? $query->whereRaw('1 = 0') : $query->where('no_registrasi_hash', $hash);
    }

    public function scopeWhereNoHp($query, ?string $phone)
    {
        $hash = PiiCrypto::hashPhone($phone);

        return $hash === null ? $query->whereRaw('1 = 0') : $query->where('no_hp_hash', $hash);
    }

    public function scopeWhereEmail($query, ?string $email)
    {
        $hash = PiiCrypto::hashEmail($email);

        return $hash === null ? $query->whereRaw('1 = 0') : $query->where('email_hash', $hash);
    }

    public function isLembaga(): bool
    {
        return $this->jenis === JenisMuzakiEnum::LEMBAGA;
    }

    public function donasis(): HasMany
    {
        return $this->hasMany(Donasi::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }
}