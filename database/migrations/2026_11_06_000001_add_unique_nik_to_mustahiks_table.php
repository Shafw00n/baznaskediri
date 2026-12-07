<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('mustahiks')
            ->whereNull('nrm')
            ->orderBy('id')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $tanggal = $row->created_at
                        ? Carbon::parse($row->created_at)->format('ymd')
                        : now()->format('ymd');

                    DB::table('mustahiks')
                        ->where('id', $row->id)
                        ->update([
                            'nrm' => '3571300' . $tanggal . str_pad((string) $row->id, 4, '0', STR_PAD_LEFT),
                        ]);
                }
            });

        Schema::table('mustahiks', function (Blueprint $table) {
            $table->unique('nik', 'mustahiks_nik_unique');
        });
    }

    public function down(): void
    {
        Schema::table('mustahiks', function (Blueprint $table) {
            $table->dropUnique('mustahiks_nik_unique');
        });
    }
};
