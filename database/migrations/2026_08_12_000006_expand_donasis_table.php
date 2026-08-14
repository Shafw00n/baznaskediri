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
        Schema::table('donasis', function (Blueprint $table) {
            $table->text('catatan')->nullable();
            $table->softDeletes();
        });

        Schema::table('donasis', function (Blueprint $table) {
            $table->index('jenis_dana', 'idx_donasis_jenis_dana');
            $table->index('tanggal', 'idx_donasis_tanggal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('donasis', function (Blueprint $table) {
            $table->dropIndex('idx_donasis_jenis_dana');
            $table->dropIndex('idx_donasis_tanggal');
        });

        Schema::table('donasis', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('catatan');
        });
    }
};