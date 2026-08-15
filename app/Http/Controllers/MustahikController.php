<?php

namespace App\Http\Controllers;

use App\Models\Mustahik;
use App\Models\Program;
use App\Enums\KategoriMustahikEnum;
use App\Enums\PermissionEnum;
use App\Enums\StatusMustahikEnum;
use App\Http\Requests\StoreMustahikRequest;
use App\Http\Requests\UpdateMustahikRequest;
use App\Services\CsvImportService;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MustahikController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Mustahik::class);

        $query = Mustahik::query();
        
        if ($request->has('search')) {
            $query->where('nama', 'like', '%' . $request->search . '%')
                  ->orWhere('alamat', 'like', '%' . $request->search . '%')
                  ->orWhere('kontak', 'like', '%' . $request->search . '%');
        }
        
        $sort = in_array($request->get('sort'), ['nama', 'kategori', 'status', 'created_at'], true) ? $request->get('sort') : 'created_at';
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $mustahiks = $query->orderBy($sort, $direction)->paginate(10);

        return view('mustahiks.index', compact('mustahiks', 'sort', 'direction'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create', Mustahik::class);

        return view('mustahiks.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMustahikRequest $request)
    {
        $this->authorize('create', Mustahik::class);

        Mustahik::create($request->validated());
        
        return redirect()->route('mustahiks.index')
                         ->with('success', 'Mustahik berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Mustahik $mustahik)
    {
        $this->authorize('view', $mustahik);

        return view('mustahiks.show', compact('mustahik'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Mustahik $mustahik)
    {
        $this->authorize('update', $mustahik);

        return view('mustahiks.edit', compact('mustahik'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMustahikRequest $request, Mustahik $mustahik)
    {
        $this->authorize('update', $mustahik);

        $mustahik->update($request->validated());
        
        return redirect()->route('mustahiks.index')
                         ->with('success', 'Mustahik berhasil diperbarui.');
    }

    /**
     * Show assessment form.
     */
    public function assessmentForm(Mustahik $mustahik)
    {
        $this->authorize('update', $mustahik);

        $programs = Program::where('status', StatusMustahikEnum::AKTIF->value)->get();

        return view('mustahiks.assessment', compact('mustahik', 'programs'));
    }

    /**
     * Save assessment result: status, kategori, desil, program assignment, dokumen bukti.
     */
    public function assessmentStore(Request $request, Mustahik $mustahik, FileUploadService $upload)
    {
        $this->authorize('update', $mustahik);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(StatusMustahikEnum::class)],
            'kategori' => ['required', Rule::enum(KategoriMustahikEnum::class)],
            'desil' => ['required', 'integer', 'min:1', 'max:10'],
            'program_ids' => ['nullable', 'array'],
            'program_ids.*' => ['integer', 'exists:programs,id'],
            'dokumen_sktm' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'dokumen_ktp' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'dokumen_kk' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        $files = $mustahik->bukti_assessment ?? [];

        foreach (['sktm', 'ktp', 'kk'] as $jenis) {
            if ($request->hasFile('dokumen_' . $jenis)) {
                if (! empty($files[$jenis])) {
                    $upload->delete($files[$jenis]);
                }
                $files[$jenis] = $upload->storeAssessmentFile($request->file('dokumen_' . $jenis));
            }
        }

        $mustahik->update([
            'status' => $validated['status'],
            'kategori' => $validated['kategori'],
            'desil' => $validated['desil'],
            'bukti_assessment' => $files,
            'assessed_at' => now(),
        ]);

        $mustahik->programs()->sync($validated['program_ids'] ?? []);

        return redirect()->route('mustahiks.show', $mustahik)
                         ->with('success', 'Assessment mustahik berhasil disimpan.');
    }

    public function export(Request $request)
    {
        abort_unless($request->user()->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $query = Mustahik::query();

        if ($request->has('search')) {
            $query->where('nama', 'like', '%' . $request->search . '%');
        }

        $filename = 'mustahiks-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Nama', 'NIK', 'Kategori', 'Desil', 'Status', 'No. HP', 'Alamat']);
            foreach ($query->get() as $m) {
                fputcsv($handle, [
                    $m->id, $m->nama, $m->nik, $m->kategori?->value, $m->desil,
                    $m->status?->value, $m->no_hp, $m->alamat,
                ]);
            }
            fclose($handle);
        }, $filename);
    }

    /**
     * Show CSV upload form.
     */
    public function migrateForm()
    {
        $this->authorize('create', Mustahik::class);

        $valid = [];
        $invalidRows = [];

        return view('mustahiks.migrate', compact('valid', 'invalidRows'));
    }

    /**
     * Preview: parse CSV, validate rows, report errors.
     */
    public function migratePreview(Request $request, CsvImportService $csv)
    {
        $this->authorize('create', Mustahik::class);

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $rows = $csv->parse($request->file('csv_file'));

        if ($rows->isEmpty()) {
            return back()->withErrors(['csv_file' => 'File CSV kosong atau format header tidak sesuai.']);
        }

        $valid = [];
        $invalidRows = [];
        $seenNik = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $rules = [
                'nama' => ['required', 'string', 'max:255'],
                'kategori' => ['required', Rule::enum(KategoriMustahikEnum::class)],
                'status' => ['nullable', Rule::enum(StatusMustahikEnum::class)],
                'desil' => ['nullable', 'integer', 'min:1', 'max:10'],
                'no_hp' => ['nullable', 'string', 'max:20'],
                'email' => ['nullable', 'email', 'max:255'],
                'nik' => ['nullable', 'digits:16'],
            ];

            $v = Validator::make($row, $rules);
            $rowErrors = $v->errors()->all();

            if ($row['nik'] ?? null) {
                if (Mustahik::withTrashed()->where('nik', $row['nik'])->exists() || in_array($row['nik'], $seenNik, true)) {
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

        session(['mustahik_migrate_rows' => $valid]);

        return view('mustahiks.migrate', compact('valid', 'invalidRows'));
    }

    /**
     * Import validated rows stored in session.
     */
    public function migrateImport(Request $request)
    {
        $this->authorize('create', Mustahik::class);

        $rows = session()->pull('mustahik_migrate_rows', []);

        if (empty($rows)) {
            return back()->withErrors(['csv_file' => 'Tidak ada data valid untuk diimpor.']);
        }

        $imported = DB::transaction(function () use ($rows) {
            $count = 0;
            foreach ($rows as $row) {
                Mustahik::create([
                    'nama' => $row['nama'],
                    'kategori' => $row['kategori'],
                    'status' => $row['status'] ?: StatusMustahikEnum::AKTIF->value,
                    'desil' => $row['desil'] !== '' ? $row['desil'] : null,
                    'alamat' => $row['alamat'] ?? null,
                    'no_hp' => $row['no_hp'] ?? null,
                    'email' => $row['email'] ?? null,
                    'nik' => $row['nik'] ?? null,
                    'keterangan' => $row['keterangan'] ?? null,
                ]);
                $count++;
            }

            return $count;
        });

        return redirect()->route('mustahiks.index')
            ->with('success', $imported . ' mustahik berhasil diimpor.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Mustahik $mustahik)
    {
        $this->authorize('delete', $mustahik);

        $mustahik->delete();
        
        return redirect()->route('mustahiks.index')
                         ->with('success', 'Mustahik berhasil dihapus.');
    }
}
