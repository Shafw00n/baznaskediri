<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->text('ketentuan')->nullable()->after('informasi_lengkap');
            $table->text('persyaratan')->nullable()->after('ketentuan');
            $table->json('dokumen_tambahan')->nullable()->after('persyaratan');
            $table->boolean('is_recurring')->default(false)->after('dokumen_tambahan');
            $table->decimal('nominal_referensi', 15, 2)->nullable()->after('is_recurring');
        });

        Schema::table('permohonan_files', function (Blueprint $table) {
            $table->string('file_type', 50)->change();
        });
    }

    public function down(): void
    {
        DB::table('permohonan_files')
            ->whereNotIn('file_type', ['surat_permohonan', 'sktm', 'ktp', 'kk', 'dokumen_lainnya'])
            ->update(['file_type' => 'dokumen_lainnya']);

        Schema::table('permohonan_files', function (Blueprint $table) {
            $table->enum('file_type', ['surat_permohonan', 'sktm', 'ktp', 'kk', 'dokumen_lainnya'])->change();
        });

        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn([
                'ketentuan',
                'persyaratan',
                'dokumen_tambahan',
                'is_recurring',
                'nominal_referensi',
            ]);
        });
    }
};
