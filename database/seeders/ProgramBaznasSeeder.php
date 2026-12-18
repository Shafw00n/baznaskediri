<?php

namespace Database\Seeders;

use App\Enums\StatusMustahikEnum;
use App\Models\Program;
use Illuminate\Database\Seeder;

class ProgramBaznasSeeder extends Seeder
{
    public function run(): void
    {
        $programs = [
            [
                'slug' => 'rutilahu',
                'nama' => 'RUTILAHU',
                'status' => StatusMustahikEnum::AKTIF->value,
                'deskripsi' => 'Bantuan Biaya Rehabilitasi Rumah Tidak Layak Huni (Rutilahu) bagi warga Kota Kediri tergolong asnaf miskin.',
                'ketentuan' => "1. Warga Kota Kediri\n2. Tergolong asnaf miskin",
                'persyaratan' => "1. Surat Permohonan Rehabilitasi Rutilahu\n2. Fotocopi Kartu Tanda Penduduk (KTP)\n3. Fotocopi Kartu Keluarga (KK)\n4. Surat Keterangan Tidak Mampu (SKTM) dari Kelurahan\n5. Melampirkan Desil terbaru\n6. Foto bukti rumah (tampak depan, dalam ruangan, foto kondisi permohonan rehab contoh atap mau roboh, tembok retak dsb)\n7. RAB Rehabilitasi Rutilahu",
                'informasi_lengkap' => "Bantuan Biaya Rehabilitasi Rumah Tidak Layak Huni (Rutilahu)\n\nKetentuan:\n1. Warga Kota Kediri\n2. Tergolong asnaf miskin\n\nPersyaratan:\n1. Surat Permohonan Rehabilitasi Rutilahu\n2. Fotocopi Kartu Tanda Penduduk (KTP)\n3. Fotocopi Kartu Keluarga (KK)\n4. Surat Keterangan Tidak Mampu (SKTM) dari Kelurahan\n5. Melampirkan Desil terbaru\n6. Foto bukti rumah (tampak depan, dalam ruangan, atap mau roboh, tembok retak dsb)\n7. RAB Rehabilitasi Rutilahu",
                'dokumen_tambahan' => ['bukti_desil', 'foto_kondisi', 'rab'],
                'is_recurring' => false,
                'nominal_referensi' => null,
            ],
            [
                'slug' => 'bantuan-pengobatan',
                'nama' => 'Bantuan Pengobatan',
                'status' => StatusMustahikEnum::AKTIF->value,
                'deskripsi' => 'Bantuan biaya pengobatan dan akomodasi pengobatan bagi warga Kota Kediri tergolong asnaf miskin.',
                'ketentuan' => "1. Warga Kota Kediri\n2. Tergolong asnaf miskin",
                'persyaratan' => "1. Surat Permohonan Bantuan Biaya Pengobatan (berisi rincian biaya pengobatan dan akomodasi pengobatan jika berobat di luar Kota Kediri)\n2. Fotocopi Kartu Tanda Penduduk (KTP)\n3. Fotocopi Kartu Keluarga (KK)\n4. Surat Keterangan Tidak Mampu (SKTM) dari Kelurahan\n5. Foto bukti sedang sakit",
                'informasi_lengkap' => "Bantuan Biaya Pengobatan BAZNAS Kota Kediri\n\nKetentuan:\n1. Warga Kota Kediri\n2. Tergolong asnaf miskin\n\nPersyaratan:\n1. Surat Permohonan Bantuan Biaya Pengobatan (rincian biaya pengobatan & akomodasi jika berobat di luar Kota Kediri)\n2. Fotocopi KTP\n3. Fotocopi KK\n4. SKTM dari Kelurahan\n5. Foto bukti sedang sakit",
                'dokumen_tambahan' => ['foto_kondisi'],
                'is_recurring' => false,
                'nominal_referensi' => null,
            ],
            [
                'slug' => 'bantuan-biaya-hidup-bulanan-fakir',
                'nama' => 'Bantuan Biaya Hidup Bulanan (Fakir)',
                'status' => StatusMustahikEnum::AKTIF->value,
                'deskripsi' => 'Bantuan biaya hidup bulanan berkelanjutan sebesar Rp 200.000/bulan sampai wafat bagi warga Kota Kediri tergolong asnaf fakir.',
                'ketentuan' => "1. Warga Kota Kediri\n2. Tergolong asnaf fakir\n3. Bantuan diberikan berkelanjutan @Rp 200.000/bulan sampai wafat (dikecualikan dari batas 1 permohonan per tahun)",
                'persyaratan' => "1. Surat Permohonan Bantuan Biaya Hidup Fakir\n2. Fotocopi Kartu Tanda Penduduk (KTP)\n3. Fotocopi Kartu Keluarga (KK)\n4. Surat Keterangan Tidak Mampu (SKTM) dari Kelurahan\n5. Foto bukti sedang sakit",
                'informasi_lengkap' => "Bantuan Biaya Hidup Bulanan @Rp 200.000/bln sampai wafat\n\nKetentuan:\n1. Warga Kota Kediri\n2. Tergolong asnaf fakir\n3. Disalurkan rutin setiap bulan hingga mustahik wafat.\n\nPersyaratan:\n1. Surat Permohonan Bantuan Biaya Hidup Fakir\n2. Fotocopi KTP\n3. Fotocopi KK\n4. SKTM dari Kelurahan\n5. Foto bukti sedang sakit",
                'dokumen_tambahan' => ['foto_kondisi'],
                'is_recurring' => true,
                'nominal_referensi' => 200000,
            ],
            [
                'slug' => 'bantuan-modal-usaha',
                'nama' => 'Bantuan Modal Usaha',
                'status' => StatusMustahikEnum::AKTIF->value,
                'deskripsi' => 'Bantuan modal usaha produktif bagi warga Kota Kediri tergolong asnaf miskin yang sedang menjalankan usaha.',
                'ketentuan' => "1. Warga Kota Kediri\n2. Tergolong asnaf miskin",
                'persyaratan' => "1. Surat Permohonan Bantuan Modal Usaha Produktif yang berisi rincian biaya modal & asumsi/perkiraan keuntungan\n2. Fotocopi Kartu Tanda Penduduk (KTP)\n3. Fotocopi Kartu Keluarga (KK)\n4. Surat Keterangan Tidak Mampu (SKTM) dari Kelurahan terbaru\n5. Foto bukti Usaha yang sedang dijalankan",
                'informasi_lengkap' => "Bantuan Modal Usaha Produktif BAZNAS Kota Kediri\n\nKetentuan:\n1. Warga Kota Kediri\n2. Tergolong asnaf miskin\n\nPersyaratan:\n1. Surat Permohonan Bantuan Modal Usaha Produktif (rincian biaya modal & asumsi/perkiraan keuntungan)\n2. Fotocopi KTP\n3. Fotocopi KK\n4. SKTM dari Kelurahan terbaru\n5. Foto bukti Usaha yang sedang dijalankan",
                'dokumen_tambahan' => ['foto_kondisi'],
                'is_recurring' => false,
                'nominal_referensi' => null,
            ],
        ];

        foreach ($programs as $item) {
            $existing = Program::query()
                ->where('slug', $item['slug'])
                ->orWhereRaw('LOWER(nama) = ?', [strtolower($item['nama'])])
                ->first();

            if ($existing) {
                $existing->update($item);
            } else {
                Program::create($item);
            }
        }
    }
}
