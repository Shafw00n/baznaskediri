<?php

namespace App\Models;

use App\Support\PiiCrypto;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    /**
     * Kolom metadata/internal yang tidak perlu ditampilkan atau di-diff sebagai perubahan bisnis.
     *
     * @var array<int, string>
     */
    private const IGNORED_DIFF_KEYS = [
        'updated_at',
        'created_at',
        'deleted_at',
        'remember_token',
        'nik_hash',
        'no_hp_hash',
        'email_hash',
        'npwz_hash',
        'npwp_hash',
        'nrm_hash',
        'no_registrasi_hash',
    ];

    protected $fillable = [
        'user_id',
        'model_type',
        'model_id',
        'action',
        'changes',
    ];

    protected $casts = [
        'changes' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (AuditLog $log): void {
            $changes = $log->getAttribute('changes');
            if (is_array($changes)) {
                $log->setAttribute('changes', PiiCrypto::redactSensitive($changes));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Susun array ['before' => ..., 'after' => ...] dari atribut model yang berubah.
     *
     * @param  array<string, mixed>|null  $beforeOverride
     * @return array{before?: array<string, mixed>, after?: array<string, mixed>}
     */
    public static function buildUpdateDiff(Model $model, ?array $beforeOverride = null): array
    {
        $before = [];
        $after = [];

        foreach ($model->getChanges() as $key => $newVal) {
            if (in_array((string) $key, self::IGNORED_DIFF_KEYS, true)) {
                continue;
            }

            $oldRaw = ($beforeOverride !== null && array_key_exists($key, $beforeOverride))
                ? $beforeOverride[$key]
                : $model->getOriginal($key);

            $rawNew = $model->getAttribute((string) $key);
            $oldVal = self::normalizeAuditValue($oldRaw);
            $normalizedNew = self::normalizeAuditValue($rawNew ?? $newVal);

            if ($oldVal === $normalizedNew) {
                continue;
            }

            $before[$key] = $oldVal;
            $after[$key] = $normalizedNew;
        }

        if ($after === []) {
            return [];
        }

        return [
            'before' => $before,
            'after' => $after,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function moduleOptions(): array
    {
        return [
            Donasi::class => 'Kas Masuk / Donasi',
            DonasiBatch::class => 'Batch Kas Masuk',
            Penyaluran::class => 'Kas Keluar / Penyaluran',
            Mustahik::class => 'Data Mustahik',
            Muzaki::class => 'Data Muzaki',
            Permohonan::class => 'Permohonan Bantuan',
            Registration::class => 'Registrasi Publik',
            User::class => 'Amil / Pengguna',
            Program::class => 'Program Bantuan',
            LandingPageSetting::class => 'Landing Page CMS',
            AmilOperasional::class => 'Amil Operasional (Kas Keluar)',
            HibahOperasional::class => 'Hibah/APBD Operasional',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function actionOptions(): array
    {
        return [
            'created' => 'Tambah Data',
            'updated' => 'Ubah Data',
            'deleted' => 'Hapus (Soft Delete)',
            'force_deleted' => 'Hapus Permanen',
            'restored' => 'Pulihkan Data',
            'donation_verified' => 'Verifikasi Donasi',
            'donation_revoked' => 'Batalkan Verifikasi Donasi',
            'penyaluran_verified' => 'Verifikasi Penyaluran',
            'permohonan_verified_approved' => 'Setujui Permohonan',
            'permohonan_rejected' => 'Tolak Permohonan',
            'permohonan_converted' => 'Konversi Mustahik',
            'registrasi_approved' => 'Setujui Registrasi',
            'registrasi_rejected' => 'Tolak Registrasi',
            'amil_created' => 'Tambah Amil',
            'amil_updated' => 'Ubah Amil & Hak Akses',
            'amil_deleted' => 'Nonaktifkan Amil',
            'amil_force_deleted' => 'Hapus Permanen Amil',
            'permohonan_submitted_public' => 'Pengajuan Publik',
            'login_success' => 'Login Berhasil',
            'login_failed' => 'Login Gagal',
            'login_blocked_inactive' => 'Login Ditolak (Akun Nonaktif)',
        ];
    }

    public function modelLabel(): string
    {
        return self::moduleOptions()[$this->model_type] ?? class_basename((string) $this->model_type);
    }

    /**
     * @return array{label: string, badge: string}
     */
    public function actionMeta(): array
    {
        $label = self::actionOptions()[$this->action] ?? ucwords(str_replace('_', ' ', (string) $this->action));

        $badge = match (true) {
            str_contains((string) $this->action, 'deleted') || str_contains((string) $this->action, 'rejected') || str_contains((string) $this->action, 'revoked') || str_contains((string) $this->action, 'failed') || str_contains((string) $this->action, 'blocked') => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
            str_contains((string) $this->action, 'created') || str_contains((string) $this->action, 'approved') || str_contains((string) $this->action, 'verified') || $this->action === 'restored' || $this->action === 'login_success' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
            str_contains((string) $this->action, 'updated') || str_contains((string) $this->action, 'converted') => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
            default => 'bg-slate-100 text-slate-700 dark:bg-neutral-700 dark:text-neutral-200',
        };

        return ['label' => $label, 'badge' => $badge];
    }

    /**
     * Normalisasi struktur changes (format before/after maupun flat log lama) ke daftar baris diff.
     *
     * @return list<array{field: string, before: ?string, after: ?string}>
     */
    public function diffRows(): array
    {
        // Gunakan getAttribute() agar tidak tertukar dengan properti protected Model::$changes milik Eloquent.
        $changes = $this->getAttribute('changes');
        if (! is_array($changes) || $changes === []) {
            return [];
        }

        if (array_key_exists('before', $changes) || array_key_exists('after', $changes)) {
            $beforeMap = is_array($changes['before'] ?? null) ? $changes['before'] : [];
            $afterMap = is_array($changes['after'] ?? null) ? $changes['after'] : [];
            $keys = array_unique(array_merge(array_keys($beforeMap), array_keys($afterMap)));
            $rows = [];

            foreach ($keys as $key) {
                if (in_array((string) $key, self::IGNORED_DIFF_KEYS, true)) {
                    continue;
                }
                $rows[] = [
                    'field' => (string) $key,
                    'before' => array_key_exists($key, $beforeMap) ? self::formatDisplayValue($beforeMap[$key]) : null,
                    'after' => array_key_exists($key, $afterMap) ? self::formatDisplayValue($afterMap[$key]) : null,
                ];
            }

            return $rows;
        }

        // Fallback untuk format lama (flat key => value)
        $isDeleteAction = str_contains((string) $this->action, 'deleted');
        $rows = [];

        foreach ($changes as $key => $value) {
            if (in_array((string) $key, self::IGNORED_DIFF_KEYS, true)) {
                continue;
            }
            $formatted = self::formatDisplayValue($value);
            $rows[] = [
                'field' => (string) $key,
                'before' => $isDeleteAction ? $formatted : null,
                'after' => $isDeleteAction ? null : $formatted,
            ];
        }

        return $rows;
    }

    public function summaryText(): string
    {
        $rows = $this->diffRows();
        if ($rows === []) {
            return 'Tidak ada detail perubahan';
        }

        $parts = [];
        foreach (array_slice($rows, 0, 2) as $row) {
            if ($row['before'] !== null && $row['after'] !== null) {
                $parts[] = "{$row['field']}: {$row['before']} → {$row['after']}";
            } elseif ($row['after'] !== null) {
                $parts[] = "{$row['field']}: {$row['after']}";
            } elseif ($row['before'] !== null) {
                $parts[] = "{$row['field']}: {$row['before']} (dihapus)";
            }
        }

        $extra = count($rows) - count($parts);
        $text = implode(' · ', $parts);

        return $extra > 0 ? "{$text} (+{$extra} kolom lain)" : $text;
    }

    private static function normalizeAuditValue(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return $value;
    }

    private static function formatDisplayValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return mb_strimwidth((string) $value, 0, 120, '...');
    }
}
