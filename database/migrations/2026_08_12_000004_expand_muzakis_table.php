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
        Schema::table('muzakis', function (Blueprint $table) {
            $table->string('npwp', 20)->nullable()->unique();
            $table->string('nik', 16)->nullable()->unique();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->text('alamat_rumah')->nullable();
            $table->text('alamat_kerja')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('email')->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->softDeletes();
        });

        Schema::table('muzakis', function (Blueprint $table) {
            $table->index('nama', 'idx_muzakis_nama');
            $table->index('jenis', 'idx_muzakis_jenis');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('muzakis', function (Blueprint $table) {
            $table->dropIndex('idx_muzakis_nama');
            $table->dropIndex('idx_muzakis_jenis');
        });

        Schema::table('muzakis', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'npwp',
                'nik',
                'tempat_lahir',
                'tanggal_lahir',
                'jenis_kelamin',
                'alamat_rumah',
                'alamat_kerja',
                'no_hp',
                'email',
                'is_active',
            ]);
        });
    }
};