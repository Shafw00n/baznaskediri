<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAsetRequest;
use App\Models\Aset;
use App\Services\AsetExcelService;
use App\Support\AsetReference;
use App\Support\Code128Svg;
use App\Support\QrCodeSvg;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AsetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Aset::class);

        $q = trim((string) $request->get('q', ''));
        $kategori = trim((string) $request->get('kategori', ''));
        $sumber = trim((string) $request->get('sumber', ''));
        $kondisi = trim((string) $request->get('kondisi', ''));
        $tahun = $request->filled('tahun') ? $request->integer('tahun') : null;

        $baseQuery = Aset::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('no_aset', 'like', "%{$q}%")
                        ->orWhere('no_urut', 'like', "%{$q}%")
                        ->orWhere('nama_barang', 'like', "%{$q}%")
                        ->orWhere('merk_barang', 'like', "%{$q}%")
                        ->orWhere('nama_toko', 'like', "%{$q}%")
                        ->orWhere('penanggung_jawab', 'like', "%{$q}%");
                });
            })
            ->when($kategori !== '', fn ($query) => $query->where('kategori_aset_kode', $kategori))
            ->when($sumber !== '', fn ($query) => $query->where('sumber_dana_kode', $sumber))
            ->when($kondisi !== '', fn ($query) => $query->where('kondisi', $kondisi))
            ->when($tahun !== null, fn ($query) => $query->where('tahun', $tahun));

        $summary = [
            'total_unit' => (clone $baseQuery)->count(),
            'total_nilai' => (float) (clone $baseQuery)->sum('harga'),
            'kondisi_baik' => (clone $baseQuery)->whereIn('kondisi', ['Baru', 'Baik'])->count(),
            'perlu_perbaikan' => (clone $baseQuery)->whereIn('kondisi', ['Rusak Ringan', 'Rusak Berat'])->count(),
        ];

        $asets = $baseQuery
            ->orderBy('no_urut')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $availableYears = Aset::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->all();

        return view('admin.administrasi.aset.index', [
            'asets' => $asets,
            'summary' => $summary,
            'availableYears' => $availableYears,
            'kategoriOptions' => AsetReference::kategoriAsetOptions(),
            'sumberOptions' => AsetReference::sumberDanaOptions(),
            'kondisiOptions' => AsetReference::kondisiOptions(),
            'typeOptions' => AsetReference::typeBarangOptions(),
            'q' => $q,
            'kategori' => $kategori,
            'sumber' => $sumber,
            'kondisi' => $kondisi,
            'tahun' => $tahun,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Aset::class);

        return view('admin.administrasi.aset.form', $this->formData(null));
    }

    public function store(StoreAsetRequest $request): RedirectResponse
    {
        $this->authorize('create', Aset::class);

        $data = $this->prepareAsetPayload($request->validated());
        $data['created_by'] = $request->user()?->id;

        if ($request->hasFile('bukti_kwitansi_file')) {
            $data['bukti_kwitansi_file'] = Storage::disk('private')->putFile('aset/kwitansi', $request->file('bukti_kwitansi_file'));
        }
        if ($request->hasFile('surat_pj_file')) {
            $data['surat_pj_file'] = Storage::disk('private')->putFile('aset/surat_pj', $request->file('surat_pj_file'));
        }

        Aset::create($data);

        return redirect()->route('admin.administrasi.aset.index')
            ->with('success', "Aset {$data['no_aset']} berhasil didaftarkan.");
    }

    public function edit(Aset $aset): View
    {
        $this->authorize('update', $aset);

        return view('admin.administrasi.aset.form', $this->formData($aset));
    }

    public function update(StoreAsetRequest $request, Aset $aset): RedirectResponse
    {
        $this->authorize('update', $aset);

        $data = $this->prepareAsetPayload($request->validated());

        if ($request->hasFile('bukti_kwitansi_file')) {
            if ($aset->bukti_kwitansi_file) {
                Storage::disk('private')->delete($aset->bukti_kwitansi_file);
            }
            $data['bukti_kwitansi_file'] = Storage::disk('private')->putFile('aset/kwitansi', $request->file('bukti_kwitansi_file'));
        }
        if ($request->hasFile('surat_pj_file')) {
            if ($aset->surat_pj_file) {
                Storage::disk('private')->delete($aset->surat_pj_file);
            }
            $data['surat_pj_file'] = Storage::disk('private')->putFile('aset/surat_pj', $request->file('surat_pj_file'));
        }

        $aset->update($data);

        return redirect()->route('admin.administrasi.aset.index')
            ->with('success', "Data aset {$aset->no_aset} berhasil diperbarui.");
    }

    public function destroy(Aset $aset): RedirectResponse
    {
        $this->authorize('delete', $aset);

        $aset->delete();

        return redirect()->route('admin.administrasi.aset.index')
            ->with('success', 'Data aset berhasil dihapus.');
    }

    public function labels(Request $request): View
    {
        $this->authorize('viewAny', Aset::class);

        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));
        if ($request->filled('id')) {
            $ids[] = $request->integer('id');
        }

        $query = Aset::query()->orderBy('no_urut')->orderBy('id');
        if ($ids !== []) {
            $query->whereIn('id', array_unique($ids));
        }

        $asets = $query->get();

        $labels = $asets->map(fn (Aset $a) => [
            'aset' => $a,
            'barcode_svg' => Code128Svg::render($a->no_aset, 54),
            'qr_svg' => QrCodeSvg::render($a->no_aset),
        ]);

        return view('admin.administrasi.aset.labels', [
            'labels' => $labels,
        ]);
    }

    public function importForm(): View
    {
        $this->authorize('create', Aset::class);

        return view('admin.administrasi.aset.import');
    }

    public function importCommit(Request $request, AsetExcelService $excelService): RedirectResponse
    {
        $this->authorize('create', Aset::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);

        $stats = $excelService->importWorkbook($request->file('file')->getRealPath(), $request->user()?->id);

        return redirect()->route('admin.administrasi.aset.index')
            ->with('success', "Impor selesai: {$stats['imported']} aset ditambahkan, {$stats['skipped']} duplikat dilewati.");
    }

    public function template(AsetExcelService $excelService): Response
    {
        $this->authorize('create', Aset::class);

        return response($excelService->templateWorkbook(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Penomoran_Aset_BAZNAS.xlsx"',
        ]);
    }

    public function export(Request $request, AsetExcelService $excelService): Response
    {
        $this->authorize('viewAny', Aset::class);
        abort_unless($request->user()?->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $filename = 'penomoran-aset-baznas-'.now()->format('Ymd-His').'.xlsx';

        return response($excelService->exportWorkbook(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Aset $item): array
    {
        return [
            'item' => $item,
            'nextNoUrut' => Aset::nextNoUrut(),
            'kategoriOptions' => AsetReference::kategoriAsetOptions(),
            'kelompokOptions' => AsetReference::kelompokBarangOptions(),
            'jenisOptions' => AsetReference::jenisBarangOptions(),
            'typeOptions' => AsetReference::typeBarangOptions(),
            'sumberOptions' => AsetReference::sumberDanaOptions(),
            'kondisiOptions' => AsetReference::kondisiOptions(),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function prepareAsetPayload(array $validated): array
    {
        $kategoriMap = AsetReference::kategoriAsetOptions();
        $kelompokMap = AsetReference::kelompokBarangOptions();
        $sumberMap = AsetReference::sumberDanaOptions();
        $typeMap = AsetReference::typeBarangOptions();

        $katKode = $validated['kategori_aset_kode'];
        $kelKode = $validated['kelompok_barang_kode'];
        $jnsKode = str_pad((string) $validated['jenis_barang_kode'], 2, '0', STR_PAD_LEFT);
        $typeKode = strtoupper(trim((string) $validated['type_barang_kode']));
        $sumberKode = $validated['sumber_dana_kode'];
        $tahun = (int) $validated['tahun'];

        $noUrut = str_pad((string) ((int) preg_replace('/\D/', '', (string) $validated['no_urut']) ?: 1), 4, '0', STR_PAD_LEFT);

        $noAset = trim((string) ($validated['no_aset'] ?? ''));
        if ($noAset === '') {
            $noAset = AsetReference::buildNoAset($noUrut, $typeKode, $katKode, $kelKode, $jnsKode, $sumberKode, $tahun);
        }

        $typeMeta = $typeMap[$typeKode] ?? null;

        return [
            'no_urut' => $noUrut,
            'no_aset' => $noAset,
            'nama_barang' => $validated['nama_barang'],
            'merk_barang' => $validated['merk_barang'] ?? null,
            'nama_toko' => $validated['nama_toko'] ?? null,
            'kategori_aset_kode' => $katKode,
            'kategori_aset' => $kategoriMap[$katKode]['label'] ?? $katKode,
            'kelompok_barang_kode' => $kelKode,
            'kelompok_barang' => $kelompokMap[$kelKode]['label'] ?? $kelKode,
            'jenis_barang_kode' => $jnsKode,
            'jenis_barang' => ($validated['jenis_barang_label'] ?? null) ?: ($typeMeta['jenis'] ?? 'Lainnya'),
            'type_barang_kode' => $typeKode,
            'golongan_barang' => ($validated['golongan_barang_label'] ?? null) ?: ($typeMeta['label'] ?? $typeKode),
            'sumber_dana_kode' => $sumberKode,
            'sumber_dana' => $sumberMap[$sumberKode] ?? $sumberKode,
            'harga' => $validated['harga'],
            'tanggal_pembelian' => $validated['tanggal_pembelian'] ?? null,
            'tahun' => $tahun,
            'kondisi' => $validated['kondisi'],
            'penanggung_jawab' => $validated['penanggung_jawab'] ?? null,
            'bukti_kwitansi_link' => $validated['bukti_kwitansi_link'] ?? null,
            'surat_pj_link' => $validated['surat_pj_link'] ?? null,
            'keterangan' => $validated['keterangan'] ?? null,
        ];
    }
}
