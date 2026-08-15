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
        Schema::table('mustahiks', function (Blueprint $table) {
            $table->timestamp('assessed_at')->nullable();
            $table->json('bukti_assessment')->nullable();
        });

        Schema::create('mustahik_program', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mustahik_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['mustahik_id', 'program_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mustahik_program');

        Schema::table('mustahiks', function (Blueprint $table) {
            $table->dropColumn(['assessed_at', 'bukti_assessment']);
        });
    }
};