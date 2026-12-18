<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'mustahik_id')) {
                $table->foreignId('mustahik_id')
                    ->nullable()
                    ->after('muzaki_id')
                    ->constrained('mustahiks')
                    ->nullOnDelete();
            }
        });

        Schema::table('registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('registrations', 'user_id')) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->after('mustahik_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            if (Schema::hasColumn('registrations', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'mustahik_id')) {
                $table->dropConstrainedForeignId('mustahik_id');
            }
        });
    }
};
