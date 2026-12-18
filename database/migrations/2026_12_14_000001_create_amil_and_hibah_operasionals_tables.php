<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amil_operasionals', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal');
            $table->string('uraian', 500);
            $table->string('penerima', 255);
            $table->string('sumber_amil', 20); // ZAKAT | INFAK
            $table->string('kategori_sdm', 20); // SDM | Non SDM
            $table->decimal('nominal', 15, 2);
            $table->text('keterangan')->nullable();
            $table->string('bukti_file')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tanggal', 'sumber_amil', 'kategori_sdm'], 'idx_amil_ops_tgl_sumber_sdm');
        });

        Schema::create('hibah_operasionals', function (Blueprint $table): void {
            $table->id();
            $table->string('jenis_transaksi', 20); // kas_masuk | kas_keluar
            $table->string('sumber_dana', 30)->default('HIBAH'); // HIBAH | APBD
            $table->date('tanggal');
            $table->string('kategori_kegiatan', 150)->nullable();
            $table->string('sub_kegiatan', 150)->nullable();
            $table->string('uraian', 500);
            $table->string('nama_penerima', 255)->nullable();
            $table->decimal('nominal', 15, 2);
            $table->string('kategori_sdm', 20)->nullable(); // SDM | NON SDM (untuk kas_keluar)
            $table->text('keterangan')->nullable();
            $table->string('bukti_file')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tanggal', 'jenis_transaksi', 'kategori_sdm'], 'idx_hibah_ops_tgl_jenis_sdm');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hibah_operasionals');
        Schema::dropIfExists('amil_operasionals');
    }
};
