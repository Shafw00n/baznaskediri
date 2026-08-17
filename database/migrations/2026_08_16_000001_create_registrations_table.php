<?php

use App\Enums\StatusRegistrasiEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->enum('tipe', ['muzaki', 'mustahik']);
            $table->enum('kategori', ['perorangan', 'lembaga']);
            $table->json('data');
            $table->enum('status', array_column(StatusRegistrasiEnum::cases(), 'value'))
                ->default(StatusRegistrasiEnum::PENDING_VERIFIKASI->value);
            $table->text('alasan_tolak')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('muzaki_id')->nullable()->constrained('muzakis')->nullOnDelete();
            $table->foreignId('mustahik_id')->nullable()->constrained('mustahiks')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'tipe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};