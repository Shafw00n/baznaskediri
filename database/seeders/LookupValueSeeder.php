<?php

namespace Database\Seeders;

use App\Models\LookupValue;
use Illuminate\Database\Seeder;

class LookupValueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $lookupData = [
            // Jenis Dana
            ['lookup_type' => 'jenis_dana', 'lookup_code' => 'zakat', 'lookup_label' => 'Zakat', 'description' => 'Zakat (mandatory alms)', 'sort_order' => 1],
            ['lookup_type' => 'jenis_dana', 'lookup_code' => 'infaq', 'lookup_label' => 'Infaq', 'description' => 'Voluntary additional giving', 'sort_order' => 2],
            ['lookup_type' => 'jenis_dana', 'lookup_code' => 'sedekah', 'lookup_label' => 'Sedekah', 'description' => 'Charity and alms', 'sort_order' => 3],
            ['lookup_type' => 'jenis_dana', 'lookup_code' => 'istt', 'lookup_label' => 'ISTT', 'description' => 'Institution source', 'sort_order' => 4],
            ['lookup_type' => 'jenis_dana', 'lookup_code' => 'fidyah', 'lookup_label' => 'Fidyah', 'description' => 'Compensation for breaking fast', 'sort_order' => 5],
            ['lookup_type' => 'jenis_dana', 'lookup_code' => 'dskl', 'lookup_label' => 'DSKL', 'description' => 'Other sources', 'sort_order' => 6],

            // Jenis Muzaki
            ['lookup_type' => 'jenis_muzaki', 'lookup_code' => 'individu', 'lookup_label' => 'Individual', 'description' => 'Individual donor', 'sort_order' => 1],
            ['lookup_type' => 'jenis_muzaki', 'lookup_code' => 'lembaga', 'lookup_label' => 'Institution', 'description' => 'Institutional donor', 'sort_order' => 2],

            // Kategori Mustahik
            ['lookup_type' => 'kategori_mustahik', 'lookup_code' => 'fakir', 'lookup_label' => 'Fakir', 'description' => 'Poor/destitute', 'sort_order' => 1],
            ['lookup_type' => 'kategori_mustahik', 'lookup_code' => 'miskin', 'lookup_label' => 'Miskin', 'description' => 'Poor/needy', 'sort_order' => 2],
            ['lookup_type' => 'kategori_mustahik', 'lookup_code' => 'lainnya', 'lookup_label' => 'Lainnya', 'description' => 'Other category', 'sort_order' => 3],

            // Asnaf (8 categories of zakat recipients)
            ['lookup_type' => 'asnaf', 'lookup_code' => 'fakir', 'lookup_label' => 'Fakir', 'description' => 'The poor/destitute', 'sort_order' => 1],
            ['lookup_type' => 'asnaf', 'lookup_code' => 'miskin', 'lookup_label' => 'Miskin', 'description' => 'The needy', 'sort_order' => 2],
            ['lookup_type' => 'asnaf', 'lookup_code' => 'riqab', 'lookup_label' => 'Riqab', 'description' => 'Freeing slaves/captives', 'sort_order' => 3],
            ['lookup_type' => 'asnaf', 'lookup_code' => 'muallaf', 'lookup_label' => 'Muallaf', 'description' => 'Those whose hearts are reconciled', 'sort_order' => 4],
            ['lookup_type' => 'asnaf', 'lookup_code' => 'gharim', 'lookup_label' => 'Gharim', 'description' => 'Those in debt', 'sort_order' => 5],
            ['lookup_type' => 'asnaf', 'lookup_code' => 'ibnu_sabil', 'lookup_label' => 'Ibnu Sabil', 'description' => 'Travelers/stranded', 'sort_order' => 6],
            ['lookup_type' => 'asnaf', 'lookup_code' => 'fisabilillah', 'lookup_label' => 'Fisabilillah', 'description' => 'Fighters in the way of Allah', 'sort_order' => 7],
            ['lookup_type' => 'asnaf', 'lookup_code' => 'lainnya', 'lookup_label' => 'Lainnya', 'description' => 'Other legitimate purposes', 'sort_order' => 8],

            // Metode Pembayaran
            ['lookup_type' => 'metode_pembayaran', 'lookup_code' => 'transfer', 'lookup_label' => 'Transfer', 'description' => 'Bank transfer', 'sort_order' => 1],
            ['lookup_type' => 'metode_pembayaran', 'lookup_code' => 'tunai', 'lookup_label' => 'Tunai', 'description' => 'Cash payment', 'sort_order' => 2],
            ['lookup_type' => 'metode_pembayaran', 'lookup_code' => 'cek', 'lookup_label' => 'Cek', 'description' => 'Check payment', 'sort_order' => 3],

            // Status Donasi
            ['lookup_type' => 'status_donasi', 'lookup_code' => 'pending', 'lookup_label' => 'Pending', 'description' => 'Awaiting verification', 'sort_order' => 1],
            ['lookup_type' => 'status_donasi', 'lookup_code' => 'approved', 'lookup_label' => 'Approved', 'description' => 'Verified and approved', 'sort_order' => 2],
            ['lookup_type' => 'status_donasi', 'lookup_code' => 'rejected', 'lookup_label' => 'Rejected', 'description' => 'Rejected by verifier', 'sort_order' => 3],

            // File Type
            ['lookup_type' => 'file_type', 'lookup_code' => 'surat_permohonan', 'lookup_label' => 'Surat Permohonan', 'description' => 'Assistance request letter', 'sort_order' => 1],
            ['lookup_type' => 'file_type', 'lookup_code' => 'sktm', 'lookup_label' => 'SKTM', 'description' => 'Certificate of unable to afford', 'sort_order' => 2],
            ['lookup_type' => 'file_type', 'lookup_code' => 'ktp', 'lookup_label' => 'KTP', 'description' => 'ID card', 'sort_order' => 3],
            ['lookup_type' => 'file_type', 'lookup_code' => 'kk', 'lookup_label' => 'KK', 'description' => 'Family card', 'sort_order' => 4],
            ['lookup_type' => 'file_type', 'lookup_code' => 'dokumen_lainnya', 'lookup_label' => 'Dokumen Lainnya', 'description' => 'Other supporting documents', 'sort_order' => 5],
        ];

        foreach ($lookupData as $data) {
            LookupValue::updateOrCreate(
                ['lookup_type' => $data['lookup_type'], 'lookup_code' => $data['lookup_code']],
                $data
            );
        }
    }
}
