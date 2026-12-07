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
        Schema::create('donasi_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('muzaki_upz_id')
                ->nullable()
                ->constrained('muzakis')
                ->nullOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_hash', 64);
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('total_transactions')->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->enum('status', ['pending', 'partial', 'approved', 'rejected'])
                ->default('pending');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('file_hash', 'idx_donasi_batches_file_hash');
            $table->index('status', 'idx_donasi_batches_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donasi_batches');
    }
};
