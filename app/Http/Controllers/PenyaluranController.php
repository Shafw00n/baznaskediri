<?php

namespace App\Http\Controllers;

use App\Models\Penyaluran;
use App\Models\Mustahik;
use App\Models\Program;
use App\Enums\PermissionEnum;
use App\Enums\StatusMustahikEnum;
use App\Http\Requests\StorePenyaluranRequest;
use App\Http\Requests\UpdatePenyaluranRequest;
use App\Support\WilayahKediri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

    public function export(Request $request)
    {
        abort_unless($request->user()->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $query = Penyaluran::with('mustahik');

        if ($request->has('kategori_program')) {
            $query->where('kategori_program', $request->kategori_program);
        }
        if ($request->has('sumber_dana')) {
            $query->where('sumber_dana', $request->sumber_dana);
        }
        if ($request->has('dari') && $request->has('sampai')) {
            $query->whereBetween('tanggal', [$request->dari, $request->sampai]);
        }

        $filename = 'kas-keluar-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Tanggal', 'Mustahik', 'Program', 'Sumber Dana', 'Asnaf', 'Jenis Bantuan', 'Nominal']);
            foreach ($query->get() as $p) {
                fputcsv($handle, [
                    $p->id, $p->tanggal?->format('Y-m-d'), $p->mustahik?->nama,
                    $p->kategori_program, $p->sumber_dana, $p->asnaf,
                    $p->jenis_bantuan, (float) $p->jumlah,
                ]);
            }
            fclose($handle);
        }, $filename);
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
