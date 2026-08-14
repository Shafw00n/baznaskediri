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
            $table->enum('status', ['pending', 'approved', 'rejected'])
                ->default('pending')
                ->after('bukti_file');
            $table->foreignId('verified_by')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('verified_at')
                ->nullable()
                ->after('verified_by');
            $table->text('rejection_reason')
                ->nullable()
                ->after('verified_at');
        });

        Schema::table('penyalurans', function (Blueprint $table) {
            $table->index('status', 'idx_penyalurans_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penyalurans', function (Blueprint $table) {
            $table->dropIndex('idx_penyalurans_status');
        });

        Schema::table('penyalurans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['status', 'verified_at', 'rejection_reason']);
        });
    }
};