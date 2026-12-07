<?php

namespace Tests\Unit;

use App\Support\WilayahKediri;
use PHPUnit\Framework\TestCase;

class WilayahKediriTest extends TestCase
{
    public function test_has_3_kecamatans(): void
    {
        $kecamatanList = WilayahKediri::getKecamatanList();

        $this->assertCount(3, $kecamatanList);
        $this->assertContains('KEC. MOJOROTO', $kecamatanList);
        $this->assertContains('KEC. KOTA', $kecamatanList);
        $this->assertContains('KEC. PESANTREN', $kecamatanList);
    }

    public function test_has_exact_46_kelurahans(): void
    {
        $kelurahans = WilayahKediri::getKelurahanList();

        $this->assertCount(46, $kelurahans);
    }

    public function test_mojoroto_has_14_kelurahans(): void
    {
        $kelurahans = WilayahKediri::getKelurahanList('KEC. MOJOROTO');

        $this->assertCount(14, $kelurahans);
        $this->assertArrayHasKey('KEL. BUJEL', $kelurahans);
        $this->assertSame('64119', $kelurahans['KEL. BUJEL']);
    }

    public function test_kota_has_17_kelurahans(): void
    {
        $kelurahans = WilayahKediri::getKelurahanList('KEC. KOTA');

        $this->assertCount(17, $kelurahans);
        $this->assertArrayHasKey('KEL. DANDANGAN', $kelurahans);
        $this->assertSame('64122', $kelurahans['KEL. DANDANGAN']);
    }

    public function test_pesantren_has_15_kelurahans(): void
    {
        $kelurahans = WilayahKediri::getKelurahanList('KEC. PESANTREN');

        $this->assertCount(15, $kelurahans);
        $this->assertArrayHasKey('KEL. BURENGAN', $kelurahans);
        $this->assertSame('64131', $kelurahans['KEL. BURENGAN']);
    }

    public function test_kecamatan_and_kodepos_reverse_lookup(): void
    {
        $this->assertSame('KEC. KOTA', WilayahKediri::getKecamatanByKelurahan('KEL. DANDANGAN'));
        $this->assertSame('KEC. KOTA', WilayahKediri::getKecamatanByKelurahan('Dandangan'));
        $this->assertSame('64122', WilayahKediri::getKodePosByKelurahan('KEL. DANDANGAN'));
        $this->assertSame('64122', WilayahKediri::getKodePosByKelurahan('Dandangan'));

        $this->assertSame('KEC. MOJOROTO', WilayahKediri::getKecamatanByKelurahan('KEL. BUJEL'));
        $this->assertSame('64119', WilayahKediri::getKodePosByKelurahan('BUJEL'));

        $this->assertSame('KEC. PESANTREN', WilayahKediri::getKecamatanByKelurahan('KEL. JAMSAREN'));
        $this->assertSame('64132', WilayahKediri::getKodePosByKelurahan('Jamsaren'));
    }
}
