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

    case VIEW_AMIL_OPERASIONAL = 'view_amil_operasional';
    case CREATE_AMIL_OPERASIONAL = 'create_amil_operasional';
    case UPDATE_AMIL_OPERASIONAL = 'update_amil_operasional';
    case DELETE_AMIL_OPERASIONAL = 'delete_amil_operasional';

    case VIEW_HIBAH_OPERASIONAL = 'view_hibah_operasional';
    case CREATE_HIBAH_OPERASIONAL = 'create_hibah_operasional';
    case UPDATE_HIBAH_OPERASIONAL = 'update_hibah_operasional';
    case DELETE_HIBAH_OPERASIONAL = 'delete_hibah_operasional';

    case VIEW_PERMOHONANS = 'view_permohonans';
    case VERIFY_PERMOHONANS = 'verify_permohonans';

    case VIEW_REGISTRASI = 'view_registrasi';
    case VERIFY_REGISTRASI = 'verify_registrasi';

    case VIEW_ARSIP_SURAT = 'view_arsip_surat';
    case CREATE_ARSIP_SURAT = 'create_arsip_surat';
    case UPDATE_ARSIP_SURAT = 'update_arsip_surat';
    case DELETE_ARSIP_SURAT = 'delete_arsip_surat';

    case VIEW_ASET = 'view_aset';
    case CREATE_ASET = 'create_aset';
    case UPDATE_ASET = 'update_aset';
    case DELETE_ASET = 'delete_aset';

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
            self::VERIFY_DONASI => 'Verifikasi Penerimaan & Batch UPZ',
            self::VIEW_PENYALURAN => 'Melihat Penyaluran',
            self::CREATE_PENYALURAN => 'Mencatat Penyaluran',
            self::UPDATE_PENYALURAN => 'Mengubah Penyaluran',
            self::DELETE_PENYALURAN => 'Menghapus Penyaluran',
            self::VIEW_LAPORAN => 'Melihat Laporan & Rekapitulasi',
            self::EXPORT_DATA => 'Ekspor Data (Excel / PDF / SIMBA)',
            self::VIEW_PROGRAMS => 'Melihat Program Bantuan',
            self::CREATE_PROGRAM => 'Menambah Program & Media (Foto/Video)',
            self::UPDATE_PROGRAM => 'Mengubah Program & Media (Foto/Video)',
            self::DELETE_PROGRAM => 'Menghapus Program Bantuan',
            self::VIEW_AMIL_OPERASIONAL => 'Melihat Amil Operasional (Kas Keluar)',
            self::CREATE_AMIL_OPERASIONAL => 'Menambah Amil Operasional',
            self::UPDATE_AMIL_OPERASIONAL => 'Mengubah Amil Operasional',
            self::DELETE_AMIL_OPERASIONAL => 'Menghapus Amil Operasional',
            self::VIEW_HIBAH_OPERASIONAL => 'Melihat Hibah/APBD Operasional',
            self::CREATE_HIBAH_OPERASIONAL => 'Menambah Hibah/APBD Operasional',
            self::UPDATE_HIBAH_OPERASIONAL => 'Mengubah Hibah/APBD Operasional',
            self::DELETE_HIBAH_OPERASIONAL => 'Menghapus Hibah/APBD Operasional',
            self::VIEW_PERMOHONANS => 'Melihat Permohonan Masuk',
            self::VERIFY_PERMOHONANS => 'Verifikasi & Konversi Permohonan',
            self::VIEW_REGISTRASI => 'Melihat Verifikasi Registrasi Portal',
            self::VERIFY_REGISTRASI => 'Verifikasi Akun Registrasi Baru',
            self::VIEW_ARSIP_SURAT => 'Melihat Arsip Surat & Permohonan',
            self::CREATE_ARSIP_SURAT => 'Menambah Arsip Surat & Permohonan',
            self::UPDATE_ARSIP_SURAT => 'Mengubah Arsip Surat & Permohonan',
            self::DELETE_ARSIP_SURAT => 'Menghapus Arsip Surat & Permohonan',
            self::VIEW_ASET => 'Melihat Inventaris & Penomoran Aset',
            self::CREATE_ASET => 'Menambah Aset Baru',
            self::UPDATE_ASET => 'Mengubah Data Aset',
            self::DELETE_ASET => 'Menghapus Data Aset',
        };
    }

    public function actionLabel(): string
    {
        return match ($this) {
            self::VIEW_MUZAKIS,
            self::VIEW_MUSTAHIKS,
            self::VIEW_DONASI,
            self::VIEW_PENYALURAN,
            self::VIEW_LAPORAN,
            self::VIEW_PROGRAMS,
            self::VIEW_AMIL_OPERASIONAL,
            self::VIEW_HIBAH_OPERASIONAL,
            self::VIEW_PERMOHONANS,
            self::VIEW_REGISTRASI,
            self::VIEW_ARSIP_SURAT,
            self::VIEW_ASET => 'Lihat / Akses Menu',
            self::CREATE_MUZAKI,
            self::CREATE_MUSTAHIK,
            self::CREATE_DONASI,
            self::CREATE_PENYALURAN,
            self::CREATE_PROGRAM,
            self::CREATE_AMIL_OPERASIONAL,
            self::CREATE_HIBAH_OPERASIONAL,
            self::CREATE_ARSIP_SURAT,
            self::CREATE_ASET => 'Tambah / Impor',
            self::UPDATE_MUZAKI,
            self::UPDATE_MUSTAHIK,
            self::UPDATE_DONASI,
            self::UPDATE_PENYALURAN,
            self::UPDATE_PROGRAM,
            self::UPDATE_AMIL_OPERASIONAL,
            self::UPDATE_HIBAH_OPERASIONAL,
            self::UPDATE_ARSIP_SURAT,
            self::UPDATE_ASET => 'Ubah',
            self::DELETE_MUZAKI,
            self::DELETE_MUSTAHIK,
            self::DELETE_DONASI,
            self::DELETE_PENYALURAN,
            self::DELETE_PROGRAM,
            self::DELETE_AMIL_OPERASIONAL,
            self::DELETE_HIBAH_OPERASIONAL,
            self::DELETE_ARSIP_SURAT,
            self::DELETE_ASET => 'Hapus',
            self::VERIFY_DONASI => 'Verifikasi / Batch / Kirim WA',
            self::EXPORT_DATA => 'Ekspor File',
            self::VERIFY_PERMOHONANS => 'Verifikasi & Konversi Mustahik',
            self::VERIFY_REGISTRASI => 'Setujui / Tolak Pendaftaran',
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
     * @return array<string, int>
     */
    public static function superadminManagedMap(): array
    {
        return [
            self::CREATE_PROGRAM->value => 0,
            self::UPDATE_PROGRAM->value => 1,
            self::DELETE_PROGRAM->value => 2,
        ];
    }

    /**
     * Daftar modul terkelompok untuk tampilan RBAC yang rapi sesuai 4 Bidang BAZNAS.
     *
     * @return array<int, array{
     *     key: string,
     *     title: string,
     *     bidang_tag: string,
     *     description: string,
     *     view_permission: ?string,
     *     items: array<int, array{value: string, label: string, action_label: string, is_superadmin: bool}>
     * }>
     */
    public static function groupedModules(): array
    {
        $definitions = [
            [
                'key' => 'muzaki',
                'title' => 'Data Muzakki (Individu & Lembaga UPZ)',
                'bidang_tag' => 'Bidang I · Pengumpulan',
                'description' => 'Master data donatur, unit UPZ, impor/ekspor data muzakki.',
                'view_permission' => self::VIEW_MUZAKIS->value,
                'cases' => [self::VIEW_MUZAKIS, self::CREATE_MUZAKI, self::UPDATE_MUZAKI, self::DELETE_MUZAKI],
            ],
            [
                'key' => 'donasi',
                'title' => 'Kas Masuk, Batch UPZ & Kontrol WA',
                'bidang_tag' => 'Bidang I · Pengumpulan',
                'description' => 'Pencatatan penerimaan ZIS, verifikasi batch massal UPZ, dan ucapan WA.',
                'view_permission' => self::VIEW_DONASI->value,
                'cases' => [self::VIEW_DONASI, self::CREATE_DONASI, self::UPDATE_DONASI, self::VERIFY_DONASI, self::DELETE_DONASI],
            ],
            [
                'key' => 'mustahik',
                'title' => 'Data Mustahik (Asnaf)',
                'bidang_tag' => 'Bidang II · Pendistribusian',
                'description' => 'Master penerima manfaat perorangan/kelompok, asesmen & migrasi.',
                'view_permission' => self::VIEW_MUSTAHIKS->value,
                'cases' => [self::VIEW_MUSTAHIKS, self::CREATE_MUSTAHIK, self::UPDATE_MUSTAHIK, self::DELETE_MUSTAHIK],
            ],
            [
                'key' => 'penyaluran',
                'title' => 'Kas Keluar (Penyaluran)',
                'bidang_tag' => 'Bidang II · Pendistribusian',
                'description' => 'Pencatatan dan migrasi penyaluran bantuan ke mustahik & lembaga.',
                'view_permission' => self::VIEW_PENYALURAN->value,
                'cases' => [self::VIEW_PENYALURAN, self::CREATE_PENYALURAN, self::UPDATE_PENYALURAN, self::DELETE_PENYALURAN],
            ],
            [
                'key' => 'permohonan',
                'title' => 'Permohonan Bantuan Masuk',
                'bidang_tag' => 'Bidang II / IV',
                'description' => 'Pemeriksaan berkas permohonan dan konversi menjadi mustahik.',
                'view_permission' => self::VIEW_PERMOHONANS->value,
                'cases' => [self::VIEW_PERMOHONANS, self::VERIFY_PERMOHONANS],
            ],
            [
                'key' => 'program',
                'title' => 'Program Bantuan & Media',
                'bidang_tag' => 'Bidang II / IV',
                'description' => 'Daftar program BAZNAS; tambah/ubah/hapus dikunci khusus Superadmin.',
                'view_permission' => self::VIEW_PROGRAMS->value,
                'cases' => [self::VIEW_PROGRAMS, self::CREATE_PROGRAM, self::UPDATE_PROGRAM, self::DELETE_PROGRAM],
            ],
            [
                'key' => 'laporan',
                'title' => 'Perencanaan, Keuangan & Pelaporan',
                'bidang_tag' => 'Bidang III · Keuangan',
                'description' => 'Halaman rekapitulasi laporan serta hak ekspor Excel/PDF/SIMBA lintas modul.',
                'view_permission' => null,
                'cases' => [self::VIEW_LAPORAN, self::EXPORT_DATA],
            ],
            [
                'key' => 'amil_operasional',
                'title' => 'Amil Operasional (Kas Keluar)',
                'bidang_tag' => 'Bidang IV · Administrasi & Umum',
                'description' => 'Biaya operasional amil & rumah tangga kantor (kas keluar saja).',
                'view_permission' => self::VIEW_AMIL_OPERASIONAL->value,
                'cases' => [self::VIEW_AMIL_OPERASIONAL, self::CREATE_AMIL_OPERASIONAL, self::UPDATE_AMIL_OPERASIONAL, self::DELETE_AMIL_OPERASIONAL],
            ],
            [
                'key' => 'hibah_operasional',
                'title' => 'Hibah / APBD Operasional',
                'bidang_tag' => 'Bidang IV · Administrasi & Umum',
                'description' => 'Pengelolaan dana hibah operasional daerah (kas masuk & kas keluar).',
                'view_permission' => self::VIEW_HIBAH_OPERASIONAL->value,
                'cases' => [self::VIEW_HIBAH_OPERASIONAL, self::CREATE_HIBAH_OPERASIONAL, self::UPDATE_HIBAH_OPERASIONAL, self::DELETE_HIBAH_OPERASIONAL],
            ],
            [
                'key' => 'registrasi',
                'title' => 'Verifikasi Registrasi Portal',
                'bidang_tag' => 'Bidang IV · Administrasi & Umum',
                'description' => 'Verifikasi pendaftaran mandiri akun Muzakki UPZ & Mustahik.',
                'view_permission' => self::VIEW_REGISTRASI->value,
                'cases' => [self::VIEW_REGISTRASI, self::VERIFY_REGISTRASI],
            ],
            [
                'key' => 'arsip_surat',
                'title' => 'Arsip Surat & Permohonan',
                'bidang_tag' => 'Bidang IV · Administrasi Surat & Umum',
                'description' => 'Agenda surat masuk, surat keluar, serta arsip permohonan manual & online.',
                'view_permission' => self::VIEW_ARSIP_SURAT->value,
                'cases' => [self::VIEW_ARSIP_SURAT, self::CREATE_ARSIP_SURAT, self::UPDATE_ARSIP_SURAT, self::DELETE_ARSIP_SURAT],
            ],
            [
                'key' => 'aset',
                'title' => 'Penomoran & Inventaris Aset',
                'bidang_tag' => 'Bidang IV · Administrasi Surat & Umum',
                'description' => 'Penomoran aset otomatis BAZNAS Kota Kediri, barcode/QR label & inventaris.',
                'view_permission' => self::VIEW_ASET->value,
                'cases' => [self::VIEW_ASET, self::CREATE_ASET, self::UPDATE_ASET, self::DELETE_ASET],
            ],
        ];

        $protected = self::superadminManagedMap();

        return array_map(static function (array $mod) use ($protected): array {
            $items = array_map(static fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
                'action_label' => $case->actionLabel(),
                'is_superadmin' => isset($protected[$case->value]),
            ], $mod['cases']);

            return [
                'key' => $mod['key'],
                'title' => $mod['title'],
                'bidang_tag' => $mod['bidang_tag'],
                'description' => $mod['description'],
                'view_permission' => $mod['view_permission'],
                'items' => $items,
            ];
        }, $definitions);
    }

    /**
     * Memastikan setiap izin aksi (create/update/delete/verify) otomatis menyertakan izin Lihat (view_*) modulnya.
     *
     * @param  array<int, string>  $permissions
     * @return array<int, string>
     */
    public static function withImpliedViewPermissions(array $permissions): array
    {
        $map = [
            self::CREATE_MUZAKI->value => self::VIEW_MUZAKIS->value,
            self::UPDATE_MUZAKI->value => self::VIEW_MUZAKIS->value,
            self::DELETE_MUZAKI->value => self::VIEW_MUZAKIS->value,

            self::CREATE_MUSTAHIK->value => self::VIEW_MUSTAHIKS->value,
            self::UPDATE_MUSTAHIK->value => self::VIEW_MUSTAHIKS->value,
            self::DELETE_MUSTAHIK->value => self::VIEW_MUSTAHIKS->value,

            self::CREATE_DONASI->value => self::VIEW_DONASI->value,
            self::UPDATE_DONASI->value => self::VIEW_DONASI->value,
            self::DELETE_DONASI->value => self::VIEW_DONASI->value,
            self::VERIFY_DONASI->value => self::VIEW_DONASI->value,

            self::CREATE_PENYALURAN->value => self::VIEW_PENYALURAN->value,
            self::UPDATE_PENYALURAN->value => self::VIEW_PENYALURAN->value,
            self::DELETE_PENYALURAN->value => self::VIEW_PENYALURAN->value,

            self::CREATE_PROGRAM->value => self::VIEW_PROGRAMS->value,
            self::UPDATE_PROGRAM->value => self::VIEW_PROGRAMS->value,
            self::DELETE_PROGRAM->value => self::VIEW_PROGRAMS->value,

            self::CREATE_AMIL_OPERASIONAL->value => self::VIEW_AMIL_OPERASIONAL->value,
            self::UPDATE_AMIL_OPERASIONAL->value => self::VIEW_AMIL_OPERASIONAL->value,
            self::DELETE_AMIL_OPERASIONAL->value => self::VIEW_AMIL_OPERASIONAL->value,

            self::CREATE_HIBAH_OPERASIONAL->value => self::VIEW_HIBAH_OPERASIONAL->value,
            self::UPDATE_HIBAH_OPERASIONAL->value => self::VIEW_HIBAH_OPERASIONAL->value,
            self::DELETE_HIBAH_OPERASIONAL->value => self::VIEW_HIBAH_OPERASIONAL->value,

            self::VERIFY_PERMOHONANS->value => self::VIEW_PERMOHONANS->value,
            self::VERIFY_REGISTRASI->value => self::VIEW_REGISTRASI->value,

            self::CREATE_ARSIP_SURAT->value => self::VIEW_ARSIP_SURAT->value,
            self::UPDATE_ARSIP_SURAT->value => self::VIEW_ARSIP_SURAT->value,
            self::DELETE_ARSIP_SURAT->value => self::VIEW_ARSIP_SURAT->value,

            self::CREATE_ASET->value => self::VIEW_ASET->value,
            self::UPDATE_ASET->value => self::VIEW_ASET->value,
            self::DELETE_ASET->value => self::VIEW_ASET->value,
        ];

        $result = $permissions;
        foreach ($permissions as $perm) {
            if (isset($map[$perm])) {
                $result[] = $map[$perm];
            }
        }

        return array_values(array_unique($result));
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