<?php

namespace App\Services;

use App\Models\Aset;
use App\Support\AsetReference;
use App\Support\SimpleXlsxReader;
use App\Support\SimpleXlsxWriter;
use Illuminate\Support\Facades\DB;

/**
 * Layanan impor & ekspor Excel untuk modul Penomoran & Inventaris Aset BAZNAS Kota Kediri.
 */
class AsetExcelService
{
    /**
     * @return array{imported: int, skipped: int}
     */
    public function importWorkbook(string $filePath, ?int $actorId = null): array
    {
        $sheets = SimpleXlsxReader::readAllSheetsRows($filePath);
        $rows = $sheets['ARSIP ASET'] ?? reset($sheets) ?: [];

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $actorId, &$imported, &$skipped): void {
            foreach ($rows as $rowNum => $cells) {
                if ($rowNum <= 2) {
                    continue;
                }

                $noUrutRaw = trim((string) ($cells[2] ?? '')); // Kolom C
                $namaBarang = trim((string) ($cells[3] ?? '')); // Kolom D
                $merkBarang = trim((string) ($cells[4] ?? '')); // Kolom E
                $namaToko = trim((string) ($cells[5] ?? '')); // Kolom F
                $jenisAsetLabel = trim((string) ($cells[6] ?? 'Aset Tetap (AT)')); // Kolom G
                $kelompokLabel = trim((string) ($cells[7] ?? 'Inventaris Kantor')); // Kolom H
                $jenisBarangLabel = trim((string) ($cells[8] ?? '')); // Kolom I
                $golonganLabel = trim((string) ($cells[9] ?? '')); // Kolom J
                $sumberLabel = trim((string) ($cells[10] ?? '')); // Kolom K
                $harga = SimpleXlsxReader::parseNominal($cells[11] ?? 0); // Kolom L
                $tglBeli = SimpleXlsxReader::parseDate($cells[12] ?? null); // Kolom M
                $tahunRaw = trim((string) ($cells[13] ?? '')); // Kolom N
                $noAset = trim((string) ($cells[14] ?? '')); // Kolom O
                $buktiLink = trim((string) ($cells[17] ?? '')); // Kolom R
                $kondisiRaw = trim((string) ($cells[18] ?? 'Baik')); // Kolom S
                $pj = trim((string) ($cells[19] ?? '')); // Kolom T
                $suratPjLink = trim((string) ($cells[20] ?? '')); // Kolom U
                $ket = trim((string) ($cells[21] ?? '')); // Kolom V

                if ($namaBarang === '') {
                    continue;
                }

                $tahun = is_numeric($tahunRaw)
                    ? (int) $tahunRaw
                    : ($tglBeli ? (int) substr($tglBeli, 0, 4) : (int) date('Y'));

                $katMeta = AsetReference::resolveKategoriByLabel($jenisAsetLabel)
                    ?? ['kode' => '01', 'label' => 'Aset Tetap (AT)'];
                $sumberMeta = AsetReference::resolveSumberByLabel($sumberLabel)
                    ?? ['kode' => 'AML', 'label' => 'Dana Amil Operasional'];
                $typeMeta = AsetReference::resolveTypeByLabel($golonganLabel)
                    ?? [
                        'kode' => 'KOM',
                        'label' => $golonganLabel !== '' ? $golonganLabel : 'Lainnya',
                        'jenis' => $jenisBarangLabel !== '' ? $jenisBarangLabel : 'Elektronik',
                        'jenis_kode' => '01',
                        'kelompok_kode' => '04',
                        'kelompok_label' => $kelompokLabel !== '' ? $kelompokLabel : 'Inventaris Kantor',
                    ];

                $noUrut = str_pad((string) ((int) preg_replace('/\D/', '', $noUrutRaw) ?: 1), 4, '0', STR_PAD_LEFT);
                if ($noAset === '') {
                    $noAset = AsetReference::buildNoAset(
                        $noUrut,
                        $typeMeta['kode'],
                        $katMeta['kode'],
                        $typeMeta['kelompok_kode'],
                        $typeMeta['jenis_kode'],
                        $sumberMeta['kode'],
                        $tahun
                    );
                }

                if (Aset::withTrashed()->where('no_aset', $noAset)->exists()) {
                    $skipped++;

                    continue;
                }

                Aset::create([
                    'no_urut' => $noUrut,
                    'no_aset' => $noAset,
                    'nama_barang' => $namaBarang,
                    'merk_barang' => $merkBarang !== '' ? $merkBarang : null,
                    'nama_toko' => $namaToko !== '' ? $namaToko : null,
                    'kategori_aset_kode' => $katMeta['kode'],
                    'kategori_aset' => $katMeta['label'],
                    'kelompok_barang_kode' => $typeMeta['kelompok_kode'],
                    'kelompok_barang' => $kelompokLabel !== '' ? $kelompokLabel : $typeMeta['kelompok_label'],
                    'jenis_barang_kode' => $typeMeta['jenis_kode'],
                    'jenis_barang' => $jenisBarangLabel !== '' ? $jenisBarangLabel : $typeMeta['jenis'],
                    'type_barang_kode' => $typeMeta['kode'],
                    'golongan_barang' => $golonganLabel !== '' ? $golonganLabel : $typeMeta['label'],
                    'sumber_dana_kode' => $sumberMeta['kode'],
                    'sumber_dana' => $sumberLabel !== '' ? $sumberLabel : $sumberMeta['label'],
                    'harga' => $harga,
                    'tanggal_pembelian' => $tglBeli,
                    'tahun' => $tahun,
                    'kondisi' => $this->normalizeKondisi($kondisiRaw),
                    'penanggung_jawab' => $pj !== '' ? $pj : null,
                    'bukti_kwitansi_link' => $buktiLink !== '' ? $buktiLink : null,
                    'surat_pj_link' => $suratPjLink !== '' ? $suratPjLink : null,
                    'keterangan' => $ket !== '' ? $ket : null,
                    'created_by' => $actorId,
                ]);
                $imported++;
            }
        });

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    public function exportWorkbook(): string
    {
        $asets = Aset::query()->orderBy('no_urut')->orderBy('id')->get();

        return SimpleXlsxWriter::buildWorkbook([[
            'name' => 'ARSIP ASET',
            'headers' => [
                'No', 'No. Urut', 'Nama Barang', 'Merk Barang', 'Nama Toko Pembelian',
                'Jenis Aset', 'Kelompok Barang', 'Jenis Barang', 'Golongan Barang',
                'Sumber Dana', 'Harga', 'Tanggal Pembelian', 'Tahun', 'No. Aset',
                'Status / Kondisi', 'Penanggung Jawab', 'Bukti Kwitansi', 'Surat PJ', 'Keterangan',
            ],
            'widths' => [6, 10, 32, 34, 24, 18, 20, 14, 18, 24, 16, 16, 8, 30, 16, 22, 24, 24, 24],
            'textColumns' => [1, 12, 13],
            'numericColumns' => [10],
            'rows' => $asets->values()->map(fn (Aset $a, int $i) => [
                $i + 1,
                $a->no_urut,
                $a->nama_barang,
                $a->merk_barang ?? '',
                $a->nama_toko ?? '',
                $a->kategori_aset,
                $a->kelompok_barang,
                $a->jenis_barang,
                $a->golongan_barang,
                $a->sumber_dana,
                (float) $a->harga,
                SimpleXlsxWriter::formatDateId($a->tanggal_pembelian),
                $a->tahun,
                $a->no_aset,
                $a->kondisi,
                $a->penanggung_jawab ?? '',
                $a->bukti_kwitansi_link ?? '',
                $a->surat_pj_link ?? '',
                $a->keterangan ?? '',
            ])->all(),
        ]]);
    }

    private function normalizeKondisi(string $raw): string
    {
        $upper = strtoupper(trim($raw));

        return match (true) {
            str_contains($upper, 'BARU') => 'Baru',
            str_contains($upper, 'RINGAN') => 'Rusak Ringan',
            str_contains($upper, 'BERAT') => 'Rusak Berat',
            default => 'Baik',
        };
    }
}
