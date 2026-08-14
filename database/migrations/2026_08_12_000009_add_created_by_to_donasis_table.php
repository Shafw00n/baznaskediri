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
            $table->foreignId('created_by')
                ->nullable()
                ->after('muzaki_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('donasis', function (Blueprint $table) {
            $table->index('created_by', 'idx_donasis_created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('donasis', function (Blueprint $table) {
            $table->dropIndex('idx_donasis_created_by');
        });

        Schema::table('donasis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
    }
};