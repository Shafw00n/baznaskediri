<?php

namespace App\Enums;

enum BidangEnum: string
{
    case PENGUMPULAN = 'pengumpulan';
    case PENDISTRIBUSIAN = 'pendistribusian';
    case PERENCANAAN_KEUANGAN = 'perencanaan_keuangan';
    case ADMINISTRASI_SDM_UMUM = 'administrasi_sdm_umum';

    public function label(): string
    {
        return match ($this) {
            self::PENGUMPULAN => 'Bidang I — Pengumpulan',
            self::PENDISTRIBUSIAN => 'Bidang II — Pendistribusian & Pendayagunaan',
            self::PERENCANAAN_KEUANGAN => 'Bidang III — Perencanaan, Keuangan & Pelaporan',
            self::ADMINISTRASI_SDM_UMUM => 'Bidang IV — Administrasi, SDM & Umum',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::PENGUMPULAN => 'I · Pengumpulan',
            self::PENDISTRIBUSIAN => 'II · Pendistribusian',
            self::PERENCANAAN_KEUANGAN => 'III · Perencanaan & Keuangan',
            self::ADMINISTRASI_SDM_UMUM => 'IV · Administrasi, SDM & Umum',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PENGUMPULAN => 'Pengelolaan data muzakki, penerimaan kas masuk, verifikasi batch UPZ, dan kontrol WA donatur.',
            self::PENDISTRIBUSIAN => 'Pengelolaan data mustahik, penyaluran kas keluar, tindak lanjut permohonan bantuan, dan informasi program.',
            self::PERENCANAAN_KEUANGAN => 'Monitoring seluruh arus kas (read-only), rekapitulasi laporan, ekspor SIMBA, dan pelaporan keuangan PSAK 109.',
            self::ADMINISTRASI_SDM_UMUM => 'Operasional lembaga & hibah/APBD, permohonan masuk, verifikasi registrasi portal, administrasi & umum.',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENGUMPULAN => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
            self::PENDISTRIBUSIAN => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800',
            self::PERENCANAAN_KEUANGAN => 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-950/50 dark:text-violet-300 dark:border-violet-800',
            self::ADMINISTRASI_SDM_UMUM => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800',
        };
    }

    /**
     * Preset izin default saat memilih Bidang pada manajemen Amil.
     *
     * @return array<int, string>
     */
    public function defaultPermissions(): array
    {
        $cases = match ($this) {
            self::PENGUMPULAN => [
                PermissionEnum::VIEW_MUZAKIS,
                PermissionEnum::CREATE_MUZAKI,
                PermissionEnum::UPDATE_MUZAKI,
                PermissionEnum::VIEW_DONASI,
                PermissionEnum::CREATE_DONASI,
                PermissionEnum::UPDATE_DONASI,
                PermissionEnum::VERIFY_DONASI,
                PermissionEnum::VIEW_LAPORAN,
                PermissionEnum::EXPORT_DATA,
            ],
            self::PENDISTRIBUSIAN => [
                PermissionEnum::VIEW_MUSTAHIKS,
                PermissionEnum::CREATE_MUSTAHIK,
                PermissionEnum::UPDATE_MUSTAHIK,
                PermissionEnum::VIEW_PENYALURAN,
                PermissionEnum::CREATE_PENYALURAN,
                PermissionEnum::UPDATE_PENYALURAN,
                PermissionEnum::VIEW_PERMOHONANS,
                PermissionEnum::VERIFY_PERMOHONANS,
                PermissionEnum::VIEW_PROGRAMS,
                PermissionEnum::VIEW_LAPORAN,
            ],
            self::PERENCANAAN_KEUANGAN => [
                PermissionEnum::VIEW_MUZAKIS,
                PermissionEnum::VIEW_MUSTAHIKS,
                PermissionEnum::VIEW_PROGRAMS,
                PermissionEnum::VIEW_DONASI,
                PermissionEnum::VIEW_PENYALURAN,
                PermissionEnum::VIEW_AMIL_OPERASIONAL,
                PermissionEnum::VIEW_HIBAH_OPERASIONAL,
                PermissionEnum::VIEW_ARSIP_SURAT,
                PermissionEnum::VIEW_ASET,
                PermissionEnum::VIEW_LAPORAN,
                PermissionEnum::EXPORT_DATA,
            ],
            self::ADMINISTRASI_SDM_UMUM => [
                PermissionEnum::VIEW_AMIL_OPERASIONAL,
                PermissionEnum::CREATE_AMIL_OPERASIONAL,
                PermissionEnum::UPDATE_AMIL_OPERASIONAL,
                PermissionEnum::VIEW_HIBAH_OPERASIONAL,
                PermissionEnum::CREATE_HIBAH_OPERASIONAL,
                PermissionEnum::UPDATE_HIBAH_OPERASIONAL,
                PermissionEnum::VIEW_ARSIP_SURAT,
                PermissionEnum::CREATE_ARSIP_SURAT,
                PermissionEnum::UPDATE_ARSIP_SURAT,
                PermissionEnum::VIEW_ASET,
                PermissionEnum::CREATE_ASET,
                PermissionEnum::UPDATE_ASET,
                PermissionEnum::VIEW_PERMOHONANS,
                PermissionEnum::VERIFY_PERMOHONANS,
                PermissionEnum::VIEW_REGISTRASI,
                PermissionEnum::VERIFY_REGISTRASI,
                PermissionEnum::VIEW_LAPORAN,
                PermissionEnum::EXPORT_DATA,
            ],
        };

        return array_map(static fn (PermissionEnum $perm) => $perm->value, $cases);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }

    /**
     * Metadata preset Bidang untuk UI konfigurasi RBAC.
     *
     * @return array<string, array{label: string, short_label: string, description: string, permissions: array<int, string>}>
     */
    public static function presetMap(): array
    {
        $map = [];
        foreach (self::cases() as $case) {
            $map[$case->value] = [
                'label' => $case->label(),
                'short_label' => $case->shortLabel(),
                'description' => $case->description(),
                'permissions' => $case->defaultPermissions(),
            ];
        }

        return $map;
    }
}
