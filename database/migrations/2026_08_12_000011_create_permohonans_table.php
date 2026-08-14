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
        Schema::create('permohonans', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number')->unique();
            $table->string('nik', 16);
            $table->string('nama', 255);
            $table->text('alamat');
            $table->string('no_hp', 20);
            $table->string('email')->nullable();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->json('files')->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('status', ['pending_verifikasi', 'verified', 'approved', 'rejected', 'processed'])
                ->default('pending_verifikasi');
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index('status', 'idx_permohonans_status');
            $table->index('nik', 'idx_permohonans_nik');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permohonans');
    }
};