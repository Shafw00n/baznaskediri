<?php

namespace App\Support;

class WilayahKediri
{
    /**
     * Daftar 46 Kelurahan di Kota Kediri dikelompokkan berdasarkan 3 Kecamatan.
     * Sumber: Data Resmi BAZNAS & Pemerintah Kota Kediri.
     */
    public const DATA = [
        'KEC. MOJOROTO' => [
            'KEL. BANDAR KIDUL' => '64118',
            'KEL. BANDAR LOR'   => '64114',
            'KEL. BANJARMLATI'  => '64119',
            'KEL. BUJEL'        => '64119',
            'KEL. CAMPUREJO'    => '64116',
            'KEL. DERMO'        => '64111',
            'KEL. GAYAM'        => '64113',
            'KEL. LIRBOYO'      => '64117',
            'KEL. MOJOROTO'     => '64112',
            'KEL. MRICAN'       => '64111',
            'KEL. NGAMPEL'      => '64112',
            'KEL. POJOK'        => '64115',
            'KEL. SUKORAME'     => '64114',
            'KEL. TAMANAN'      => '64116',
        ],
        'KEC. KOTA' => [
            'KEL. BALOWERTI'    => '64129',
            'KEL. BANJARAN'     => '64124',
            'KEL. DANDANGAN'    => '64122',
            'KEL. JAGALAN'      => '64125',
            'KEL. KALIOMBO'     => '64126',
            'KEL. KAMPUNG DALEM'=> '64126',
            'KEL. KEMASAN'      => '64125',
            'KEL. MANISRENGGO'  => '64128',
            'KEL. NGADIREJO'    => '64122',
            'KEL. NGRONGGO'     => '64127',
            'KEL. PAKELAN'      => '64123',
            'KEL. POCANAN'      => '64123',
            'KEL. REJOMULYO'    => '64129',
            'KEL. RINGIN ANOM'  => '64129',
            'KEL. SEMAMPIR'     => '64121',
            'KEL. SETONO GEDONG'=> '64129',
            'KEL. SETONO PANDE' => '64129',
        ],
        'KEC. PESANTREN' => [
            'KEL. BANARAN'      => '64133',
            'KEL. BANGSAL'      => '64131',
            'KEL. BAWANG'       => '64136',
            'KEL. BETET'        => '64134',
            'KEL. BLABAK'       => '64135',
            'KEL. BURENGAN'     => '64131',
            'KEL. JAMSAREN'     => '64132',
            'KEL. KETAMI'       => '64139',
            'KEL. NGLETIH'      => '64137',
            'KEL. PAKUNDEN'     => '64132',
            'KEL. PESANTREN'    => '64131',
            'KEL. SINGONEGARAN' => '64132',
            'KEL. TEMPUREJO'    => '64138',
            'KEL. TINALAN'      => '64132',
            'KEL. TOSAREN'      => '64133',
        ],
    ];

    /**
     * Mengambil daftar seluruh Kecamatan di Kota Kediri.
     *
     * @return array<int, string>
     */
    public static function getKecamatanList(): array
    {
        return array_keys(self::DATA);
    }

    /**
     * Mengambil daftar Kelurahan, opsional difilter berdasarkan Kecamatan.
     *
     * @param string|null $kecamatan
     * @return array<string, string> Key: nama kelurahan, Value: kode pos
     */
    public static function getKelurahanList(?string $kecamatan = null): array
    {
        if ($kecamatan) {
            $normalizedKec = self::normalizeKecamatan($kecamatan);
            return self::DATA[$normalizedKec] ?? [];
        }

        $all = [];
        foreach (self::DATA as $kecList) {
            foreach ($kecList as $kel => $pos) {
                $all[$kel] = $pos;
            }
        }

        return $all;
    }

    /**
     * Mengambil Kecamatan dari suatu Kelurahan.
     */
    public static function getKecamatanByKelurahan(?string $kelurahan): ?string
    {
        if (! $kelurahan) {
            return null;
        }

        $normalized = self::normalizeKelurahan($kelurahan);

        foreach (self::DATA as $kec => $kelurahans) {
            foreach (array_keys($kelurahans) as $kel) {
                if (self::normalizeKelurahan($kel) === $normalized) {
                    return $kec;
                }
            }
        }

        return null;
    }

    /**
     * Mengambil Kode Pos dari suatu Kelurahan.
     */
    public static function getKodePosByKelurahan(?string $kelurahan): ?string
    {
        if (! $kelurahan) {
            return null;
        }

        $normalized = self::normalizeKelurahan($kelurahan);

        foreach (self::DATA as $kelurahans) {
            foreach ($kelurahans as $kel => $pos) {
                if (self::normalizeKelurahan($kel) === $normalized) {
                    return $pos;
                }
            }
        }

        return null;
    }

    /**
     * Normalisasi string kecamatan untuk pencocokan toleran.
     */
    public static function normalizeKecamatan(string $kec): string
    {
        $upper = strtoupper(trim((string) preg_replace('/\s+/', ' ', $kec)));
        $stripped = trim((string) preg_replace('/^(?:KECAMATAN|KEC)\.?\s*/i', '', $upper));

        return $stripped === '' ? '' : 'KEC. ' . $stripped;
    }

    /**
     * Normalisasi string kelurahan untuk pencocokan toleran.
     */
    public static function normalizeKelurahan(string $kel): string
    {
        $upper = strtoupper(trim((string) preg_replace('/\s+/', ' ', $kel)));
        $stripped = trim((string) preg_replace('/^(?:KELURAHAN|KEL)\.?\s*/i', '', $upper));

        return $stripped === '' ? '' : 'KEL. ' . $stripped;
    }
}
