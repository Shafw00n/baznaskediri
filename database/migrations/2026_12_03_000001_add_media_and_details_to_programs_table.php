<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('nama');
            $table->text('informasi_lengkap')->nullable()->after('deskripsi');
            $table->string('gambar_path')->nullable()->after('informasi_lengkap');
            $table->string('video_path')->nullable()->after('gambar_path');
            $table->string('video_url')->nullable()->after('video_path');
        });

        // Backfill slug untuk program yang sudah ada
        $programs = DB::table('programs')->select('id', 'nama')->get();
        foreach ($programs as $program) {
            $base = Str::slug($program->nama) ?: 'program-' . $program->id;
            $slug = $base;
            $i = 1;
            while (DB::table('programs')->where('slug', $slug)->where('id', '!=', $program->id)->exists()) {
                $slug = $base . '-' . $i++;
            }
            DB::table('programs')->where('id', $program->id)->update(['slug' => $slug]);
        }
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn([
                'slug',
                'informasi_lengkap',
                'gambar_path',
                'video_path',
                'video_url',
            ]);
        });
    }
};
