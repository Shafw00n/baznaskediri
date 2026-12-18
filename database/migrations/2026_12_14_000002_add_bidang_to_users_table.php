<?php

use App\Enums\BidangEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('bidang', 40)->nullable()->after('role')->index('idx_users_bidang');
        });

        // Backfill staf eksisting agar transisi ke RBAC ketat per Bidang tidak mengunci akun yang sudah ada
        $staffRows = DB::table('users')
            ->where('role', RoleEnum::STAFF->value)
            ->get(['id', 'permissions', 'bidang']);

        foreach ($staffRows as $row) {
            $perms = is_string($row->permissions) ? json_decode($row->permissions, true) : $row->permissions;
            $update = [];

            if (! is_array($perms) || $perms === []) {
                $update['bidang'] = $row->bidang ?: BidangEnum::PENGUMPULAN->value;
                $update['permissions'] = json_encode(BidangEnum::PENGUMPULAN->defaultPermissions());
            } else {
                $normalized = PermissionEnum::withImpliedViewPermissions($perms);
                if ($normalized === [PermissionEnum::VIEW_DONASI->value, PermissionEnum::VERIFY_DONASI->value]
                    || $normalized === [PermissionEnum::VERIFY_DONASI->value, PermissionEnum::VIEW_DONASI->value]) {
                    $normalized = BidangEnum::PENGUMPULAN->defaultPermissions();
                    $update['bidang'] = $row->bidang ?: BidangEnum::PENGUMPULAN->value;
                }
                $update['permissions'] = json_encode($normalized);
            }

            if ($update !== []) {
                DB::table('users')->where('id', $row->id)->update($update);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_bidang');
            $table->dropColumn('bidang');
        });
    }
};
