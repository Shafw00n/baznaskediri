<?php

namespace App\Support;

/**
 * Tabel acuan resmi penomoran aset BAZNAS Kota Kediri (berdasarkan sheet Acuan Penomoran Aset).
 */
class AsetReference
{
    /**
     * Kode Aset (AA) => [label, keterangan].
     *
     * @return array<string, array{label: string, description: string}>
     */
    public static function kategoriAsetOptions(): array
    {
        return [
            '01' => ['label' => 'Aset Tetap (AT)', 'description' => 'Aset operasional kantor (komputer, meja, AC, kendaraan operasional Amil).'],
            '02' => ['label' => 'Aset Kelolaan', 'description' => 'Aset dari dana ZIS yang dikelola untuk program produktif mustahik.'],
            '03' => ['label' => 'Aset Lain-Lain (LL)', 'description' => 'Aset tidak lancar lainnya di luar AT maupun Aset Kelolaan.'],
        ];
    }

    /**
     * Kelompok Barang (BB) => [label, kategori_group].
     *
     * @return array<string, array{label: string, group: string}>
     */
    public static function kelompokBarangOptions(): array
    {
        return [
            '01' => ['label' => 'Tanah', 'group' => 'AT & LL'],
            '02' => ['label' => 'Gedung dan Bangunan', 'group' => 'AT & LL'],
            '03' => ['label' => 'Kendaraan', 'group' => 'AT & LL'],
            '04' => ['label' => 'Inventaris Kantor', 'group' => 'AT & LL'],
            '05' => ['label' => 'Properti Kelolaan (Tanah, Bangunan)', 'group' => 'AK'],
            '06' => ['label' => 'Peralatan Usaha Kelolaan', 'group' => 'AK'],
            '07' => ['label' => 'Kendaraan Kelolaan Program', 'group' => 'AK'],
            '08' => ['label' => 'Hewan Ternak / Aset Biologis Kelolaan', 'group' => 'AK'],
            '09' => ['label' => 'Aset Produktif lainnya', 'group' => 'AK'],
        ];
    }

