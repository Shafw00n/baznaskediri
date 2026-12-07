<?php

namespace App\Models;

use App\Enums\StatusMustahikEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Program extends Model
{
    protected $fillable = [
        'nama',
        'slug',
        'deskripsi',
        'informasi_lengkap',
        'gambar_path',
        'video_path',
        'video_url',
        'status',
    ];

    protected $casts = [
        'status' => StatusMustahikEnum::class,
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
