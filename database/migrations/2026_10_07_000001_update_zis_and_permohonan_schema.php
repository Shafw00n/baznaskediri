<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Modify donasis.jenis_dana to varchar(50)
        DB::statement("ALTER TABLE donasis MODIFY COLUMN jenis_dana VARCHAR(50) NOT NULL DEFAULT 'zakat_maal'");

        // 2. Modify penyalurans.sumber_dana to varchar(50)
        DB::statement("ALTER TABLE penyalurans MODIFY COLUMN sumber_dana VARCHAR(50) NOT NULL DEFAULT 'zakat'");

        // 3. Add nominal columns to permohonans
        Schema::table('permohonans', function (Blueprint $table) {
            if (!Schema::hasColumn('permohonans', 'nominal_pengajuan')) {
                $table->decimal('nominal_pengajuan', 15, 2)->nullable()->after('program_id');
            }
            if (!Schema::hasColumn('permohonans', 'nominal_disetujui')) {
                $table->decimal('nominal_disetujui', 15, 2)->nullable()->after('nominal_pengajuan');
            }
        });

        // 4. Add npwz / no_registrasi to muzakis if not exists
        Schema::table('muzakis', function (Blueprint $table) {
            if (!Schema::hasColumn('muzakis', 'npwz')) {
                $table->string('npwz', 50)->nullable()->unique()->after('npwp');
            }
            if (!Schema::hasColumn('muzakis', 'no_registrasi')) {
                $table->string('no_registrasi', 50)->nullable()->unique()->after('id');
            }
        });

        // 5. Add nrm to mustahiks if not exists
        Schema::table('mustahiks', function (Blueprint $table) {
            if (!Schema::hasColumn('mustahiks', 'nrm')) {
                $table->string('nrm', 50)->nullable()->unique()->after('id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permohonans', function (Blueprint $table) {
            $table->dropColumn(['nominal_pengajuan', 'nominal_disetujui']);
        });

        Schema::table('muzakis', function (Blueprint $table) {
            $table->dropColumn(['npwz', 'no_registrasi']);
        });

        Schema::table('mustahiks', function (Blueprint $table) {
            $table->dropColumn(['nrm']);
        });
    }
};
