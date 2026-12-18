<?php

namespace Tests\Feature;

use App\Enums\DonationStatusEnum;
use App\Enums\PermissionEnum;
use App\Models\Donasi;
use App\Models\Muzaki;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DonasiVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function staff(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_STAFF,
            'permissions' => [
                PermissionEnum::VIEW_DONASI->value,
                PermissionEnum::CREATE_DONASI->value,
            ],
        ]);
    }

    private function muzaki(): Muzaki
    {
        return Muzaki::create([
            'nama' => 'H. Ahmad Fauzi',
            'jenis' => 'individu',
        ]);
    }

    private function donasi(): Donasi
    {
        return Donasi::create([
            'muzaki_id' => $this->muzaki()->id,
            'jumlah' => 100000,
            'jenis_dana' => 'zakat',
            'tanggal' => now(),
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'muzaki_id' => $this->muzaki()->id,
            'jumlah' => 100000,
            'jenis_dana' => 'zakat',
            'tanggal' => now()->toDateString(),
        ], $overrides);
    }

    public function test_new_donation_defaults_to_pending(): void
    {
        $donasi = $this->donasi();

        $fresh = $donasi->fresh();

        $this->assertSame(DonationStatusEnum::PENDING, $fresh->status);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
        $this->assertNull($fresh->rejection_reason);
    }

    public function test_existing_donations_become_approved_after_migration(): void
    {
        // Simulate a pre-Phase-2 database: drop the verification columns and
        // mark the migration as not yet applied, then re-apply it with data present.
        DB::table('migrations')
            ->where('migration', 'like', '%add_verification_to_donasis_table%')
            ->delete();

        Schema::table('donasis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['status', 'verified_at', 'rejection_reason']);
        });

        $muzakiId = $this->muzaki()->id;
        $id = DB::table('donasis')->insertGetId([
            'muzaki_id' => $muzakiId,
            'jumlah' => 100000,
            'jenis_dana' => 'zakat',
            'tanggal' => now()->toDateString(),
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/2026_08_09_000002_add_verification_to_donasis_table.php',
        ]);

        $this->assertDatabaseHas('donasis', [
            'id' => $id,
            'status' => Donasi::STATUS_APPROVED,
            'verified_by' => null,
            'verified_at' => null,
            'rejection_reason' => null,
        ]);
    }

    public function test_staff_cannot_verify_donation(): void
    {
        $donasi = $this->donasi();

        $this->actingAs($this->staff())
            ->post(route('donasis.verify', $donasi), ['decision' => Donasi::STATUS_APPROVED])
            ->assertForbidden();

        $this->assertDatabaseHas('donasis', [
            'id' => $donasi->id,
            'status' => Donasi::STATUS_PENDING,
        ]);
    }

    public function test_admin_can_approve_pending_donation(): void
    {
        $admin = $this->admin();
        $donasi = $this->donasi();

        $this->actingAs($admin)
            ->post(route('donasis.verify', $donasi), ['decision' => Donasi::STATUS_APPROVED])
            ->assertRedirect(route('donasis.index'));

        $this->assertDatabaseHas('donasis', [
            'id' => $donasi->id,
            'status' => Donasi::STATUS_APPROVED,
        ]);
    }

    public function test_admin_can_reject_pending_donation(): void
    {
        $admin = $this->admin();
        $donasi = $this->donasi();

        $this->actingAs($admin)
            ->post(route('donasis.verify', $donasi), [
                'decision' => Donasi::STATUS_REJECTED,
                'rejection_reason' => 'Bukti transfer tidak jelas.',
            ])
            ->assertRedirect(route('donasis.index'));

        $this->assertDatabaseHas('donasis', [
            'id' => $donasi->id,
            'status' => Donasi::STATUS_REJECTED,
            'rejection_reason' => 'Bukti transfer tidak jelas.',
        ]);
    }

    public function test_reject_requires_rejection_reason(): void
    {
        $admin = $this->admin();
        $donasi = $this->donasi();

        $this->actingAs($admin)
            ->from(route('donasis.show', $donasi))
            ->post(route('donasis.verify', $donasi), ['decision' => Donasi::STATUS_REJECTED])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertDatabaseHas('donasis', [
            'id' => $donasi->id,
            'status' => Donasi::STATUS_PENDING,
        ]);
    }

    public function test_approved_donation_stores_verified_by_and_verified_at(): void
    {
        $admin = $this->admin();
        $donasi = $this->donasi();

        $this->actingAs($admin)
            ->post(route('donasis.verify', $donasi), ['decision' => Donasi::STATUS_APPROVED]);

        $fresh = $donasi->fresh();

        $this->assertSame($admin->id, $fresh->verified_by);
        $this->assertNotNull($fresh->verified_at);
        $this->assertNull($fresh->rejection_reason);
    }

    public function test_rejected_donation_stores_verified_by_verified_at_and_reason(): void
    {
        $admin = $this->admin();
        $donasi = $this->donasi();

        $this->actingAs($admin)
            ->post(route('donasis.verify', $donasi), [
                'decision' => Donasi::STATUS_REJECTED,
                'rejection_reason' => 'Data muzaki tidak valid.',
            ]);

        $fresh = $donasi->fresh();

        $this->assertSame($admin->id, $fresh->verified_by);
        $this->assertNotNull($fresh->verified_at);
        $this->assertSame('Data muzaki tidak valid.', $fresh->rejection_reason);
    }

    public function test_verification_endpoint_requires_authentication(): void
    {
        $donasi = $this->donasi();

        $this->post(route('donasis.verify', $donasi), ['decision' => Donasi::STATUS_APPROVED])
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('donasis', [
            'id' => $donasi->id,
            'status' => Donasi::STATUS_PENDING,
        ]);
    }

    public function test_zero_amount_is_rejected_on_create(): void
    {
        $this->actingAs($this->staff())
            ->from(route('donasis.create'))
            ->post(route('donasis.store'), $this->payload(['jumlah' => 0]))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('donasis', 0);
    }

    public function test_negative_amount_is_rejected_on_create(): void
    {
        $this->actingAs($this->staff())
            ->from(route('donasis.create'))
            ->post(route('donasis.store'), $this->payload(['jumlah' => -100000]))
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('donasis', 0);
    }

    public function test_store_cannot_manipulate_verification_status(): void
    {
        $this->actingAs($this->staff())
            ->post(route('donasis.store'), $this->payload([
                'status' => Donasi::STATUS_APPROVED,
                'verified_by' => 999,
                'verified_at' => now(),
                'rejection_reason' => 'bypass',
            ]));

        $this->assertDatabaseHas('donasis', [
            'jumlah' => 100000,
            'status' => Donasi::STATUS_PENDING,
            'verified_by' => null,
            'verified_at' => null,
            'rejection_reason' => null,
        ]);
    }

    public function test_update_cannot_change_verification_status(): void
    {
        $admin = $this->admin();
        $donasi = $this->donasi();

        $this->actingAs($admin)
            ->patch(route('donasis.update', $donasi), $this->payload([
                'jumlah' => 50000,
                'status' => Donasi::STATUS_APPROVED,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]))
            ->assertRedirect(route('donasis.index'));

        $this->assertDatabaseHas('donasis', [
            'id' => $donasi->id,
            'jumlah' => '50000.00',
            'status' => Donasi::STATUS_PENDING,
            'verified_by' => null,
            'verified_at' => null,
        ]);
    }

    public function test_verified_donation_cannot_be_verified_again(): void
    {
        $admin = $this->admin();
        $donasi = $this->donasi();

        $this->actingAs($admin)
            ->post(route('donasis.verify', $donasi), ['decision' => Donasi::STATUS_APPROVED]);

        $this->actingAs($admin)
            ->post(route('donasis.verify', $donasi), [
                'decision' => Donasi::STATUS_REJECTED,
                'rejection_reason' => 'Sudah divalidasi.',
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('donasis', [
            'id' => $donasi->id,
            'status' => Donasi::STATUS_APPROVED,
        ]);
    }
}