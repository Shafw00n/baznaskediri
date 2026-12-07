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
            $table->foreignId('batch_id')
                ->nullable()
                ->after('created_by')
                ->constrained('donasi_batches')
                ->nullOnDelete();
            $table->string('periode', 20)
                ->nullable()
                ->after('tanggal');
        });

        Schema::table('donasis', function (Blueprint $table) {
            $table->index('batch_id', 'idx_donasis_batch_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('donasis', function (Blueprint $table) {
            $table->dropIndex('idx_donasis_batch_id');
        });

        Schema::table('donasis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_id');
            $table->dropColumn('periode');
        });
    }
};
