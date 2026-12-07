<?php

namespace App\Enums;

enum PermissionEnum: string
{
    case VIEW_MUZAKIS = 'view_muzakis';
    case CREATE_MUZAKI = 'create_muzaki';
    case UPDATE_MUZAKI = 'update_muzaki';
    case DELETE_MUZAKI = 'delete_muzaki';

    case VIEW_MUSTAHIKS = 'view_mustahiks';
    case CREATE_MUSTAHIK = 'create_mustahik';
    case UPDATE_MUSTAHIK = 'update_mustahik';
    case DELETE_MUSTAHIK = 'delete_mustahik';

    case VIEW_DONASI = 'view_donasi';
    case CREATE_DONASI = 'create_donasi';
    case UPDATE_DONASI = 'update_donasi';
    case DELETE_DONASI = 'delete_donasi';
    case VERIFY_DONASI = 'verify_donasi';

    case VIEW_PENYALURAN = 'view_penyaluran';
    case CREATE_PENYALURAN = 'create_penyaluran';
    case UPDATE_PENYALURAN = 'update_penyaluran';
    case DELETE_PENYALURAN = 'delete_penyaluran';

    case VIEW_LAPORAN = 'view_laporan';
    case EXPORT_DATA = 'export_data';

    case VIEW_PROGRAMS = 'view_programs';
    case CREATE_PROGRAM = 'create_program';
    case UPDATE_PROGRAM = 'update_program';
    case DELETE_PROGRAM = 'delete_program';

    public function label(): string
    {
        return match ($this) {
            self::VIEW_MUZAKIS => 'Melihat Data Muzaki',
            self::CREATE_MUZAKI => 'Menambah Muzaki',
            self::UPDATE_MUZAKI => 'Mengubah Muzaki',
            self::DELETE_MUZAKI => 'Menghapus Muzaki',
            self::VIEW_MUSTAHIKS => 'Melihat Data Mustahik',
            self::CREATE_MUSTAHIK => 'Menambah Mustahik',
            self::UPDATE_MUSTAHIK => 'Mengubah Mustahik',
            self::DELETE_MUSTAHIK => 'Menghapus Mustahik',
            self::VIEW_DONASI => 'Melihat Penerimaan',
            self::CREATE_DONASI => 'Mencatat Penerimaan',
            self::UPDATE_DONASI => 'Mengubah Penerimaan',
            self::DELETE_DONASI => 'Menghapus Penerimaan',
            self::VERIFY_DONASI => 'Verifikasi Penerimaan',
            self::VIEW_PENYALURAN => 'Melihat Penyaluran',
            self::CREATE_PENYALURAN => 'Mencatat Penyaluran',
            self::UPDATE_PENYALURAN => 'Mengubah Penyaluran',
            self::DELETE_PENYALURAN => 'Menghapus Penyaluran',
            self::VIEW_LAPORAN => 'Melihat Laporan',
            self::EXPORT_DATA => 'Ekspor Data',
            self::VIEW_PROGRAMS => 'Melihat Program Bantuan',
            self::CREATE_PROGRAM => 'Menambah Program & Media (Foto/Video)',
            self::UPDATE_PROGRAM => 'Mengubah Program & Media (Foto/Video)',
            self::DELETE_PROGRAM => 'Menghapus Program Bantuan',
        };
    }

    /**
     * Permission khusus pengelolaan Program & Media yang hak pemberiannya hanya milik Superadmin.
     *
     * @return array<int, string>
     */
    public static function superadminManagedValues(): array
    {
        return [
            self::CREATE_PROGRAM->value,
            self::UPDATE_PROGRAM->value,
            self::DELETE_PROGRAM->value,
        ];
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
}