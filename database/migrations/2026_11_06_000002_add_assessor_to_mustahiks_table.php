<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mustahiks', function (Blueprint $table) {
            $table->foreignId('assessed_by')->nullable()->after('assessed_at')
                ->constrained('users')->nullOnDelete();
            $table->text('assessment_notes')->nullable()->after('assessed_by');
        });
    }

    public function down(): void
    {
        Schema::table('mustahiks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assessed_by');
            $table->dropColumn('assessment_notes');
        });
    }
};
