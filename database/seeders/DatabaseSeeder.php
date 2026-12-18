<?php

namespace Database\Seeders;

use App\Enums\BidangEnum;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed master data first
        $this->call(LookupValueSeeder::class);
        $this->call(ProgramBaznasSeeder::class);

        // Akun staff development (tetap aman: bukan admin).
        User::firstOrCreate(
            ['email' => env('STAFF_EMAIL', 'staff@example.com')],
            [
                'name' => env('STAFF_NAME', 'Staff BAZNAS'),
                'password' => Hash::make(env('STAFF_PASSWORD', 'password')),
                'role' => User::ROLE_STAFF,
                'bidang' => BidangEnum::PENGUMPULAN->value,
                'permissions' => BidangEnum::PENGUMPULAN->defaultPermissions(),
            ]
        );

        // Akun admin development — gunakan variabel lingkungan, jangan hardcode di UI.
        User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@example.com')],
            [
                'name' => env('ADMIN_NAME', 'Admin BAZNAS Kota Kediri'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
                'role' => User::ROLE_SUPERADMIN,
            ]
        );

        // Akun verifikator (staff Bidang Pengumpulan) — PRD 4.5.
        User::updateOrCreate(
            ['email' => env('VERIFIER_EMAIL', 'verifier@example.com')],
            [
                'name' => env('VERIFIER_NAME', 'Verifikator BAZNAS'),
                'password' => Hash::make(env('VERIFIER_PASSWORD', 'password')),
                'role' => User::ROLE_STAFF,
                'bidang' => BidangEnum::PENGUMPULAN->value,
                'permissions' => BidangEnum::PENGUMPULAN->defaultPermissions(),
            ]
        );
    }
}