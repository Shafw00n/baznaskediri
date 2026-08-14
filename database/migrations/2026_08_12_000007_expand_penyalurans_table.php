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
        Schema::table('penyalurans', function (Blueprint $table) {
            $table->string('kategori_program')->nullable();
            $table->enum('sumber_dana', ['zakat', 'infaq', 'sedekah', 'lainnya'])
                ->default('zakat');
            $table->string('asnaf', 100)->nullable();
            $table->foreignId('program_id')
                ->nullable()
                ->after('mustahik_id')
                ->constrained('programs')
                ->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->softDeletes();
        });

        Schema::table('penyalurans', function (Blueprint $table) {
            $table->index('tanggal', 'idx_penyalurans_tanggal');
            $table->index('sumber_dana', 'idx_penyalurans_sumber_dana');
            $table->index('program_id', 'idx_penyalurans_program_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penyalurans', function (Blueprint $table) {
            $table->dropIndex('idx_penyalurans_tanggal');
            $table->dropIndex('idx_penyalurans_sumber_dana');
            $table->dropIndex('idx_penyalurans_program_id');
        });

        Schema::table('penyalurans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_id');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'kategori_program',
                'sumber_dana',
                'asnaf',
                'keterangan',
            ]);
        });
    }
};