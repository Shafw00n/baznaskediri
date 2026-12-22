<?php

namespace App\Http\Controllers;

use App\Models\Muzaki;
use App\Enums\DonationStatusEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\PermissionEnum;
use App\Http\Requests\StoreMuzakiRequest;
use App\Http\Requests\UpdateMuzakiRequest;
use App\Services\CsvImportService;
use App\Services\MuzakiExportWriter;
use App\Services\MuzakiImportService;
use App\Support\PiiCrypto;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class MuzakiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Muzaki::class);

        $query = Muzaki::query();
        
        $activeTab = $request->get('tab', 'perorangan');
        if ($activeTab === 'lembaga') {
            $query->where('jenis', JenisMuzakiEnum::LEMBAGA);
        } else {
            $query->where('jenis', JenisMuzakiEnum::INDIVIDU);
        }

        $keyword = $request->get('keyword') ?? $request->get('search');
        if (!empty($keyword)) {
            $idHash = PiiCrypto::hashId($keyword);
            $phoneHash = PiiCrypto::hashPhone($keyword);
            $emailHash = PiiCrypto::hashEmail($keyword);

            $query->where(function ($q) use ($keyword, $idHash, $phoneHash, $emailHash) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('lembaga_instansi', 'like', "%{$keyword}%");

                if ($idHash !== null) {
                    $q->orWhere('no_registrasi_hash', $idHash)
                      ->orWhere('npwz_hash', $idHash)
                      ->orWhere('nik_hash', $idHash)
                      ->orWhere('npwp_hash', $idHash);
                }
                if ($emailHash !== null) {
                    $q->orWhere('email_hash', $emailHash);
                }
                if ($phoneHash !== null) {
                    $q->orWhere('no_hp_hash', $phoneHash);
                }
            });
        }

        $instansi = $request->get('instansi');
        if (!empty($instansi)) {
            $query->where('lembaga_instansi', $instansi);
        }

        $selectedStatus = $request->get('status', '');
        if ($selectedStatus === 'aktif') {
            $query->where('is_active', true);
        } elseif ($selectedStatus === 'nonaktif') {
            $query->where('is_active', false);
        } else {
            $selectedStatus = '';
        }

        $query->withSum(['donasis as total_zis' => fn ($d) => $d
            ->where('status', DonationStatusEnum::APPROVED->value)], 'jumlah');

        $sortable = ['nama', 'jenis', 'created_at', 'npwz', 'no_registrasi', 'total_zis', 'is_active'];
        $sort = in_array($request->get('sort'), $sortable, true) ? $request->get('sort') : 'created_at';
        $orderColumn = in_array($sort, ['npwz', 'no_registrasi'], true) ? 'id' : $sort;
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $perPage = (int) $request->get('per_page', 15);
        if (! in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $instansiList = Muzaki::query()
            ->whereNotNull('lembaga_instansi')
            ->where('lembaga_instansi', '!=', '')
            ->distinct()
            ->orderBy('lembaga_instansi')
            ->pluck('lembaga_instansi');

        $muzakis = $query->orderBy($orderColumn, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $hasFilter = ! empty($keyword) || ! empty($instansi) || $selectedStatus !== '';

        return view('muzakis.index', compact(
            'muzakis', 'instansiList', 'activeTab', 'sort', 'direction', 'perPage', 'selectedStatus', 'hasFilter'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create', Muzaki::class);

        return view('muzakis.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMuzakiRequest $request)
    {
        $this->authorize('create', Muzaki::class);

        Muzaki::create($request->validated());
        
        return redirect()->route('muzakis.index')
                         ->with('success', 'Muzaki berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Muzaki $muzaki)
    {
        $this->authorize('view', $muzaki);

        return view('muzakis.show', compact('muzaki'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Muzaki $muzaki)
    {
        $this->authorize('update', $muzaki);

        return view('muzakis.edit', compact('muzaki'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMuzakiRequest $request, Muzaki $muzaki)
    {
        $this->authorize('update', $muzaki);

        $muzaki->update($request->validated());
        
        return redirect()->route('muzakis.index')
                         ->with('success', 'Muzaki berhasil diperbarui.');
    }

    public function export(Request $request, MuzakiExportWriter $writer)
    {
        $this->authorize('viewAny', Muzaki::class);
        abort_unless($request->user()->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $query = Muzaki::query();

        $activeTab = $request->get('tab');
        if ($activeTab === 'lembaga') {
            $query->where('jenis', JenisMuzakiEnum::LEMBAGA);
        } elseif ($activeTab === 'perorangan') {
            $query->where('jenis', JenisMuzakiEnum::INDIVIDU);
        }

        $keyword = $request->get('keyword') ?? $request->get('search');
        if (! empty($keyword)) {
            $idHash = PiiCrypto::hashId($keyword);
            $phoneHash = PiiCrypto::hashPhone($keyword);
            $emailHash = PiiCrypto::hashEmail($keyword);

            $query->where(function ($q) use ($keyword, $idHash, $phoneHash, $emailHash) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('lembaga_instansi', 'like', "%{$keyword}%");

                if ($idHash !== null) {
                    $q->orWhere('no_registrasi_hash', $idHash)
                      ->orWhere('npwz_hash', $idHash)
                      ->orWhere('nik_hash', $idHash)
                      ->orWhere('npwp_hash', $idHash);
                }
                if ($emailHash !== null) {
                    $q->orWhere('email_hash', $emailHash);
                }
                if ($phoneHash !== null) {
                    $q->orWhere('no_hp_hash', $phoneHash);
                }
            });
        }

        if ($request->filled('instansi')) {
            $query->where('lembaga_instansi', $request->instansi);
        }
        if ($request->get('status') === 'aktif') {
            $query->where('is_active', true);
        } elseif ($request->get('status') === 'nonaktif') {
            $query->where('is_active', false);
        }

        $muzakis = $query->orderBy('nama')->get();
        $format = $request->get('format');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('muzakis.pdf', compact('muzakis'))
                ->setPaper('a4', 'landscape');

            return $pdf->stream('muzakis-' . now()->format('Ymd-His') . '.pdf');
        }

        if ($format === 'csv') {
            $filename = 'muzakis-' . now()->format('Ymd-His') . '.csv';

            return response()->streamDownload(function () use ($muzakis) {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, ['ID', 'Nama', 'NPWP', 'NIK', 'Jenis', 'No. HP', 'Email', 'Status', 'Tanggal Daftar']);
                foreach ($muzakis as $m) {
                    fputcsv($handle, [
                        $m->id, $m->nama, $m->npwp, $m->nik, $m->jenis?->value,
                        $m->no_hp, $m->email, $m->is_active ? 'aktif' : 'nonaktif',
                        $m->created_at?->format('Y-m-d'),
                    ]);
                }
                fclose($handle);
            }, $filename);
        }

        $filename = 'muzakis-' . now()->format('Ymd-His') . '.xlsx';

        return response($writer->build($muzakis), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Download blank CSV migration template.
     */
    public function migrateTemplate()
    {
        $this->authorize('create', Muzaki::class);

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            if ($handle !== false) {
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, [
                    'nama', 'npwp', 'nik', 'jenis', 'tempat_lahir', 'tanggal_lahir',
                    'jenis_kelamin', 'alamat_rumah', 'alamat_kerja', 'no_hp', 'email',
                ]);
                fclose($handle);
            }
        }, 'Template_Migrasi_Muzaki_CSV.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Show CSV upload form.
     */
    public function migrateForm()
    {
        $this->authorize('create', Muzaki::class);

        $valid = [];
        $invalidRows = [];

        return view('muzakis.migrate', compact('valid', 'invalidRows'));
    }

    /**
     * Preview: parse CSV, validate rows, report errors.
     */
    public function migratePreview(Request $request, CsvImportService $csv)
    {
        $this->authorize('create', Muzaki::class);

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $rows = $csv->parse($request->file('csv_file'));

        if ($rows->isEmpty()) {
            return back()->withErrors(['csv_file' => 'File CSV kosong atau format header tidak sesuai.']);
        }

        $valid = [];
        $invalidRows = [];
        $seenNpwp = [];
        $seenNik = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $rules = [
                'nama' => ['required', 'string', 'max:255'],
                'jenis' => ['required', Rule::enum(JenisMuzakiEnum::class)],
                'npwp' => ['nullable', 'digits:15'],
                'nik' => [Rule::requiredIf(($row['jenis'] ?? '') === JenisMuzakiEnum::INDIVIDU->value), 'nullable', 'digits:16'],
                'tanggal_lahir' => ['nullable', 'date'],
                'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
                'no_hp' => ['nullable', 'string', 'max:20'],
                'email' => ['nullable', 'email', 'max:255'],
            ];

            $v = Validator::make($row, $rules);
            $rowErrors = $v->errors()->all();

            if ($row['npwp'] ?? null) {
                if (Muzaki::withTrashed()->whereNpwp($row['npwp'])->exists() || in_array($row['npwp'], $seenNpwp, true)) {
                    $rowErrors[] = 'NPWP sudah terdaftar (baris lain atau database).';
                } else {
                    $seenNpwp[] = $row['npwp'];
                }
            }

            if ($row['nik'] ?? null) {
                if (Muzaki::withTrashed()->whereNik($row['nik'])->exists() || in_array($row['nik'], $seenNik, true)) {
                    $rowErrors[] = 'NIK sudah terdaftar (baris lain atau database).';
                } else {
                    $seenNik[] = $row['nik'];
                }
            }

            if ($rowErrors) {
                $invalidRows[$line] = ['row' => $row, 'messages' => $rowErrors];
            } else {
                $valid[] = $row;
            }
        }

        session(['muzaki_migrate_rows' => $valid]);

        return view('muzakis.migrate', compact('valid', 'invalidRows'));
    }

    /**
     * Import validated rows stored in session.
     */
    public function migrateImport(Request $request)
    {
        $this->authorize('create', Muzaki::class);

        $rows = session()->pull('muzaki_migrate_rows', []);

        if (empty($rows)) {
            return back()->withErrors(['csv_file' => 'Tidak ada data valid untuk diimpor.']);
        }

        $imported = DB::transaction(function () use ($rows) {
            $count = 0;
            foreach ($rows as $row) {
                Muzaki::create([
                    'nama' => $row['nama'],
                    'jenis' => $row['jenis'],
                    'npwp' => $row['npwp'] ?? null,
                    'nik' => $row['nik'] ?? null,
                    'tempat_lahir' => $row['tempat_lahir'] ?? null,
                    'tanggal_lahir' => ($row['tanggal_lahir'] ?? '') !== '' ? $row['tanggal_lahir'] : null,
                    'jenis_kelamin' => $row['jenis_kelamin'] ?? null,
                    'alamat_rumah' => $row['alamat_rumah'] ?? null,
                    'alamat_kerja' => $row['alamat_kerja'] ?? null,
                    'no_hp' => $row['no_hp'] ?? null,
                    'email' => $row['email'] ?? null,
                ]);
                $count++;
            }

            return $count;
        });

        return redirect()->route('muzakis.index')
            ->with('success', $imported . ' muzaki berhasil diimpor.');
    }

    /**
     * Download clean Excel migration template for muzaki import.
     */
    public function importTemplate(MuzakiImportService $service)
    {
        $this->authorize('create', Muzaki::class);

        return response($service->templateXlsx(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Import_Muzaki_BAZNAS.xlsx"',
        ]);
    }

    /**
     * Form import data muzaki dari Excel (format migrasi perorangan).
     */
    public function importForm()
    {
        $this->authorize('create', Muzaki::class);

        return view('muzakis.import', ['rows' => collect(), 'summary' => null, 'fileName' => null]);
    }

    /**
     * Preview hasil parse file Excel sebelum impor.
     */
    public function importPreview(Request $request, MuzakiImportService $service)
    {
        $this->authorize('create', Muzaki::class);

        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx|max:5120',
        ], [
            'excel_file.required' => 'Pilih file Excel yang ingin diimpor.',
            'excel_file.mimes' => 'Format file harus .xlsx.',
            'excel_file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $result = $service->parse($request->file('excel_file'));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['excel_file' => $e->getMessage()]);
        }

        session([
            'muzaki_import_rows' => $result['rows']->all(),
            'muzaki_import_file' => $request->file('excel_file')->getClientOriginalName(),
        ]);

        return view('muzakis.import', [
            'rows' => $result['rows'],
            'summary' => $result['summary'],
            'fileName' => $request->file('excel_file')->getClientOriginalName(),
        ]);
    }

    /**
     * Simpan baris terpilih menjadi data muzaki.
     */
    public function importCommit(Request $request)
    {
        $this->authorize('create', Muzaki::class);

        $validated = $request->validate([
            'selected' => ['required', 'array', 'min:1'],
            'selected.*' => ['integer'],
        ], [
            'selected.required' => 'Centang minimal satu baris yang ingin diimpor.',
            'selected.min' => 'Centang minimal satu baris yang ingin diimpor.',
        ]);

        $rows = collect(session('muzaki_import_rows', []));

        if ($rows->isEmpty()) {
            return redirect()->route('muzakis.import')
                ->withErrors(['excel_file' => 'Sesi impor sudah berakhir. Silakan unggah ulang file Anda.']);
        }

        $selected = array_map('strval', $validated['selected']);
        $picked = $rows->filter(
            fn (array $row) => in_array((string) $row['row_number'], $selected, true)
                && ($row['status'] ?? '') === 'baru'
                && ($row['errors'] ?? []) === []
        )->values();

        if ($picked->isEmpty()) {
            return back()->withErrors(['selected' => 'Tidak ada baris valid yang dipilih.']);
        }

        [$imported, $skipped] = DB::transaction(function () use ($picked) {
            $imported = 0;
            $skipped = 0;

            foreach ($picked as $row) {
                $npwz = $row['npwz'] ?? null;
                $noReg = $row['no_reg'] ?? null;

                $duplikat = ($npwz !== null && Muzaki::withTrashed()->whereNpwz($npwz)->exists())
                    || ($noReg !== null && Muzaki::withTrashed()->whereNoRegistrasi($noReg)->exists());

                if ($duplikat) {
                    $skipped++;

                    continue;
                }

                $muzaki = new Muzaki;
                $muzaki->fill([
                    'nama' => $row['nama'],
                    'npwz' => $npwz,
                    'no_registrasi' => $noReg,
                    'jenis' => ($row['jenis'] ?? JenisMuzakiEnum::INDIVIDU->value) === JenisMuzakiEnum::LEMBAGA->value
                        ? JenisMuzakiEnum::LEMBAGA
                        : JenisMuzakiEnum::INDIVIDU,
                    'lembaga_instansi' => $row['instansi'] ?? null,
                    'nik' => $row['nik'] ?? null,
                    'no_hp' => $row['no_hp'] ?? null,
                    'email' => $row['email'] ?? null,
                    'is_active' => true,
                ]);

                if (! empty($row['tgl_reg'])) {
                    $muzaki->created_at = $row['tgl_reg'].' 00:00:00';
                }

                $muzaki->save();
                $imported++;
            }

            return [$imported, $skipped];
        });

        session()->forget(['muzaki_import_rows', 'muzaki_import_file']);

        $message = 'Berhasil mengimpor '.$imported.' data muzaki dari Excel.';
        if ($skipped > 0) {
            $message .= ' '.$skipped.' baris dilewati karena sudah terdaftar.';
        }

        return redirect()->route('muzakis.index')
            ->with('success', $message);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Muzaki $muzaki)
    {
        $this->authorize('delete', $muzaki);

        $muzaki->delete();
        
        return redirect()->route('muzakis.index')
                         ->with('success', 'Muzaki berhasil dihapus.');
    }
}