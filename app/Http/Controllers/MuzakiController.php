<?php

namespace App\Http\Controllers;

use App\Models\Muzaki;
use App\Enums\JenisMuzakiEnum;
use App\Enums\PermissionEnum;
use App\Http\Requests\StoreMuzakiRequest;
use App\Http\Requests\UpdateMuzakiRequest;
use App\Services\CsvImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MuzakiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Muzaki::class);

        $query = Muzaki::query();
        
        if ($request->has('search')) {
            $query->where('nama', 'like', '%' . $request->search . '%')
                  ->orWhere('alamat', 'like', '%' . $request->search . '%')
                  ->orWhere('kontak', 'like', '%' . $request->search . '%');
        }
        
        $sort = in_array($request->get('sort'), ['nama', 'jenis', 'alamat', 'created_at'], true) ? $request->get('sort') : 'created_at';
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $muzakis = $query->orderBy($sort, $direction)->paginate(10);

        return view('muzakis.index', compact('muzakis', 'sort', 'direction'));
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

    public function export(Request $request)
    {
        abort_unless($request->user()->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $query = Muzaki::query();

        if ($request->has('search')) {
            $query->where('nama', 'like', '%' . $request->search . '%');
        }

        $filename = 'muzakis-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Nama', 'NPWP', 'NIK', 'Jenis', 'No. HP', 'Email', 'Status', 'Tanggal Daftar']);
            foreach ($query->get() as $m) {
                fputcsv($handle, [
                    $m->id, $m->nama, $m->npwp, $m->nik, $m->jenis?->value,
                    $m->no_hp, $m->email, $m->is_active ? 'aktif' : 'nonaktif',
                    $m->created_at?->format('Y-m-d'),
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
                if (Muzaki::withTrashed()->where('npwp', $row['npwp'])->exists() || in_array($row['npwp'], $seenNpwp, true)) {
                    $rowErrors[] = 'NPWP sudah terdaftar (baris lain atau database).';
                } else {
                    $seenNpwp[] = $row['npwp'];
                }
            }

            if ($row['nik'] ?? null) {
                if (Muzaki::withTrashed()->where('nik', $row['nik'])->exists() || in_array($row['nik'], $seenNik, true)) {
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