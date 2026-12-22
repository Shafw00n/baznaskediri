<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEnum;
use App\Enums\StatusPermohonanEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSuratKeluarRequest;
use App\Http\Requests\StoreSuratMasukRequest;
use App\Http\Requests\StoreSuratPermohonanRequest;
use App\Models\Mustahik;
use App\Models\Permohonan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratPermohonan;
use App\Services\ArsipSuratExcelService;
use App\Support\AsetReference;
use App\Support\PiiCrypto;
use App\Support\WilayahKediri;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ArsipSuratController extends Controller
{
    private const ALLOWED_TABS = ['surat_masuk', 'surat_keluar', 'permohonan'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', SuratMasuk::class);

        $tab = $request->get('tab', 'surat_masuk');
        if (! in_array($tab, self::ALLOWED_TABS, true)) {
            $tab = 'surat_masuk';
        }

        $q = trim((string) $request->get('q', ''));
        $statusFilter = trim((string) $request->get('status', ''));
        $programFilter = trim((string) $request->get('program', ''));

        $counts = [
            'surat_masuk' => SuratMasuk::count(),
            'surat_keluar' => SuratKeluar::count(),
            'permohonan' => SuratPermohonan::count(),
        ];

        $suratMasuks = null;
        $suratKeluars = null;
        $permohonans = null;
        $permohonanSummary = null;
        $onlinePermohonans = collect();

        if ($tab === 'surat_masuk') {
            $suratMasuks = SuratMasuk::query()
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('no_surat', 'like', "%{$q}%")
                            ->orWhere('asal_surat', 'like', "%{$q}%")
                            ->orWhere('perihal', 'like', "%{$q}%")
                            ->orWhere('yang_mengajukan', 'like', "%{$q}%");
                    });
                })
                ->when($statusFilter !== '', fn ($query) => $query->where('status_proses', strtoupper($statusFilter)))
                ->orderByDesc('tanggal_penerimaan')
                ->orderByDesc('no_agenda')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString();
        } elseif ($tab === 'surat_keluar') {
            $suratKeluars = SuratKeluar::query()
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('no_surat', 'like', "%{$q}%")
                            ->orWhere('tujuan', 'like', "%{$q}%")
                            ->orWhere('perihal', 'like', "%{$q}%");
                    });
                })
                ->when($statusFilter !== '', fn ($query) => $query->where('status_proses', strtoupper($statusFilter)))
                ->orderByDesc('tanggal_surat_keluar')
                ->orderByDesc('no_agenda')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString();
        } else {
            $idHash = $q !== '' ? PiiCrypto::hashId($q) : null;
            $phoneHash = $q !== '' ? PiiCrypto::hashPhone($q) : null;

            $permohonans = SuratPermohonan::query()
                ->with(['permohonan', 'mustahik'])
                ->when($q !== '', function ($query) use ($q, $idHash, $phoneHash) {
                    $query->where(function ($sub) use ($q, $idHash, $phoneHash) {
                        $sub->where('no_proposal', 'like', "%{$q}%")
                            ->orWhere('nama_diusulkan', 'like', "%{$q}%")
                            ->orWhere('nama_pemohon', 'like', "%{$q}%")
                            ->orWhere('nama_instansi', 'like', "%{$q}%")
                            ->orWhere('jenis_proposal', 'like', "%{$q}%");
                        if ($idHash !== null) {
                            $sub->orWhere('nik_hash', $idHash);
                        }
                        if ($phoneHash !== null) {
                            $sub->orWhere('no_hp_hash', $phoneHash);
                        }
                    });
                })
                ->when($statusFilter !== '', fn ($query) => $query->where('keterangan', $statusFilter))
                ->when($programFilter !== '', fn ($query) => $query->where('program_nama', $programFilter))
                ->orderByDesc('tanggal_masuk')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString();

            $allPermohonan = SuratPermohonan::query()->get(['status_selesai', 'keterangan', 'program_nama', 'permohonan_id']);
            $permohonanSummary = [
                'total' => $allPermohonan->count(),
                'selesai' => $allPermohonan->where('status_selesai', 'SUDAH')->count(),
                'proses' => $allPermohonan->where('status_selesai', '!=', 'SUDAH')->count(),
                'in_progress' => $allPermohonan->where('keterangan', 'In Progress')->count(),
                'need_approval' => $allPermohonan->where('keterangan', 'Need Approval')->count(),
                'pending' => $allPermohonan->where('keterangan', 'Pending')->count(),
                'dari_online' => $allPermohonan->whereNotNull('permohonan_id')->count(),
                'per_program' => collect(SuratPermohonan::programOptions())->mapWithKeys(fn (string $prog) => [
                    $prog => $allPermohonan->where('program_nama', $prog)->count(),
                ])->all(),
            ];

            $pulledIds = SuratPermohonan::whereNotNull('permohonan_id')->pluck('permohonan_id');
            $onlinePermohonans = Permohonan::query()
                ->with(['program', 'mustahik'])
                ->whereNotIn('id', $pulledIds)
                ->latest()
                ->limit(100)
                ->get();
        }

        return view('admin.administrasi.arsip-surat.index', compact(
            'tab',
            'q',
            'statusFilter',
            'programFilter',
            'counts',
            'suratMasuks',
            'suratKeluars',
            'permohonans',
            'permohonanSummary',
            'onlinePermohonans'
        ));
    }

    // ─── Surat Masuk ──────────────────────────────────────────────────────────

    public function createSuratMasuk(): View
    {
        $this->authorize('create', SuratMasuk::class);

        $nextAgenda = ((int) SuratMasuk::withTrashed()->max('no_agenda')) + 1;

        return view('admin.administrasi.arsip-surat.surat-masuk-form', compact('nextAgenda'));
    }

    public function storeSuratMasuk(StoreSuratMasukRequest $request): RedirectResponse
    {
        $this->authorize('create', SuratMasuk::class);

        $data = $request->validated();
        if (empty($data['no_agenda'])) {
            $data['no_agenda'] = ((int) SuratMasuk::withTrashed()->max('no_agenda')) + 1;
        }
        $data['created_by'] = $request->user()?->id;

        if ($request->hasFile('berkas_file')) {
            $data['berkas_file'] = Storage::disk('private')->putFile('arsip_surat/masuk', $request->file('berkas_file'));
        }

        SuratMasuk::create($data);

        return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_masuk'])
            ->with('success', 'Agenda Surat Masuk berhasil ditambahkan.');
    }

    public function editSuratMasuk(SuratMasuk $suratMasuk): View
    {
        $this->authorize('update', $suratMasuk);

        return view('admin.administrasi.arsip-surat.surat-masuk-form', [
            'item' => $suratMasuk,
        ]);
    }

    public function updateSuratMasuk(StoreSuratMasukRequest $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        $this->authorize('update', $suratMasuk);

        $data = $request->validated();
        if ($request->hasFile('berkas_file')) {
            if ($suratMasuk->berkas_file) {
                Storage::disk('private')->delete($suratMasuk->berkas_file);
            }
            $data['berkas_file'] = Storage::disk('private')->putFile('arsip_surat/masuk', $request->file('berkas_file'));
        }

        $suratMasuk->update($data);

        return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_masuk'])
            ->with('success', 'Data Surat Masuk berhasil diperbarui.');
    }

    public function destroySuratMasuk(SuratMasuk $suratMasuk): RedirectResponse
    {
        $this->authorize('delete', $suratMasuk);

        $suratMasuk->delete();

        return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_masuk'])
            ->with('success', 'Data Surat Masuk berhasil dihapus.');
    }

    // ─── Surat Keluar ─────────────────────────────────────────────────────────

    public function createSuratKeluar(): View
    {
        $this->authorize('create', SuratKeluar::class);

        $nextAgenda = ((int) SuratKeluar::withTrashed()->max('no_agenda')) + 1;
        $suggestedNoSurat = $this->buildSuggestedNoSurat($nextAgenda);

        return view('admin.administrasi.arsip-surat.surat-keluar-form', compact('nextAgenda', 'suggestedNoSurat'));
    }

    public function storeSuratKeluar(StoreSuratKeluarRequest $request): RedirectResponse
    {
        $this->authorize('create', SuratKeluar::class);

        $data = $request->validated();
        if (empty($data['no_agenda'])) {
            $data['no_agenda'] = ((int) SuratKeluar::withTrashed()->max('no_agenda')) + 1;
        }
        $data['created_by'] = $request->user()?->id;

        if ($request->hasFile('berkas_file')) {
            $data['berkas_file'] = Storage::disk('private')->putFile('arsip_surat/keluar', $request->file('berkas_file'));
        }

        SuratKeluar::create($data);

        return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_keluar'])
            ->with('success', 'Agenda Surat Keluar berhasil ditambahkan.');
    }

    public function editSuratKeluar(SuratKeluar $suratKeluar): View
    {
        $this->authorize('update', $suratKeluar);

        return view('admin.administrasi.arsip-surat.surat-keluar-form', [
            'item' => $suratKeluar,
        ]);
    }

    public function updateSuratKeluar(StoreSuratKeluarRequest $request, SuratKeluar $suratKeluar): RedirectResponse
    {
        $this->authorize('update', $suratKeluar);

        $data = $request->validated();
        if ($request->hasFile('berkas_file')) {
            if ($suratKeluar->berkas_file) {
                Storage::disk('private')->delete($suratKeluar->berkas_file);
            }
            $data['berkas_file'] = Storage::disk('private')->putFile('arsip_surat/keluar', $request->file('berkas_file'));
        }

        $suratKeluar->update($data);

        return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_keluar'])
            ->with('success', 'Data Surat Keluar berhasil diperbarui.');
    }

    public function destroySuratKeluar(SuratKeluar $suratKeluar): RedirectResponse
    {
        $this->authorize('delete', $suratKeluar);

        $suratKeluar->delete();

        return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_keluar'])
            ->with('success', 'Data Surat Keluar berhasil dihapus.');
    }

    // ─── Surat Permohonan (Manual Kantor & Tarik Data Online) ─────────────────

    public function createPermohonan(Request $request): View
    {
        $this->authorize('create', SuratPermohonan::class);

        $nextNoProposal = (string) ($this->maxNumericProposal() + 1);
        $mustahiks = Mustahik::query()
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->limit(250)
            ->get(['id', 'nama', 'nik', 'alamat', 'rt', 'rw', 'kelurahan', 'kecamatan', 'no_hp', 'pekerjaan', 'tempat_lahir', 'tanggal_lahir']);

        $pulledIds = SuratPermohonan::whereNotNull('permohonan_id')->pluck('permohonan_id');
        $onlinePermohonans = Permohonan::query()
            ->with('program')
            ->whereNotIn('id', $pulledIds)
            ->latest()
            ->limit(100)
            ->get();

        $prefillOnline = null;
        if ($request->filled('from_online_id')) {
            $prefillOnline = Permohonan::with('program')->find($request->integer('from_online_id'));
        }

        return view('admin.administrasi.arsip-surat.permohonan-form', [
            'nextNoProposal' => $nextNoProposal,
            'mustahiks' => $mustahiks,
            'onlinePermohonans' => $onlinePermohonans,
            'prefillOnline' => $prefillOnline,
            'programOptions' => SuratPermohonan::programOptions(),
            'jenisOptions' => AsetReference::jenisProposalOptions(),
            'keteranganOptions' => SuratPermohonan::keteranganOptions(),
            'kelurahanMap' => WilayahKediri::kelurahanByKecamatan(),
        ]);
    }

    public function storePermohonan(StoreSuratPermohonanRequest $request): RedirectResponse
    {
        $this->authorize('create', SuratPermohonan::class);

        $data = $request->validated();
        if (empty($data['no_proposal'])) {
            $data['no_proposal'] = (string) ($this->maxNumericProposal() + 1);
        }
        $data['alamat_lengkap'] = $this->composeAlamatLengkap($data);
        $data['created_by'] = $request->user()?->id;

        if ($request->hasFile('berkas_file')) {
            $data['berkas_file'] = Storage::disk('private')->putFile('arsip_surat/permohonan', $request->file('berkas_file'));
        }

        SuratPermohonan::create($data);

        return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan'])
            ->with('success', 'Arsip Surat Permohonan berhasil ditambahkan.');
    }

    public function pullOnlinePermohonan(Request $request): RedirectResponse
    {
        $this->authorize('create', SuratPermohonan::class);

        $validated = $request->validate([
            'permohonan_id' => ['required', 'integer', 'exists:permohonans,id'],
        ]);

        $source = Permohonan::with(['program', 'mustahik'])->findOrFail($validated['permohonan_id']);

        if (SuratPermohonan::where('permohonan_id', $source->id)->exists()) {
            return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan'])
                ->with('info', 'Permohonan online ini sudah tercatat di arsip surat permohonan.');
        }

        $nextNo = (string) ($this->maxNumericProposal() + 1);
        [$statusSelesai, $ketStatus] = $this->mapOnlineStatus($source->status);

        $alamatParts = [
            'alamat' => $source->alamat,
            'rt' => $source->rt,
            'rw' => $source->rw,
            'kelurahan' => $source->kelurahan,
            'kecamatan' => $source->kecamatan,
        ];

        SuratPermohonan::create([
            'permohonan_id' => $source->id,
            'mustahik_id' => $source->mustahik_id,
            'no_proposal' => $nextNo,
            'status_selesai' => $statusSelesai,
            'kategori_proposal' => 'PERORANGAN',
            'jenis_proposal' => $source->program?->nama,
            'program_nama' => $source->program?->nama,
            'tanggal_masuk' => $source->created_at?->toDateString() ?? now()->toDateString(),
            'jam_pengajuan' => $source->created_at?->format('H:i'),
            'nama_pemohon' => $source->nama,
            'nama_diusulkan' => $source->nama,
            'nik' => $source->nik,
            'alamat' => $source->alamat,
            'rt' => $source->rt,
            'rw' => $source->rw,
            'kelurahan' => $source->kelurahan,
            'kecamatan' => $source->kecamatan,
            'alamat_lengkap' => $this->composeAlamatLengkap($alamatParts),
            'pekerjaan' => $source->mustahik?->pekerjaan,
            'no_hp' => $source->no_hp,
            'nominal' => $source->nominal_disetujui ?? $source->nominal_pengajuan,
            'keterangan' => $ketStatus,
            'tanggal_realisasi' => $source->verified_at?->format('d/m/Y'),
            'link_berkas' => route('permohonans.show', $source),
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan'])
            ->with('success', "Data permohonan online {$source->reference_number} berhasil ditarik ke arsip.");
    }

    public function editPermohonan(SuratPermohonan $suratPermohonan): View
    {
        $this->authorize('update', $suratPermohonan);

        return view('admin.administrasi.arsip-surat.permohonan-form', [
            'item' => $suratPermohonan,
            'mustahiks' => Mustahik::query()->where('status', 'aktif')->orderBy('nama')->limit(250)->get(['id', 'nama', 'nik', 'alamat', 'rt', 'rw', 'kelurahan', 'kecamatan', 'no_hp', 'pekerjaan']),
            'onlinePermohonans' => collect(),
            'prefillOnline' => null,
            'programOptions' => SuratPermohonan::programOptions(),
            'jenisOptions' => AsetReference::jenisProposalOptions(),
            'keteranganOptions' => SuratPermohonan::keteranganOptions(),
            'kelurahanMap' => WilayahKediri::kelurahanByKecamatan(),
        ]);
    }

    public function updatePermohonan(StoreSuratPermohonanRequest $request, SuratPermohonan $suratPermohonan): RedirectResponse
    {
        $this->authorize('update', $suratPermohonan);

        $data = $request->validated();
        $data['alamat_lengkap'] = $this->composeAlamatLengkap($data);

        if ($request->hasFile('berkas_file')) {
            if ($suratPermohonan->berkas_file) {
                Storage::disk('private')->delete($suratPermohonan->berkas_file);
            }
            $data['berkas_file'] = Storage::disk('private')->putFile('arsip_surat/permohonan', $request->file('berkas_file'));
        }

        $suratPermohonan->update($data);

        return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan'])
            ->with('success', 'Data Surat Permohonan berhasil diperbarui.');
    }

    public function destroyPermohonan(SuratPermohonan $suratPermohonan): RedirectResponse
    {
        $this->authorize('delete', $suratPermohonan);

        $suratPermohonan->delete();

        return redirect()->route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan'])
            ->with('success', 'Data Surat Permohonan berhasil dihapus.');
    }

    // ─── Import & Export Excel ────────────────────────────────────────────────

    public function importForm(): View
    {
        $this->authorize('create', SuratMasuk::class);

        return view('admin.administrasi.arsip-surat.import');
    }

    public function importCommit(Request $request, ArsipSuratExcelService $excelService): RedirectResponse
    {
        $this->authorize('create', SuratMasuk::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);

        $path = $request->file('file')->getRealPath();
        $stats = $excelService->importWorkbook($path, $request->user()?->id);

        $summary = sprintf(
            'Impor selesai: %d Surat Masuk, %d Surat Keluar, dan %d Surat Permohonan ditambahkan.',
            $stats['surat_masuk_imported'],
            $stats['surat_keluar_imported'],
            $stats['permohonan_imported']
        );

        return redirect()->route('admin.administrasi.arsip-surat.index')
            ->with('success', $summary);
    }

    public function template(ArsipSuratExcelService $excelService): Response
    {
        $this->authorize('create', SuratMasuk::class);

        return response($excelService->templateWorkbook(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Arsip_Surat_BAZNAS.xlsx"',
        ]);
    }

    public function export(Request $request, ArsipSuratExcelService $excelService): Response
    {
        $this->authorize('viewAny', SuratMasuk::class);
        abort_unless($request->user()?->hasPermission(PermissionEnum::EXPORT_DATA), 403);

        $binary = $excelService->exportWorkbook();
        $filename = 'arsip-surat-baznas-'.now()->format('Ymd-His').'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function buildSuggestedNoSurat(int $nextAgenda): string
    {
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $roman = $romans[(int) now()->format('n')] ?? 'I';
        $urut = str_pad((string) max(1, $nextAgenda), 2, '0', STR_PAD_LEFT);

        return "{$urut}/BAZNAS/KDR/{$roman}/".now()->format('Y');
    }

    private function maxNumericProposal(): int
    {
        return (int) SuratPermohonan::withTrashed()
            ->pluck('no_proposal')
            ->filter(fn ($v) => is_numeric((string) $v))
            ->map(fn ($v) => (int) $v)
            ->max();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function composeAlamatLengkap(array $data): ?string
    {
        $parts = array_filter([
            trim((string) ($data['alamat'] ?? '')),
            ! empty($data['rt']) ? 'RT.'.$data['rt'] : null,
            ! empty($data['rw']) ? 'RW.'.$data['rw'] : null,
            trim((string) ($data['kelurahan'] ?? '')),
            trim((string) ($data['kecamatan'] ?? '')),
            'KOTA KEDIRI',
        ]);

        return $parts !== [] ? implode(' ', $parts) : null;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function mapOnlineStatus(StatusPermohonanEnum $status): array
    {
        return match ($status) {
            StatusPermohonanEnum::APPROVED,
            StatusPermohonanEnum::PROCESSED => ['SUDAH', 'Selesai'],
            StatusPermohonanEnum::VERIFIED => ['BELUM', 'Need Approval'],
            StatusPermohonanEnum::REJECTED => ['SUDAH', 'Pending'],
            StatusPermohonanEnum::PENDING_VERIFIKASI => ['BELUM', 'In Progress'],
        };
    }
}
