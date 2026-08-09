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
        Schema::create('donasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('muzaki_id')->constrained()->onDelete('cascade');
            $table->decimal('jumlah', 15, 2);
            $table->enum('jenis_dana', ['zakat', 'infaq', 'sedekah'])->default('zakat');
            $table->date('tanggal');
            $table->string('metode')->nullable();
            $table->string('bukti_file')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donasis');
    }
};
