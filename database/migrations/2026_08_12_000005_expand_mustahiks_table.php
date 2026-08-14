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
            $table->tinyInteger('desil')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('nik', 16)->nullable();
            $table->text('keterangan')->nullable();
            $table->softDeletes();
        });

        Schema::table('mustahiks', function (Blueprint $table) {
            $table->index('kategori', 'idx_mustahiks_kategori');
            $table->index('status', 'idx_mustahiks_status');
            $table->index('desil', 'idx_mustahiks_desil');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mustahiks', function (Blueprint $table) {
            $table->dropIndex('idx_mustahiks_kategori');
            $table->dropIndex('idx_mustahiks_status');
            $table->dropIndex('idx_mustahiks_desil');
        });

        Schema::table('mustahiks', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['desil', 'no_hp', 'email', 'nik', 'keterangan']);
        });
    }
};