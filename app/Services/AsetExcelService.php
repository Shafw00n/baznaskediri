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

        $detected = SimpleXlsxReader::detectHeaderRow($rows, [
            'no. urut' => 'no_urut',
            'no urut' => 'no_urut',
            'nama barang' => 'nama_barang',
            'merk barang' => 'merk_barang',
            'nama toko pembelian' => 'nama_toko',
            'jenis aset' => 'jenis_aset',
            'kelompok barang' => 'kelompok',
            'jenis barang' => 'jenis_barang',
            'golongan barang' => 'golongan',
            'sumber dana' => 'sumber',
            'harga' => 'harga',
            'tanggal pembelian' => 'tanggal_pembelian',
            'tahun' => 'tahun',
            'no. aset' => 'no_aset',
            'no aset' => 'no_aset',
            'status / kondisi' => 'kondisi',
            'kondisi' => 'kondisi',
            'penanggung jawab' => 'penanggung_jawab',
            'bukti kwitansi' => 'bukti_kwitansi',
            'surat pj' => 'surat_pj',
            'keterangan' => 'keterangan',
        ], ['nama_barang', 'no_aset', 'sumber'], static fn (array $map): bool => ($map['nama_barang'] ?? -1) === 2, 5);

        $startAfter = $detected['headerRow'] ?? 2;
        $col = $detected['map'] ?? [
            'no_urut' => 2,
            'nama_barang' => 3,
            'merk_barang' => 4,
            'nama_toko' => 5,
            'jenis_aset' => 6,
            'kelompok' => 7,
            'jenis_barang' => 8,
            'golongan' => 9,
            'sumber' => 10,
            'harga' => 11,
            'tanggal_pembelian' => 12,
            'tahun' => 13,
            'no_aset' => 14,
            'bukti_kwitansi' => 17,
            'kondisi' => 18,
            'penanggung_jawab' => 19,
            'surat_pj' => 20,
            'keterangan' => 21,
        ];

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $startAfter, $col, $actorId, &$imported, &$skipped): void {
            foreach ($rows as $rowNum => $cells) {
                if ($rowNum <= $startAfter) {
                    continue;
                }

                $noUrutRaw = trim((string) ($cells[$col['no_urut'] ?? -1] ?? ''));
                $namaBarang = trim((string) ($cells[$col['nama_barang'] ?? -1] ?? ''));
                $merkBarang = trim((string) ($cells[$col['merk_barang'] ?? -1] ?? ''));
                $namaToko = trim((string) ($cells[$col['nama_toko'] ?? -1] ?? ''));
                $jenisAsetLabel = trim((string) ($cells[$col['jenis_aset'] ?? -1] ?? 'Aset Tetap (AT)'));
                $kelompokLabel = trim((string) ($cells[$col['kelompok'] ?? -1] ?? 'Inventaris Kantor'));
                $jenisBarangLabel = trim((string) ($cells[$col['jenis_barang'] ?? -1] ?? ''));
                $golonganLabel = trim((string) ($cells[$col['golongan'] ?? -1] ?? ''));
                $sumberLabel = trim((string) ($cells[$col['sumber'] ?? -1] ?? ''));
                $harga = SimpleXlsxReader::parseNominal($cells[$col['harga'] ?? -1] ?? 0);
                $tglBeli = SimpleXlsxReader::parseDate($cells[$col['tanggal_pembelian'] ?? -1] ?? null);
                $tahunRaw = trim((string) ($cells[$col['tahun'] ?? -1] ?? ''));
                $noAset = trim((string) ($cells[$col['no_aset'] ?? -1] ?? ''));
                $buktiLink = trim((string) ($cells[$col['bukti_kwitansi'] ?? -1] ?? ''));
                $kondisiRaw = trim((string) ($cells[$col['kondisi'] ?? -1] ?? 'Baik'));
                $pj = trim((string) ($cells[$col['penanggung_jawab'] ?? -1] ?? ''));
                $suratPjLink = trim((string) ($cells[$col['surat_pj'] ?? -1] ?? ''));
                $ket = trim((string) ($cells[$col['keterangan'] ?? -1] ?? ''));

                if ($namaBarang === '') {
                    continue;
                }

                $parsedParts = $this->parseNoAsetParts($noAset);

                $tahun = is_numeric($tahunRaw)
                    ? (int) $tahunRaw
                    : ($tglBeli ? (int) substr($tglBeli, 0, 4) : ($parsedParts['tahun'] ?? (int) date('Y')));

                $katMeta = AsetReference::resolveKategoriByLabel($jenisAsetLabel)
                    ?? ($parsedParts !== null ? AsetReference::resolveKategoriByLabel($parsedParts['kategori']) : null)
                    ?? ['kode' => '01', 'label' => 'Aset Tetap (AT)'];
                $sumberMeta = AsetReference::resolveSumberByLabel($sumberLabel)
                    ?? ($parsedParts !== null ? AsetReference::resolveSumberByLabel($parsedParts['sumber']) : null)
                    ?? ['kode' => 'AML', 'label' => 'Dana Amil Operasional'];
                $typeMeta = AsetReference::resolveTypeByLabel($golonganLabel)
                    ?? ($parsedParts !== null ? AsetReference::resolveTypeByLabel($parsedParts['type']) : null)
                    ?? [
                        'kode' => $parsedParts['type'] ?? 'KOM',
                        'label' => $golonganLabel !== '' ? $golonganLabel : 'Lainnya',
                        'jenis' => $jenisBarangLabel !== '' ? $jenisBarangLabel : 'Elektronik',
                        'jenis_kode' => $parsedParts['jenis'] ?? '01',
                        'kelompok_kode' => $parsedParts['kelompok'] ?? '04',
                        'kelompok_label' => $kelompokLabel !== '' ? $kelompokLabel : 'Inventaris Kantor',
                    ];

                $noUrutSource = $noUrutRaw !== '' ? $noUrutRaw : ($parsedParts['urut'] ?? '1');
                $noUrut = str_pad((string) ((int) preg_replace('/\D/', '', $noUrutSource) ?: 1), 4, '0', STR_PAD_LEFT);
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

    public function templateWorkbook(): string
    {
        $guideRows = [
            ['ATURAN UMUM', '', 'Isi sheet ARSIP ASET mulai baris ke-2. Kolom No. Urut, Tanggal Pembelian (dd/mm/yyyy), Tahun, dan No. Aset sudah diformat Text. Jika No. Aset dikosongkan, sistem otomatis menyusun nomor dari Golongan Barang + Sumber Dana + Tahun.'],
        ];

        foreach (AsetReference::kategoriAsetOptions() as $kode => $meta) {
            $guideRows[] = ['Jenis Aset', $kode, $meta['label'].' — '.$meta['description']];
        }
        foreach (AsetReference::typeBarangOptions() as $kode => $meta) {
            $guideRows[] = ['Golongan / Type Barang', $kode, "{$meta['label']} (Kelompok: {$meta['kelompok_label']}, Jenis: {$meta['jenis']})"];
        }
        foreach (AsetReference::sumberDanaOptions() as $kode => $label) {
            $guideRows[] = ['Sumber Dana', $kode, $label];
        }
        foreach (AsetReference::kondisiOptions() as $kondisi => $ket) {
            $guideRows[] = ['Kondisi', $kondisi, $ket];
        }

        return SimpleXlsxWriter::buildWorkbook([
            $this->buildAsetSheetDefinition([]),
            [
                'name' => 'ACUAN KODE & PETUNJUK',
                'headers' => ['Kelompok Acuan', 'Kode', 'Label Resmi & Keterangan Pengisian'],
                'widths' => [24, 14, 78],
                'textColumns' => [1],
                'rows' => $guideRows,
            ],
        ]);
    }

    public function exportWorkbook(): string
    {
        $asets = Aset::query()->orderBy('no_urut')->orderBy('id')->get();

        $rows = $asets->values()->map(fn (Aset $a, int $i) => [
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
        ])->all();

        return SimpleXlsxWriter::buildWorkbook([$this->buildAsetSheetDefinition($rows)]);
    }

    /**
     * Skema sheet ARSIP ASET bersama untuk ekspor dan template agar sinkron untuk round-trip impor.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function buildAsetSheetDefinition(array $rows): array
    {
        return [
            'name' => 'ARSIP ASET',
            'headers' => [
                'No', 'No. Urut', 'Nama Barang', 'Merk Barang', 'Nama Toko Pembelian',
                'Jenis Aset', 'Kelompok Barang', 'Jenis Barang', 'Golongan Barang',
                'Sumber Dana', 'Harga', 'Tanggal Pembelian', 'Tahun', 'No. Aset',
                'Status / Kondisi', 'Penanggung Jawab', 'Bukti Kwitansi', 'Surat PJ', 'Keterangan',
            ],
            'widths' => [6, 10, 32, 34, 24, 18, 20, 14, 18, 24, 16, 16, 8, 30, 16, 22, 24, 24, 24],
            'textColumns' => [1, 11, 12, 13],
            'numericColumns' => [0, 10],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{urut: string, type: string, kategori: string, kelompok: string, jenis: string, sumber: string, tahun: int}|null
     */
    private function parseNoAsetParts(string $noAset): ?array
    {
        if (! preg_match('/^(\d+)\/([A-Za-z0-9-]+)\/(\d{2})\/(\d{2})\/(\d{2})\/([A-Za-z0-9]+)\/(\d{4})$/', trim($noAset), $m)) {
            return null;
        }

        return [
            'urut' => $m[1],
            'type' => strtoupper($m[2]),
            'kategori' => $m[3],
            'kelompok' => $m[4],
            'jenis' => $m[5],
            'sumber' => strtoupper($m[6]),
            'tahun' => (int) $m[7],
        ];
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
