<?php

namespace Database\Seeders;

use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\RoleEnum;
use App\Models\Donasi;
use App\Models\Muzaki;
use App\Models\User;
use App\Support\PiiCrypto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MuzakiUpzSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Buat data Muzaki UPZ
        $muzaki = Muzaki::whereEmail('muzaki.upz@gmail.com')->first() ?? new Muzaki();
        $muzaki->fill([
            'email' => 'muzaki.upz@gmail.com',
            'nama' => 'Drs. H. Ahmad Fauzi, M.Pd',
            'npwz' => '357130010000088',
            'jenis' => JenisMuzakiEnum::INDIVIDU,
            'nik' => '3571011203850001',
            'nip' => '198503122010011002',
            'npwp' => '123456789012345',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Dhoho No. 45, Semampir, Kota Kediri',
            'alamat_rumah' => 'Jl. Dhoho No. 45, Semampir, Kota Kediri',
            'lembaga_instansi' => 'Dinas Pendidikan Kota Kediri (UPZ)',
            'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '1985-03-12',
            'jenis_kelamin' => 'L',
            'is_active' => true,
        ]);
        $muzaki->save();

        // 2. Buat akun User Muzaki UPZ
        $user = User::updateOrCreate(
            ['email' => 'muzaki.upz@gmail.com'],
            [
                'name' => 'Drs. H. Ahmad Fauzi, M.Pd',
                'password' => Hash::make('password123'),
                'role' => RoleEnum::MUZAKI_UPZ,
                'muzaki_id' => $muzaki->id,
                'is_active' => true,
            ]
        );

        // Ambil admin/staff pertama untuk verifier sampel jika ada
        $admin = User::whereIn('role', [RoleEnum::SUPERADMIN, RoleEnum::ADMIN])->first();

        // 3. Tambahkan beberapa data riwayat donasi kas masuk sampel
        Donasi::firstOrCreate(
            [
                'muzaki_id' => $muzaki->id,
                'tanggal' => '2026-09-15',
                'jenis_dana' => JenisDanaEnum::ZAKAT_MAAL,
            ],
            [
                'jumlah' => 2500000,
                'metode' => 'transfer',
                'status' => DonationStatusEnum::APPROVED,
                'catatan' => 'Zakat Maal penghasilan ASN Dinas Pendidikan',
                'verified_by' => $admin?->id,
                'verified_at' => '2026-09-15 10:30:00',
            ]
        );

        Donasi::firstOrCreate(
            [
                'muzaki_id' => $muzaki->id,
                'tanggal' => '2026-09-28',
                'jenis_dana' => JenisDanaEnum::IST,
            ],
            [
                'jumlah' => 500000,
                'metode' => 'transfer',
                'status' => DonationStatusEnum::APPROVED,
                'catatan' => 'Infaq terikat program Kediri Cerdas (beasiswa dhuafa)',
                'verified_by' => $admin?->id,
                'verified_at' => '2026-09-28 14:15:00',
            ]
        );

        Donasi::firstOrCreate(
            [
                'muzaki_id' => $muzaki->id,
                'tanggal' => '2026-10-02',
                'jenis_dana' => JenisDanaEnum::ZAKAT_FITRAH,
            ],
            [
                'jumlah' => 180000,
                'metode' => 'qris',
                'status' => DonationStatusEnum::APPROVED,
                'catatan' => 'Zakat Fitrah 4 jiwa keluarga',
                'verified_by' => $admin?->id,
                'verified_at' => '2026-10-02 09:00:00',
            ]
        );

        Donasi::firstOrCreate(
            [
                'muzaki_id' => $muzaki->id,
                'tanggal' => '2026-10-08',
                'jenis_dana' => JenisDanaEnum::ISTT,
            ],
            [
                'jumlah' => 250000,
                'metode' => 'transfer',
                'status' => DonationStatusEnum::PENDING,
                'catatan' => 'Sedekah umum via UPZ kantor',
            ]
        );

        $this->command?->info("Akun Muzaki UPZ berhasil dibuat: {$user->email} (password: password123)");
    }
}
