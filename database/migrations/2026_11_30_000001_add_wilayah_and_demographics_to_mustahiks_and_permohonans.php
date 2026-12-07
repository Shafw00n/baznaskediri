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
        Schema::table('mustahiks', function (Blueprint $table) {
            $table->string('kecamatan', 50)->nullable()->after('alamat');
            $table->string('kelurahan', 50)->nullable()->after('kecamatan');
            $table->string('rt', 10)->nullable()->after('kelurahan');
            $table->string('rw', 10)->nullable()->after('rt');
            $table->string('kode_pos', 10)->nullable()->after('rw');
            $table->string('jenis_kelamin', 15)->nullable()->after('kode_pos'); // 'LAKI-LAKI' / 'PEREMPUAN'
            $table->string('tempat_lahir', 100)->nullable()->after('jenis_kelamin');
            $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            $table->string('pekerjaan', 100)->nullable()->after('tanggal_lahir');
            $table->string('penanggung_jawab', 255)->nullable()->after('pekerjaan');

            $table->index('kecamatan', 'idx_mustahiks_kecamatan');
            $table->index('kelurahan', 'idx_mustahiks_kelurahan');
            $table->index(['kecamatan', 'kelurahan'], 'idx_mustahiks_kec_kel');
        });

        Schema::table('permohonans', function (Blueprint $table) {
            $table->string('kecamatan', 50)->nullable()->after('alamat');
            $table->string('kelurahan', 50)->nullable()->after('kecamatan');
            $table->string('rt', 10)->nullable()->after('kelurahan');
            $table->string('rw', 10)->nullable()->after('rt');
            $table->string('kode_pos', 10)->nullable()->after('rw');
            $table->string('jenis_kelamin', 15)->nullable()->after('kode_pos');

            $table->index('kecamatan', 'idx_permohonans_kecamatan');
            $table->index('kelurahan', 'idx_permohonans_kelurahan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permohonans', function (Blueprint $table) {
            $table->dropIndex('idx_permohonans_kecamatan');
            $table->dropIndex('idx_permohonans_kelurahan');
            $table->dropColumn(['kecamatan', 'kelurahan', 'rt', 'rw', 'kode_pos', 'jenis_kelamin']);
        });

        Schema::table('mustahiks', function (Blueprint $table) {
            $table->dropIndex('idx_mustahiks_kecamatan');
            $table->dropIndex('idx_mustahiks_kelurahan');
            $table->dropIndex('idx_mustahiks_kec_kel');
            $table->dropColumn([
                'kecamatan', 'kelurahan', 'rt', 'rw', 'kode_pos',
                'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
                'pekerjaan', 'penanggung_jawab',
            ]);
        });
    }
};
