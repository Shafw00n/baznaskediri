<?php

namespace Tests\Feature;

use App\Models\Mustahik;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MustahikKelurahanFilterTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_mustahiks_index_can_be_filtered_by_kelurahan(): void
    {
        $admin = $this->adminUser();

        $m1 = Mustahik::create([
            'nama' => 'Mustahik Dandangan',
            'nik' => '3571025706840001',
            'kecamatan' => 'KEC. KOTA',
            'kelurahan' => 'KEL. DANDANGAN',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        $m2 = Mustahik::create([
            'nama' => 'Mustahik Bujel',
            'nik' => '3571011106070002',
            'kecamatan' => 'KEC. MOJOROTO',
            'kelurahan' => 'KEL. BUJEL',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('mustahiks.index', ['kelurahan' => 'KEL. DANDANGAN']));

        $response->assertStatus(200);
        $response->assertSee('Mustahik Dandangan');
        $response->assertDontSee('Mustahik Bujel');
    }

    public function test_mustahiks_index_can_be_filtered_by_kecamatan(): void
    {
        $admin = $this->adminUser();

        Mustahik::create([
            'nama' => 'Mustahik Kota 1',
            'nik' => '3571025706840003',
            'kecamatan' => 'KEC. KOTA',
            'kelurahan' => 'KEL. BANJARAN',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        Mustahik::create([
            'nama' => 'Mustahik Mojoroto 1',
            'nik' => '3571011106070004',
            'kecamatan' => 'KEC. MOJOROTO',
            'kelurahan' => 'KEL. SUKORAME',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('mustahiks.index', ['kecamatan' => 'KEC. KOTA']));

        $response->assertStatus(200);
        $response->assertSee('Mustahik Kota 1');
        $response->assertDontSee('Mustahik Mojoroto 1');
    }

    public function test_mustahik_store_saves_kelurahan_and_demographics(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->post(route('mustahiks.store'), [
            'nama' => 'Siti Aminah',
            'nik' => '3571025706840099',
            'jenis_kelamin' => 'PEREMPUAN',
            'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '1988-12-10',
            'kecamatan' => 'KEC. PESANTREN',
            'kelurahan' => 'KEL. BURENGAN',
            'rt' => '02',
            'rw' => '03',
            'kode_pos' => '64131',
            'alamat' => 'Jl. Letjen Sutoyo No. 10',
            'pekerjaan' => 'Pedagang',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        $response->assertRedirect(route('mustahiks.index'));

        $this->assertDatabaseHas('mustahiks', [
            'nama' => 'Siti Aminah',
            'nik_hash' => \App\Support\PiiCrypto::hashId('3571025706840099'),
            'kelurahan' => 'KEL. BURENGAN',
            'kecamatan' => 'KEC. PESANTREN',
            'jenis_kelamin' => 'PEREMPUAN',
        ]);
        $saved = Mustahik::whereNik('3571025706840099')->first();
        $this->assertNotNull($saved);
        $this->assertSame('3571025706840099', $saved->nik);
    }

    public function test_penyaluran_create_renders_wilayah_and_filter(): void
    {
        $admin = $this->adminUser();

        Program::create([
            'nama' => 'RUTILAHU',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)->get(route('penyalurans.create'));

        $response->assertStatus(200);
        $response->assertSee('Filter Kecamatan');
        $response->assertSee('Filter Kelurahan');
        $response->assertSee('KEC. MOJOROTO');
        $response->assertSee('KEC. KOTA');
        $response->assertSee('KEC. PESANTREN');
    }

    public function test_mustahiks_by_kelurahan_api_returns_json(): void
    {
        $admin = $this->adminUser();

        Mustahik::create([
            'nama' => 'Target Kelurahan Dandangan',
            'nik' => '3571025706840088',
            'kecamatan' => 'KEC. KOTA',
            'kelurahan' => 'KEL. DANDANGAN',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        Mustahik::create([
            'nama' => 'Target Kelurahan Bujel',
            'nik' => '3571011106070088',
            'kecamatan' => 'KEC. MOJOROTO',
            'kelurahan' => 'KEL. BUJEL',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('mustahiks.by-kelurahan', ['kelurahan' => 'KEL. DANDANGAN']));

        $response->assertStatus(200);
        $response->assertJsonPath('total', 1);
        $response->assertJsonFragment(['nama' => 'Target Kelurahan Dandangan']);
        $response->assertJsonMissing(['nama' => 'Target Kelurahan Bujel']);
    }
}
