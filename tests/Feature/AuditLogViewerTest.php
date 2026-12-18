<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\AuditLog;
use App\Models\LandingPageSetting;
use App\Models\Mustahik;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogViewerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_superadmin_can_access_audit_logs_and_export(): void
    {
        $superadmin = User::factory()->create(['role' => RoleEnum::SUPERADMIN, 'is_active' => true]);
        $admin = User::factory()->create(['role' => RoleEnum::ADMIN, 'is_active' => true]);
        $staff = User::factory()->create(['role' => RoleEnum::STAFF, 'is_active' => true]);
        $upz = User::factory()->create(['role' => RoleEnum::MUZAKI_UPZ, 'is_active' => true]);
        $mustahikUser = User::factory()->create(['role' => RoleEnum::MUSTAHIK, 'is_active' => true]);

        foreach ([$admin, $staff, $upz, $mustahikUser] as $nonSuperadmin) {
            $this->actingAs($nonSuperadmin)
                ->get(route('admin.audit-logs.index'))
                ->assertForbidden();

            $this->actingAs($nonSuperadmin)
                ->get(route('admin.audit-logs.export'))
                ->assertForbidden();
        }

        // Sidebar link must not appear for ordinary admin
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.audit-logs.index'));

        // Superadmin sees both index, sidebar link, and export
        $this->actingAs($superadmin)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('Audit Log Perubahan Data')
            ->assertSee(route('admin.audit-logs.index'));

        $this->actingAs($superadmin)
            ->get(route('admin.audit-logs.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_audit_log_records_before_after_diff_delete_restore_and_redacts_pii(): void
    {
        $superadmin = User::factory()->create(['role' => RoleEnum::SUPERADMIN, 'is_active' => true]);
        $this->actingAs($superadmin);

        // 1. Mustahik update captures before -> after & redacts PII
        $mustahik = Mustahik::create([
            'nama' => 'Budi Santoso',
            'nik' => '3571011203850044',
            'no_hp' => '081234567844',
            'kategori' => 'miskin',
            'status' => 'aktif',
        ]);

        $mustahik->update([
            'nama' => 'Budi Santoso Baru',
            'kategori' => 'fakir',
            'no_hp' => '081234567899',
        ]);

        $updateLog = AuditLog::where('model_type', Mustahik::class)
            ->where('model_id', $mustahik->id)
            ->where('action', 'updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($updateLog);
        $this->assertSame('Budi Santoso', $updateLog->changes['before']['nama']);
        $this->assertSame('Budi Santoso Baru', $updateLog->changes['after']['nama']);
        $this->assertSame('miskin', $updateLog->changes['before']['kategori']);
        $this->assertSame('fakir', $updateLog->changes['after']['kategori']);
        $this->assertSame('[TERENKRIPSI]', $updateLog->changes['before']['no_hp']);
        $this->assertSame('[TERENKRIPSI]', $updateLog->changes['after']['no_hp']);

        // 2. Soft delete and restore are logged
        $mustahik->delete();
        $deleteLog = AuditLog::where('model_type', Mustahik::class)
            ->where('model_id', $mustahik->id)
            ->where('action', 'deleted')
            ->latest('id')
            ->first();
        $this->assertNotNull($deleteLog);

        $mustahik->restore();
        $restoreLog = AuditLog::where('model_type', Mustahik::class)
            ->where('model_id', $mustahik->id)
            ->where('action', 'restored')
            ->latest('id')
            ->first();
        $this->assertNotNull($restoreLog);

        // 3. Program & LandingPageSetting are audited on changes only
        $program = Program::create([
            'nama' => 'Kediri Sehat',
            'status' => 'aktif',
        ]);
        $program->update(['status' => 'nonaktif']);

        $programLog = AuditLog::where('model_type', Program::class)
            ->where('model_id', $program->id)
            ->where('action', 'updated')
            ->latest('id')
            ->first();
        $this->assertNotNull($programLog);
        $this->assertSame('aktif', $programLog->changes['before']['status']);
        $this->assertSame('nonaktif', $programLog->changes['after']['status']);

        $setting = LandingPageSetting::create([
            'key' => 'hero_title',
            'group' => 'hero',
            'label' => 'Judul Hero',
            'type' => 'text',
            'value' => 'Judul Lama',
            'sort_order' => 1,
        ]);
        LandingPageSetting::batchUpdate(['hero_title' => 'Judul Baru']);
        // Calling batchUpdate with identical value should NOT create extra update log
        $countBeforeSame = AuditLog::where('model_type', LandingPageSetting::class)->where('action', 'updated')->count();
        LandingPageSetting::batchUpdate(['hero_title' => 'Judul Baru']);
        $countAfterSame = AuditLog::where('model_type', LandingPageSetting::class)->where('action', 'updated')->count();
        $this->assertSame($countBeforeSame, $countAfterSame);

        $settingLog = AuditLog::where('model_type', LandingPageSetting::class)
            ->where('model_id', $setting->id)
            ->where('action', 'updated')
            ->latest('id')
            ->first();
        $this->assertNotNull($settingLog);
        $this->assertSame('Judul Lama', $settingLog->changes['before']['value']);
        $this->assertSame('Judul Baru', $settingLog->changes['after']['value']);

        // 4. Filter by model_type & action works cleanly in Superadmin AuditLog page
        $this->get(route('admin.audit-logs.index', [
            'model_type' => Mustahik::class,
            'action' => 'updated',
            'q' => 'Budi Santoso Baru',
        ]))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Budi Santoso Baru')
            ->assertSee('miskin')
            ->assertSee('fakir')
            ->assertSee('[TERENKRIPSI]')
            ->assertSee('Data Mustahik');

        $csvResponse = $this->get(route('admin.audit-logs.export', [
            'model_type' => Program::class,
            'action' => 'updated',
        ]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('Program Bantuan', $csvContent);
        $this->assertStringContainsString('aktif -> nonaktif', $csvContent);
    }

    public function test_amil_update_records_before_and_after_permission_changes(): void
    {
        $superadmin = User::factory()->create(['role' => RoleEnum::SUPERADMIN, 'is_active' => true]);
        $staff = User::factory()->create([
            'name' => 'Amil Staff',
            'email' => 'staff.audit@example.com',
            'role' => RoleEnum::STAFF,
            'amil_tipe' => 'baznas',
            'is_active' => true,
            'permissions' => [],
        ]);

        $this->actingAs($superadmin)
            ->put(route('amils.update', $staff), [
                'name' => 'Amil Staff Updated',
                'email' => 'staff.audit@example.com',
                'amil_tipe' => 'upz',
                'is_active' => '1',
                'permissions' => ['create_program'],
            ])
            ->assertRedirect(route('amils.index'));

        $log = AuditLog::where('model_type', User::class)
            ->where('model_id', $staff->id)
            ->where('action', 'amil_updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('Amil Staff', $log->changes['before']['name']);
        $this->assertSame('Amil Staff Updated', $log->changes['after']['name']);
        $this->assertSame('baznas', $log->changes['before']['amil_tipe']);
        $this->assertSame('upz', $log->changes['after']['amil_tipe']);
        $this->assertSame([], $log->changes['before']['permissions']);
        $this->assertSame(['create_program', 'view_programs'], $log->changes['after']['permissions']);
    }
}
