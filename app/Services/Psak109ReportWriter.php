<?php

namespace App\Services;

use App\Support\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Pembangun workbook Excel (.xlsx) Laporan Konsolidasi Keuangan PSAK 109 & Rekap 4 Bidang BAZNAS.
 */
class Psak109ReportWriter
{
    /**
     * @param  array<int, array{
     *     kantong: string,
     *     masuk: float,
     *     penyaluran: float,
     *     amil_ops: float,
     *     saldo: float,
     *     catatan: string
     * }>  $psakRows
     * @param  Collection<int, array{bulan: string, masuk: float, keluar: float, selisih: float}>  $bulanan
     * @param  Collection<int, array{label: string, mustahik: int, transaksi: int, total: float, persen: float}>  $asnafRows
     * @param  array<int, array{kode_atau_jenis: string, kategori: string, unit_atau_jumlah: int, nominal: float, keterangan: string}>  $opsAdminRows
     */
    public function build(
        Carbon $dari,
        Carbon $sampai,
        array $psakRows,
        Collection $bulanan,
        Collection $asnafRows,
        array $opsAdminRows
    ): string {
        $sheets = [
            [
                'name' => 'Konsolidasi PSAK 109',
                'headers' => ['No', 'Kantong / Jenis Dana', 'Periode', 'Penerimaan (Rp)', 'Penyaluran / Program (Rp)', 'Operasional Amil (Rp)', 'Surplus / Saldo (Rp)', 'Keterangan'],
                'widths' => [6, 30, 24, 20, 24, 22, 22, 38],
                'textColumns' => [2],
                'numericColumns' => [0, 3, 4, 5, 6],
                'rows' => collect($psakRows)->values()->map(fn (array $r, int $i) => [
                    $i + 1,
                    $r['kantong'],
                    $dari->format('d/m/Y').' - '.$sampai->format('d/m/Y'),
                    $r['masuk'],
                    $r['penyaluran'],
                    $r['amil_ops'],
                    $r['saldo'],
                    $r['catatan'],
                ])->all(),
            ],
            [
                'name' => 'Rekap Bulanan ZIS',
                'headers' => ['No', 'Bulan', 'Kas Masuk ZIS (Rp)', 'Kas Keluar Asnaf (Rp)', 'Selisih Bersih (Rp)'],
                'widths' => [6, 22, 22, 22, 22],
                'textColumns' => [1],
                'numericColumns' => [0, 2, 3, 4],
                'rows' => $bulanan->values()->map(fn (array $row, int $i) => [
                    $i + 1,
                    Carbon::createFromFormat('Y-m', $row['bulan'])->locale('id')->translatedFormat('F Y'),
                    $row['masuk'],
                    $row['keluar'],
                    $row['selisih'],
                ])->all(),
            ],
            [
                'name' => 'Realisasi Asnaf',
                'headers' => ['No', 'Kategori Asnaf', 'Mustahik Penerima', 'Jumlah Transaksi', 'Nominal Tersalur (Rp)', 'Porsi (%)'],
                'widths' => [6, 24, 20, 18, 24, 14],
                'numericColumns' => [0, 2, 3, 4, 5],
                'rows' => $asnafRows->values()->map(fn (array $r, int $i) => [
                    $i + 1,
                    $r['label'],
                    $r['mustahik'],
                    $r['transaksi'],
                    $r['total'],
                    $r['persen'],
                ])->all(),
            ],
            [
                'name' => 'Operasional & Administrasi',
                'headers' => ['No', 'Modul / Uraian Rekap', 'Kategori / Sumber', 'Jumlah Unit / Berkas', 'Total Nilai (Rp)', 'Ringkasan'],
                'widths' => [6, 30, 24, 20, 22, 42],
                'numericColumns' => [0, 3, 4],
                'rows' => collect($opsAdminRows)->values()->map(fn (array $r, int $i) => [
                    $i + 1,
                    $r['kode_atau_jenis'],
                    $r['kategori'],
                    $r['unit_atau_jumlah'],
                    $r['nominal'],
                    $r['keterangan'],
                ])->all(),
            ],
        ];

        return SimpleXlsxWriter::buildWorkbook($sheets);
    }
}
