<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add muzaki_id FK on users table (links User account to Muzaki record)
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'muzaki_id')) {
                $table->foreignId('muzaki_id')->nullable()->after('amil_tipe')
                    ->constrained('muzakis')->nullOnDelete();
            }
        });

        // 2. Add NIP and lembaga_instansi to muzakis table
        Schema::table('muzakis', function (Blueprint $table) {
            if (!Schema::hasColumn('muzakis', 'nip')) {
                $table->string('nip', 30)->nullable()->after('nik');
            }
            if (!Schema::hasColumn('muzakis', 'lembaga_instansi')) {
                $table->string('lembaga_instansi', 255)->nullable()->after('alamat_kerja');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'muzaki_id')) {
                $table->dropConstrainedForeignId('muzaki_id');
            }
        });

        Schema::table('muzakis', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('muzakis', 'nip')) {
                $columns[] = 'nip';
            }
            if (Schema::hasColumn('muzakis', 'lembaga_instansi')) {
                $columns[] = 'lembaga_instansi';
            }
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
