<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_masuks', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('no_agenda')->nullable()->index();
            $table->string('status_proses', 20)->default('SUDAH')->index();
            $table->date('tanggal_penerimaan')->nullable()->index();
            $table->string('no_surat', 150)->nullable();
            $table->date('tanggal_surat')->nullable();
            $table->string('asal_surat', 255);
            $table->string('perihal', 500);
            $table->text('keterangan_disposisi')->nullable();
            $table->string('no_hp', 100)->nullable();
            $table->string('jam_pengajuan', 20)->nullable();
            $table->string('yang_mengajukan', 255)->nullable();
            $table->string('link_berkas', 1000)->nullable();
            $table->string('berkas_file', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('surat_keluars', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('no_agenda')->nullable()->index();
            $table->string('status_proses', 20)->default('SUDAH')->index();
            $table->string('no_surat', 150)->index();
            $table->date('tanggal_surat_keluar')->nullable()->index();
            $table->string('tujuan', 255);
            $table->string('perihal', 500);
            $table->string('link_berkas', 1000)->nullable();
            $table->string('berkas_file', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('surat_permohonans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->nullable()->unique()->constrained('permohonans')->nullOnDelete();
            $table->foreignId('mustahik_id')->nullable()->constrained('mustahiks')->nullOnDelete();
            $table->string('no_proposal', 50)->nullable()->index();
            $table->string('status_selesai', 20)->default('BELUM')->index();
            $table->string('kategori_proposal', 30)->default('PERORANGAN')->index();
            $table->string('jenis_proposal', 255)->nullable();
            $table->string('program_nama', 120)->nullable()->index();
            $table->date('tanggal_masuk')->nullable()->index();
            $table->string('jam_pengajuan', 20)->nullable();
            $table->string('nama_instansi', 255)->nullable();
            $table->string('pimpinan_organisasi', 255)->nullable();
            $table->string('nama_pemohon', 255)->nullable();
            $table->string('nama_diusulkan', 255);
            $table->text('nik')->nullable();
            $table->string('nik_hash', 64)->nullable()->index();
            $table->string('ttl', 150)->nullable();
            $table->text('alamat')->nullable();
            $table->string('rt', 15)->nullable();
            $table->string('rw', 15)->nullable();
            $table->string('kelurahan', 120)->nullable();
            $table->string('kecamatan', 120)->nullable();
            $table->text('alamat_lengkap')->nullable();
            $table->string('pekerjaan', 150)->nullable();
            $table->text('no_hp')->nullable();
            $table->string('no_hp_hash', 64)->nullable()->index();
            $table->decimal('nominal', 15, 2)->nullable();
            $table->string('keterangan', 100)->default('In Progress')->index();
            $table->string('tanggal_realisasi', 120)->nullable();
            $table->string('link_berkas', 1000)->nullable();
            $table->string('berkas_file', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('asets', function (Blueprint $table) {
            $table->id();
            $table->string('no_urut', 10)->index();
            $table->string('no_aset', 100)->unique();
            $table->string('nama_barang', 255);
            $table->string('merk_barang', 255)->nullable();
            $table->string('nama_toko', 255)->nullable();
            $table->string('kategori_aset_kode', 10)->index();
            $table->string('kategori_aset', 100);
            $table->string('kelompok_barang_kode', 10);
            $table->string('kelompok_barang', 100);
            $table->string('jenis_barang_kode', 10);
            $table->string('jenis_barang', 100);
            $table->string('type_barang_kode', 20);
            $table->string('golongan_barang', 150);
            $table->string('sumber_dana_kode', 20);
            $table->string('sumber_dana', 120);
            $table->decimal('harga', 15, 2)->default(0);
            $table->date('tanggal_pembelian')->nullable();
            $table->unsignedSmallInteger('tahun')->index();
            $table->string('kondisi', 50)->default('Baik')->index();
            $table->string('penanggung_jawab', 255)->nullable();
            $table->string('bukti_kwitansi_link', 1000)->nullable();
            $table->string('bukti_kwitansi_file', 500)->nullable();
            $table->string('surat_pj_link', 1000)->nullable();
            $table->string('surat_pj_file', 500)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asets');
        Schema::dropIfExists('surat_permohonans');
        Schema::dropIfExists('surat_keluars');
        Schema::dropIfExists('surat_masuks');
    }
};
