<?php

namespace App\Services;

use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratPermohonan;
use App\Support\PiiCrypto;
use App\Support\SimpleXlsxReader;
use App\Support\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Layanan impor & ekspor Excel untuk modul Arsip Surat Masuk, Surat Keluar, dan Surat Permohonan.
 */
class ArsipSuratExcelService
{
    public function importWorkbook(string $filePath, ?int $actorId = null): array
    {
        $sheets = SimpleXlsxReader::readAllSheetsRows($filePath);

        $stats = [
            'surat_masuk_imported' => 0,
            'surat_masuk_skipped' => 0,
            'surat_keluar_imported' => 0,
            'surat_keluar_skipped' => 0,
            'permohonan_imported' => 0,
            'permohonan_skipped' => 0,
        ];

        DB::transaction(function () use ($sheets, $actorId, &$stats): void {
            if (isset($sheets['SURAT MASUK'])) {
                [$imp, $skp] = $this->importSuratMasukRows($sheets['SURAT MASUK'], $actorId);
                $stats['surat_masuk_imported'] = $imp;
                $stats['surat_masuk_skipped'] = $skp;
            }

            if (isset($sheets['SURAT KELUAR'])) {
                [$imp, $skp] = $this->importSuratKeluarRows($sheets['SURAT KELUAR'], $actorId);
                $stats['surat_keluar_imported'] = $imp;
                $stats['surat_keluar_skipped'] = $skp;
            }

            if (isset($sheets['PERMOHONAN MASUK'])) {
                [$imp, $skp] = $this->importPermohonanRows($sheets['PERMOHONAN MASUK'], $actorId);
                $stats['permohonan_imported'] = $imp;
                $stats['permohonan_skipped'] = $skp;
            }
        });

        return $stats;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{0: int, 1: int}
     */
    private function importSuratMasukRows(array $rows, ?int $actorId): array
    {
        $imported = 0;
        $skipped = 0;

        foreach ($rows as $rowNum => $cells) {
            if ($rowNum <= 2) {
                continue;
            }

            $noAgendaRaw = trim((string) ($cells[1] ?? '')); // Kolom B
            $status = strtoupper(trim((string) ($cells[2] ?? 'SUDAH'))); // Kolom C
            $tglTerima = SimpleXlsxReader::parseDate($cells[3] ?? null); // Kolom D
            $noSurat = trim((string) ($cells[4] ?? '')); // Kolom E
            $tglSurat = SimpleXlsxReader::parseDate($cells[5] ?? null); // Kolom F
            $asal = trim((string) ($cells[6] ?? '')); // Kolom G
            $perihal = trim((string) ($cells[7] ?? '')); // Kolom H
            $disposisi = trim((string) ($cells[8] ?? '')); // Kolom I
            $noHp = trim((string) ($cells[9] ?? '')); // Kolom J
            $jam = $this->parseExcelTime($cells[10] ?? null); // Kolom K
            $pengaju = trim((string) ($cells[11] ?? '')); // Kolom L
            $link = trim((string) ($cells[12] ?? '')); // Kolom M

            if ($noSurat === '' && $perihal === '' && $asal === '') {
                continue;
            }

            $noAgenda = is_numeric($noAgendaRaw) ? (int) round((float) $noAgendaRaw) : null;

            $exists = SuratMasuk::query()
                ->when($noSurat !== '', fn ($q) => $q->where('no_surat', $noSurat))
                ->where('asal_surat', $asal !== '' ? $asal : '-')
                ->when($tglTerima !== null, fn ($q) => $q->whereDate('tanggal_penerimaan', $tglTerima))
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            SuratMasuk::create([
                'no_agenda' => $noAgenda,
                'status_proses' => in_array($status, ['SUDAH', 'BELUM'], true) ? $status : 'SUDAH',
                'tanggal_penerimaan' => $tglTerima,
                'no_surat' => $noSurat !== '' ? $noSurat : null,
                'tanggal_surat' => $tglSurat,
                'asal_surat' => $asal !== '' ? $asal : '-',
                'perihal' => $perihal !== '' ? $perihal : '-',
                'keterangan_disposisi' => $disposisi !== '' ? $disposisi : null,
                'no_hp' => ($noHp !== '' && $noHp !== '0') ? $noHp : null,
                'jam_pengajuan' => $jam,
                'yang_mengajukan' => $pengaju !== '' ? $pengaju : null,
                'link_berkas' => $link !== '' ? $link : null,
                'created_by' => $actorId,
            ]);
            $imported++;
        }

        return [$imported, $skipped];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{0: int, 1: int}
     */
    private function importSuratKeluarRows(array $rows, ?int $actorId): array
    {
        $imported = 0;
        $skipped = 0;

        foreach ($rows as $rowNum => $cells) {
            if ($rowNum <= 2) {
                continue;
            }

            $noAgendaRaw = trim((string) ($cells[1] ?? '')); // B
            $status = strtoupper(trim((string) ($cells[2] ?? 'SUDAH'))); // C
            $noSurat = trim((string) ($cells[3] ?? '')); // D
            $tglKeluar = SimpleXlsxReader::parseDate($cells[4] ?? null); // E
            $tujuan = trim((string) ($cells[5] ?? '')); // F
            $perihal = trim((string) ($cells[6] ?? '')); // G
            $link = trim((string) ($cells[7] ?? '')); // H

            if ($noSurat === '' && $tujuan === '' && $perihal === '') {
                continue;
            }

            $noAgenda = is_numeric($noAgendaRaw) ? (int) round((float) $noAgendaRaw) : null;

            $exists = SuratKeluar::query()
                ->where('no_surat', $noSurat !== '' ? $noSurat : '-')
                ->where('tujuan', $tujuan !== '' ? $tujuan : '-')
                ->when($tglKeluar !== null, fn ($q) => $q->whereDate('tanggal_surat_keluar', $tglKeluar))
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            SuratKeluar::create([
                'no_agenda' => $noAgenda,
                'status_proses' => in_array($status, ['SUDAH', 'BELUM'], true) ? $status : 'SUDAH',
                'no_surat' => $noSurat !== '' ? $noSurat : '-',
                'tanggal_surat_keluar' => $tglKeluar,
                'tujuan' => $tujuan !== '' ? $tujuan : '-',
                'perihal' => $perihal !== '' ? $perihal : '-',
                'link_berkas' => $link !== '' ? $link : null,
                'created_by' => $actorId,
            ]);
            $imported++;
        }

        return [$imported, $skipped];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{0: int, 1: int}
     */
    private function importPermohonanRows(array $rows, ?int $actorId): array
    {
        $imported = 0;
        $skipped = 0;

        foreach ($rows as $rowNum => $cells) {
            if ($rowNum <= 2) {
                continue;
            }

            $statusSelesai = strtoupper(trim((string) ($cells[2] ?? 'BELUM'))); // C
            $noProposal = trim((string) ($cells[3] ?? '')); // D
            $kategori = strtoupper(trim((string) ($cells[4] ?? 'PERORANGAN'))); // E
            $jenis = trim((string) ($cells[5] ?? '')); // F
            $program = trim((string) ($cells[6] ?? '')); // G
            if ($program === '#N/A' || $program === '#REF!' || $program === '#VALUE!') {
                $program = '';
            }
            $tglMasuk = SimpleXlsxReader::parseDate($cells[7] ?? null); // H
            $instansi = trim((string) ($cells[8] ?? '')); // I
            $pimpinan = trim((string) ($cells[9] ?? '')); // J
            $pemohon = trim((string) ($cells[10] ?? '')); // K
            $diusulkan = trim((string) ($cells[11] ?? '')); // L
            $nik = preg_replace('/\D/', '', trim((string) ($cells[12] ?? ''))) ?: ''; // M
            $ttl = trim((string) ($cells[13] ?? '')); // N
            $alamat = trim((string) ($cells[14] ?? '')); // O
            $rt = trim((string) ($cells[15] ?? '')); // P
            $rw = trim((string) ($cells[16] ?? '')); // Q
            $kelurahan = trim((string) ($cells[17] ?? '')); // R
            $kecamatan = trim((string) ($cells[18] ?? '')); // S
            $alamatLengkap = trim((string) ($cells[19] ?? '')); // T
            $pekerjaan = trim((string) ($cells[20] ?? '')); // U
            $noHp = trim((string) ($cells[21] ?? '')); // V
            $jam = $this->parseExcelTime($cells[22] ?? null); // W
            $nominalRaw = $cells[23] ?? null; // X
            $nominal = ($nominalRaw !== null && trim((string) $nominalRaw) !== '') ? SimpleXlsxReader::parseNominal($nominalRaw) : null;
            $keterangan = trim((string) ($cells[24] ?? '')); // Y
            $tglRealisasi = $this->formatRealisasi($cells[25] ?? null); // Z
            $link = trim((string) ($cells[26] ?? '')); // AA

            if ($diusulkan === '' && $pemohon === '' && $noProposal === '') {
                continue;
            }

            $namaTarget = $diusulkan !== '' ? $diusulkan : $pemohon;
            $nikHash = $nik !== '' ? PiiCrypto::hashId($nik) : null;

            $exists = SuratPermohonan::query()
                ->when($noProposal !== '', fn ($q) => $q->where('no_proposal', $noProposal))
                ->where('nama_diusulkan', $namaTarget)
                ->when($nikHash !== null, fn ($q) => $q->orWhere(function ($sub) use ($noProposal, $nikHash) {
                    $sub->where('no_proposal', $noProposal)->where('nik_hash', $nikHash);
                }))
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            SuratPermohonan::create([
                'no_proposal' => $noProposal !== '' ? $noProposal : null,
                'status_selesai' => in_array($statusSelesai, ['SUDAH', 'BELUM'], true) ? $statusSelesai : 'BELUM',
                'kategori_proposal' => in_array($kategori, ['PERORANGAN', 'LEMBAGA'], true) ? $kategori : 'PERORANGAN',
                'jenis_proposal' => $jenis !== '' ? $jenis : null,
                'program_nama' => $program !== '' ? $program : null,
                'tanggal_masuk' => $tglMasuk,
                'jam_pengajuan' => $jam,
                'nama_instansi' => $instansi !== '' ? $instansi : null,
                'pimpinan_organisasi' => $pimpinan !== '' ? $pimpinan : null,
                'nama_pemohon' => $pemohon !== '' ? $pemohon : null,
                'nama_diusulkan' => $namaTarget !== '' ? $namaTarget : '-',
                'nik' => $nik !== '' ? $nik : null,
                'ttl' => $ttl !== '' ? $ttl : null,
                'alamat' => $alamat !== '' ? $alamat : null,
                'rt' => $rt !== '' ? $rt : null,
                'rw' => $rw !== '' ? $rw : null,
                'kelurahan' => $kelurahan !== '' ? $kelurahan : null,
                'kecamatan' => $kecamatan !== '' ? $kecamatan : null,
                'alamat_lengkap' => $alamatLengkap !== '' ? $alamatLengkap : null,
                'pekerjaan' => $pekerjaan !== '' ? $pekerjaan : null,
                'no_hp' => ($noHp !== '' && $noHp !== '0') ? $noHp : null,
                'nominal' => $nominal,
                'keterangan' => $keterangan !== '' ? $keterangan : ($statusSelesai === 'SUDAH' ? 'Selesai' : 'In Progress'),
                'tanggal_realisasi' => $tglRealisasi,
                'link_berkas' => $link !== '' ? $link : null,
                'created_by' => $actorId,
            ]);
            $imported++;
        }

        return [$imported, $skipped];
    }

    public function exportWorkbook(): string
    {
        $suratMasuks = SuratMasuk::query()->orderByDesc('no_agenda')->orderByDesc('id')->get();
        $suratKeluars = SuratKeluar::query()->orderByDesc('no_agenda')->orderByDesc('id')->get();
        $permohonans = SuratPermohonan::query()->orderByDesc('tanggal_masuk')->orderByDesc('id')->get();

        $sheets = [
            [
                'name' => 'SURAT MASUK',
                'headers' => ['No', 'Status', 'Tanggal Penerimaan', 'No. Surat', 'Tanggal Surat', 'Asal Surat / Pengirim', 'Perihal / Isi Ringkas', 'Disposisi / Keterangan', 'No. HP', 'Jam', 'Yang Mengajukan', 'Link Berkas'],
                'widths' => [8, 10, 18, 30, 16, 30, 42, 28, 16, 10, 26, 32],
                'textColumns' => [3, 8],
                'rows' => $suratMasuks->values()->map(fn (SuratMasuk $m, int $i) => [
                    $m->no_agenda ?? ($i + 1),
                    $m->status_proses,
                    SimpleXlsxWriter::formatDateId($m->tanggal_penerimaan),
                    $m->no_surat ?? '',
                    SimpleXlsxWriter::formatDateId($m->tanggal_surat),
                    $m->asal_surat,
                    $m->perihal,
                    $m->keterangan_disposisi ?? '',
                    $m->no_hp ?? '',
                    $m->jam_pengajuan ?? '',
                    $m->yang_mengajukan ?? '',
                    $m->link_berkas ?? '',
                ])->all(),
            ],
            [
                'name' => 'SURAT KELUAR',
                'headers' => ['No', 'Status', 'No. Surat', 'Tanggal Surat Keluar', 'Tujuan', 'Perihal', 'Link Berkas'],
                'widths' => [8, 10, 32, 18, 34, 48, 32],
                'textColumns' => [2],
                'rows' => $suratKeluars->values()->map(fn (SuratKeluar $k, int $i) => [
                    $k->no_agenda ?? ($i + 1),
                    $k->status_proses,
                    $k->no_surat,
                    SimpleXlsxWriter::formatDateId($k->tanggal_surat_keluar),
                    $k->tujuan,
                    $k->perihal,
                    $k->link_berkas ?? '',
                ])->all(),
            ],
            [
                'name' => 'PERMOHONAN MASUK',
                'headers' => ['No. Proposal', 'Status', 'Kategori', 'Jenis Proposal', 'Program', 'Tgl Masuk', 'Instansi', 'Pemohon', 'Nama Diusulkan', 'NIK', 'Kelurahan', 'Kecamatan', 'No. HP', 'Nominal', 'Keterangan', 'Tgl Realisasi', 'Link Berkas'],
                'widths' => [14, 10, 14, 34, 18, 14, 26, 24, 28, 20, 20, 18, 16, 16, 16, 18, 30],
                'textColumns' => [0, 9, 12],
                'numericColumns' => [13],
                'rows' => $permohonans->map(fn (SuratPermohonan $p) => [
                    $p->no_proposal ?? '',
                    $p->status_selesai,
                    $p->kategori_proposal,
                    $p->jenis_proposal ?? '',
                    $p->program_nama ?? '',
                    SimpleXlsxWriter::formatDateId($p->tanggal_masuk),
                    $p->nama_instansi ?? '',
                    $p->nama_pemohon ?? '',
                    $p->nama_diusulkan,
                    $p->nik ?? '',
                    $p->kelurahan ?? '',
                    $p->kecamatan ?? '',
                    $p->no_hp ?? '',
                    $p->nominal !== null ? (float) $p->nominal : '',
                    $p->keterangan,
                    $p->tanggal_realisasi ?? '',
                    $p->link_berkas ?? '',
                ])->all(),
            ],
        ];

        return SimpleXlsxWriter::buildWorkbook($sheets);
    }

    private function parseExcelTime(mixed $raw): ?string
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return null;
        }

        if (is_numeric($val)) {
            $num = (float) $val;
            $frac = $num >= 1 ? ($num - floor($num)) : $num;
            if ($frac <= 0) {
                return null;
            }
            $totalMinutes = (int) round($frac * 1440);
            $h = (int) floor($totalMinutes / 60) % 24;
            $m = $totalMinutes % 60;

            return sprintf('%02d:%02d', $h, $m);
        }

        if (preg_match('/(\d{1,2})[:.](\d{2})/', $val, $m)) {
            return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }

        return substr($val, 0, 20);
    }

    private function formatRealisasi(mixed $raw): ?string
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return null;
        }

        if (is_numeric($val) && (float) $val >= 25000 && (float) $val <= 75000) {
            return Carbon::createFromDate(1899, 12, 30)->addDays((int) floor((float) $val))->format('d/m/Y');
        }

        return substr($val, 0, 120);
    }
}
