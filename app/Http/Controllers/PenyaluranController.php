<?php

namespace App\Http\Controllers;

use App\Enums\AsnafEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\PermissionEnum;
use App\Enums\StatusMustahikEnum;
use App\Exceptions\InsufficientBalanceException;
use App\Http\Requests\StorePenyaluranRequest;
use App\Http\Requests\UpdatePenyaluranRequest;
use App\Models\Donasi;
use App\Models\Mustahik;
use App\Models\Penyaluran;
use App\Models\Program;
use App\Services\KasKeluarImportService;
use App\Services\KasKeluarSimbaExportWriter;
use App\Services\KasKeluarTemplateWriter;
use App\Support\PiiCrypto;
use App\Support\WilayahKediri;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class PenyaluranController extends Controller
{
    private const SUMBER_DANA_LABELS = [
        'zakat' => 'Zakat',
        'zakat_maal' => 'Zakat Maal',
        'zakat_fitrah' => 'Zakat Fitrah',
        'ist' => 'Infak Sedekah Terikat (IST)',
        'istt' => 'Infak Sedekah Tidak Terikat (ISTT)',
        'dskl' => 'DSKL',
        'fidyah' => 'Fidyah',
        'infaq' => 'Infaq',
        'sedekah' => 'Sedekah',
        'lainnya' => 'Lainnya',
    ];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Penyaluran::class);

        $filters = $this->extractFilters($request);

        $baseQuery = Penyaluran::with(['mustahik', 'program', 'verifier']);
        $this->applyFilters($baseQuery, $filters, applySumberDana: false);

        $sumberQuery = clone $baseQuery;

        if ($filters['sumber_dana'] !== '') {
            $baseQuery->where('sumber_dana', $filters['sumber_dana']);
        }

        $sort = in_array($request->get('sort'), [
            'tanggal', 'jumlah', 'jenis_bantuan', 'status', 'sumber_dana', 'asnaf', 'kategori_program', 'created_at',
        ], true) ? (string) $request->get('sort') : 'created_at';
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $perPage = (int) $request->get('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $summary = (clone $baseQuery)
            ->setEagerLoads([])
            ->reorder()
            ->selectRaw(
                'COUNT(*) as transaksi, COALESCE(SUM(jumlah), 0) as total, COALESCE(SUM(CASE WHEN status = ? THEN jumlah ELSE 0 END), 0) as total_approved',
                [DonationStatusEnum::APPROVED->value]
            )
            ->first();

        $sumberSummary = (clone $sumberQuery)
            ->setEagerLoads([])
            ->reorder()
            ->selectRaw("COALESCE(NULLIF(sumber_dana, ''), 'lainnya') as sumber_key, COUNT(*) as transaksi, COALESCE(SUM(jumlah), 0) as total")
            ->groupBy('sumber_key')
            ->get()
            ->mapWithKeys(fn ($row) => [
                (string) $row->sumber_key => [
                    'transaksi' => (int) $row->transaksi,
                    'total' => (float) $row->total,
                ],
            ])
            ->sortByDesc('total')
            ->all();

        $penyalurans = $baseQuery
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $hasFilter = $filters['search'] !== ''
            || $filters['status'] !== ''
            || $filters['sumber_dana'] !== ''
            || $filters['asnaf'] !== ''
            || $filters['kategori_program'] !== ''
            || $filters['dari'] !== ''
            || $filters['sampai'] !== '';

        $sumberOptions = $this->resolveSumberOptions(array_keys($sumberSummary));
        $asnafOptions = AsnafEnum::options();
        $programOptions = Program::orderBy('nama')
            ->pluck('nama')
            ->merge(
                Penyaluran::query()
                    ->whereNotNull('kategori_program')
                    ->where('kategori_program', '!=', '')
                    ->distinct()
                    ->pluck('kategori_program')
            )
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return view('penyalurans.index', [
            'penyalurans' => $penyalurans,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'hasFilter' => $hasFilter,
            'summary' => $summary,
            'sumberSummary' => $sumberSummary,
            'sumberOptions' => $sumberOptions,
            'asnafOptions' => $asnafOptions,
            'programOptions' => $programOptions,
            'search' => $filters['search'],
            'status' => $filters['status'],
            'sumberDana' => $filters['sumber_dana'],
            'asnaf' => $filters['asnaf'],
            'kategoriProgram' => $filters['kategori_program'],
            'dari' => $filters['dari'],
            'sampai' => $filters['sampai'],
        ]);
    }

    public function create()
    {
        $this->authorize('create', Penyaluran::class);

        $mustahiks = Mustahik::where('status', StatusMustahikEnum::AKTIF->value)
            ->orderBy('nama')
            ->get();
        $programs = Program::where('status', StatusMustahikEnum::AKTIF->value)->get();
        if ($programs->isEmpty()) {
            $programs = Program::all();
        }
        $kecamatanList = WilayahKediri::getKecamatanList();
        $wilayahData = WilayahKediri::DATA;

        return view('penyalurans.create', compact('mustahiks', 'programs', 'kecamatanList', 'wilayahData'));
    }

    public function store(StorePenyaluranRequest $request)
    {
        $this->authorize('create', Penyaluran::class);

        $data = $request->validated();

        if (empty($data['program_id']) && ! empty($data['kategori_program'])) {
            $data['program_id'] = Program::where('nama', $data['kategori_program'])->value('id');
        }

        if ($request->hasFile('bukti_file')) {
            $data['bukti_file'] = Storage::disk('private')->putFile('bukti_penyaluran', $request->file('bukti_file'));
        }

        Penyaluran::create($data);

        return redirect()->route('penyalurans.index')
                         ->with('success', 'Penyaluran berhasil ditambahkan.');
    }

    public function show(Penyaluran $penyaluran)
    {
        $this->authorize('view', $penyaluran);

        $penyaluran->load(['mustahik', 'program', 'verifier']);
        $sumberLabel = self::SUMBER_DANA_LABELS[$penyaluran->sumber_dana] ?? strtoupper((string) ($penyaluran->sumber_dana ?: '-'));

        return view('penyalurans.show', compact('penyaluran', 'sumberLabel'));
    }

    public function edit(Penyaluran $penyaluran)
    {
        $this->authorize('update', $penyaluran);

        $mustahiks = Mustahik::all();
        $programs = Program::all();
        $kecamatanList = WilayahKediri::getKecamatanList();
        $wilayahData = WilayahKediri::DATA;

        return view('penyalurans.edit', compact('penyaluran', 'mustahiks', 'programs', 'kecamatanList', 'wilayahData'));
    }

    public function update(UpdatePenyaluranRequest $request, Penyaluran $penyaluran)
    {
        $this->authorize('update', $penyaluran);

        $data = $request->validated();

        if (empty($data['program_id']) && ! empty($data['kategori_program'])) {
            $data['program_id'] = Program::where('nama', $data['kategori_program'])->value('id');
        }

        if ($request->hasFile('bukti_file')) {
            if ($penyaluran->bukti_file) {
                Storage::disk('private')->delete($penyaluran->bukti_file);
            }
            $data['bukti_file'] = Storage::disk('private')->putFile('bukti_penyaluran', $request->file('bukti_file'));
        }

        $penyaluran->update($data);

        return redirect()->route('penyalurans.index')
                         ->with('success', 'Penyaluran berhasil diperbarui.');
    }

    public function export(Request $request, KasKeluarSimbaExportWriter $simbaWriter)
    {
        $this->authorize('viewAny', Penyaluran::class);
        abort_unless($request->user()->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $query = Penyaluran::with('mustahik');
        $this->applyFilters($query, $this->extractFilters($request));

        $query->orderBy('tanggal')->orderBy('id');

        if (in_array((string) $request->get('format'), ['simba', 'xlsx'], true)) {
            $filename = KasKeluarSimbaExportWriter::FILE_PREFIX.now()->format('Ymd-His').'.xlsx';

            return response($simbaWriter->build($query->get()), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        $filename = 'kas-keluar-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Tanggal', 'NRM', 'Mustahik', 'Program', 'Sumber Dana', 'Asnaf', 'Jenis Bantuan', 'Nominal']);
            foreach ($query->get() as $p) {
                fputcsv($handle, [
                    $p->id,
                    $p->tanggal?->format('Y-m-d'),
                    $p->mustahik?->nrm,
                    $p->mustahik?->nama,
                    $p->kategori_program,
                    $p->sumber_dana,
                    $p->asnaf instanceof AsnafEnum ? $p->asnaf->value : $p->asnaf,
                    $p->jenis_bantuan,
                    (float) $p->jumlah,
                ]);
            }
            fclose($handle);
        }, $filename);
    }

    /**
     * Halaman migrasi & import Excel Kas Keluar (Penyaluran).
     */
    public function migrateForm(Request $request)
    {
        $this->authorize('create', Penyaluran::class);

        return view('penyalurans.migrate', [
            'preview' => null,
            'canVerify' => $request->user()->can('verify', Penyaluran::class),
        ]);
    }

    /**
     * Unduh format template resmi Excel (.xlsx) untuk migrasi Kas Keluar.
     */
    public function migrateTemplate(KasKeluarTemplateWriter $templateWriter)
    {
        $this->authorize('create', Penyaluran::class);

        $binary = $templateWriter->build();

        return response()->streamDownload(
            function () use ($binary) {
                echo $binary;
            },
            KasKeluarTemplateWriter::FILE_NAME,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /**
     * Konversi file export mentah SIMBA Kas Keluar ke format template bersih (.xlsx)
     * tanpa kolom tidak terpakai (Via, Penerima Manfaat, No Transaksi).
     */
    public function migrateConvert(
        Request $request,
        KasKeluarImportService $importService,
        KasKeluarTemplateWriter $templateWriter
    ) {
        $this->authorize('create', Penyaluran::class);

        $validated = $request->validate([
            'excel_file' => ['required', 'file', 'extensions:xlsx,csv,txt', 'max:5120'],
        ], [
            'excel_file.required' => 'Pilih file Excel (.xlsx) atau CSV Kas Keluar dari SIMBA terlebih dahulu.',
            'excel_file.extensions' => 'Format file wajib .xlsx atau .csv.',
            'excel_file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $parsed = $importService->parse($request->file('excel_file'), allowMissingMaster: true);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['excel_file' => $e->getMessage()])->withInput();
        }

        $cleanRows = $parsed['rows']->map(function (array $row, int $idx): array {
            $row['no'] = $idx + 1;

            return $row;
        })->values();

        $binary = $templateWriter->build($cleanRows);

        return response()->streamDownload(
            function () use ($binary) {
                echo $binary;
            },
            KasKeluarTemplateWriter::CONVERTED_FILE_NAME,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /**
     * Pratinjau & validasi file Excel Kas Keluar sebelum disimpan ke database.
     */
    public function migratePreview(Request $request, KasKeluarImportService $importService)
    {
        $this->authorize('create', Penyaluran::class);

        $request->validate([
            'excel_file' => ['required', 'file', 'extensions:xlsx,csv,txt', 'max:5120'],
        ], [
            'excel_file.required' => 'Pilih file Excel (.xlsx) atau CSV Kas Keluar terlebih dahulu.',
            'excel_file.extensions' => 'Format file wajib .xlsx atau .csv.',
            'excel_file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $preview = $importService->parseAndStage($request->file('excel_file'));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['excel_file' => $e->getMessage()])->withInput();
        }

        $availableBalance = (float) Donasi::where('status', DonationStatusEnum::APPROVED->value)->sum('jumlah')
            - (float) Penyaluran::where('status', DonationStatusEnum::APPROVED->value)->sum('jumlah');

        return view('penyalurans.migrate', [
            'preview' => $preview,
            'canVerify' => $request->user()->can('verify', Penyaluran::class),
            'availableBalance' => $availableBalance,
        ]);
    }

    /**
     * Simpan baris valid terpilih dari pratinjau Kas Keluar ke database.
     */
    public function migrateImport(Request $request, KasKeluarImportService $importService)
    {
        $this->authorize('create', Penyaluran::class);

        $validated = $request->validate([
            'selected' => ['nullable', 'array'],
            'selected.*' => ['integer'],
            'selected_json' => ['nullable', 'string'],
            'status_mode' => ['nullable', 'in:approved,pending'],
            'skip_balance_check' => ['nullable', 'boolean'],
        ]);

        $selectedRows = $importService->extractSelectedRowNumbers(
            $validated['selected'] ?? null,
            $validated['selected_json'] ?? null
        );
        if ($selectedRows === []) {
            return back()->withErrors(['selected' => 'Centang minimal satu baris valid untuk diimpor.']);
        }

        $canVerify = $request->user()->can('verify', Penyaluran::class);
        $targetStatus = ($canVerify && ($validated['status_mode'] ?? 'pending') === 'approved')
            ? DonationStatusEnum::APPROVED
            : DonationStatusEnum::PENDING;
        $skipBalanceCheck = $canVerify && $request->boolean('skip_balance_check');

        try {
            $result = $importService->commitStaged(
                $selectedRows,
                $request->user(),
                [
                    'status' => $targetStatus,
                    'skip_balance_check' => $skipBalanceCheck,
                ]
            );
        } catch (InsufficientBalanceException|InvalidArgumentException $e) {
            return back()->withErrors(['selected' => $e->getMessage()]);
        }

        if ($result === null) {
            return redirect()->route('penyalurans.migrate')
                ->withErrors(['excel_file' => 'Sesi pratinjau sudah berakhir. Silakan unggah ulang file Excel Anda.']);
        }

        $statusLabel = $result['status'] === DonationStatusEnum::APPROVED->value
            ? 'dan langsung disetujui'
            : 'dengan status menunggu verifikasi';

        $message = 'Berhasil mengimpor '.number_format($result['imported'], 0, ',', '.').' transaksi Kas Keluar (Rp '
            .number_format($result['total_amount'], 0, ',', '.').') '.$statusLabel.'.';

        return redirect()->route('penyalurans.index')->with('success', $message);
    }

    public function destroy(Penyaluran $penyaluran)
    {
        $this->authorize('delete', $penyaluran);

        if ($penyaluran->bukti_file) {
            Storage::disk('private')->delete($penyaluran->bukti_file);
        }

        $penyaluran->delete();

        return redirect()->route('penyalurans.index')
                         ->with('success', 'Penyaluran berhasil dihapus.');
    }

    /**
     * @return array{search: string, status: string, sumber_dana: string, asnaf: string, kategori_program: string, dari: string, sampai: string}
     */
    private function extractFilters(Request $request): array
    {
        $statusRaw = trim((string) $request->get('status', ''));
        $asnafRaw = trim((string) $request->get('asnaf', ''));
        $dariRaw = trim((string) $request->get('dari', ''));
        $sampaiRaw = trim((string) $request->get('sampai', ''));

        return [
            'search' => trim((string) $request->get('search', '')),
            'status' => $statusRaw !== '' && DonationStatusEnum::tryFrom($statusRaw) ? $statusRaw : '',
            'sumber_dana' => trim((string) $request->get('sumber_dana', '')),
            'asnaf' => $asnafRaw !== '' && AsnafEnum::tryFrom($asnafRaw) ? $asnafRaw : '',
            'kategori_program' => trim((string) $request->get('kategori_program', '')),
            'dari' => Carbon::hasFormat($dariRaw, 'Y-m-d') ? $dariRaw : '',
            'sampai' => Carbon::hasFormat($sampaiRaw, 'Y-m-d') ? $sampaiRaw : '',
        ];
    }

    /**
     * @param  array{search: string, status: string, sumber_dana: string, asnaf: string, kategori_program: string, dari: string, sampai: string}  $filters
     */
    private function applyFilters(Builder $query, array $filters, bool $applySumberDana = true): void
    {
        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($applySumberDana && $filters['sumber_dana'] !== '') {
            $query->where('sumber_dana', $filters['sumber_dana']);
        }

        if ($filters['asnaf'] !== '') {
            $query->where('asnaf', $filters['asnaf']);
        }

        if ($filters['kategori_program'] !== '') {
            $programFilter = $filters['kategori_program'];
            $query->where(function (Builder $q) use ($programFilter) {
                $q->where('kategori_program', $programFilter)
                    ->orWhereHas('program', fn (Builder $pq) => $pq->where('nama', $programFilter));
            });
        }

        if ($filters['dari'] !== '') {
            $query->whereDate('tanggal', '>=', $filters['dari']);
        }

        if ($filters['sampai'] !== '') {
            $query->whereDate('tanggal', '<=', $filters['sampai']);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $idHash = PiiCrypto::hashId($search);
            $phoneHash = PiiCrypto::hashPhone($search);

            $txId = null;
            if (preg_match('/^\d{2}\/\d{2}\/\d{2}\/kk\/\d+\/0*(\d+)$/i', $search, $m)) {
                $txId = (int) $m[1];
            } elseif (ctype_digit($search) && strlen($search) <= 7) {
                $txId = (int) $search;
            }

            $query->where(function (Builder $q) use ($search, $idHash, $phoneHash, $txId) {
                $q->whereHas('mustahik', function (Builder $mq) use ($search, $idHash, $phoneHash) {
                    $mq->where('nama', 'like', '%'.$search.'%')
                        ->orWhere('kecamatan', 'like', '%'.$search.'%')
                        ->orWhere('kelurahan', 'like', '%'.$search.'%');
                    if ($idHash !== null) {
                        $mq->orWhere('nrm_hash', $idHash)
                            ->orWhere('nik_hash', $idHash);
                    }
                    if ($phoneHash !== null) {
                        $mq->orWhere('no_hp_hash', $phoneHash);
                    }
                })
                    ->orWhereHas('program', fn (Builder $pq) => $pq->where('nama', 'like', '%'.$search.'%'))
                    ->orWhere('jenis_bantuan', 'like', '%'.$search.'%')
                    ->orWhere('kategori_program', 'like', '%'.$search.'%')
                    ->orWhere('sumber_dana', 'like', '%'.$search.'%')
                    ->orWhere('jumlah', 'like', '%'.$search.'%')
                    ->orWhere('keterangan', 'like', '%'.$search.'%');

                if ($txId !== null && $txId > 0) {
                    $q->orWhere('id', $txId);
                }
            });
        }
    }

    /**
     * @param  array<int, string>  $presentKeys
     * @return array<string, string>
     */
    private function resolveSumberOptions(array $presentKeys): array
    {
        $options = self::SUMBER_DANA_LABELS;
        foreach ($presentKeys as $key) {
            if ($key !== '' && ! array_key_exists($key, $options)) {
                $options[$key] = ucfirst(str_replace('_', ' ', $key));
            }
        }

        return $options;
    }
}
