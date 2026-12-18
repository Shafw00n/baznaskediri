<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHibahOperasionalRequest;
use App\Models\HibahOperasional;
use App\Services\HibahOperasionalExcelService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;

class HibahOperasionalController extends Controller
{
    private const BULAN_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * @return Builder<HibahOperasional>
     */
    private function filteredQuery(Request $request): Builder
    {
        $query = HibahOperasional::query();

        if ($request->filled('search')) {
            $kw = trim($request->string('search')->toString());
            if ($kw !== '') {
                $query->where(function (Builder $q) use ($kw): void {
                    $q->where('uraian', 'like', '%'.$kw.'%')
                        ->orWhere('nama_penerima', 'like', '%'.$kw.'%')
                        ->orWhere('kategori_kegiatan', 'like', '%'.$kw.'%')
                        ->orWhere('sub_kegiatan', 'like', '%'.$kw.'%')
                        ->orWhere('keterangan', 'like', '%'.$kw.'%');
                });
            }
        }

        if ($request->filled('tahun') && $request->string('tahun')->toString() !== 'semua') {
            $tahun = (int) $request->input('tahun');
            if ($tahun > 2000) {
                $query->whereYear('tanggal', $tahun);
            }
        }

        if ($request->filled('bulan')) {
            $bulan = (int) $request->input('bulan');
            if ($bulan >= 1 && $bulan <= 12) {
                $query->whereMonth('tanggal', $bulan);
            }
        }

        if ($request->filled('jenis_transaksi')) {
            $query->where('jenis_transaksi', $request->string('jenis_transaksi')->toString());
        }

        if ($request->filled('sumber_dana')) {
            $query->where('sumber_dana', $request->string('sumber_dana')->toString());
        }

        if ($request->filled('kategori_sdm')) {
            $query->where('kategori_sdm', $request->string('kategori_sdm')->toString());
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->string('dari')->toString());
        }

        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->string('sampai')->toString());
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', HibahOperasional::class);

        $baseQuery = $this->filteredQuery($request);

        $totalMasuk = (float) (clone $baseQuery)
            ->where('jenis_transaksi', HibahOperasional::JENIS_KAS_MASUK)
            ->sum('nominal');
        $totalKeluar = (float) (clone $baseQuery)
            ->where('jenis_transaksi', HibahOperasional::JENIS_KAS_KELUAR)
            ->sum('nominal');
        $saldo = $totalMasuk - $totalKeluar;

        $totalSdm = (float) (clone $baseQuery)
            ->where('jenis_transaksi', HibahOperasional::JENIS_KAS_KELUAR)
            ->where('kategori_sdm', HibahOperasional::KATEGORI_SDM)
            ->sum('nominal');
        $totalNonSdm = (float) (clone $baseQuery)
            ->where('jenis_transaksi', HibahOperasional::JENIS_KAS_KELUAR)
            ->where('kategori_sdm', HibahOperasional::KATEGORI_NON_SDM)
            ->sum('nominal');

        $tahunOptions = HibahOperasional::query()
            ->selectRaw('YEAR(tanggal) as yr')
            ->distinct()
            ->orderByDesc('yr')
            ->pluck('yr')
            ->filter()
            ->values();

        $rekapTahun = ($request->filled('tahun') && $request->string('tahun')->toString() !== 'semua')
            ? (int) $request->input('tahun')
            : (int) ($tahunOptions->first() ?? now()->year);

        $rekapRaw = HibahOperasional::query()
            ->whereYear('tanggal', $rekapTahun)
            ->selectRaw('MONTH(tanggal) as bulan, jenis_transaksi, kategori_sdm, SUM(nominal) as total')
            ->groupBy('bulan', 'jenis_transaksi', 'kategori_sdm')
            ->get();

        $rekapBulanan = [];
        foreach (self::BULAN_NAMES as $num => $name) {
            $rekapBulanan[$num] = [
                'bulan' => $name,
                'masuk' => 0.0,
                'keluar_sdm' => 0.0,
                'keluar_non_sdm' => 0.0,
                'keluar_total' => 0.0,
            ];
        }

        foreach ($rekapRaw as $row) {
            $m = (int) $row->bulan;
            if (! isset($rekapBulanan[$m])) {
                continue;
            }
            $nom = (float) $row->total;
            if ($row->jenis_transaksi === HibahOperasional::JENIS_KAS_MASUK) {
                $rekapBulanan[$m]['masuk'] += $nom;
            } else {
                if (strtoupper((string) $row->kategori_sdm) === HibahOperasional::KATEGORI_SDM) {
                    $rekapBulanan[$m]['keluar_sdm'] += $nom;
                } else {
                    $rekapBulanan[$m]['keluar_non_sdm'] += $nom;
                }
                $rekapBulanan[$m]['keluar_total'] += $nom;
            }
        }

        // Hitung saldo berjalan kronologis untuk seluruh baris sesuai filter (disajikan rapi terbaru/kronologis)
        $saldoMap = [];
        $running = 0.0;
        foreach ((clone $baseQuery)->orderBy('tanggal')->orderBy('id')->get(['id', 'jenis_transaksi', 'nominal']) as $ledgerRow) {
            $running += $ledgerRow->jenis_transaksi === HibahOperasional::JENIS_KAS_MASUK
                ? (float) $ledgerRow->nominal
                : -(float) $ledgerRow->nominal;
            $saldoMap[$ledgerRow->id] = $running;
        }

        $sortCol = in_array($request->get('sort'), ['tanggal', 'nominal', 'jenis_transaksi', 'id'], true)
            ? $request->string('sort')->toString()
            : 'tanggal';
        $sortDir = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $items = (clone $baseQuery)
            ->with('creator')
            ->orderBy($sortCol, $sortDir)
            ->orderBy('id', $sortDir)
            ->paginate(25)
            ->withQueryString();

        return view('admin.hibah-operasional.index', [
            'items' => $items,
            'saldoMap' => $saldoMap,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'saldo' => $saldo,
            'totalSdm' => $totalSdm,
            'totalNonSdm' => $totalNonSdm,
            'tahunOptions' => $tahunOptions,
            'rekapTahun' => $rekapTahun,
            'rekapBulanan' => $rekapBulanan,
            'bulanNames' => self::BULAN_NAMES,
            'sortCol' => $sortCol,
            'sortDir' => $sortDir,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', HibahOperasional::class);

        $defaultJenis = in_array($request->get('jenis'), [HibahOperasional::JENIS_KAS_MASUK, HibahOperasional::JENIS_KAS_KELUAR], true)
            ? $request->string('jenis')->toString()
            : HibahOperasional::JENIS_KAS_KELUAR;

        return view('admin.hibah-operasional.create', [
            'defaultJenis' => $defaultJenis,
        ]);
    }

    public function store(StoreHibahOperasionalRequest $request): RedirectResponse
    {
        $this->authorize('create', HibahOperasional::class);

        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;

        if ($request->hasFile('bukti_file')) {
            $data['bukti_file'] = Storage::disk('private')->putFile('hibah_operasional', $request->file('bukti_file'));
        }

        HibahOperasional::create($data);

        $jenisLabel = $data['jenis_transaksi'] === HibahOperasional::JENIS_KAS_MASUK ? 'Kas Masuk' : 'Kas Keluar';

        return redirect()->route('admin.hibah-operasional.index')
            ->with('success', "Transaksi {$jenisLabel} Hibah/APBD Operasional berhasil dicatat.");
    }

    public function edit(HibahOperasional $hibahOperasional): View
    {
        $this->authorize('update', $hibahOperasional);

        return view('admin.hibah-operasional.edit', [
            'item' => $hibahOperasional,
        ]);
    }

    public function update(StoreHibahOperasionalRequest $request, HibahOperasional $hibahOperasional): RedirectResponse
    {
        $this->authorize('update', $hibahOperasional);

        $data = $request->validated();

        if ($request->hasFile('bukti_file')) {
            if ($hibahOperasional->bukti_file) {
                Storage::disk('private')->delete($hibahOperasional->bukti_file);
            }
            $data['bukti_file'] = Storage::disk('private')->putFile('hibah_operasional', $request->file('bukti_file'));
        }

        $hibahOperasional->update($data);

        return redirect()->route('admin.hibah-operasional.index')
            ->with('success', 'Data Hibah/APBD Operasional berhasil diperbarui.');
    }

    public function destroy(HibahOperasional $hibahOperasional): RedirectResponse
    {
        $this->authorize('delete', $hibahOperasional);

        $hibahOperasional->delete();

        return redirect()->route('admin.hibah-operasional.index')
            ->with('success', 'Transaksi Hibah/APBD Operasional berhasil dihapus.');
    }

    public function export(Request $request, HibahOperasionalExcelService $excel): Response
    {
        $this->authorize('viewAny', HibahOperasional::class);
        abort_unless($request->user()?->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $rows = $this->filteredQuery($request)->orderBy('tanggal')->orderBy('id')->get();
        $tahun = ($request->filled('tahun') && ctype_digit((string) $request->input('tahun')))
            ? (int) $request->input('tahun')
            : null;

        $binary = $excel->exportXlsx($rows, $tahun);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="hibah-apbd-operasional-'.now()->format('Ymd-His').'.xlsx"',
        ]);
    }

    public function template(HibahOperasionalExcelService $excel): Response
    {
        $this->authorize('create', HibahOperasional::class);

        return response($excel->templateXlsx(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Hibah_APBD_Operasional.xlsx"',
        ]);
    }

    public function importForm(): View
    {
        $this->authorize('create', HibahOperasional::class);

        return view('admin.hibah-operasional.import');
    }

    public function importPreview(Request $request, HibahOperasionalExcelService $excel): View|RedirectResponse
    {
        $this->authorize('create', HibahOperasional::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ], [
            'file.mimes' => 'Format file harus .xlsx (Microsoft Excel).',
        ]);

        try {
            $parsed = $excel->parseXlsx($request->file('file')->getRealPath());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $stagedPath = Storage::disk('local')->putFile('tmp_imports', $request->file('file'));
        session()->put('hibah_operasional_import_path', $stagedPath);

        return view('admin.hibah-operasional.import', [
            'preview' => $parsed,
        ]);
    }

    public function importCommit(Request $request, HibahOperasionalExcelService $excel): RedirectResponse
    {
        $this->authorize('create', HibahOperasional::class);

        $stagedPath = (string) session()->pull('hibah_operasional_import_path', '');
        if ($stagedPath === '' || ! Storage::disk('local')->exists($stagedPath)) {
            return redirect()->route('admin.hibah-operasional.import')
                ->with('error', 'Sesi pratinjau Excel sudah berakhir. Silakan unggah ulang file .xlsx.');
        }

        try {
            $result = $excel->importXlsx(
                Storage::disk('local')->path($stagedPath),
                $request->user()?->id,
                $request->boolean('skip_duplicates', true)
            );
        } catch (InvalidArgumentException $e) {
            Storage::disk('local')->delete($stagedPath);

            return redirect()->route('admin.hibah-operasional.import')
                ->with('error', $e->getMessage());
        }

        Storage::disk('local')->delete($stagedPath);

        return redirect()->route('admin.hibah-operasional.index')
            ->with('success', "Berhasil mengimpor {$result['imported']} transaksi Hibah/APBD Operasional (Masuk Rp "
                .number_format($result['total_masuk'], 0, ',', '.')
                ." · Keluar Rp "
                .number_format($result['total_keluar'], 0, ',', '.')
                ."). Dilewati (duplikat): {$result['skipped_duplicates']}.");
    }
}
