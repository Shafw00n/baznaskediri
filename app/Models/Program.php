<?php

namespace App\Models;

use App\Enums\StatusMustahikEnum;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Program extends Model
{
    use HasAuditLog;

    public const EXTRA_DOC_OPTIONS = [
        'bukti_desil' => 'Lampiran Desil Terbaru (DTKS/DTSEN)',
        'foto_kondisi' => 'Foto Bukti Kondisi / Rumah / Usaha (bisa unggah banyak foto)',
        'rab' => 'RAB (Rencana Anggaran Biaya)',
    ];

    protected $fillable = [
        'nama',
        'slug',
        'deskripsi',
        'informasi_lengkap',
        'ketentuan',
        'persyaratan',
        'dokumen_tambahan',
        'is_recurring',
        'nominal_referensi',
        'gambar_path',
        'video_path',
        'video_url',
        'status',
    ];

    protected $casts = [
        'status' => StatusMustahikEnum::class,
        'dokumen_tambahan' => 'array',
        'is_recurring' => 'boolean',
        'nominal_referensi' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (Program $program) {
            if (empty($program->slug) || $program->isDirty('nama')) {
                $base = Str::slug($program->nama) ?: 'program';
                $slug = $base;
                $i = 1;
                while (static::query()
                    ->where('slug', $slug)
                    ->when($program->exists, fn ($q) => $q->where('id', '!=', $program->id))
                    ->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $program->slug = $slug;
            }
        });
    }

    public function penyalurans(): HasMany
    {
        return $this->hasMany(Penyaluran::class);
    }

    public function requiresExtraDoc(string $docKey): bool
    {
        return in_array($docKey, $this->dokumen_tambahan ?? [], true);
    }

    /**
     * Metadata dinamis untuk form pengajuan bantuan publik maupun portal mustahik.
     *
     * @return array<string, mixed>
     */
    public function formRequirementMeta(): array
    {
        $slug = strtolower((string) $this->slug);
        $nama = strtolower((string) $this->nama);

        $fotoLabel = 'Foto Bukti Kondisi / Rumah / Usaha * (min. 1, maks. 5 foto)';
        $fotoHint = 'Unggah 1–5 foto bukti kondisi rumah/lapangan/kelayakan (JPG/PNG/PDF, maks. 3MB per file).';

        if (str_contains($slug, 'rutilahu') || str_contains($nama, 'rutilahu')) {
            $fotoLabel = 'Foto Bukti Rumah * (Wajib, maks. 5 foto)';
            $fotoHint = 'Unggah foto tampak depan rumah, dalam ruangan, dan bagian yang rusak seperti atap mau roboh atau tembok retak (bisa pilih banyak foto).';
        } elseif (str_contains($slug, 'modal-usaha') || str_contains($nama, 'modal usaha')) {
            $fotoLabel = 'Foto Bukti Usaha yang Sedang Dijalankan * (Wajib, maks. 5 foto)';
            $fotoHint = 'Unggah foto tempat/aktivitas usaha produktif yang saat ini sedang dijalankan (bisa pilih banyak foto).';
        } elseif (str_contains($slug, 'pengobatan') || str_contains($nama, 'pengobatan') || $this->is_recurring) {
            $fotoLabel = 'Foto Bukti Sedang Sakit / Kondisi * (Wajib, maks. 5 foto)';
            $fotoHint = 'Unggah foto bukti kondisi sakit/surat medis pendukung (bisa pilih banyak foto).';
        }

        $suratHint = 'Surat permohonan ditujukan ke BAZNAS Kota Kediri.';
        if (str_contains($slug, 'pengobatan') || str_contains($nama, 'pengobatan')) {
            $suratHint = 'Sertakan rincian biaya pengobatan dan akomodasi pengobatan (jika berobat di luar Kota Kediri).';
        } elseif (str_contains($slug, 'modal-usaha') || str_contains($nama, 'modal usaha')) {
            $suratHint = 'Berisi rincian biaya modal yang dibutuhkan serta asumsi/perkiraan keuntungan usaha.';
        }

        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'is_recurring' => (bool) $this->is_recurring,
            'nominal_referensi' => $this->nominal_referensi !== null ? (float) $this->nominal_referensi : null,
            'ketentuan' => $this->ketentuan,
            'persyaratan' => $this->persyaratan,
            'requires_desil' => true,
            'requires_foto' => true,
            'requires_rab' => $this->requiresExtraDoc('rab'),
            'foto_label' => $fotoLabel,
            'foto_hint' => $fotoHint,
            'surat_hint' => $suratHint,
        ];
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar_path ? asset('storage/' . ltrim($this->gambar_path, '/')) : null;
    }

    public function getVideoFileUrlAttribute(): ?string
    {
        return $this->video_path ? asset('storage/' . ltrim($this->video_path, '/')) : null;
    }

    /**
     * Ubah URL YouTube (watch, youtu.be, shorts, embed) menjadi URL embed aman, atau null jika bukan YouTube.
     */
    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        if (empty($this->video_url)) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $this->video_url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        return null;
    }

    public function hasMedia(): bool
    {
        return ! empty($this->gambar_path) || ! empty($this->video_path) || ! empty($this->video_url);
    }
}
