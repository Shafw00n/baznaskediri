<?php

namespace App\Http\Controllers;

use App\Models\Mustahik;
use App\Models\Program;
use App\Enums\KategoriMustahikEnum;
use App\Enums\PermissionEnum;
use App\Enums\StatusMustahikEnum;
use App\Http\Requests\StoreMustahikRequest;
use App\Http\Requests\UpdateMustahikRequest;
use App\Services\FileUploadService;
use App\Services\MustahikImportService;
use App\Services\MustahikSimbaExportWriter;
use App\Services\MustahikTemplateWriter;
use App\Support\PiiCrypto;
use App\Support\WilayahKediri;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class MustahikController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Mustahik::class);

        $query = Mustahik::query();
        
        $activeTab = $request->get('tab', 'semua');
        // Filter by tab if specified
        if (in_array($activeTab, ['fakir', 'miskin', 'lainnya'], true)) {
            $query->where('kategori', $activeTab);
        } else {
            $activeTab = 'semua';
        }

        $kecamatan = $request->get('kecamatan');
        if (! empty($kecamatan)) {
            $query->where('kecamatan', $kecamatan);
        }

        $kelurahan = $request->get('kelurahan');
        if (! empty($kelurahan)) {
            $query->where('kelurahan', $kelurahan);
        }

        $keyword = $request->get('keyword') ?? $request->get('search');
        if (!empty($keyword)) {
            $idHash = PiiCrypto::hashId($keyword);
            $phoneHash = PiiCrypto::hashPhone($keyword);
            $emailHash = PiiCrypto::hashEmail($keyword);

            $query->where(function ($q) use ($keyword, $idHash, $phoneHash, $emailHash) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('kelurahan', 'like', "%{$keyword}%")
                  ->orWhere('kecamatan', 'like', "%{$keyword}%");

                if ($idHash !== null) {
                    $q->orWhere('nrm_hash', $idHash)
                      ->orWhere('nik_hash', $idHash);
                }
                if ($phoneHash !== null) {
                    $q->orWhere('no_hp_hash', $phoneHash);
                }
                if ($emailHash !== null) {
                    $q->orWhere('email_hash', $emailHash);
                }
            });
        }
        
        $sort = in_array($request->get('sort'), ['nama', 'kategori', 'status', 'created_at', 'nrm', 'kelurahan'], true) ? $request->get('sort') : 'created_at';
        $orderColumn = $sort === 'nrm' ? 'id' : $sort;
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $mustahiks = $query->orderBy($orderColumn, $direction)->paginate(15)->withQueryString();

        $kecamatanList = WilayahKediri::getKecamatanList();
        $wilayahData = WilayahKediri::DATA;

        return view('mustahiks.index', compact('mustahiks', 'sort', 'direction', 'activeTab', 'keyword', 'kecamatan', 'kelurahan', 'kecamatanList', 'wilayahData'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create', Mustahik::class);

        $kecamatanList = WilayahKediri::getKecamatanList();
        $wilayahData = WilayahKediri::DATA;

        return view('mustahiks.create', compact('kecamatanList', 'wilayahData'));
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

        $kecamatanList = WilayahKediri::getKecamatanList();
        $wilayahData = WilayahKediri::DATA;

        return view('mustahiks.edit', compact('mustahik', 'kecamatanList', 'wilayahData'));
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
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'dokumen_sktm' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'dokumen_ktp' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'dokumen_kk' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'assessment_notes' => ['nullable', 'string', 'max:2000'],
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
            'assessed_by' => $request->user()->id,
            'assessment_notes' => $validated['assessment_notes'] ?? null,
        ]);

        if ($request->boolean('program_submitted')) {
            $mustahik->programs()->sync(! empty($validated['program_id']) ? [$validated['program_id']] : []);
        }

        return redirect()->route('mustahiks.show', $mustahik)
                         ->with('success', 'Assessment mustahik berhasil disimpan.');
    }

    public function export(
        Request $request,
        MustahikSimbaExportWriter $simbaWriter,
        MustahikTemplateWriter $lengkapWriter
    ) {
        $this->authorize('viewAny', Mustahik::class);
        abort_unless($request->user()->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $query = Mustahik::query();

        $tab = $request->get('tab', 'semua');
        if (in_array($tab, ['fakir', 'miskin', 'lainnya'], true)) {
            $query->where('kategori', $tab);
        }

        $kecamatan = $request->get('kecamatan');
        if (! empty($kecamatan)) {
            $query->where('kecamatan', $kecamatan);
        }

        $kelurahan = $request->get('kelurahan');
        if (! empty($kelurahan)) {
            $query->where('kelurahan', $kelurahan);
        }

        $keyword = $request->get('keyword') ?? $request->get('search');
        if (! empty($keyword)) {
            $idHash = PiiCrypto::hashId($keyword);
            $phoneHash = PiiCrypto::hashPhone($keyword);

            $query->where(function ($q) use ($keyword, $idHash, $phoneHash) {
                $q->where('nama', 'like', "%{$keyword}%")
                    ->orWhere('kelurahan', 'like', "%{$keyword}%")
                    ->orWhere('kecamatan', 'like', "%{$keyword}%");

                if ($idHash !== null) {
                    $q->orWhere('nrm_hash', $idHash)
                        ->orWhere('nik_hash', $idHash);
                }
                if ($phoneHash !== null) {
                    $q->orWhere('no_hp_hash', $phoneHash);
                }
            });
        }

        $format = (string) $request->get('format', 'simba');

        if ($format === 'csv') {
            $filename = 'mustahiks-'.now()->format('Ymd-His').'.csv';

            return response()->streamDownload(function () use ($query) {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, [
                    'ID', 'NRM', 'Nama', 'NIK', 'Jenis Kelamin', 'Kecamatan', 'Kelurahan',
                    'RT', 'RW', 'Kode Pos', 'Alamat', 'Kategori', 'Desil', 'Status',
                    'No. HP', 'Pekerjaan', 'Penanggung Jawab',
                ]);
                foreach ($query->get() as $m) {
                    fputcsv($handle, [
                        $m->id, $m->nrm, $m->nama, $m->nik, $m->jenis_kelamin,
                        $m->kecamatan, $m->kelurahan, $m->rt, $m->rw, $m->kode_pos,
                        $m->alamat, $m->kategori?->value, $m->desil,
                        $m->status?->value, $m->no_hp, $m->pekerjaan, $m->penanggung_jawab,
                    ]);
                }
                fclose($handle);
            }, $filename);
        }

        $records = $query->orderBy('nama')->get();

        if ($format === 'xlsx_lengkap') {
            $rows = $records->values()->map(fn (Mustahik $m, int $i) => [
                'no' => $i + 1,
                'nrm' => $m->nrm ?? '',
                'nama' => $m->nama,
                'nik' => $m->nik ?? '',
                'jenis_kelamin' => $m->jenis_kelamin ?? '',
                'tempat_lahir' => $m->tempat_lahir ?? '',
                'tanggal_lahir' => $m->tanggal_lahir?->format('d/m/Y') ?? '',
                'alamat' => $m->alamat ?? '',
                'rt' => $m->rt ?? '',
                'rw' => $m->rw ?? '',
                'kelurahan' => $m->kelurahan ?? '',
                'kecamatan' => $m->kecamatan ?? '',
                'kode_pos' => $m->kode_pos ?? '',
                'no_hp' => $m->no_hp ?? '',
                'email' => $m->email ?? '',
                'kategori' => $m->kategori?->value ?? '',
                'desil' => $m->desil ?? '',
                'status' => $m->status?->value ?? '',
                'pekerjaan' => $m->pekerjaan ?? '',
                'penanggung_jawab' => $m->penanggung_jawab ?? '',
                'keterangan' => $m->keterangan ?? '',
                'tgl_registrasi' => $m->created_at?->format('d/m/Y') ?? '',
            ]);

            return response($lengkapWriter->build($rows), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="mustahik-lengkap-'.now()->format('Ymd-His').'.xlsx"',
            ]);
        }

        $filename = MustahikSimbaExportWriter::FILE_PREFIX.now()->format('Ymd-His').'.xlsx';

        return response($simbaWriter->build($records), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * AJAX/JSON endpoint untuk filter mustahik aktif berdasarkan kelurahan / kecamatan.
     */
    public function byKelurahan(Request $request)
    {
        $this->authorize('viewAny', Mustahik::class);

        $query = Mustahik::query()->where('status', StatusMustahikEnum::AKTIF->value);

        if ($request->filled('kecamatan')) {
            $query->where('kecamatan', $request->kecamatan);
        }

        if ($request->filled('kelurahan')) {
            $query->where('kelurahan', $request->kelurahan);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $idHash = PiiCrypto::hashId($search);
            $query->where(function ($q) use ($search, $idHash) {
                $q->where('nama', 'like', "%{$search}%");
                if ($idHash !== null) {
                    $q->orWhere('nrm_hash', $idHash)
                      ->orWhere('nik_hash', $idHash);
                }
            });
        }

        $mustahiks = $query->orderBy('nama', 'asc')->get([
            'id', 'nama', 'nrm', 'nik', 'alamat', 'kecamatan', 'kelurahan',
            'rt', 'rw', 'kode_pos', 'kategori', 'status', 'desil', 'no_hp',
        ]);

        return response()->json([
            'total' => $mustahiks->count(),
            'mustahiks' => $mustahiks->map(function ($m) {
                return [
                    'id' => $m->id,
                    'nama' => $m->nama,
                    'nrm' => $m->nrm,
                    'nik' => $m->nik,
                    'alamat' => $m->alamat,
                    'kecamatan' => $m->kecamatan,
                    'kelurahan' => $m->kelurahan,
                    'rt' => $m->rt,
                    'rw' => $m->rw,
                    'alamat_lengkap' => $m->alamat_lengkap,
                    'kategori' => $m->kategori?->value,
                    'kategori_label' => $m->kategori?->label(),
                    'desil' => $m->desil,
                    'status' => $m->status?->value,
                ];
            }),
        ]);
    }

    /**
     * Tampilkan halaman import & migrasi data Mustahik (Excel .xlsx / CSV).
     */
    public function migrateForm()
    {
        $this->authorize('create', Mustahik::class);

        return view('mustahiks.migrate', [
            'preview' => null,
        ]);
    }

    /**
     * Unduh template resmi Excel (.xlsx) untuk migrasi data Mustahik.
     */
    public function migrateTemplate(MustahikTemplateWriter $templateWriter)
    {
        $this->authorize('create', Mustahik::class);

        $binary = $templateWriter->build();

        return response()->streamDownload(
            function () use ($binary) {
                echo $binary;
            },
            MustahikTemplateWriter::FILE_NAME,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /**
     * Pratinjau & validasi file Excel (.xlsx) atau CSV Mustahik sebelum diimpor.
     * Mendukung file export mentah SIMBA (otomatis memecah alamat gabungan RT/RW/Kel/Kec).
     */
    public function migratePreview(Request $request, MustahikImportService $importService)
    {
        $this->authorize('create', Mustahik::class);

        $field = $request->hasFile('csv_file') && ! $request->hasFile('excel_file')
            ? 'csv_file'
            : 'excel_file';

        $validated = $request->validate([
            $field => ['required', 'file', 'extensions:xlsx,csv,txt', 'max:5120'],
            'default_kategori' => ['nullable', Rule::enum(KategoriMustahikEnum::class)],
        ], [
            $field.'.required' => 'Pilih file Excel (.xlsx) atau CSV mustahik terlebih dahulu.',
            $field.'.extensions' => 'Format file wajib .xlsx (sesuai template / SIMBA) atau .csv.',
            $field.'.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $preview = $importService->parseAndStage(
                $request->file($field),
                MustahikImportService::SESSION_KEY,
                $validated['default_kategori'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors([$field => $e->getMessage()])->withInput();
        }

        return view('mustahiks.migrate', [
            'preview' => $preview,
        ]);
    }

    /**
     * Konversi file export SIMBA mentah (alamat gabungan + Telepon/Handphone)
     * menjadi file Excel (.xlsx) siap isi sesuai Format Migrasi Mustahik.
     */
    public function migrateConvert(
        Request $request,
        MustahikImportService $importService,
        MustahikTemplateWriter $templateWriter
    ) {
        $this->authorize('create', Mustahik::class);

        $field = $request->hasFile('csv_file') && ! $request->hasFile('excel_file')
            ? 'csv_file'
            : 'excel_file';

        $validated = $request->validate([
            $field => ['required', 'file', 'extensions:xlsx,csv,txt', 'max:5120'],
            'default_kategori' => ['nullable', Rule::enum(KategoriMustahikEnum::class)],
        ], [
            $field.'.required' => 'Pilih file Excel (.xlsx) atau CSV dari SIMBA terlebih dahulu.',
            $field.'.extensions' => 'Format file wajib .xlsx atau .csv.',
            $field.'.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $parsed = $importService->parse(
                $request->file($field),
                allowEmptyKategori: true,
                defaultKategori: $validated['default_kategori'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors([$field => $e->getMessage()])->withInput();
        }

        $binary = $templateWriter->build($parsed['rows']);

        return response()->streamDownload(
            function () use ($binary) {
                echo $binary;
            },
            MustahikTemplateWriter::CONVERTED_FILE_NAME,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /**
     * Simpan baris valid terpilih dari pratinjau migrasi ke database.
     */
    public function migrateImport(Request $request, MustahikImportService $importService)
    {
        $this->authorize('create', Mustahik::class);

        $validated = $request->validate([
            'selected' => ['nullable', 'array'],
            'selected.*' => ['integer'],
            'selected_json' => ['nullable', 'string'],
        ]);

        $selectedRows = $importService->extractSelectedRowNumbers(
            $validated['selected'] ?? null,
            $validated['selected_json'] ?? null
        );

        if ($selectedRows === []) {
            return back()->withErrors(['selected' => 'Centang minimal satu baris valid untuk diimpor.']);
        }

        try {
            $result = $importService->commitStaged($selectedRows);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['selected' => $e->getMessage()]);
        }

        if ($result === null) {
            return redirect()->route('mustahiks.migrate')
                ->withErrors(['excel_file' => 'Sesi pratinjau sudah berakhir. Silakan unggah ulang file Anda.']);
        }

        $message = 'Berhasil mengimpor ' . number_format($result['imported'], 0, ',', '.') . ' data mustahik.';
        if ($result['skipped'] > 0) {
            $message .= ' ' . $result['skipped'] . ' baris dilewati karena NIK/NRM sudah terdaftar.';
        }

        return redirect()->route('mustahiks.index')
            ->with('success', $message);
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
