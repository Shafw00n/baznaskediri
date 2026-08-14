<?php

namespace Tests\Feature;

use App\Models\Donasi;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function staffUser(): User
    {
        return User::factory()->create(['role' => User::ROLE_STAFF]);
    }

    private function adminUser(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function createMuzaki(): Muzaki
    {
        return Muzaki::create([
            'nama' => 'H. Ahmad Fauzi',
            'jenis' => 'individu',
        ]);
    }

    private function createMustahik(): Mustahik
    {
        return Mustahik::create([
            'nama' => 'Sumiati',
            'kategori' => 'fakir',
            'status' => 'aktif',
        ]);
    }

    private function createDonasi(): Donasi
    {
        return Donasi::create([
            'muzaki_id' => $this->createMuzaki()->id,
            'jumlah' => 100000,
            'jenis_dana' => 'zakat',
            'tanggal' => now(),
        ]);
    }

    private function createPenyaluran(): Penyaluran
    {
        return Penyaluran::create([
            'mustahik_id' => $this->createMustahik()->id,
            'jumlah' => 50000,
            'jenis_bantuan' => 'santunan',
            'tanggal' => now(),
        ]);
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_muzakis_index(): void
    {
        $this->get('/muzakis')->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_donasis_index(): void
    {
        $this->get('/donasis')->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_penyalurans_index(): void
    {
        $this->get('/penyalurans')->assertRedirect(route('login'));
    }

    public function test_staff_can_login(): void
    {
        $staff = $this->staffUser();

        $response = $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($staff);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_admin_can_login(): void
    {
        $admin = $this->adminUser();

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_staff_cannot_delete_muzaki(): void
    {
        $muzaki = $this->createMuzaki();

        $this->actingAs($this->staffUser())
            ->delete(route('muzakis.destroy', $muzaki))
            ->assertForbidden();

        $this->assertDatabaseHas('muzakis', ['id' => $muzaki->id]);
    }

    public function test_staff_cannot_delete_mustahik(): void
    {
        $mustahik = $this->createMustahik();

        $this->actingAs($this->staffUser())
            ->delete(route('mustahiks.destroy', $mustahik))
            ->assertForbidden();

        $this->assertDatabaseHas('mustahiks', ['id' => $mustahik->id]);
    }

    public function test_staff_cannot_delete_donasi(): void
    {
        $donasi = $this->createDonasi();

        $this->actingAs($this->staffUser())
            ->delete(route('donasis.destroy', $donasi))
            ->assertForbidden();

        $this->assertDatabaseHas('donasis', ['id' => $donasi->id]);
    }

    public function test_staff_cannot_delete_penyaluran(): void
    {
        $penyaluran = $this->createPenyaluran();

        $this->actingAs($this->staffUser())
            ->delete(route('penyalurans.destroy', $penyaluran))
            ->assertForbidden();

        $this->assertDatabaseHas('penyalurans', ['id' => $penyaluran->id]);
    }

    public function test_admin_can_delete_muzaki(): void
    {
        $muzaki = $this->createMuzaki();

        $this->actingAs($this->adminUser())
            ->delete(route('muzakis.destroy', $muzaki))
            ->assertRedirect(route('muzakis.index'));

        $this->assertSoftDeleted('muzakis', ['id' => $muzaki->id]);
    }

    public function test_admin_can_delete_mustahik(): void
    {
        $mustahik = $this->createMustahik();

        $this->actingAs($this->adminUser())
            ->delete(route('mustahiks.destroy', $mustahik))
            ->assertRedirect(route('mustahiks.index'));

        $this->assertSoftDeleted('mustahiks', ['id' => $mustahik->id]);
    }

    public function test_admin_can_delete_donasi(): void
    {
        $donasi = $this->createDonasi();

        $this->actingAs($this->adminUser())
            ->delete(route('donasis.destroy', $donasi))
            ->assertRedirect(route('donasis.index'));

        $this->assertSoftDeleted('donasis', ['id' => $donasi->id]);
    }

    public function test_admin_can_delete_penyaluran(): void
    {
        $penyaluran = $this->createPenyaluran();

        $this->actingAs($this->adminUser())
            ->delete(route('penyalurans.destroy', $penyaluran))
            ->assertRedirect(route('penyalurans.index'));

        $this->assertSoftDeleted('penyalurans', ['id' => $penyaluran->id]);
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
        ])->assertNotFound();
    }
}