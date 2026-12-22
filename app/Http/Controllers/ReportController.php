<?php

namespace App\Http\Controllers;

use App\Enums\AsnafEnum;
use App\Enums\BidangEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\KategoriMustahikEnum;
use App\Enums\MetodePembayaranEnum;
use App\Enums\PermissionEnum;
use App\Models\AmilOperasional;
use App\Models\Aset;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\HibahOperasional;
use App\Models\Penyaluran;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratPermohonan;
use App\Models\User;
use App\Services\KasKeluarSimbaExportWriter;
use App\Services\KasMasukSimbaExportWriter;
use App\Services\Psak109ReportWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasPermission(PermissionEnum::VIEW_LAPORAN), 403);

        $dari = $request->date('dari') ?? now()->startOfYear();
        $sampai = $request->date('sampai') ?? now();
        $startDate = $dari->copy()->toDateString();
        $endDate = $sampai->copy()->toDateString();
        $jenisDana = $request->get('jenis_dana');
        $kategoriProgram = $request->get('kategori_program');
        $status = DonationStatusEnum::tryFrom((string) $request->get('status'))?->value;
        $effectiveStatus = $status ?? DonationStatusEnum::APPROVED->value;

        $perms = $this->resolvePerms($user);
        $tabMeta = $this->resolveActiveTab($request->string('tab')->toString(), $user, $perms);

        // Ringkasan ZIS dasar tetap dihitung untuk konsistensi view variable & tab ZIS/Keuangan
        $donasiQuery = Donasi::whereBetween('tanggal', [$startDate, $endDate])
            ->when($jenisDana, fn ($q) => $q->where('jenis_dana', $jenisDana))
            ->where('status', $effectiveStatus);

        $penyaluranQuery = Penyaluran::whereBetween('tanggal', [$startDate, $endDate])
            ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
            ->where('status', $effectiveStatus);

        $totalMasuk = (float) (clone $donasiQuery)->sum('jumlah');
        $totalKeluar = (float) (clone $penyaluranQuery)->sum('jumlah');
        $saldo = $totalMasuk - $totalKeluar;
        $acrPercent = $totalMasuk > 0 ? round(($totalKeluar / $totalMasuk) * 100, 1) : 0.0;

        $bulanan = $this->monthlyBreakdown($startDate, $endDate, $jenisDana, $kategoriProgram, $effectiveStatus);

        $topMuzakis = $perms['pengumpulan']
            ? (clone $donasiQuery)
                ->select('muzaki_id')
                ->selectRaw('SUM(jumlah) as total, COUNT(*) as tx_count')
                ->with('muzaki')
                ->groupBy('muzaki_id')
                ->orderByDesc('total')
                ->limit(10)
                ->get()
            : collect();

        $asnafBreakdown = $perms['pendistribusian']
            ? $this->asnafBreakdown($startDate, $endDate, $kategoriProgram, $effectiveStatus)
            : collect();

        // Pertahankan nama variabel lama untuk kompatibilitas, kini mencerminkan distribusi realisasi asnaf pada periode filter
        $distribusiMustahik = $asnafBreakdown;

        $performaProgram = $perms['pendistribusian']
            ? Penyaluran::with('program:id,nama')
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
                ->where('status', $effectiveStatus)
                ->selectRaw('program_id, kategori_program, COUNT(*) as jumlah_transaksi, COUNT(DISTINCT mustahik_id) as jumlah_mustahik, SUM(jumlah) as total')
                ->groupBy('program_id', 'kategori_program')
                ->orderByDesc('total')
                ->get()
                ->map(function ($row) {
                    $row->resolved_label = $row->program?->nama ?? ($row->kategori_program ?: 'Penyaluran Umum');

                    return $row;
                })
            : collect();

        $kategoriOptions = Penyaluran::query()->distinct()->pluck('kategori_program')->filter()->values();

        // Data khusus per Bidang
        $pengumpulanDetail = $perms['pengumpulan']
            ? $this->pengumpulanDetail($startDate, $endDate, $jenisDana, $effectiveStatus, $dari, $sampai)
            : null;

        $pendistribusianDetail = $perms['pendistribusian']
            ? $this->pendistribusianDetail($startDate, $endDate, $kategoriProgram, $effectiveStatus)
            : null;

        $administrasiDetail = $perms['administrasi']
            ? $this->administrasiDetail($perms, $startDate, $endDate)
            : null;

        $psakRows = $perms['keuangan']
            ? $this->psak109Summary($startDate, $endDate, $effectiveStatus)
            : [];

        return view('laporan', compact(
            'dari', 'sampai', 'jenisDana', 'kategoriProgram', 'status', 'effectiveStatus',
            'totalMasuk', 'totalKeluar', 'saldo', 'acrPercent',
            'bulanan', 'topMuzakis', 'distribusiMustahik', 'asnafBreakdown', 'performaProgram',
            'kategoriOptions', 'perms', 'tabMeta', 'pengumpulanDetail',
            'pendistribusianDetail', 'administrasiDetail', 'psakRows'
        ));
    }

    public function export(
        Request $request,
        KasMasukSimbaExportWriter $kasMasukSimbaWriter,
        KasKeluarSimbaExportWriter $kasKeluarSimbaWriter,
        Psak109ReportWriter $psakWriter
    ) {
        $user = $request->user();
        abort_unless($user->hasPermission(PermissionEnum::VIEW_LAPORAN), 403);
        abort_unless($user->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $perms = $this->resolvePerms($user);
        $dari = $request->date('dari') ?? now()->startOfYear();
        $sampai = $request->date('sampai') ?? now();
        $startDate = $dari->copy()->toDateString();
        $endDate = $sampai->copy()->toDateString();
        $jenisDana = $request->get('jenis_dana');
        $kategoriProgram = $request->get('kategori_program');
        $effectiveStatus = DonationStatusEnum::tryFrom((string) $request->get('status'))?->value
            ?? DonationStatusEnum::APPROVED->value;
        $format = (string) $request->get('format', 'csv');

        if ($format === 'simba_kas_masuk') {
            abort_unless($perms['canDonasi'], 403);

            $masuk = Donasi::with('muzaki')->whereBetween('tanggal', [$startDate, $endDate])
                ->when($jenisDana, fn ($q) => $q->where('jenis_dana', $jenisDana))
                ->where('status', $effectiveStatus)
                ->orderBy('tanggal')
                ->orderBy('id')
                ->get();

            return response($kasMasukSimbaWriter->build($masuk), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.KasMasukSimbaExportWriter::FILE_PREFIX.$dari->format('Ymd').'-'.$sampai->format('Ymd').'.xlsx"',
            ]);
        }

        if ($format === 'simba_kas_keluar') {
            abort_unless($perms['canPenyaluran'], 403);

            $keluar = Penyaluran::with('mustahik', 'program')->whereBetween('tanggal', [$startDate, $endDate])
                ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
                ->where('status', $effectiveStatus)
                ->orderBy('tanggal')
                ->orderBy('id')
                ->get();

            return response($kasKeluarSimbaWriter->build($keluar), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.KasKeluarSimbaExportWriter::FILE_PREFIX.$dari->format('Ymd').'-'.$sampai->format('Ymd').'.xlsx"',
            ]);
        }

        if ($format === 'psak109') {
            abort_unless($perms['keuangan'], 403);

            $psakRows = $this->psak109Summary($startDate, $endDate, $effectiveStatus);
            $bulanan = $this->monthlyBreakdown($startDate, $endDate, $jenisDana, $kategoriProgram, $effectiveStatus);
            $asnafRows = $this->asnafBreakdown($startDate, $endDate, $kategoriProgram, $effectiveStatus);
            $opsAdminRows = $this->buildOpsAdminExportRows($startDate, $endDate);

            $binary = $psakWriter->build($dari, $sampai, $psakRows, $bulanan, $asnafRows, $opsAdminRows);

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="laporan-konsolidasi-psak109-'.$dari->format('Ymd').'-'.$sampai->format('Ymd').'.xlsx"',
            ]);
        }

        $masuk = $perms['canDonasi']
            ? Donasi::with('muzaki')->whereBetween('tanggal', [$startDate, $endDate])
                ->when($jenisDana, fn ($q) => $q->where('jenis_dana', $jenisDana))
                ->where('status', $effectiveStatus)
                ->orderBy('tanggal')
                ->get()
            : collect();

        $keluar = $perms['canPenyaluran']
            ? Penyaluran::with('mustahik', 'program')->whereBetween('tanggal', [$startDate, $endDate])
                ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
                ->where('status', $effectiveStatus)
                ->orderBy('tanggal')
                ->get()
            : collect();

        $filename = 'laporan-'.$dari->format('Ymd').'-'.$sampai->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($masuk, $keluar, $perms) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");

            if ($perms['canDonasi']) {
                fputcsv($handle, ['REKAP KAS MASUK']);
                fputcsv($handle, ['Tanggal', 'Muzaki', 'Jenis Dana', 'Metode', 'Nominal', 'Status']);
                foreach ($masuk as $d) {
                    fputcsv($handle, [
                        $d->tanggal?->format('Y-m-d'), $d->muzaki?->nama,
                        $d->jenis_dana?->value, $d->metode?->value,
                        (float) $d->jumlah, $d->status?->value,
                    ]);
                }
            }

            if ($perms['canPenyaluran']) {
                if ($perms['canDonasi']) {
                    fputcsv($handle, []);
                }
                fputcsv($handle, ['REKAP KAS KELUAR']);
                fputcsv($handle, ['Tanggal', 'Mustahik', 'Program', 'Kategori Program', 'Jenis Bantuan', 'Nominal', 'Status']);
                foreach ($keluar as $p) {
                    fputcsv($handle, [
                        $p->tanggal?->format('Y-m-d'), $p->mustahik?->nama,
                        $p->program?->nama ?? ($p->kategori_program ?: '-'), $p->kategori_program, $p->jenis_bantuan,
                        (float) $p->jumlah, $p->status?->value,
                    ]);
                }
            }

            fclose($handle);
        }, $filename);
    }

    /**
     * @return array<string, bool>
     */
    private function resolvePerms(User $user): array
    {
        $canDonasi = $user->hasPermission(PermissionEnum::VIEW_DONASI);
        $canMuzaki = $user->hasPermission(PermissionEnum::VIEW_MUZAKIS);
        $canPenyaluran = $user->hasPermission(PermissionEnum::VIEW_PENYALURAN);
        $canMustahik = $user->hasPermission(PermissionEnum::VIEW_MUSTAHIKS);
        $canAmilOps = $user->hasPermission(PermissionEnum::VIEW_AMIL_OPERASIONAL);
        $canHibahOps = $user->hasPermission(PermissionEnum::VIEW_HIBAH_OPERASIONAL);
        $canArsipSurat = $user->hasPermission(PermissionEnum::VIEW_ARSIP_SURAT);
        $canAset = $user->hasPermission(PermissionEnum::VIEW_ASET);
        $canExport = $user->hasPermission(PermissionEnum::EXPORT_DATA);

        $pengumpulan = $canDonasi || $canMuzaki;
        $pendistribusian = $canPenyaluran || $canMustahik;
        $administrasi = $canAmilOps || $canHibahOps || $canArsipSurat || $canAset;
        $keuangan = ($canDonasi && $canPenyaluran) || $user->isSuperAdmin() || $user->isAdmin() || $user->bidang === BidangEnum::PERENCANAAN_KEUANGAN;

        return compact(
            'canDonasi', 'canMuzaki', 'canPenyaluran', 'canMustahik',
            'canAmilOps', 'canHibahOps', 'canArsipSurat', 'canAset', 'canExport',
            'pengumpulan', 'pendistribusian', 'administrasi', 'keuangan'
        );
    }

    /**
     * @param  array<string, bool>  $perms
     * @return array{active: string, tabs: array<string, string>}
     */
    private function resolveActiveTab(string $requested, User $user, array $perms): array
    {
        $candidates = [
            'keuangan' => [$perms['keuangan'], 'Keuangan & PSAK 109 (Bidang III)'],
            'pengumpulan' => [$perms['pengumpulan'], 'Pengumpulan (Bidang I)'],
            'pendistribusian' => [$perms['pendistribusian'], 'Pendistribusian (Bidang II)'],
            'administrasi' => [$perms['administrasi'], 'Administrasi & Umum (Bidang IV)'],
        ];

        $tabs = [];
        foreach ($candidates as $key => [$allowed, $label]) {
            if ($allowed) {
                $tabs[$key] = $label;
            }
        }

        if ($tabs === []) {
            $tabs['keuangan'] = 'Ringkasan ZIS';
        }

        $preferred = match ($user->bidang) {
            BidangEnum::PENGUMPULAN => 'pengumpulan',
            BidangEnum::PENDISTRIBUSIAN => 'pendistribusian',
            BidangEnum::ADMINISTRASI_SDM_UMUM => 'administrasi',
            default => 'keuangan',
        };

        $default = isset($tabs[$preferred]) ? $preferred : (string) array_key_first($tabs);
        $active = isset($tabs[$requested]) ? $requested : $default;

        return ['active' => $active, 'tabs' => $tabs];
    }

    /**
     * @return Collection<int, array{bulan: string, masuk: float, keluar: float, selisih: float}>
     */
    private function monthlyBreakdown(string $startDate, string $endDate, ?string $jenisDana, ?string $kategoriProgram, string $effectiveStatus): Collection
    {
        $ymExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', tanggal)"
            : 'DATE_FORMAT(tanggal, "%Y-%m")';

        $masukBulanan = Donasi::whereBetween('tanggal', [$startDate, $endDate])
            ->when($jenisDana, fn ($q) => $q->where('jenis_dana', $jenisDana))
            ->where('status', $effectiveStatus)
            ->selectRaw("{$ymExpr} as bulan, SUM(jumlah) as total")
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->pluck('total', 'bulan');

        $keluarBulanan = Penyaluran::whereBetween('tanggal', [$startDate, $endDate])
            ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
            ->where('status', $effectiveStatus)
            ->selectRaw("{$ymExpr} as bulan, SUM(jumlah) as total")
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->pluck('total', 'bulan');

        return collect($masukBulanan->keys()->merge($keluarBulanan->keys())->unique()->sort())
            ->map(fn (string $bulan) => [
                'bulan' => $bulan,
                'masuk' => (float) ($masukBulanan[$bulan] ?? 0),
                'keluar' => (float) ($keluarBulanan[$bulan] ?? 0),
                'selisih' => (float) ($masukBulanan[$bulan] ?? 0) - (float) ($keluarBulanan[$bulan] ?? 0),
            ])
            ->values();
    }

    /**
     * Realisasi penyaluran per 8 Asnaf pada rentang filter tanggal & status.
     *
     * @return Collection<int, array{key: string, label: string, mustahik: int, transaksi: int, total: float, persen: float}>
     */
    private function asnafBreakdown(string $startDate, string $endDate, ?string $kategoriProgram, string $effectiveStatus): Collection
    {
        $rows = DB::table('penyalurans')
            ->leftJoin('mustahiks', 'penyalurans.mustahik_id', '=', 'mustahiks.id')
            ->whereNull('penyalurans.deleted_at')
            ->whereBetween('penyalurans.tanggal', [$startDate, $endDate])
            ->when($kategoriProgram, fn ($q) => $q->where('penyalurans.kategori_program', $kategoriProgram))
            ->where('penyalurans.status', $effectiveStatus)
            ->selectRaw("COALESCE(NULLIF(penyalurans.asnaf, ''), mustahiks.kategori, 'lainnya') as asnaf_key, COUNT(DISTINCT penyalurans.mustahik_id) as mustahik_cnt, COUNT(*) as tx_cnt, COALESCE(SUM(penyalurans.jumlah), 0) as total")
            ->groupBy('asnaf_key')
            ->get();

        $merged = [];
        foreach ($rows as $r) {
            $rawKey = strtolower(trim((string) $r->asnaf_key));
            $enum = AsnafEnum::tryFrom($rawKey);
            $label = $enum?->label()
                ?? KategoriMustahikEnum::tryFrom($rawKey)?->label()
                ?? 'Lainnya';

            if (! isset($merged[$label])) {
                $merged[$label] = [
                    'key' => $enum?->value ?? 'lainnya',
                    'label' => $label,
                    'mustahik' => 0,
                    'transaksi' => 0,
                    'total' => 0.0,
                ];
            }
            $merged[$label]['mustahik'] += (int) $r->mustahik_cnt;
            $merged[$label]['transaksi'] += (int) $r->tx_cnt;
            $merged[$label]['total'] += (float) $r->total;
        }

        uasort($merged, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);
        $grand = max(1.0, array_sum(array_column($merged, 'total')));

        return collect($merged)->map(function (array $item) use ($grand) {
            $item['persen'] = round(($item['total'] / $grand) * 100, 1);

            return $item;
        })->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function pengumpulanDetail(
        string $startDate,
        string $endDate,
        ?string $jenisDana,
        string $effectiveStatus,
        Carbon $dari,
        Carbon $sampai
    ): array {
        $byJenis = DB::table('donasis')
            ->whereNull('deleted_at')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->when($jenisDana, fn ($q) => $q->where('jenis_dana', $jenisDana))
            ->where('status', $effectiveStatus)
            ->selectRaw('jenis_dana, COUNT(*) as tx_count, COALESCE(SUM(jumlah), 0) as total')
            ->groupBy('jenis_dana')
            ->orderByDesc('total')
            ->get()
            ->map(function ($r) {
                $enum = JenisDanaEnum::tryFrom((string) $r->jenis_dana);

                return [
                    'label' => $enum?->label() ?? strtoupper((string) ($r->jenis_dana ?: 'Lainnya')),
                    'tx_count' => (int) $r->tx_count,
                    'total' => (float) $r->total,
                ];
            });

        $byMetode = DB::table('donasis')
            ->whereNull('deleted_at')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->when($jenisDana, fn ($q) => $q->where('jenis_dana', $jenisDana))
            ->where('status', $effectiveStatus)
            ->selectRaw("COALESCE(NULLIF(metode, ''), 'manual') as metode_key, COUNT(*) as tx_count, COALESCE(SUM(jumlah), 0) as total")
            ->groupBy('metode_key')
            ->orderByDesc('total')
            ->get()
            ->map(function ($r) {
                $raw = strtolower((string) $r->metode_key);

                return [
                    'label' => MetodePembayaranEnum::tryFrom($raw)?->label() ?? ucfirst((string) $r->metode_key),
                    'tx_count' => (int) $r->tx_count,
                    'total' => (float) $r->total,
                ];
            });

        $byMuzakiTipe = DB::table('donasis')
            ->leftJoin('muzakis', 'donasis.muzaki_id', '=', 'muzakis.id')
            ->whereNull('donasis.deleted_at')
            ->whereBetween('donasis.tanggal', [$startDate, $endDate])
            ->when($jenisDana, fn ($q) => $q->where('donasis.jenis_dana', $jenisDana))
            ->where('donasis.status', $effectiveStatus)
            ->selectRaw("COALESCE(muzakis.jenis, 'individu') as jenis_key, COUNT(DISTINCT donasis.muzaki_id) as donatur_count, COUNT(*) as tx_count, COALESCE(SUM(donasis.jumlah), 0) as total")
            ->groupBy('jenis_key')
            ->get()
            ->map(fn ($r) => [
                'label' => $r->jenis_key === JenisMuzakiEnum::LEMBAGA->value ? 'UPZ / Lembaga' : 'Perorangan',
                'donatur_count' => (int) $r->donatur_count,
                'tx_count' => (int) $r->tx_count,
                'total' => (float) $r->total,
            ]);

        $batchSummary = DonasiBatch::whereBetween('created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->selectRaw('status, COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return [
            'byJenis' => $byJenis,
            'byMetode' => $byMetode,
            'byMuzakiTipe' => $byMuzakiTipe,
            'batchPending' => (int) (($batchSummary[DonasiBatch::STATUS_PENDING]->cnt ?? 0) + ($batchSummary[DonasiBatch::STATUS_PARTIAL]->cnt ?? 0)),
            'batchApproved' => (int) ($batchSummary[DonasiBatch::STATUS_APPROVED]->cnt ?? 0),
            'batchApprovedAmount' => (float) ($batchSummary[DonasiBatch::STATUS_APPROVED]->amount ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function pendistribusianDetail(string $startDate, string $endDate, ?string $kategoriProgram, string $effectiveStatus): array
    {
        $bySumber = DB::table('penyalurans')
            ->whereNull('deleted_at')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
            ->where('status', $effectiveStatus)
            ->selectRaw("COALESCE(NULLIF(sumber_dana, ''), 'zakat') as sumber_key, COUNT(*) as tx_count, COUNT(DISTINCT mustahik_id) as mustahik_count, COALESCE(SUM(jumlah), 0) as total")
            ->groupBy('sumber_key')
            ->orderByDesc('total')
            ->get()
            ->map(function ($r) {
                $enum = JenisDanaEnum::tryFrom(strtolower((string) $r->sumber_key));

                return [
                    'label' => $enum?->label() ?? strtoupper((string) $r->sumber_key),
                    'tx_count' => (int) $r->tx_count,
                    'mustahik_count' => (int) $r->mustahik_count,
                    'total' => (float) $r->total,
                ];
            });

        $mustahikUnik = (int) Penyaluran::whereBetween('tanggal', [$startDate, $endDate])
            ->when($kategoriProgram, fn ($q) => $q->where('kategori_program', $kategoriProgram))
            ->where('status', $effectiveStatus)
            ->distinct()
            ->count('mustahik_id');

        return [
            'bySumber' => $bySumber,
            'mustahikUnik' => $mustahikUnik,
        ];
    }

    /**
     * @param  array<string, bool>  $perms
     * @return array<string, mixed>
     */
    private function administrasiDetail(array $perms, string $startDate, string $endDate): array
    {
        $data = [];

        if ($perms['canAmilOps']) {
            $rows = DB::table('amil_operasionals')
                ->whereNull('deleted_at')
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->selectRaw('sumber_amil, kategori_sdm, COUNT(*) as cnt, COALESCE(SUM(nominal), 0) as total')
                ->groupBy('sumber_amil', 'kategori_sdm')
                ->get();

            $zakatSdm = 0.0;
            $zakatNon = 0.0;
            $infakSdm = 0.0;
            $infakNon = 0.0;
            $totalCount = 0;
            foreach ($rows as $r) {
                $totalCount += (int) $r->cnt;
                $amt = (float) $r->total;
                $isSdm = $r->kategori_sdm === AmilOperasional::KATEGORI_SDM;
                if (strtoupper((string) $r->sumber_amil) === AmilOperasional::SUMBER_ZAKAT) {
                    $isSdm ? $zakatSdm += $amt : $zakatNon += $amt;
                } else {
                    $isSdm ? $infakSdm += $amt : $infakNon += $amt;
                }
            }

            $data['amil'] = [
                'zakatSdm' => $zakatSdm,
                'zakatNon' => $zakatNon,
                'infakSdm' => $infakSdm,
                'infakNon' => $infakNon,
                'total' => $zakatSdm + $zakatNon + $infakSdm + $infakNon,
                'count' => $totalCount,
            ];
        }

        if ($perms['canHibahOps']) {
            $agg = DB::table('hibah_operasionals')
                ->whereNull('deleted_at')
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->selectRaw('jenis_transaksi, COALESCE(SUM(nominal), 0) as total, COUNT(*) as cnt')
                ->groupBy('jenis_transaksi')
                ->get()
                ->keyBy('jenis_transaksi');

            $masuk = (float) ($agg[HibahOperasional::JENIS_KAS_MASUK]->total ?? 0);
            $keluar = (float) ($agg[HibahOperasional::JENIS_KAS_KELUAR]->total ?? 0);
            $data['hibah'] = [
                'masuk' => $masuk,
                'keluar' => $keluar,
                'saldo' => $masuk - $keluar,
                'count' => (int) (($agg[HibahOperasional::JENIS_KAS_MASUK]->cnt ?? 0) + ($agg[HibahOperasional::JENIS_KAS_KELUAR]->cnt ?? 0)),
            ];
        }

        if ($perms['canArsipSurat']) {
            $smAll = SuratMasuk::count();
            $smPeriod = SuratMasuk::whereBetween('tanggal_penerimaan', [$startDate, $endDate])->count();
            $skAll = SuratKeluar::count();
            $skPeriod = SuratKeluar::whereBetween('tanggal_surat_keluar', [$startDate, $endDate])->count();

            $propAgg = SuratPermohonan::query()
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status_selesai = 'SUDAH' THEN 1 ELSE 0 END) as sudah, SUM(CASE WHEN status_selesai = 'BELUM' THEN 1 ELSE 0 END) as belum, COALESCE(SUM(nominal), 0) as nominal")
                ->first();

            $data['arsip'] = [
                'smAll' => $smAll,
                'smPeriod' => $smPeriod,
                'skAll' => $skAll,
                'skPeriod' => $skPeriod,
                'propTotal' => (int) ($propAgg->total ?? 0),
                'propSudah' => (int) ($propAgg->sudah ?? 0),
                'propBelum' => (int) ($propAgg->belum ?? 0),
                'propNominal' => (float) ($propAgg->nominal ?? 0),
            ];
        }

        if ($perms['canAset']) {
            $asetBySumber = DB::table('asets')
                ->whereNull('deleted_at')
                ->selectRaw('sumber_dana, COUNT(*) as unit, COALESCE(SUM(harga), 0) as nilai')
                ->groupBy('sumber_dana')
                ->orderByDesc('nilai')
                ->get();

            $asetKondisi = DB::table('asets')
                ->whereNull('deleted_at')
                ->selectRaw('kondisi, COUNT(*) as unit')
                ->groupBy('kondisi')
                ->pluck('unit', 'kondisi');

            $data['aset'] = [
                'unit' => (int) $asetBySumber->sum('unit'),
                'nilai' => (float) $asetBySumber->sum('nilai'),
                'bySumber' => $asetBySumber,
                'byKondisi' => $asetKondisi,
            ];
        }

        return $data;
    }

    /**
     * Ringkasan Konsolidasi Sumber Dana ala PSAK 109 (Dana Zakat, Infak/DSKL, Hibah/APBD).
     *
     * @return array<int, array{kantong: string, masuk: float, penyaluran: float, amil_ops: float, saldo: float, catatan: string}>
     */
    private function psak109Summary(string $startDate, string $endDate, string $effectiveStatus): array
    {
        $donasiJenis = DB::table('donasis')
            ->whereNull('deleted_at')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->where('status', $effectiveStatus)
            ->selectRaw('jenis_dana, COALESCE(SUM(jumlah), 0) as total')
            ->groupBy('jenis_dana')
            ->pluck('total', 'jenis_dana');

        $zakatMasuk = (float) ($donasiJenis['zakat'] ?? 0)
            + (float) ($donasiJenis[JenisDanaEnum::ZAKAT_MAAL->value] ?? 0)
            + (float) ($donasiJenis[JenisDanaEnum::ZAKAT_FITRAH->value] ?? 0);

        $infakMasuk = (float) ($donasiJenis['infaq'] ?? 0)
            + (float) ($donasiJenis['sedekah'] ?? 0)
            + (float) ($donasiJenis[JenisDanaEnum::IST->value] ?? 0)
            + (float) ($donasiJenis[JenisDanaEnum::ISTT->value] ?? 0)
            + (float) ($donasiJenis[JenisDanaEnum::DSKL->value] ?? 0)
            + (float) ($donasiJenis[JenisDanaEnum::FIDYAH->value] ?? 0);

        $penyaluranSumber = DB::table('penyalurans')
            ->whereNull('deleted_at')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->where('status', $effectiveStatus)
            ->selectRaw("LOWER(COALESCE(NULLIF(sumber_dana, ''), 'zakat')) as sumber_key, COALESCE(SUM(jumlah), 0) as total")
            ->groupBy('sumber_key')
            ->pluck('total', 'sumber_key');

        $zakatKeluar = (float) ($penyaluranSumber['zakat'] ?? 0);
        $infakKeluar = (float) ($penyaluranSumber['infaq'] ?? 0)
            + (float) ($penyaluranSumber['sedekah'] ?? 0)
            + (float) ($penyaluranSumber['ist'] ?? 0)
            + (float) ($penyaluranSumber['istt'] ?? 0)
            + (float) ($penyaluranSumber['dskl'] ?? 0)
            + (float) ($penyaluranSumber['fidyah'] ?? 0);

        $amilBySumber = DB::table('amil_operasionals')
            ->whereNull('deleted_at')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->selectRaw('UPPER(sumber_amil) as s, COALESCE(SUM(nominal), 0) as total')
            ->groupBy('s')
            ->pluck('total', 's');

        $amilZakat = (float) ($amilBySumber[AmilOperasional::SUMBER_ZAKAT] ?? 0);
        $amilInfak = (float) ($amilBySumber[AmilOperasional::SUMBER_INFAK] ?? 0);

        $hibahByJenis = DB::table('hibah_operasionals')
            ->whereNull('deleted_at')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->selectRaw('jenis_transaksi, COALESCE(SUM(nominal), 0) as total')
            ->groupBy('jenis_transaksi')
            ->pluck('total', 'jenis_transaksi');

        $hibahMasuk = (float) ($hibahByJenis[HibahOperasional::JENIS_KAS_MASUK] ?? 0);
        $hibahKeluar = (float) ($hibahByJenis[HibahOperasional::JENIS_KAS_KELUAR] ?? 0);

        return [
            [
                'kantong' => 'Dana Zakat (Maal & Fitrah)',
                'masuk' => $zakatMasuk,
                'penyaluran' => $zakatKeluar,
                'amil_ops' => $amilZakat,
                'saldo' => $zakatMasuk - $zakatKeluar - $amilZakat,
                'catatan' => 'Penyaluran asnaf & hak amil bersumber zakat',
            ],
            [
                'kantong' => 'Dana Infak / Sedekah / DSKL / Fidyah',
                'masuk' => $infakMasuk,
                'penyaluran' => $infakKeluar,
                'amil_ops' => $amilInfak,
                'saldo' => $infakMasuk - $infakKeluar - $amilInfak,
                'catatan' => 'IST, ISTT, DSKL, Fidyah & hak amil infak',
            ],
            [
                'kantong' => 'Dana Hibah / APBD Pemkot',
                'masuk' => $hibahMasuk,
                'penyaluran' => 0.0,
                'amil_ops' => $hibahKeluar,
                'saldo' => $hibahMasuk - $hibahKeluar,
                'catatan' => 'Operasional non-ZIS bersumber APBD / Hibah',
            ],
        ];
    }

    /**
     * @return array<int, array{kode_atau_jenis: string, kategori: string, unit_atau_jumlah: int, nominal: float, keterangan: string}>
     */
    private function buildOpsAdminExportRows(string $startDate, string $endDate): array
    {
        $adm = $this->administrasiDetail([
            'canAmilOps' => true,
            'canHibahOps' => true,
            'canArsipSurat' => true,
            'canAset' => true,
        ], $startDate, $endDate);

        $rows = [];
        if (isset($adm['amil'])) {
            $rows[] = [
                'kode_atau_jenis' => 'Amil Operasional',
                'kategori' => 'Dana Hak Amil (Zakat & Infak)',
                'unit_atau_jumlah' => $adm['amil']['count'],
                'nominal' => $adm['amil']['total'],
                'keterangan' => 'Zakat SDM/Non-SDM + Infak SDM/Non-SDM',
            ];
        }
        if (isset($adm['hibah'])) {
            $rows[] = [
                'kode_atau_jenis' => 'Hibah / APBD Operasional',
                'kategori' => 'Saldo Bersih Periode',
                'unit_atau_jumlah' => $adm['hibah']['count'],
                'nominal' => $adm['hibah']['saldo'],
                'keterangan' => 'Masuk Rp '.number_format($adm['hibah']['masuk'], 0, ',', '.').' | Keluar Rp '.number_format($adm['hibah']['keluar'], 0, ',', '.'),
            ];
        }
        if (isset($adm['arsip'])) {
            $rows[] = [
                'kode_atau_jenis' => 'Arsip Surat & Proposal',
                'kategori' => 'Administrasi Persuratan',
                'unit_atau_jumlah' => $adm['arsip']['smAll'] + $adm['arsip']['skAll'] + $adm['arsip']['propTotal'],
                'nominal' => $adm['arsip']['propNominal'],
                'keterangan' => "SM: {$adm['arsip']['smAll']}, SK: {$adm['arsip']['skAll']}, Proposal In Progress: {$adm['arsip']['propBelum']}",
            ];
        }
        if (isset($adm['aset'])) {
            $rows[] = [
                'kode_atau_jenis' => 'Inventaris Aset BAZNAS',
                'kategori' => 'Aset Tetap & Kelolaan',
                'unit_atau_jumlah' => $adm['aset']['unit'],
                'nominal' => $adm['aset']['nilai'],
                'keterangan' => 'Total seluruh unit tercatat di database aset',
            ];
        }

        return $rows;
    }
}
