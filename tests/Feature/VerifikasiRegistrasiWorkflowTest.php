<?php

namespace Tests\Feature;

use App\Enums\BidangEnum;
use App\Enums\KategoriMustahikEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifikasiRegistrasiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        return User::factory()->create([
            'role' => RoleEnum::SUPERADMIN,
            'is_active' => true,
        ]);
    }

    private function staffBidangEmpat(): User
    {
        return User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::ADMINISTRASI_SDM_UMUM,
            'is_active' => true,
            'permissions' => BidangEnum::ADMINISTRASI_SDM_UMUM->defaultPermissions(),
        ]);
    }

    private function readOnlyViewer(): User
    {
        return User::factory()->create([
            'role' => RoleEnum::STAFF,
            'bidang' => BidangEnum::ADMINISTRASI_SDM_UMUM,
            'is_active' => true,
            'permissions' => [PermissionEnum::VIEW_REGISTRASI->value],
        ]);
    }

    public function test_index_fixes_muzaki_upz_label_filters_name_search_and_rbac(): void
    {
        $superadmin = $this->superadmin();
        $viewer = $this->readOnlyViewer();

        $regUpz = Registration::create([
            'kode' => 'REG-UPZ-20261221-TEST01',
            'tipe' => 'muzaki_upz',
            'kategori' => 'lembaga',
            'nik' => '3571011001800001',
            'status' => StatusRegistrasiEnum::PENDING_VERIFIKASI,
            'data' => [
                'nama_daftar' => 'Budi Bendahara',
                'lembaga_instansi' => 'RSUD Gambiran',
                'no_hp' => '081234567001',
                'email' => 'upz@gambiran.test',
                'alamat_rumah' => 'Jl. Kapten Tendean No. 16',
            ],
        ]);

        Registration::create([
            'kode' => 'REG-MUZ-20261221-TEST02',
            'tipe' => 'muzaki',
            'kategori' => 'perorangan',
            'nik' => '3571022002800002',
            'status' => StatusRegistrasiEnum::APPROVED,
            'data' => [
                'nama_daftar' => 'Haji Karim',
                'no_hp' => '081234567002',
                'alamat' => 'Jl. Dhoho No. 20',
            ],
        ]);

        Registration::create([
            'kode' => 'REG-MST-20261221-TEST03',
            'tipe' => 'mustahik',
            'kategori' => 'perorangan',
            'nik' => '3571033003800003',
            'status' => StatusRegistrasiEnum::REJECTED,
            'data' => [
                'nama_daftar' => 'Siti Aminah',
                'no_hp' => '081234567003',
                'kelurahan' => 'KEL. LIRBOYO',
                'kecamatan' => 'KEC. MOJOROTO',
                'alamat' => 'Jl. Lirboyo No. 5',
                'dokumen' => [
                    'ktp' => 'registrations/ktp.jpg',
                    'kk' => 'registrations/kk.jpg',
                ],
            ],
        ]);

        $resAll = $this->actingAs($superadmin)
            ->get(route('verifikasi.registrasi.index'))
            ->assertOk();

        $resAll->assertSee('Muzaki / UPZ')
            ->assertSee('RSUD Gambiran')
            ->assertSee('Budi Bendahara')
            ->assertSee('Haji Karim')
            ->assertSee('Siti Aminah')
            ->assertSee('KEL. LIRBOYO')
            ->assertSee('KEC. MOJOROTO')
            ->assertSee('KTP')
            ->assertSee('Verifikasi')
            ->assertSee('Lihat Detail');
        $this->assertSame(1, preg_match('/\bVerifikasi\s*<\/a>/', $resAll->getContent()));

        // Filter tipe=muzaki mencakup baik muzaki maupun muzaki_upz
        $this->actingAs($superadmin)
            ->get(route('verifikasi.registrasi.index', ['tipe' => 'muzaki']))
            ->assertOk()
            ->assertSee('Budi Bendahara')
            ->assertSee('Haji Karim')
            ->assertDontSee('Siti Aminah');

        // Filter tipe=muzaki_upz khusus pendaftar portal berakun UPZ
        $this->actingAs($superadmin)
            ->get(route('verifikasi.registrasi.index', ['tipe' => 'muzaki_upz']))
            ->assertOk()
            ->assertSee('Budi Bendahara')
            ->assertDontSee('Haji Karim')
            ->assertDontSee('Siti Aminah');

        // Filter kategori=lembaga
        $this->actingAs($superadmin)
            ->get(route('verifikasi.registrasi.index', ['kategori' => 'lembaga']))
            ->assertOk()
            ->assertSee('Budi Bendahara')
            ->assertDontSee('Haji Karim')
            ->assertDontSee('Siti Aminah');

        // Filter status=rejected
        $this->actingAs($superadmin)
            ->get(route('verifikasi.registrasi.index', ['status' => StatusRegistrasiEnum::REJECTED->value]))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Bendahara')
            ->assertDontSee('Haji Karim');

        // Pencarian berdasarkan nama/instansi yang tersimpan terenkripsi di `data`
        $this->actingAs($superadmin)
            ->get(route('verifikasi.registrasi.index', ['q' => 'Gambiran']))
            ->assertOk()
            ->assertSee('Budi Bendahara')
            ->assertDontSee('Haji Karim')
            ->assertDontSee('Siti Aminah');

        // Pencarian berdasarkan NIK
        $this->actingAs($superadmin)
            ->get(route('verifikasi.registrasi.index', ['q' => '3571033003800003']))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Bendahara');

        // Viewer tanpa izin VERIFY_REGISTRASI tidak boleh melihat tombol aksi Verifikasi / memproses verifikasi
        $viewerRes = $this->actingAs($viewer)
            ->get(route('verifikasi.registrasi.index'))
            ->assertOk()
            ->assertSee('Lihat Detail');
        $this->assertSame(0, preg_match('/\bVerifikasi\s*<\/a>/', $viewerRes->getContent()));

        $this->actingAs($viewer)
            ->post(route('verifikasi.registrasi.verify', $regUpz), ['decision' => 'approved'])
            ->assertForbidden();
    }

    public function test_show_and_verify_mustahik_with_kategori_desil_wilayah_and_whatsapp_url(): void
    {
        $bidangEmpat = $this->staffBidangEmpat();

        $reg = Registration::create([
            'kode' => 'REG-MST-20261221-VRF01',
            'tipe' => 'mustahik',
            'kategori' => 'perorangan',
            'nik' => '3571011205880009',
            'status' => StatusRegistrasiEnum::PENDING_VERIFIKASI,
            'data' => [
                'nama_daftar' => 'Ahmad Fakir',
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Banjaran Gang II No. 4',
                'rt' => '02',
                'rw' => '04',
                'kecamatan' => 'KEC. MOJOROTO',
                'kelurahan' => '12345',
                'dokumen' => [
                    'ktp' => 'registrations/ktp_ahmad.pdf',
                ],
            ],
        ]);

        $this->actingAs($bidangEmpat)
            ->get(route('verifikasi.registrasi.show', $reg))
            ->assertOk()
            ->assertSee('Identitas & Kontak')
            ->assertSee('Alamat & Wilayah')
            ->assertSee('RT 02/RW 04, KEC. MOJOROTO')
            ->assertSee('Mustahik (Perorangan)')
            ->assertSee('Kode REG-MST-20261221-VRF01, terdaftar')
            ->assertDontSee('&bull;', false)
            ->assertDontSee('&mdash;', false)
            ->assertSee('Klasifikasi Mustahik')
            ->assertSee('Kecamatan Kota Kediri');

        $this->actingAs($bidangEmpat)
            ->post(route('verifikasi.registrasi.verify', $reg), [
                'decision' => 'approved',
                'kategori' => KategoriMustahikEnum::FAKIR->value,
                'desil' => 1,
                'kecamatan' => 'KEC. KOTA',
                'kelurahan' => 'KEL. BANJARAN',
                'catatan_verifikasi' => 'Sesuai survei lapangan',
            ])
            ->assertRedirect(route('verifikasi.registrasi.show', $reg));

        $reg->refresh();
        $this->assertSame(StatusRegistrasiEnum::APPROVED, $reg->status);
        $this->assertNotNull($reg->mustahik_id);
        $this->assertSame('KEC. KOTA', $reg->data['kecamatan'] ?? null);
        $this->assertSame('KEL. BANJARAN', $reg->data['kelurahan'] ?? null);
        $this->assertSame('Sesuai survei lapangan', $reg->data['catatan_verifikasi'] ?? null);

        $mustahik = $reg->mustahik;
        $this->assertNotNull($mustahik);
        $this->assertSame(KategoriMustahikEnum::FAKIR, $mustahik->kategori);
        $this->assertSame(1, $mustahik->desil);
        $this->assertSame('KEC. KOTA', $mustahik->kecamatan);
        $this->assertSame('KEL. BANJARAN', $mustahik->kelurahan);

        $this->actingAs($bidangEmpat)
            ->get(route('verifikasi.registrasi.show', $reg))
            ->assertOk()
            ->assertSee('Sesuai survei lapangan')
            ->assertSee('Terdaftar sebagai Mustahik')
            ->assertSee('Kirim Pemberitahuan WhatsApp')
            ->assertSee('https://wa.me/6281234567890');
    }

    public function test_reject_registration_records_reason_and_exposes_whatsapp_link(): void
    {
        $bidangEmpat = $this->staffBidangEmpat();

        $reg = Registration::create([
            'kode' => 'REG-UPZ-20261221-REJ01',
            'tipe' => 'muzaki_upz',
            'kategori' => 'perorangan',
            'nik' => '3571011205880010',
            'status' => StatusRegistrasiEnum::PENDING_VERIFIKASI,
            'data' => [
                'nama_daftar' => 'Calon Ditolak',
                'no_hp' => '085611112222',
                'alamat_rumah' => 'Jl. Dhoho No. 1',
            ],
        ]);

        $this->actingAs($bidangEmpat)
            ->post(route('verifikasi.registrasi.verify', $reg), [
                'decision' => 'rejected',
                'alasan_tolak' => 'NIK tidak terbaca pada foto KTP',
            ])
            ->assertRedirect(route('verifikasi.registrasi.show', $reg));

        $reg->refresh();
        $this->assertSame(StatusRegistrasiEnum::REJECTED, $reg->status);
        $this->assertNull($reg->muzaki_id);
        $this->assertSame('NIK tidak terbaca pada foto KTP', $reg->alasan_tolak);

        $this->actingAs($bidangEmpat)
            ->get(route('verifikasi.registrasi.show', $reg))
            ->assertOk()
            ->assertSee('NIK tidak terbaca pada foto KTP')
            ->assertSee('Kirim Pemberitahuan WhatsApp')
            ->assertSee('https://wa.me/6285611112222');
    }
}
