<?php

namespace App\Http\Controllers;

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
use App\Support\WilayahKediri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class PenyaluranController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Penyaluran::class);

        $query = Penyaluran::with('mustahik');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('mustahik', function ($q) use ($search) {
                    $q->where('nama', 'like', '%' . $search . '%');
                })->orWhere('jenis_bantuan', 'like', '%' . $search . '%')
                  ->orWhere('jumlah', 'like', '%' . $search . '%');
            });
        }

        $sort = in_array($request->get('sort'), ['tanggal', 'jumlah', 'jenis_bantuan', 'created_at'], true) ? $request->get('sort') : 'created_at';
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $penyalurans = $query->orderBy($sort, $direction)->paginate(10);

        return view('penyalurans.index', compact('penyalurans', 'sort', 'direction'));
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

        return view('penyalurans.show', compact('penyaluran'));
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

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $search = (string) $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('mustahik', function ($q) use ($search) {
                    $q->where('nama', 'like', '%'.$search.'%');
                })->orWhere('jenis_bantuan', 'like', '%'.$search.'%')
                  ->orWhere('jumlah', 'like', '%'.$search.'%');
            });
        }
        if ($request->filled('kategori_program')) {
            $query->where('kategori_program', $request->kategori_program);
        }
        if ($request->filled('sumber_dana')) {
            $query->where('sumber_dana', $request->sumber_dana);
        }
        if ($request->filled('dari') && $request->filled('sampai')) {
            $query->whereBetween('tanggal', [$request->dari, $request->sampai]);
        }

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
                    $p->asnaf instanceof \App\Enums\AsnafEnum ? $p->asnaf->value : $p->asnaf,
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
}
