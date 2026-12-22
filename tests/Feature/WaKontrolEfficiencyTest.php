<?php

namespace Tests\Feature;

use App\Enums\BidangEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\MetodePembayaranEnum;
use App\Enums\RoleEnum;
use App\Models\AuditLog;
use App\Models\Donasi;
use App\Models\Muzaki;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WaKontrolEfficiencyTest extends TestCase
{
    use RefreshDatabase;

    private function pengumpulanStaff(): User
    {
        return User::factory()->create([
            'name' => 'Staf Pengumpulan',
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::PENGUMPULAN,
            'is_active' => true,
            'permissions' => BidangEnum::PENGUMPULAN->defaultPermissions(),
        ]);
    }

    private function createDonor(string $nama, string $noHp): Muzaki
    {
        return Muzaki::create([
            'nama' => $nama,
            'jenis' => 'individu',
            'no_hp' => $noHp,
            'is_active' => true,
        ]);
    }

    private function createApprovedDonation(
        Muzaki $muzaki,
        float $jumlah,
        JenisDanaEnum $jenisDana,
        array $overrides = []
    ): Donasi {
        return Donasi::create(array_merge([
            'muzaki_id' => $muzaki->id,
            'jumlah' => $jumlah,
            'jenis_dana' => $jenisDana,
            'metode' => MetodePembayaranEnum::MIDTRANS,
            'tanggal' => now()->toDateString(),
            'periode' => now()->format('Y-m'),
            'status' => DonationStatusEnum::APPROVED,
        ], $overrides));
    }

    public function test_default_donatur_mode_groups_multiple_donations_and_sends_combined_message_in_one_click(): void
    {
        $staff = $this->pengumpulanStaff();
        $donor = $this->createDonor('Drs. H. Ahmad Fauzi, M.Pd', '081335974917');

        $d1 = $this->createApprovedDonation($donor, 75000, JenisDanaEnum::ZAKAT_MAAL);
        $d2 = $this->createApprovedDonation($donor, 65000, JenisDanaEnum::ISTT);
        $d3 = $this->createApprovedDonation($donor, 180000, JenisDanaEnum::ZAKAT_FITRAH);

        $indexRes = $this->actingAs($staff)->get(route('admin.wa-kontrol'));
        $indexRes->assertOk()
            ->assertViewHas('mode', 'donatur')
            ->assertSee('Drs. H. Ahmad Fauzi, M.Pd')
            ->assertSee('3 transaksi tergabung')
            ->assertSee('Rp 320.000')
            ->assertSee('Zakat Maal')
            ->assertSee('Infaq Sedekah Tidak Terikat (ISTT)')
            ->assertSee('Zakat Fitrah')
            ->assertSee('https://wa.me/6281335974917', false);

        $txRes = $this->actingAs($staff)->get(route('admin.wa-kontrol', ['mode' => 'transaksi']));
        $txRes->assertOk()
            ->assertViewHas('mode', 'transaksi')
            ->assertSee('Rp 75.000')
            ->assertSee('Rp 65.000')
            ->assertSee('Rp 180.000');

        config([
            'services.whatsapp.driver' => 'fonnte',
            'services.whatsapp.enabled' => true,
            'services.whatsapp.bulk_delay_seconds' => 0,
            'services.fonnte.token' => 'test-fonnte-token',
            'services.fonnte.url' => 'https://api.fonnte.com/send',
        ]);

        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $sendRes = $this->actingAs($staff)->post(
            route('admin.wa-kontrol.kirim', "{$d1->id},{$d2->id},{$d3->id}")
        );
        $sendRes->assertRedirect();
        $sendRes->assertSessionHas('success');

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $body = $request->data();

            return ($body['target'] ?? '') === '6281335974917'
                && str_contains((string) ($body['message'] ?? ''), '320.000')
                && str_contains((string) ($body['message'] ?? ''), 'Zakat Fitrah');
        });

        foreach ([$d1, $d2, $d3] as $donasi) {
            $donasi->refresh();
            $this->assertSame('terkirim', $donasi->wa_status);
            $this->assertNotNull($donasi->wa_sent_at);
            $this->assertNull($donasi->wa_error);
        }
    }

    public function test_daily_quota_counts_distinct_donors_and_uses_config_overrides(): void
    {
        $staff = $this->pengumpulanStaff();
        $donorA = $this->createDonor('Donatur A', '081111111111');
        $donorB = $this->createDonor('Donatur B', '082222222222');

        for ($i = 0; $i < 5; $i++) {
            $this->createApprovedDonation($donorA, 50000, JenisDanaEnum::INFAQ, [
                'wa_status' => 'terkirim',
                'wa_sent_at' => now(),
            ]);
        }

        $targetB = $this->createApprovedDonation($donorB, 100000, JenisDanaEnum::ZAKAT_MAAL);

        config([
            'services.whatsapp.driver' => 'fonnte',
            'services.whatsapp.enabled' => true,
            'services.whatsapp.bulk_max_per_day' => 2,
            'services.whatsapp.bulk_delay_seconds' => 0,
            'services.fonnte.token' => 'test-fonnte-token',
            'services.fonnte.url' => 'https://api.fonnte.com/send',
        ]);

        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $res = $this->actingAs($staff)->post(route('admin.wa-kontrol.kirim', (string) $targetB->id));
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $this->assertSame('terkirim', $targetB->fresh()->wa_status);
    }

    public function test_wablas_failure_reports_dynamic_driver_name_and_manual_fallback_marks_sent_when_gateway_disabled(): void
    {
        $staff = $this->pengumpulanStaff();
        $donor = $this->createDonor('Siti Aminah', '081234567890');
        $donasi = $this->createApprovedDonation($donor, 200000, JenisDanaEnum::ZAKAT_MAAL);

        config([
            'services.whatsapp.driver' => 'wablas',
            'services.whatsapp.enabled' => true,
            'services.whatsapp.bulk_delay_seconds' => 0,
            'services.wablas.token' => 'wablas-token',
            'services.wablas.secret' => 'wablas-secret',
            'services.wablas.url' => 'https://example.wablas.test',
        ]);

        Http::fake([
            'https://example.wablas.test/*' => Http::response(['status' => false], 500),
        ]);

        $failRes = $this->actingAs($staff)->post(route('admin.wa-kontrol.kirim', (string) $donasi->id));
        $failRes->assertRedirect();
        $failRes->assertSessionHas('error');

        $donasi->refresh();
        $this->assertSame('gagal', $donasi->wa_status);
        $this->assertStringContainsString('Wablas', (string) $donasi->wa_error);
        $this->assertStringNotContainsString('Fonnte', (string) $donasi->wa_error);

        // Saat gateway nonaktif, kirim otomatis tidak menimpa/error ke gampang & tandai terkirim manual bekerja
        config(['services.whatsapp.enabled' => false]);

        $pageRes = $this->actingAs($staff)->get(route('admin.wa-kontrol'));
        $pageRes->assertOk()
            ->assertSee('WA Web')
            ->assertSee('https://wa.me/6281234567890', false);

        $disabledSend = $this->actingAs($staff)->post(route('admin.wa-kontrol.kirim', (string) $donasi->id));
        $disabledSend->assertRedirect();
        $disabledSend->assertSessionHas('error');

        $markRes = $this->actingAs($staff)->post(route('admin.wa-kontrol.tandai', (string) $donasi->id));
        $markRes->assertRedirect();
        $markRes->assertSessionHas('success');

        $donasi->refresh();
        $this->assertSame('terkirim', $donasi->wa_status);
        $this->assertNotNull($donasi->wa_sent_at);
        $this->assertNull($donasi->wa_error);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'wa_marked_sent',
            'model_type' => Donasi::class,
            'model_id' => $donasi->id,
        ]);
        $this->assertGreaterThanOrEqual(1, AuditLog::where('action', 'wa_marked_sent')->count());
    }
}
