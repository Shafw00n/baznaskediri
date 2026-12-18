<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mustahiks', function (Blueprint $table) {
            if (! Schema::hasColumn('mustahiks', 'dokumen_persyaratan')) {
                $table->text('dokumen_persyaratan')->nullable()->after('bukti_assessment');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mustahiks', function (Blueprint $table) {
            if (Schema::hasColumn('mustahiks', 'dokumen_persyaratan')) {
                $table->dropColumn('dokumen_persyaratan');
            }
        });
    }
};
