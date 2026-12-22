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
        $detected = SimpleXlsxReader::detectHeaderRow($rows, [
            'no' => 'no_agenda',
            'no. agenda' => 'no_agenda',
            'no agenda' => 'no_agenda',
            'status' => 'status',
            'tanggal penerimaan' => 'tanggal_penerimaan',
            'tgl penerimaan' => 'tanggal_penerimaan',
            'no. surat' => 'no_surat',
            'no surat' => 'no_surat',
            'tanggal surat' => 'tanggal_surat',
            'tgl surat' => 'tanggal_surat',
            'asal surat / pengirim' => 'asal_surat',
            'asal surat' => 'asal_surat',
            'perihal / isi ringkas' => 'perihal',
            'perihal' => 'perihal',
            'disposisi / keterangan' => 'disposisi',
            'disposisi' => 'disposisi',
            'no. hp' => 'no_hp',
            'no hp' => 'no_hp',
            'jam' => 'jam',
            'yang mengajukan' => 'yang_mengajukan',
            'link berkas' => 'link_berkas',
        ], ['status', 'tanggal_penerimaan', 'asal_surat', 'perihal'], static fn (array $map): bool => ($map['status'] ?? -1) === 1, 5);

        $startAfter = $detected['headerRow'] ?? 2;
        $col = $detected['map'] ?? [
            'no_agenda' => 1,
            'status' => 2,
            'tanggal_penerimaan' => 3,
            'no_surat' => 4,
            'tanggal_surat' => 5,
            'asal_surat' => 6,
            'perihal' => 7,
            'disposisi' => 8,
            'no_hp' => 9,
            'jam' => 10,
            'yang_mengajukan' => 11,
            'link_berkas' => 12,
        ];

        $imported = 0;
        $skipped = 0;

        foreach ($rows as $rowNum => $cells) {
            if ($rowNum <= $startAfter) {
                continue;
            }

            $noAgendaRaw = trim((string) ($cells[$col['no_agenda'] ?? -1] ?? ''));
            $status = strtoupper(trim((string) ($cells[$col['status'] ?? -1] ?? 'SUDAH')));
            $tglTerima = SimpleXlsxReader::parseDate($cells[$col['tanggal_penerimaan'] ?? -1] ?? null);
            $noSurat = trim((string) ($cells[$col['no_surat'] ?? -1] ?? ''));
            $tglSurat = SimpleXlsxReader::parseDate($cells[$col['tanggal_surat'] ?? -1] ?? null);
            $asal = trim((string) ($cells[$col['asal_surat'] ?? -1] ?? ''));
            $perihal = trim((string) ($cells[$col['perihal'] ?? -1] ?? ''));
            $disposisi = trim((string) ($cells[$col['disposisi'] ?? -1] ?? ''));
            $noHp = trim((string) ($cells[$col['no_hp'] ?? -1] ?? ''));
            $jam = $this->parseExcelTime($cells[$col['jam'] ?? -1] ?? null);
            $pengaju = trim((string) ($cells[$col['yang_mengajukan'] ?? -1] ?? ''));
            $link = trim((string) ($cells[$col['link_berkas'] ?? -1] ?? ''));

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
        $detected = SimpleXlsxReader::detectHeaderRow($rows, [
            'no' => 'no_agenda',
            'no. agenda' => 'no_agenda',
            'no agenda' => 'no_agenda',
            'status' => 'status',
            'no. surat' => 'no_surat',
            'no surat' => 'no_surat',
            'tanggal surat keluar' => 'tanggal_keluar',
            'tgl surat keluar' => 'tanggal_keluar',
            'tujuan' => 'tujuan',
            'perihal' => 'perihal',
            'link berkas' => 'link_berkas',
        ], ['status', 'no_surat', 'tujuan', 'perihal'], static fn (array $map): bool => ($map['status'] ?? -1) === 1, 5);

        $startAfter = $detected['headerRow'] ?? 2;
        $col = $detected['map'] ?? [
            'no_agenda' => 1,
            'status' => 2,
            'no_surat' => 3,
            'tanggal_keluar' => 4,
            'tujuan' => 5,
            'perihal' => 6,
            'link_berkas' => 7,
        ];

        $imported = 0;
        $skipped = 0;

        foreach ($rows as $rowNum => $cells) {
            if ($rowNum <= $startAfter) {
                continue;
            }

            $noAgendaRaw = trim((string) ($cells[$col['no_agenda'] ?? -1] ?? ''));
            $status = strtoupper(trim((string) ($cells[$col['status'] ?? -1] ?? 'SUDAH')));
            $noSurat = trim((string) ($cells[$col['no_surat'] ?? -1] ?? ''));
            $tglKeluar = SimpleXlsxReader::parseDate($cells[$col['tanggal_keluar'] ?? -1] ?? null);
            $tujuan = trim((string) ($cells[$col['tujuan'] ?? -1] ?? ''));
            $perihal = trim((string) ($cells[$col['perihal'] ?? -1] ?? ''));
            $link = trim((string) ($cells[$col['link_berkas'] ?? -1] ?? ''));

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
        $detected = SimpleXlsxReader::detectHeaderRow($rows, [
            'no. proposal' => 'no_proposal',
            'no proposal' => 'no_proposal',
            'status' => 'status_selesai',
            'kategori' => 'kategori',
            'jenis proposal' => 'jenis',
            'program' => 'program',
            'tgl masuk' => 'tanggal_masuk',
            'tanggal masuk' => 'tanggal_masuk',
            'instansi' => 'instansi',
            'pimpinan' => 'pimpinan',
            'pemohon' => 'pemohon',
            'nama diusulkan' => 'nama_diusulkan',
            'nik' => 'nik',
            'ttl' => 'ttl',
            'alamat' => 'alamat',
            'rt' => 'rt',
            'rw' => 'rw',
            'kelurahan' => 'kelurahan',
            'kecamatan' => 'kecamatan',
            'alamat lengkap' => 'alamat_lengkap',
            'pekerjaan' => 'pekerjaan',
            'no. hp' => 'no_hp',
            'no hp' => 'no_hp',
            'jam' => 'jam',
            'nominal' => 'nominal',
            'keterangan' => 'keterangan',
            'tgl realisasi' => 'tanggal_realisasi',
            'tanggal realisasi' => 'tanggal_realisasi',
            'link berkas' => 'link_berkas',
        ], ['status_selesai', 'kategori', 'nama_diusulkan'], static fn (array $map): bool => ($map['no_proposal'] ?? -1) === 0 || ($map['status_selesai'] ?? -1) === 1, 5);

        $startAfter = $detected['headerRow'] ?? 2;
        $col = $detected['map'] ?? [
            'status_selesai' => 2,
            'no_proposal' => 3,
            'kategori' => 4,
            'jenis' => 5,
            'program' => 6,
            'tanggal_masuk' => 7,
            'instansi' => 8,
            'pimpinan' => 9,
            'pemohon' => 10,
            'nama_diusulkan' => 11,
            'nik' => 12,
            'ttl' => 13,
            'alamat' => 14,
            'rt' => 15,
            'rw' => 16,
            'kelurahan' => 17,
            'kecamatan' => 18,
            'alamat_lengkap' => 19,
            'pekerjaan' => 20,
            'no_hp' => 21,
            'jam' => 22,
            'nominal' => 23,
            'keterangan' => 24,
            'tanggal_realisasi' => 25,
            'link_berkas' => 26,
        ];

        $imported = 0;
        $skipped = 0;

        foreach ($rows as $rowNum => $cells) {
            if ($rowNum <= $startAfter) {
                continue;
            }

            $statusSelesai = strtoupper(trim((string) ($cells[$col['status_selesai'] ?? -1] ?? 'BELUM')));
            $noProposal = trim((string) ($cells[$col['no_proposal'] ?? -1] ?? ''));
            $kategori = strtoupper(trim((string) ($cells[$col['kategori'] ?? -1] ?? 'PERORANGAN')));
            $jenis = trim((string) ($cells[$col['jenis'] ?? -1] ?? ''));
            $program = trim((string) ($cells[$col['program'] ?? -1] ?? ''));
            if ($program === '#N/A' || $program === '#REF!' || $program === '#VALUE!') {
                $program = '';
            }
            $tglMasuk = SimpleXlsxReader::parseDate($cells[$col['tanggal_masuk'] ?? -1] ?? null);
            $instansi = trim((string) ($cells[$col['instansi'] ?? -1] ?? ''));
            $pimpinan = trim((string) ($cells[$col['pimpinan'] ?? -1] ?? ''));
            $pemohon = trim((string) ($cells[$col['pemohon'] ?? -1] ?? ''));
            $diusulkan = trim((string) ($cells[$col['nama_diusulkan'] ?? -1] ?? ''));
            $nik = preg_replace('/\D/', '', trim((string) ($cells[$col['nik'] ?? -1] ?? ''))) ?: '';
            $ttl = trim((string) ($cells[$col['ttl'] ?? -1] ?? ''));
            $alamat = trim((string) ($cells[$col['alamat'] ?? -1] ?? ''));
            $rt = trim((string) ($cells[$col['rt'] ?? -1] ?? ''));
            $rw = trim((string) ($cells[$col['rw'] ?? -1] ?? ''));
            $kelurahan = trim((string) ($cells[$col['kelurahan'] ?? -1] ?? ''));
            $kecamatan = trim((string) ($cells[$col['kecamatan'] ?? -1] ?? ''));
            $alamatLengkap = trim((string) ($cells[$col['alamat_lengkap'] ?? -1] ?? ''));
            $pekerjaan = trim((string) ($cells[$col['pekerjaan'] ?? -1] ?? ''));
            $noHp = trim((string) ($cells[$col['no_hp'] ?? -1] ?? ''));
            $jam = $this->parseExcelTime($cells[$col['jam'] ?? -1] ?? null);
            $nominalRaw = $cells[$col['nominal'] ?? -1] ?? null;
            $nominal = ($nominalRaw !== null && trim((string) $nominalRaw) !== '') ? SimpleXlsxReader::parseNominal($nominalRaw) : null;
            $keterangan = trim((string) ($cells[$col['keterangan'] ?? -1] ?? ''));
            $tglRealisasi = $this->formatRealisasi($cells[$col['tanggal_realisasi'] ?? -1] ?? null);
            $link = trim((string) ($cells[$col['link_berkas'] ?? -1] ?? ''));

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

    public function templateWorkbook(): string
    {
        $sheets = $this->buildWorkbookDefinitions([], [], []);
        $sheets[] = [
            'name' => 'PETUNJUK PENGISIAN',
            'headers' => ['PETUNJUK PENGISIAN TEMPLATE ARSIP SURAT & PERMOHONAN — BAZNAS KOTA KEDIRI'],
            'widths' => [120],
            'textColumns' => [0],
            'rows' => [
                ['1. Workbook ini berisi 3 sheet utama: SURAT MASUK, SURAT KELUAR, dan PERMOHONAN MASUK (isi mulai baris ke-2).'],
                ['2. Kolom tanggal (Tanggal Penerimaan, Tanggal Surat, Tanggal Surat Keluar, Tgl Masuk, Tgl Realisasi), No. Surat, No. Proposal, NIK, RT/RW, dan No. HP sudah diformat Text agar nol di depan & 16 digit NIK tidak rusak di Excel.'],
                ['3. Format tanggal: dd/mm/yyyy (contoh: 21/12/2026). Format jam: HH:MM (contoh: 09:30).'],
                ['4. Nilai Status pada SURAT MASUK / SURAT KELUAR / PERMOHONAN MASUK diisi: SUDAH atau BELUM.'],
                ['5. Nilai Kategori pada PERMOHONAN MASUK diisi: PERORANGAN atau LEMBAGA. Nominal diisi angka murni tanpa Rp/titik (contoh: 1500000).'],
                ['6. Anda juga tetap dapat langsung mengunggah file workbook asli kantor atau file hasil Ekspor Excel (.xlsx) dari sistem — baris duplikat otomatis dilewati.'],
            ],
        ];

        return SimpleXlsxWriter::buildWorkbook($sheets);
    }

    public function exportWorkbook(): string
    {
        $suratMasuks = SuratMasuk::query()->orderByDesc('no_agenda')->orderByDesc('id')->get();
        $suratKeluars = SuratKeluar::query()->orderByDesc('no_agenda')->orderByDesc('id')->get();
        $permohonans = SuratPermohonan::query()->orderByDesc('tanggal_masuk')->orderByDesc('id')->get();

        $suratMasukRows = $suratMasuks->values()->map(fn (SuratMasuk $m, int $i) => [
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
        ])->all();

        $suratKeluarRows = $suratKeluars->values()->map(fn (SuratKeluar $k, int $i) => [
            $k->no_agenda ?? ($i + 1),
            $k->status_proses,
            $k->no_surat,
            SimpleXlsxWriter::formatDateId($k->tanggal_surat_keluar),
            $k->tujuan,
            $k->perihal,
            $k->link_berkas ?? '',
        ])->all();

        $permohonanRows = $permohonans->map(fn (SuratPermohonan $p) => [
            $p->no_proposal ?? '',
            $p->status_selesai,
            $p->kategori_proposal,
            $p->jenis_proposal ?? '',
            $p->program_nama ?? '',
            SimpleXlsxWriter::formatDateId($p->tanggal_masuk),
            $p->nama_instansi ?? '',
            $p->pimpinan_organisasi ?? '',
            $p->nama_pemohon ?? '',
            $p->nama_diusulkan,
            $p->nik ?? '',
            $p->ttl ?? '',
            $p->alamat ?? '',
            $p->rt ?? '',
            $p->rw ?? '',
            $p->kelurahan ?? '',
            $p->kecamatan ?? '',
            $p->alamat_lengkap ?? '',
            $p->pekerjaan ?? '',
            $p->no_hp ?? '',
            $p->jam_pengajuan ?? '',
            $p->nominal !== null ? (float) $p->nominal : '',
            $p->keterangan,
            $p->tanggal_realisasi ?? '',
            $p->link_berkas ?? '',
        ])->all();

        return SimpleXlsxWriter::buildWorkbook(
            $this->buildWorkbookDefinitions($suratMasukRows, $suratKeluarRows, $permohonanRows)
        );
    }

    /**
     * Definisi skema sheet bersama untuk ekspor dan template agar 100% sinkron untuk round-trip impor.
     *
     * @param  array<int, array<int, mixed>>  $suratMasukRows
     * @param  array<int, array<int, mixed>>  $suratKeluarRows
     * @param  array<int, array<int, mixed>>  $permohonanRows
     * @return array<int, array<string, mixed>>
     */
    private function buildWorkbookDefinitions(array $suratMasukRows, array $suratKeluarRows, array $permohonanRows): array
    {
        return [
            [
                'name' => 'SURAT MASUK',
                'headers' => ['No', 'Status', 'Tanggal Penerimaan', 'No. Surat', 'Tanggal Surat', 'Asal Surat / Pengirim', 'Perihal / Isi Ringkas', 'Disposisi / Keterangan', 'No. HP', 'Jam', 'Yang Mengajukan', 'Link Berkas'],
                'widths' => [8, 10, 18, 30, 16, 30, 42, 28, 16, 10, 26, 32],
                'textColumns' => [2, 3, 4, 8, 9],
                'numericColumns' => [0],
                'rows' => $suratMasukRows,
            ],
            [
                'name' => 'SURAT KELUAR',
                'headers' => ['No', 'Status', 'No. Surat', 'Tanggal Surat Keluar', 'Tujuan', 'Perihal', 'Link Berkas'],
                'widths' => [8, 10, 32, 18, 34, 48, 32],
                'textColumns' => [2, 3],
                'numericColumns' => [0],
                'rows' => $suratKeluarRows,
            ],
            [
                'name' => 'PERMOHONAN MASUK',
                'headers' => ['No. Proposal', 'Status', 'Kategori', 'Jenis Proposal', 'Program', 'Tgl Masuk', 'Instansi', 'Pimpinan', 'Pemohon', 'Nama Diusulkan', 'NIK', 'TTL', 'Alamat', 'RT', 'RW', 'Kelurahan', 'Kecamatan', 'Alamat Lengkap', 'Pekerjaan', 'No. HP', 'Jam', 'Nominal', 'Keterangan', 'Tgl Realisasi', 'Link Berkas'],
                'widths' => [14, 10, 14, 34, 18, 14, 26, 22, 24, 28, 20, 24, 32, 8, 8, 20, 18, 38, 20, 16, 10, 16, 16, 18, 30],
                'textColumns' => [0, 5, 10, 13, 14, 19, 20, 23],
                'numericColumns' => [21],
                'rows' => $permohonanRows,
            ],
        ];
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