    /**
     * Jenis Barang (CC) terhubung ke Kelompok Barang (BB).
     *
     * @return array<int, array{kode: string, label: string, kelompok_kode: string, kelompok_label: string}>
     */
    public static function jenisBarangOptions(): array
    {
        return [
            ['kode' => '01', 'label' => 'Tanah', 'kelompok_kode' => '01', 'kelompok_label' => 'Tanah'],
            ['kode' => '01', 'label' => 'Bangunan', 'kelompok_kode' => '02', 'kelompok_label' => 'Gedung dan Bangunan'],
            ['kode' => '01', 'label' => 'Roda 2', 'kelompok_kode' => '03', 'kelompok_label' => 'Kendaraan'],
            ['kode' => '02', 'label' => 'Roda 4', 'kelompok_kode' => '03', 'kelompok_label' => 'Kendaraan'],
            ['kode' => '01', 'label' => 'Elektronik', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            ['kode' => '02', 'label' => 'Furniture', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            ['kode' => '03', 'label' => 'Komputer', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
        ];
    }

    /**
     * Type / Golongan Barang (DD) => [label, jenis_label, jenis_kode, kelompok_kode, kelompok_label].
     *
     * @return array<string, array{label: string, jenis: string, jenis_kode: string, kelompok_kode: string, kelompok_label: string}>
     */
    public static function typeBarangOptions(): array
    {
        return [
            'TANAH' => ['label' => 'Tanah', 'jenis' => 'Tanah', 'jenis_kode' => '01', 'kelompok_kode' => '01', 'kelompok_label' => 'Tanah'],
            'BGN' => ['label' => 'Bangunan', 'jenis' => 'Bangunan', 'jenis_kode' => '01', 'kelompok_kode' => '02', 'kelompok_label' => 'Gedung dan Bangunan'],
            'SPD' => ['label' => 'Sepeda', 'jenis' => 'Roda 2', 'jenis_kode' => '01', 'kelompok_kode' => '03', 'kelompok_label' => 'Kendaraan'],
            'SPM' => ['label' => 'Sepeda Motor', 'jenis' => 'Roda 2', 'jenis_kode' => '01', 'kelompok_kode' => '03', 'kelompok_label' => 'Kendaraan'],
            'MBL' => ['label' => 'Mobil', 'jenis' => 'Roda 4', 'jenis_kode' => '02', 'kelompok_kode' => '03', 'kelompok_label' => 'Kendaraan'],
            'MBS' => ['label' => 'Minibus', 'jenis' => 'Roda 4', 'jenis_kode' => '02', 'kelompok_kode' => '03', 'kelompok_label' => 'Kendaraan'],
            'PIU' => ['label' => 'Pick Up', 'jenis' => 'Roda 4', 'jenis_kode' => '02', 'kelompok_kode' => '03', 'kelompok_label' => 'Kendaraan'],
            'BUS' => ['label' => 'Bus', 'jenis' => 'Roda 4', 'jenis_kode' => '02', 'kelompok_kode' => '03', 'kelompok_label' => 'Kendaraan'],
            'ACE' => ['label' => 'AC', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'MSF' => ['label' => 'Mesin Fax', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'TIVI' => ['label' => 'TV', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'COOL' => ['label' => 'Kulkas', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'HAPE' => ['label' => 'Telepon / Handphone', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'MSC' => ['label' => 'Mesin Cacah Kertas', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'MSP' => ['label' => 'Mesin Press', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'MUG' => ['label' => 'Mug Listrik', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'P-LCD' => ['label' => 'Proyektor LCD', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'SPK' => ['label' => 'Speaker', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'CAM' => ['label' => 'Kamera', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'MIC' => ['label' => 'Mic Wireless', 'jenis' => 'Elektronik', 'jenis_kode' => '01', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'KUR' => ['label' => 'Kursi Kantor', 'jenis' => 'Furniture', 'jenis_kode' => '02', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'MEJ' => ['label' => 'Meja Kantor', 'jenis' => 'Furniture', 'jenis_kode' => '02', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'LEMR' => ['label' => 'Lemari', 'jenis' => 'Furniture', 'jenis_kode' => '02', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'PKC' => ['label' => 'Pintu Kaca', 'jenis' => 'Furniture', 'jenis_kode' => '02', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'PTS' => ['label' => 'Papan Tulis', 'jenis' => 'Furniture', 'jenis_kode' => '02', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'KOM' => ['label' => 'CPU Kantor', 'jenis' => 'Komputer', 'jenis_kode' => '03', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'MKOM' => ['label' => 'Monitor Komputer', 'jenis' => 'Komputer', 'jenis_kode' => '03', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'LPK' => ['label' => 'Laptop Kantor', 'jenis' => 'Komputer', 'jenis_kode' => '03', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'PRI' => ['label' => 'Printer Kantor', 'jenis' => 'Komputer', 'jenis_kode' => '03', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'HDE' => ['label' => 'Hardisk Eksternal', 'jenis' => 'Komputer', 'jenis_kode' => '03', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
            'WEBC' => ['label' => 'Webcam Komputer', 'jenis' => 'Komputer', 'jenis_kode' => '03', 'kelompok_kode' => '04', 'kelompok_label' => 'Inventaris Kantor'],
        ];
    }

    /**
     * Sumber Dana / Program (G) => label.
     *
     * @return array<string, string>
     */
    public static function sumberDanaOptions(): array
    {
        return [
            'Z' => 'Dana Zakat',
            'I' => 'Dana Infak / Sedekah',
            'HBH' => 'APBD / Hibah Kota Kediri',
            'DP' => 'Hibah Kemenag',
            'AML' => 'Dana Amil Operasional',
        ];
    }

    /**
     * Kondisi Barang => keterangan.
     *
     * @return array<string, string>
     */
    public static function kondisiOptions(): array
    {
        return [
            'Baru' => 'Barang belum pernah digunakan.',
            'Baik' => 'Barang masih berfungsi dengan baik tanpa kerusakan signifikan.',
            'Rusak Ringan' => 'Masih dapat digunakan namun terdapat kerusakan ringan.',
            'Rusak Berat' => 'Tidak dapat digunakan / memerlukan perbaikan besar atau penggantian.',
        ];
    }

    public static function formatNoUrut(int|string|null $last): string
    {
        $num = is_numeric((string) $last) ? ((int) $last + 1) : 1;

        return str_pad((string) max(1, $num), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Format nomor aset resmi: {URUT}/{DD}/{AA}/{BB}/{CC}/{G}/{TAHUN}.
     */
    public static function buildNoAset(
        string $noUrut,
        string $typeKode,
        string $kategoriKode,
        string $kelompokKode,
        string $jenisKode,
        string $sumberKode,
        int $tahun
    ): string {
        $urut = str_pad((string) ((int) preg_replace('/\D/', '', $noUrut) ?: 1), 4, '0', STR_PAD_LEFT);

        return implode('/', [
            $urut,
            strtoupper(trim($typeKode)),
            str_pad(trim($kategoriKode), 2, '0', STR_PAD_LEFT),
            str_pad(trim($kelompokKode), 2, '0', STR_PAD_LEFT),
            str_pad(trim($jenisKode), 2, '0', STR_PAD_LEFT),
            strtoupper(trim($sumberKode)),
            (string) $tahun,
        ]);
    }

    /**
     * @return array{kode: string, label: string}|null
     */
    public static function resolveKategoriByLabel(string $label): ?array
    {
        $needle = strtolower(trim($label));
        if ($needle === '') {
            return null;
        }
        foreach (self::kategoriAsetOptions() as $kode => $meta) {
            if ($kode === trim($label) || strtolower($meta['label']) === $needle || str_contains(strtolower($meta['label']), $needle)) {
                return ['kode' => $kode, 'label' => $meta['label']];
            }
        }

        return null;
    }

    /**
     * @return array{kode: string, label: string}|null
     */
    public static function resolveSumberByLabel(string $label): ?array
    {
        $needle = strtolower(trim($label));
        if ($needle === '') {
            return null;
        }
        foreach (self::sumberDanaOptions() as $kode => $lbl) {
            if (strtolower($kode) === $needle || strtolower($lbl) === $needle || str_contains(strtolower($lbl), $needle)) {
                return ['kode' => $kode, 'label' => $lbl];
            }
        }

        return null;
    }

    /**
     * @return array{kode: string, label: string, jenis: string, jenis_kode: string, kelompok_kode: string, kelompok_label: string}|null
     */
    public static function resolveTypeByLabel(string $label): ?array
    {
        $needle = strtolower(trim($label));
        if ($needle === '') {
            return null;
        }
        foreach (self::typeBarangOptions() as $kode => $meta) {
            if (strtolower($kode) === $needle || strtolower($meta['label']) === $needle) {
                return array_merge(['kode' => $kode], $meta);
            }
        }

        return null;
    }

    /**
     * Daftar Jenis Bantuan standar BAZNAS Kota Kediri (dari sheet R. JENIS BANTUAN).
     *
     * @return array<int, string>
     */
    public static function jenisProposalOptions(): array
    {
        return [
            'Santunan Biaya Hidup Fakir (Bulanan)',
            'Santunan Biaya Hidup Miskin Zakat (Semester)',
            'Santunan Biaya Hidup Miskin Infak (Semester)',
            'Santunan Anak Yatim (Infaq)',
            'Penyaluran Zakat Fitrah (Ramadhan)',
            'Rumah Tidak Layak Huni (Rutilahu)',
            'Bantuan Makanan (Fidyah)',
            'Santunan Ibnu Sabil/Musafir',
            'Respon Darurat Bencana(infaq)',
            'Orang Tua Asuh Sehari (OASE)',
            'BPJS Ketenagakerjaan Marbot Masjid',
            'Bantuan Pengobatan',
            'Bantuan Transportasi dan Akomodasi Pasien',
            'Bantuan untuk AIDS, TBC, Malaria',
            'Bantuan Kesehatan Untuk Pencegahan Stunting',
            'Bantuan untuk Ibu Hamil dan Menyusui',
            'Bantuan Pendidikan SD/SMP (Zakat)',
            'Bantuan Pendidikan SD/SMP (Infaq)',
            'Beasiswa SKSS',
            'Bantuan Kafalah Guru Madrasah/Agama Islam/Mengaji non ASN',
            'Pelatihan Keterampilan Usaha Asnaf Miskin',
            'Bantuan Pengembangan Usaha (ZMART)',
            'Program Pemberdayaan Peternak (Balai Ternak)',
        ];
    }
}
