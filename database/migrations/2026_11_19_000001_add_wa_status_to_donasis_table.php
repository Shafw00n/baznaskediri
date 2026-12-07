<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donasis', function (Blueprint $table) {
            $table->string('wa_status', 20)->nullable()->after('catatan');
            $table->timestamp('wa_sent_at')->nullable()->after('wa_status');
            $table->text('wa_error')->nullable()->after('wa_sent_at');
            $table->index('wa_status');
            $table->index('wa_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('donasis', function (Blueprint $table) {
            $table->dropIndex(['wa_status']);
            $table->dropIndex(['wa_sent_at']);
            $table->dropColumn(['wa_status', 'wa_sent_at', 'wa_error']);
        });
    }
};
