<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAmilOperasionalRequest;
use App\Models\AmilOperasional;
use App\Services\AmilOperasionalExcelService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;

class AmilOperasionalController extends Controller
{
    private const BULAN_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * @return Builder<AmilOperasional>
     */
    private function filteredQuery(Request $request): Builder
    {
        $query = AmilOperasional::query();

        if ($request->filled('search')) {
            $kw = trim($request->string('search')->toString());
            if ($kw !== '') {
                $query->where(function (Builder $q) use ($kw): void {
                    $q->where('uraian', 'like', '%'.$kw.'%')
                        ->orWhere('penerima', 'like', '%'.$kw.'%')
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

        if ($request->filled('sumber_amil')) {
            $query->where('sumber_amil', $request->string('sumber_amil')->toString());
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
        $this->authorize('viewAny', AmilOperasional::class);

        $baseQuery = $this->filteredQuery($request);

        $totalNominal = (float) (clone $baseQuery)->sum('nominal');
        $totalSdmZakat = (float) (clone $baseQuery)
            ->where('kategori_sdm', AmilOperasional::KATEGORI_SDM)
            ->where('sumber_amil', AmilOperasional::SUMBER_ZAKAT)
            ->sum('nominal');
        $totalSdmInfak = (float) (clone $baseQuery)
            ->where('kategori_sdm', AmilOperasional::KATEGORI_SDM)
            ->where('sumber_amil', AmilOperasional::SUMBER_INFAK)
            ->sum('nominal');
        $totalNonSdmZakat = (float) (clone $baseQuery)
            ->where('kategori_sdm', AmilOperasional::KATEGORI_NON_SDM)
            ->where('sumber_amil', AmilOperasional::SUMBER_ZAKAT)
            ->sum('nominal');
        $totalNonSdmInfak = (float) (clone $baseQuery)
            ->where('kategori_sdm', AmilOperasional::KATEGORI_NON_SDM)
            ->where('sumber_amil', AmilOperasional::SUMBER_INFAK)
            ->sum('nominal');

        $tahunOptions = AmilOperasional::query()
            ->selectRaw('YEAR(tanggal) as yr')
            ->distinct()
            ->orderByDesc('yr')
            ->pluck('yr')
            ->filter()
            ->values();

        $rekapTahun = ($request->filled('tahun') && $request->string('tahun')->toString() !== 'semua')
            ? (int) $request->input('tahun')
            : (int) ($tahunOptions->first() ?? now()->year);

        $rekapRaw = AmilOperasional::query()
            ->whereYear('tanggal', $rekapTahun)
            ->selectRaw('MONTH(tanggal) as bulan, sumber_amil, kategori_sdm, SUM(nominal) as total')
            ->groupBy('bulan', 'sumber_amil', 'kategori_sdm')
            ->get();

        $rekapBulanan = [];
        foreach (self::BULAN_NAMES as $num => $name) {
            $rekapBulanan[$num] = [
                'bulan' => $name,
                'sdm_z' => 0.0,
                'sdm_i' => 0.0,
                'non_z' => 0.0,
                'non_i' => 0.0,
                'total' => 0.0,
            ];
        }

        foreach ($rekapRaw as $row) {
            $m = (int) $row->bulan;
            if (! isset($rekapBulanan[$m])) {
                continue;
            }
            $nom = (float) $row->total;
            $isZakat = $row->sumber_amil === AmilOperasional::SUMBER_ZAKAT;
            $isSdm = $row->kategori_sdm === AmilOperasional::KATEGORI_SDM;

            if ($isSdm && $isZakat) {
                $rekapBulanan[$m]['sdm_z'] += $nom;
            } elseif ($isSdm && ! $isZakat) {
                $rekapBulanan[$m]['sdm_i'] += $nom;
            } elseif (! $isSdm && $isZakat) {
                $rekapBulanan[$m]['non_z'] += $nom;
            } else {
                $rekapBulanan[$m]['non_i'] += $nom;
            }
            $rekapBulanan[$m]['total'] += $nom;
        }

        $sortCol = in_array($request->get('sort'), ['tanggal', 'nominal', 'sumber_amil', 'kategori_sdm', 'id'], true)
            ? $request->string('sort')->toString()
            : 'tanggal';
        $sortDir = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $items = (clone $baseQuery)
            ->with('creator')
            ->orderBy($sortCol, $sortDir)
            ->orderBy('id', $sortDir)
            ->paginate(25)
            ->withQueryString();

        return view('admin.amil-operasional.index', [
            'items' => $items,
            'totalNominal' => $totalNominal,
            'totalSdmZakat' => $totalSdmZakat,
            'totalSdmInfak' => $totalSdmInfak,
            'totalNonSdmZakat' => $totalNonSdmZakat,
            'totalNonSdmInfak' => $totalNonSdmInfak,
            'tahunOptions' => $tahunOptions,
            'rekapTahun' => $rekapTahun,
            'rekapBulanan' => $rekapBulanan,
            'bulanNames' => self::BULAN_NAMES,
            'sortCol' => $sortCol,
            'sortDir' => $sortDir,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', AmilOperasional::class);

        return view('admin.amil-operasional.create');
    }

    public function store(StoreAmilOperasionalRequest $request): RedirectResponse
    {
        $this->authorize('create', AmilOperasional::class);

        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;

        if ($request->hasFile('bukti_file')) {
            $data['bukti_file'] = Storage::disk('private')->putFile('amil_operasional', $request->file('bukti_file'));
        }

        AmilOperasional::create($data);

        return redirect()->route('admin.amil-operasional.index')
            ->with('success', 'Pengeluaran Amil Operasional berhasil dicatat.');
    }

    public function edit(AmilOperasional $amilOperasional): View
    {
        $this->authorize('update', $amilOperasional);

        return view('admin.amil-operasional.edit', [
            'item' => $amilOperasional,
        ]);
    }

    public function update(StoreAmilOperasionalRequest $request, AmilOperasional $amilOperasional): RedirectResponse
    {
        $this->authorize('update', $amilOperasional);

        $data = $request->validated();

        if ($request->hasFile('bukti_file')) {
            if ($amilOperasional->bukti_file) {
                Storage::disk('private')->delete($amilOperasional->bukti_file);
            }
            $data['bukti_file'] = Storage::disk('private')->putFile('amil_operasional', $request->file('bukti_file'));
        }

        $amilOperasional->update($data);

        return redirect()->route('admin.amil-operasional.index')
            ->with('success', 'Data Amil Operasional berhasil diperbarui.');
    }

    public function destroy(AmilOperasional $amilOperasional): RedirectResponse
    {
        $this->authorize('delete', $amilOperasional);

        $amilOperasional->delete();

        return redirect()->route('admin.amil-operasional.index')
            ->with('success', 'Transaksi Amil Operasional berhasil dihapus.');
    }

    public function export(Request $request, AmilOperasionalExcelService $excel): Response
    {
        $this->authorize('viewAny', AmilOperasional::class);
        abort_unless($request->user()?->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $rows = $this->filteredQuery($request)->orderBy('tanggal')->orderBy('id')->get();
        $tahun = ($request->filled('tahun') && ctype_digit((string) $request->input('tahun')))
            ? (int) $request->input('tahun')
            : null;

        $binary = $excel->exportXlsx($rows, $tahun);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="amil-operasional-'.now()->format('Ymd-His').'.xlsx"',
        ]);
    }

    public function template(AmilOperasionalExcelService $excel): Response
    {
        $this->authorize('create', AmilOperasional::class);

        return response($excel->templateXlsx(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Amil_Operasional.xlsx"',
        ]);
    }

    public function importForm(): View
    {
        $this->authorize('create', AmilOperasional::class);

        return view('admin.amil-operasional.import');
    }

    public function importPreview(Request $request, AmilOperasionalExcelService $excel): View|RedirectResponse
    {
        $this->authorize('create', AmilOperasional::class);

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
        session()->put('amil_operasional_import_path', $stagedPath);

        return view('admin.amil-operasional.import', [
            'preview' => $parsed,
        ]);
    }

    public function importCommit(Request $request, AmilOperasionalExcelService $excel): RedirectResponse
    {
        $this->authorize('create', AmilOperasional::class);

        $stagedPath = (string) session()->pull('amil_operasional_import_path', '');
        if ($stagedPath === '' || ! Storage::disk('local')->exists($stagedPath)) {
            return redirect()->route('admin.amil-operasional.import')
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

            return redirect()->route('admin.amil-operasional.import')
                ->with('error', $e->getMessage());
        }

        Storage::disk('local')->delete($stagedPath);

        return redirect()->route('admin.amil-operasional.index')
            ->with('success', "Berhasil mengimpor {$result['imported']} transaksi Amil Operasional (Total Rp "
                .number_format($result['total_nominal'], 2, ',', '.')
                ."). Dilewati (duplikat): {$result['skipped_duplicates']}.");
    }
}
