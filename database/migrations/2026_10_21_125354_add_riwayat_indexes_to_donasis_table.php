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
            $table->index(['muzaki_id', 'tanggal'], 'idx_donasis_muzaki_tanggal');
            $table->index(['muzaki_id', 'status'], 'idx_donasis_muzaki_status');
            $table->index(['status', 'metode'], 'idx_donasis_status_metode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('donasis', function (Blueprint $table) {
            $table->dropIndex('idx_donasis_muzaki_tanggal');
            $table->dropIndex('idx_donasis_muzaki_status');
            $table->dropIndex('idx_donasis_status_metode');
        });
    }
};
