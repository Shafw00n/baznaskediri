<?php

namespace Tests\Feature;

use App\Enums\DonationStatusEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPermohonanEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use App\Services\MidtransService;
use Database\Seeders\LandingPageSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class LayananUtamaTransaksiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function staff(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_STAFF,
            'permissions' => [
                PermissionEnum::VIEW_DONASI->value,
                PermissionEnum::CREATE_DONASI->value,
                PermissionEnum::VIEW_PENYALURAN->value,
                PermissionEnum::CREATE_PENYALURAN->value,
            ],
        ]);
    }

    private function muzakiUpzUser(): array
    {
        $muzaki = Muzaki::create([
            'nama' => 'UPZ Dinas Pendidikan',
            'jenis' => 'lembaga',
            'npwz' => '357130010000999',
            'email' => 'upz.disdik@kediri.go.id',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'role' => RoleEnum::MUZAKI_UPZ,
            'muzaki_id' => $muzaki->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        return [$user, $muzaki];
    }

    public function test_public_bayar_zis_records_donation_and_creates_muzaki(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');

        $response = $this->post(route('public.bayar-zis.store'), [
            'jenis_dana' => 'zakat_maal',
            'jumlah' => 250000,
            'metode' => 'transfer',
            'nama' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'email' => 'budi@example.com',
            'alamat' => 'Jl. Dhoho No. 1, Kediri',
            'bukti_file' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $donasi = Donasi::latest('id')->first();
        $this->assertNotNull($donasi);
        $response->assertRedirect($donasi->successUrl());

        $this->assertDatabaseHas('muzakis', [
            'nama' => 'Budi Santoso',
            'no_hp_hash' => \App\Support\PiiCrypto::hashPhone('081234567890'),
        ]);
        $this->assertSame('081234567890', $donasi->muzaki->no_hp);
        $this->assertSame(250000.0, (float) $donasi->jumlah);
    }

    public function test_public_registrasi_and_admin_approval_converts_to_mustahik(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');

        // Perorangan tanpa akun sudah dihapus dan diarahkan ke portal masing-masing
        $this->get(route('public.registrasi.form', ['tipe' => 'mustahik', 'kategori' => 'perorangan']))
            ->assertRedirect(route('portal-mustahik.register'));
        $this->get(route('public.registrasi.form', ['tipe' => 'muzaki', 'kategori' => 'perorangan']))
            ->assertRedirect(route('muzaki-upz.register', ['kategori' => 'perorangan']));
        $this->get(route('public.registrasi.form', ['tipe' => 'muzaki', 'kategori' => 'lembaga']))
            ->assertRedirect(route('muzaki-upz.register', ['kategori' => 'lembaga']));

        $response = $this->post(route('public.registrasi.store'), [
            'tipe' => 'mustahik',
            'kategori' => 'lembaga',
            'nama_lembaga' => 'Yayasan Yatim Kediri',
            'nama_pimpinan' => 'Siti Rohmah',
            'nik' => '3571015001800001',
            'alamat' => 'Jl. Mojoroto Gg. II',
            'no_hp' => '081298765432',
            'email' => 'yayasan.yatim@example.com',
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'kk' => UploadedFile::fake()->image('kk.jpg'),
            'sktm' => UploadedFile::fake()->image('sktm.jpg'),
            'accept_terms' => '1',
        ]);

        $reg = Registration::latest('id')->first();
        $this->assertNotNull($reg);
        $this->assertNotNull($reg->terms_accepted_at);
        $response->assertRedirect(route('public.registrasi.track', $reg->kode));
        $this->assertSame(StatusRegistrasiEnum::PENDING_VERIFIKASI, $reg->status);

        $admin = $this->admin();
        $verifyRes = $this->actingAs($admin)->post(route('verifikasi.registrasi.verify', $reg), [
            'decision' => 'approved',
        ]);
        $verifyRes->assertRedirect(route('verifikasi.registrasi.show', $reg));

        $reg->refresh();
        $this->assertSame(StatusRegistrasiEnum::APPROVED, $reg->status);
        $this->assertNotNull($reg->mustahik_id);
        $this->assertDatabaseHas('mustahiks', [
            'id' => $reg->mustahik_id,
            'nik_hash' => \App\Support\PiiCrypto::hashId('3571015001800001'),
            'nama' => 'Yayasan Yatim Kediri',
            'kategori' => \App\Enums\KategoriMustahikEnum::LAINNYA->value,
        ]);
        $this->assertSame('3571015001800001', $reg->mustahik->nik);
    }

    public function test_public_permohonan_with_kelurahan_and_admin_approval_creates_mustahik_and_penyaluran(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');

        $program = Program::create([
            'nama' => 'RUTILAHU',
            'deskripsi' => 'Renovasi rumah tidak layak huni',
            'status' => 'aktif',
        ]);

        $response = $this->post(route('public.permohonan.store'), [
            'nik' => '3571021205850005',
            'nama' => 'Slamet Riyadi',
            'jenis_kelamin' => 'LAKI-LAKI',
            'kecamatan' => 'KEC. KOTA',
            'kelurahan' => 'KEL. DANDANGAN',
            'rt' => '04',
            'rw' => '09',
            'alamat' => 'Jl. Dandangan Gang Mandiri No. 5',
            'no_hp' => '081355556666',
            'program_id' => $program->id,
            'nominal_pengajuan' => 5000000,
            'keterangan' => 'Perbaikan atap bocor',
            'surat_permohonan' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            'sktm' => UploadedFile::fake()->image('sktm.jpg'),
            'ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'kk' => UploadedFile::fake()->image('kk.jpg'),
            'bukti_desil' => UploadedFile::fake()->image('desil.jpg'),
            'foto_kondisi' => [UploadedFile::fake()->image('rumah.jpg')],
            'accept_terms' => '1',
        ]);

        $permohonan = Permohonan::latest('id')->first();
        $this->assertNotNull($permohonan);
        $response->assertRedirect(route('public.permohonan.track', $permohonan->reference_number));
        $this->assertSame('KEL. DANDANGAN', $permohonan->kelurahan);
        $this->assertSame('KEC. KOTA', $permohonan->kecamatan);

        $admin = $this->admin();
        $verifyRes = $this->actingAs($admin)->post(route('permohonans.verify', $permohonan), [
            'decision' => 'approved',
            'nominal_disetujui' => 4500000,
            'kategori' => 'miskin',
            'asnaf' => 'miskin',
            'auto_kas_keluar' => '1',
        ]);
        $verifyRes->assertRedirect(route('permohonans.show', $permohonan));

        $permohonan->refresh();
        $this->assertSame(StatusPermohonanEnum::PROCESSED, $permohonan->status);
        $this->assertNotNull($permohonan->mustahik_id);

        $this->assertDatabaseHas('mustahiks', [
            'id' => $permohonan->mustahik_id,
            'kelurahan' => 'KEL. DANDANGAN',
            'kecamatan' => 'KEC. KOTA',
        ]);

        $this->assertDatabaseHas('penyalurans', [
            'mustahik_id' => $permohonan->mustahik_id,
            'program_id' => $program->id,
            'jumlah' => 4500000,
            'status' => DonationStatusEnum::APPROVED->value,
        ]);
    }

    public function test_transaksi_kas_masuk_and_kas_keluar_balance_spj_kwitansi_closing(): void
    {
        Storage::fake('private');

        $staff = $this->staff();
        $admin = $this->admin();
        $muzaki = Muzaki::create(['nama' => 'H. Abdullah', 'jenis' => 'individu']);
        $mustahik = Mustahik::create([
            'nama' => 'Ibu Aminah',
            'nik' => '3571034505600007',
            'kecamatan' => 'KEC. PESANTREN',
            'kelurahan' => 'KEL. BURENGAN',
            'kategori' => 'fakir',
            'status' => 'aktif',
        ]);
        $program = Program::create(['nama' => 'Kediri Peduli', 'status' => 'aktif']);

        // 1. Kas Masuk dicatat oleh staff -> pending
        $this->actingAs($staff)->post(route('transaksi.kas-masuk.store'), [
            'muzaki_id' => $muzaki->id,
            'jumlah' => 10000000,
            'jenis_dana' => 'zakat_maal',
            'tanggal' => now()->toDateString(),
            'metode' => 'transfer',
        ])->assertRedirect();

        $donasi = Donasi::latest('id')->first();
        $this->assertSame(DonationStatusEnum::PENDING, $donasi->status);

        // 2. Kas Keluar gagal jika saldo approved = 0
        $this->actingAs($staff)->post(route('transaksi.kas-keluar.store'), [
            'mustahik_id' => $mustahik->id,
            'program_id' => $program->id,
            'kategori_program' => $program->nama,
            'jenis_bantuan' => 'Bantuan Sembako',
            'sumber_dana' => 'zakat',
            'asnaf' => 'fakir',
            'jumlah' => 2000000,
            'tanggal' => now()->toDateString(),
        ])->assertSessionHasErrors('jumlah');

        // 3. Admin menyetujui Kas Masuk -> saldo menjadi 10.000.000
        $this->actingAs($admin)->post(route('transaksi.kas-masuk.verify', $donasi), [
            'decision' => 'approved',
        ])->assertRedirect();
        $this->assertSame(DonationStatusEnum::APPROVED, $donasi->fresh()->status);

        // 4. Kas Keluar berhasil dicatat (status pending)
        $this->actingAs($staff)->post(route('transaksi.kas-keluar.store'), [
            'mustahik_id' => $mustahik->id,
            'program_id' => $program->id,
            'kategori_program' => $program->nama,
            'jenis_bantuan' => 'Bantuan Sembako',
            'sumber_dana' => 'zakat',
            'asnaf' => 'fakir',
            'jumlah' => 2000000,
            'tanggal' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $penyaluran = Penyaluran::latest('id')->first();
        $this->assertSame(DonationStatusEnum::PENDING, $penyaluran->status);

        // 5. Admin memverifikasi Kas Keluar -> approved
        $this->actingAs($admin)->post(route('transaksi.kas-keluar.verify', $penyaluran), [
            'decision' => 'approved',
        ])->assertRedirect(route('penyalurans.show', $penyaluran));
        $this->assertSame(DonationStatusEnum::APPROVED, $penyaluran->fresh()->status);

        // 6. Cetak SPJ & Kwitansi PDF berfungsi (200 application/pdf)
        $spjRes = $this->actingAs($admin)->get(route('transaksi.kas-keluar.spj', $penyaluran));
        $spjRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $spjRes->headers->get('content-type'));

        $kwtRes = $this->actingAs($admin)->get(route('transaksi.kas-keluar.kwitansi', $penyaluran));
        $kwtRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $kwtRes->headers->get('content-type'));

        // 7. Closing harian menghitung saldo akhir dengan tepat (10jt - 2jt = 8jt)
        $closingRes = $this->actingAs($admin)->postJson(route('transaksi.kas-keluar.closing'), [
            'tanggal' => now()->toDateString(),
        ]);
        $closingRes->assertStatus(200)
            ->assertJson([
                'total_penerimaan' => 10000000,
                'total_penyaluran' => 2000000,
                'saldo_akhir' => 8000000,
            ]);

        // 8. Penyaluran sebesar sisa saldo penuh (8jt) dapat diajukan dan disetujui admin
        $this->actingAs($staff)->post(route('transaksi.kas-keluar.store'), [
            'mustahik_id' => $mustahik->id,
            'program_id' => $program->id,
            'kategori_program' => $program->nama,
            'jenis_bantuan' => 'Bantuan Modal',
            'sumber_dana' => 'zakat',
            'asnaf' => 'fakir',
            'jumlah' => 8000000,
            'tanggal' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $penyaluran2 = Penyaluran::latest('id')->first();
        $this->actingAs($admin)->post(route('transaksi.kas-keluar.verify', $penyaluran2), [
            'decision' => 'approved',
        ])->assertRedirect(route('penyalurans.show', $penyaluran2));
        $this->assertSame(DonationStatusEnum::APPROVED, $penyaluran2->fresh()->status);
    }

    public function test_muzaki_upz_portal_payment_and_admin_batch_verification(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        Storage::fake('private');

        [$upzUser, $upzMuzaki] = $this->muzakiUpzUser();
        $admin = $this->admin();

        // Akses dashboard & bayar form
        $this->actingAs($upzUser)->get(route('muzaki-upz.dashboard'))->assertStatus(200);
        $this->actingAs($upzUser)->get(route('muzaki-upz.bayar'))->assertStatus(200);

        // Setor manual via portal UPZ
        $bayarRes = $this->actingAs($upzUser)->post(route('muzaki-upz.bayar.store'), [
            'untuk' => 'diri',
            'jenis_dana' => 'zakat_maal',
            'jumlah' => 1500000,
            'tanggal' => now()->toDateString(),
            'metode' => 'transfer',
            'bukti_file' => UploadedFile::fake()->image('struk.jpg'),
        ]);
        $bayarRes->assertRedirect(route('muzaki-upz.bayar'));

        $donasiUpz = Donasi::latest('id')->first();
        $this->assertSame($upzMuzaki->id, $donasiUpz->muzaki_id);
        $this->assertSame(DonationStatusEnum::PENDING, $donasiUpz->status);

        // Download template batch XLSX
        $tplRes = $this->actingAs($upzUser)->get(route('muzaki-upz.massal.template'));
        $tplRes->assertStatus(200);

        // Verifikasi batch kas masuk oleh admin
        $batch = DonasiBatch::create([
            'uploaded_by' => $upzUser->id,
            'muzaki_upz_id' => $upzMuzaki->id,
            'file_name' => 'setoran_upz.xlsx',
            'file_path' => 'batch_kas_masuk/setoran_upz.xlsx',
            'file_hash' => hash('sha256', 'test-batch'),
            'total_rows' => 1,
            'total_transactions' => 1,
            'total_amount' => 1500000,
            'status' => DonasiBatch::STATUS_PENDING,
        ]);
        $donasiUpz->update(['batch_id' => $batch->id]);

        $this->actingAs($admin)->post(route('admin.kas-masuk-batch.verify', $batch), [
            'decision' => 'approved',
            'selected' => [$donasiUpz->id],
        ])->assertRedirect();

        $this->assertSame(DonationStatusEnum::APPROVED, $donasiUpz->fresh()->status);
        $this->assertSame(DonasiBatch::STATUS_APPROVED, $batch->fresh()->status);
    }

    public function test_public_bayar_zis_midtrans_creates_pending_snap_and_webhook_approves(): void
    {
        $this->seed(LandingPageSettingSeeder::class);
        config(['midtrans.server_key' => 'test-server-key']);

        $mock = Mockery::mock(MidtransService::class);
        $mock->shouldReceive('createSnapRedirect')
            ->once()
            ->andReturnUsing(function (Donasi $donasi) {
                $donasi->midtrans_order_id = 'ZIS-' . $donasi->id . '-TEST1234';
                $donasi->save();

                return [
                    'ok' => true,
                    'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/dummy',
                ];
            });
        $mock->shouldReceive('syncDonation')->andReturn(null);
        $this->app->instance(MidtransService::class, $mock);

        $response = $this->post(route('public.bayar-zis.store'), [
            'jenis_dana' => 'zakat_maal',
            'jumlah' => 500000,
            'metode' => 'midtrans',
            'nama' => 'Ahmad Midtrans',
            'no_hp' => '081234560001',
            'email' => 'ahmad.midtrans@example.com',
        ]);

        $response->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/dummy');

        $donasi = Donasi::latest('id')->first();
        $this->assertNotNull($donasi);
        $this->assertSame(DonationStatusEnum::PENDING, $donasi->status);
        $this->assertNull($donasi->verified_at);
        $this->assertSame('ZIS-' . $donasi->id . '-TEST1234', $donasi->midtrans_order_id);

        // Halaman success ketika masih pending harus menampilkan status menunggu
        $this->get('/public/bayar-zis/sukses/' . $donasi->id)->assertNotFound();
        $this->get('/public/bayar-zis/sukses/' . $donasi->id . '/' . str_repeat('a', 40))->assertNotFound();
        $this->get($donasi->successUrl())
            ->assertStatus(200)
            ->assertSee('Menunggu Pembayaran / Verifikasi');

        // Simulasi webhook settlement valid dari Midtrans
        $orderId = $donasi->midtrans_order_id;
        $statusCode = '200';
        $grossAmount = '500000.00';
        $signature = hash('sha512', $orderId . $statusCode . $grossAmount . 'test-server-key');

        $this->postJson(route('midtrans.notification'), [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
        ])->assertStatus(200);

        $this->assertSame(DonationStatusEnum::APPROVED, $donasi->fresh()->status);

        // Halaman success setelah settlement harus menampilkan status berhasil
        $this->get($donasi->successUrl())
            ->assertStatus(200)
            ->assertSee('Alhamdulillah, Pembayaran Berhasil!');
    }

    public function test_public_bayar_zis_midtrans_failure_deletes_uncreated_donation(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $mock = Mockery::mock(MidtransService::class);
        $mock->shouldReceive('createSnapRedirect')
            ->once()
            ->andReturnUsing(function (Donasi $donasi) {
                $donasi->forceDelete();

                return [
                    'ok' => false,
                    'outcome' => 'deleted',
                    'message' => 'Gagal membuat transaksi Midtrans. Silakan coba lagi.',
                ];
            });
        $this->app->instance(MidtransService::class, $mock);

        $response = $this->from(route('public.bayar-zis'))->post(route('public.bayar-zis.store'), [
            'jenis_dana' => 'zakat_maal',
            'jumlah' => 100000,
            'metode' => 'midtrans',
            'is_anonim' => '1',
        ]);

        $response->assertRedirect(route('public.bayar-zis'));
        $response->assertSessionHas('error', 'Gagal membuat transaksi Midtrans. Silakan coba lagi.');
        $this->assertSame(0, Donasi::count());
    }

    public function test_laporan_filters_penyaluran_by_approved_status_by_default_and_respects_status_filter(): void
    {
        $admin = $this->admin();
        $muzaki = Muzaki::create(['nama' => 'Muzaki Laporan', 'jenis' => 'individu']);
        $mustahik = Mustahik::create([
            'nama' => 'Mustahik Laporan',
            'nik' => '3571011201800099',
            'kategori' => 'fakir',
            'status' => 'aktif',
        ]);
        $program = Program::create(['nama' => 'Program Laporan', 'status' => 'aktif']);

        Donasi::create([
            'muzaki_id' => $muzaki->id,
            'jumlah' => 10000000,
            'jenis_dana' => 'zakat_maal',
            'tanggal' => now()->toDateString(),
            'status' => DonationStatusEnum::APPROVED,
        ]);
        Donasi::create([
            'muzaki_id' => $muzaki->id,
            'jumlah' => 3000000,
            'jenis_dana' => 'zakat_maal',
            'tanggal' => now()->toDateString(),
            'status' => DonationStatusEnum::PENDING,
        ]);

        Penyaluran::create([
            'mustahik_id' => $mustahik->id,
            'program_id' => $program->id,
            'kategori_program' => $program->nama,
            'jenis_bantuan' => 'Bantuan Disetujui',
            'jumlah' => 4000000,
            'tanggal' => now()->toDateString(),
            'status' => DonationStatusEnum::APPROVED,
        ]);
        Penyaluran::create([
            'mustahik_id' => $mustahik->id,
            'program_id' => $program->id,
            'kategori_program' => $program->nama,
            'jenis_bantuan' => 'Bantuan Pending',
            'jumlah' => 2500000,
            'tanggal' => now()->toDateString(),
            'status' => DonationStatusEnum::PENDING,
        ]);
        Penyaluran::create([
            'mustahik_id' => $mustahik->id,
            'program_id' => $program->id,
            'kategori_program' => $program->nama,
            'jenis_bantuan' => 'Bantuan Ditolak',
            'jumlah' => 1500000,
            'tanggal' => now()->toDateString(),
            'status' => DonationStatusEnum::REJECTED,
        ]);

        // Default (approved only): Masuk = 10.000.000, Keluar = 4.000.000, Saldo = 6.000.000
        $defaultRes = $this->actingAs($admin)->get(route('laporan.index'));
        $defaultRes->assertStatus(200);
        $defaultRes->assertViewHas('totalMasuk', 10000000.0);
        $defaultRes->assertViewHas('totalKeluar', 4000000.0);
        $defaultRes->assertViewHas('saldo', 6000000.0);

        // Filter status=pending: Masuk = 3.000.000, Keluar = 2.500.000, Saldo = 500.000
        $pendingRes = $this->actingAs($admin)->get(route('laporan.index', ['status' => 'pending']));
        $pendingRes->assertStatus(200);
        $pendingRes->assertViewHas('totalMasuk', 3000000.0);
        $pendingRes->assertViewHas('totalKeluar', 2500000.0);
        $pendingRes->assertViewHas('saldo', 500000.0);

        // Export default hanya mengekspor yang approved
        $exportRes = $this->actingAs($admin)->get(route('laporan.export'));
        $exportRes->assertStatus(200);
        $csv = $exportRes->streamedContent();
        $this->assertStringContainsString('Bantuan Disetujui', $csv);
        $this->assertStringNotContainsString('Bantuan Pending', $csv);
        $this->assertStringNotContainsString('Bantuan Ditolak', $csv);
    }

    public function test_muzaki_page_renders_calculator_and_prefills_bayar_zis(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $this->get(route('landing.muzaki'))
            ->assertStatus(200)
            ->assertSee('Kalkulator Hitung Zakat')
            ->assertSee('Zakat Penghasilan')
            ->assertSee('Zakat Maal (Harta)')
            ->assertSee('Zakat Emas &amp; Perak', false)
            ->assertSee('Zakat Perdagangan')
            ->assertSee('Zakat Fitrah')
            ->assertSee('Fidyah')
            ->assertSee('Infaq / Sedekah');

        $this->get(route('public.bayar-zis', ['jenis' => 'zakat_fitrah', 'nominal' => 180000]))
            ->assertStatus(200)
            ->assertSee('180000')
            ->assertSee('Gunakan ke Form Setoran');

        [$upzUser] = $this->muzakiUpzUser();
        $this->actingAs($upzUser)
            ->get(route('muzaki-upz.bayar', ['jenis' => 'fidyah', 'nominal' => 90000]))
            ->assertStatus(200)
            ->assertSee('Kalkulator Hitung Zakat')
            ->assertSee('Zakat Emas &amp; Perak', false)
            ->assertSee('Zakat Perdagangan')
            ->assertSee('90000')
            ->assertSee('Gunakan ke Form Setoran');
    }

    public function test_public_bayar_zis_renders_midtrans_panel_and_flash_error_and_sanitizes_customer_details(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $this->withSession(['error' => 'Gagal membuat transaksi Midtrans.'])
            ->get(route('public.bayar-zis'))
            ->assertOk()
            ->assertSee('Pembayaran Online Otomatis via Midtrans')
            ->assertSee('Gagal membuat transaksi Midtrans.')
            ->assertSee('0062200855')
            ->assertSee('6112010017')
            ->assertDontSee('0061031901')
            ->assertDontSee('711 777 5556');

        $this->get(route('landing.muzaki'))
            ->assertOk()
            ->assertSee('0062200855')
            ->assertSee('6112010017')
            ->assertDontSee('0061031901');

        $midtrans = app(\App\Services\MidtransService::class);
        $clean = $midtrans->sanitizeCustomerDetails([
            'first_name' => '  Hamba Alloh  ',
            'email' => 'email-tidak-valid',
            'phone' => '0812-3456-7890',
        ]);

        $this->assertSame('Hamba Alloh', $clean['first_name']);
        $this->assertArrayNotHasKey('email', $clean);
        $this->assertSame('081234567890', $clean['phone']);

        $valid = $midtrans->sanitizeCustomerDetails([
            'first_name' => '',
            'email' => 'muzaki@example.com',
            'phone' => '123',
        ]);

        $this->assertSame('Muzaki', $valid['first_name']);
        $this->assertSame('muzaki@example.com', $valid['email']);
        $this->assertArrayNotHasKey('phone', $valid);

        // Email placeholder internal hasil migrasi/anonim harus ikut disaring sebelum dikirim ke Midtrans
        foreach (['357130010000008@muzaki.baznas-kediri', 'user@baznas.local', 'tester@app.test'] as $syntheticEmail) {
            $sanitized = $midtrans->sanitizeCustomerDetails([
                'first_name' => 'HAMBA ALLOH (PERORANGAN)',
                'email' => $syntheticEmail,
            ]);
            $this->assertArrayNotHasKey('email', $sanitized);
        }
    }

    public function test_bayar_zis_enforces_500_char_limit_on_catatan(): void
    {
        $this->seed(LandingPageSettingSeeder::class);

        $this->get(route('public.bayar-zis'))
            ->assertOk()
            ->assertSee('maxlength="500"', false)
            ->assertSee('/500 karakter');

        $this->from(route('public.bayar-zis'))
            ->post(route('public.bayar-zis.store'), [
                'jenis_dana' => 'zakat_maal',
                'jumlah' => 100000,
                'metode' => 'transfer',
                'is_anonim' => '1',
                'catatan' => str_repeat('a', 501),
            ])
            ->assertSessionHasErrors(['catatan']);
    }
}
