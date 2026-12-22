<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AsnafEnum;
use App\Enums\DonationStatusEnum;
use App\Enums\KategoriMustahikEnum;
use App\Enums\PermissionEnum;
use App\Enums\StatusMustahikEnum;
use App\Enums\StatusPermohonanEnum;
use App\Http\Controllers\Controller;
use App\Models\Mustahik;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\Program;
use App\Services\AuditService;
use App\Services\PermohonanSubmissionService;
use App\Support\PiiCrypto;
use App\Support\WilayahKediri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PermohonanController extends Controller
{
    /**
     * Pilihan sumber dana resmi untuk realisasi kas keluar program.
     *
     * @var array<string, string>
     */
    private const SUMBER_DANA_OPTIONS = [
        'zakat' => 'Dana Zakat',
        'ist' => 'Infaq Sedekah Terikat (IST)',
        'istt' => 'Infaq Sedekah Tidak Terikat (ISTT)',
        'dskl' => 'DSKL',
        'fidyah' => 'Fidyah',
        'infaq' => 'Infaq',
        'sedekah' => 'Sedekah',
    ];

    public function __construct(
        private AuditService $auditService,
        private PermohonanSubmissionService $submissionService,
    ) {}

    public function index(Request $request)
    {
        abort_unless($request->user()?->hasPermission(PermissionEnum::VIEW_PERMOHONANS), 403);

        $programId = $request->filled('program_id') ? $request->integer('program_id') : null;
        $kecamatan = trim((string) $request->get('kecamatan', ''));

        $permohonans = Permohonan::query()
            ->with([
                'program:id,nama',
                'mustahik:id,nama,nrm',
                'suratPermohonan:id,permohonan_id,no_proposal,status_selesai',
            ])
            ->withCount('files')
            ->when($request->filled('status'), function ($query) use ($request) {
                $status = StatusPermohonanEnum::tryFrom($request->string('status'));

                if ($status) {
                    $query->where('status', $status->value);
                }
            })
            ->when($programId !== null, fn ($query) => $query->where('program_id', $programId))
            ->when($kecamatan !== '', fn ($query) => $query->where('kecamatan', $kecamatan))
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = trim((string) $request->string('q'));
                $idHash = PiiCrypto::hashId($keyword);
                $phoneHash = PiiCrypto::hashPhone($keyword);

                $query->where(function ($q) use ($keyword, $idHash, $phoneHash) {
                    $q->where('reference_number', 'like', '%'.$keyword.'%')
                        ->orWhere('nama', 'like', '%'.$keyword.'%');
                    if ($idHash !== null) {
                        $q->orWhere('nik_hash', $idHash);
                    }
                    if ($phoneHash !== null) {
                        $q->orWhere('no_hp_hash', $phoneHash);
                    }
                });
            })
            ->when(in_array($request->get('sort'), ['nama', 'status', 'created_at', 'nominal_pengajuan'], true), function ($query) use ($request) {
                $dir = $request->get('dir') === 'asc' ? 'asc' : 'desc';
                $query->orderBy($request->get('sort'), $dir);
            }, function ($query) {
                $query->latest();
            })
            ->paginate(20)
            ->withQueryString();

        $sort = in_array($request->get('sort'), ['nama', 'status', 'created_at', 'nominal_pengajuan'], true)
            ? $request->get('sort')
            : 'created_at';
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';

        $statuses = collect(StatusPermohonanEnum::cases())
            ->mapWithKeys(fn ($case) => [$case->value => $case->label()]);

        $rawCounts = Permohonan::query()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $statusCounts = [
            'all' => (int) $rawCounts->sum(),
            StatusPermohonanEnum::PENDING_VERIFIKASI->value => (int) ($rawCounts[StatusPermohonanEnum::PENDING_VERIFIKASI->value] ?? 0),
            StatusPermohonanEnum::VERIFIED->value => (int) ($rawCounts[StatusPermohonanEnum::VERIFIED->value] ?? 0),
            StatusPermohonanEnum::APPROVED->value => (int) ($rawCounts[StatusPermohonanEnum::APPROVED->value] ?? 0),
            StatusPermohonanEnum::PROCESSED->value => (int) ($rawCounts[StatusPermohonanEnum::PROCESSED->value] ?? 0),
            StatusPermohonanEnum::REJECTED->value => (int) ($rawCounts[StatusPermohonanEnum::REJECTED->value] ?? 0),
        ];

        $pendingCount = $statusCounts[StatusPermohonanEnum::PENDING_VERIFIKASI->value];
        $programOptions = Program::query()->orderBy('nama')->get(['id', 'nama']);
        $kecamatanOptions = array_keys(WilayahKediri::DATA);

        return view('admin.permohonan.index', compact(
            'permohonans',
            'statuses',
            'pendingCount',
            'statusCounts',
            'programOptions',
            'kecamatanOptions',
            'sort',
            'direction',
            'programId',
            'kecamatan'
        ));
    }

    public function show(Request $request, Permohonan $permohonan)
    {
        abort_unless($request->user()?->hasPermission(PermissionEnum::VIEW_PERMOHONANS), 403);

        $permohonan->load(['program', 'verifier', 'files', 'mustahik', 'suratPermohonan']);

        return view('admin.permohonan.show', [
            'permohonan' => $permohonan,
            'sumberDanaOptions' => self::SUMBER_DANA_OPTIONS,
            'asnafOptions' => AsnafEnum::options(),
        ]);
    }

    public function verify(Request $request, Permohonan $permohonan)
    {
        abort_unless($request->user()?->hasPermission(PermissionEnum::VERIFY_PERMOHONANS), 403);

        $validated = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:decision,rejected|nullable|string|max:1000',
            'nominal_disetujui' => 'nullable|numeric|min:0',
            'kategori' => 'nullable|in:fakir,miskin,lainnya',
            'asnaf' => ['nullable', Rule::in(array_keys(AsnafEnum::options()))],
            'sumber_dana' => ['nullable', Rule::in(array_keys(self::SUMBER_DANA_OPTIONS))],
            'auto_kas_keluar' => 'nullable|boolean',
        ]);

        $conflictError = null;

        $verified = DB::transaction(function () use ($validated, $permohonan, $request, &$conflictError) {
            $current = Permohonan::query()
                ->with('program')
                ->whereKey($permohonan->id)
                ->lockForUpdate()
                ->first();

            if (! $current || ! in_array($current->status->value, [
                StatusPermohonanEnum::PENDING_VERIFIKASI->value,
                StatusPermohonanEnum::VERIFIED->value,
            ], true)) {
                return false;
            }

            if ($validated['decision'] === 'approved') {
                $conflict = $this->submissionService->findAnnualConflict(
                    $current->nik,
                    $current->mustahik_id,
                    $current->program,
                    $current->id,
                    onlyApprovedOrProcessed: true
                );

                if ($conflict) {
                    $conflictError = $this->submissionService->formatConflictMessage($conflict, isApproval: true);

                    return false;
                }

                $nominalDisetujui = isset($validated['nominal_disetujui']) && $validated['nominal_disetujui'] !== ''
                    ? (float) $validated['nominal_disetujui']
                    : (float) ($current->nominal_pengajuan ?? 0);

                $current->nominal_disetujui = $nominalDisetujui;
                $current->status = StatusPermohonanEnum::APPROVED;
                $current->verified_by = auth()->id();
                $current->verified_at = now();
                $current->rejection_reason = null;

                // 1. Masukkan / tautkan ke Data Mustahik
                if (! $current->mustahik_id) {
                    $mustahik = $current->nik
                        ? Mustahik::withTrashed()->whereNik($current->nik)->first()
                        : null;

                    if ($mustahik) {
                        if ($mustahik->trashed()) {
                            $mustahik->restore();
                        }

                        $mustahik->update([
                            'nama' => $current->nama,
                            'alamat' => $current->alamat,
                            'kecamatan' => $current->kecamatan ?? $mustahik->kecamatan,
                            'kelurahan' => $current->kelurahan ?? $mustahik->kelurahan,
                            'rt' => $current->rt ?? $mustahik->rt,
                            'rw' => $current->rw ?? $mustahik->rw,
                            'kode_pos' => $current->kode_pos ?? $mustahik->kode_pos,
                            'jenis_kelamin' => $current->jenis_kelamin ?? $mustahik->jenis_kelamin,
                            'no_hp' => $current->no_hp,
                            'email' => $current->email,
                            'kategori' => $validated['kategori'] ?? $mustahik->kategori?->value ?? 'miskin',
                            'status' => StatusMustahikEnum::AKTIF->value,
                        ]);
                    } else {
                        $mustahik = Mustahik::create([
                            'nama' => $current->nama,
                            'nik' => $current->nik,
                            'alamat' => $current->alamat,
                            'kecamatan' => $current->kecamatan,
                            'kelurahan' => $current->kelurahan,
                            'rt' => $current->rt,
                            'rw' => $current->rw,
                            'kode_pos' => $current->kode_pos,
                            'jenis_kelamin' => $current->jenis_kelamin,
                            'no_hp' => $current->no_hp,
                            'email' => $current->email,
                            'kategori' => $validated['kategori'] ?? 'miskin',
                            'status' => StatusMustahikEnum::AKTIF->value,
                            'keterangan' => 'Terdaftar otomatis dari permohonan '.$current->reference_number,
                        ]);
                    }

                    $current->mustahik_id = $mustahik->id;

                    if ($current->program_id) {
                        $mustahik->programs()->syncWithoutDetaching([$current->program_id]);
                    }
                } else {
                    $mustahik = Mustahik::find($current->mustahik_id);
                }

                // 2. Langsung ke Kas Keluar Program jika auto_kas_keluar dicentang dan nominal disetujui > 0
                if ($request->boolean('auto_kas_keluar', true) && $nominalDisetujui > 0) {
                    $sumberDana = $validated['sumber_dana'] ?? 'zakat';
                    Penyaluran::create([
                        'mustahik_id' => $current->mustahik_id,
                        'program_id' => $current->program_id,
                        'jumlah' => $nominalDisetujui,
                        'jenis_bantuan' => 'Bantuan '.($current->program?->nama ?? 'Program BAZNAS'),
                        'tanggal' => now()->toDateString(),
                        'sumber_dana' => $sumberDana,
                        'kategori_program' => $current->program?->nama,
                        'asnaf' => $validated['asnaf'] ?? 'miskin',
                        'keterangan' => 'Realisasi permohonan '.$current->reference_number.' (Pengajuan: Rp '.number_format($current->nominal_pengajuan ?? 0, 0, ',', '.').', Disetujui: Rp '.number_format($nominalDisetujui, 0, ',', '.').')',
                        'status' => DonationStatusEnum::APPROVED,
                        'verified_by' => auth()->id(),
                        'verified_at' => now(),
                    ]);

                    $current->status = StatusPermohonanEnum::PROCESSED;
                }

                $current->save();

                $this->auditService->log('permohonan_verified_approved', $current, [
                    'nominal_disetujui' => $nominalDisetujui,
                    'mustahik_id' => $current->mustahik_id,
                    'sumber_dana' => $validated['sumber_dana'] ?? 'zakat',
                ]);

                return true;
            } else {
                $current->status = StatusPermohonanEnum::REJECTED;
                $current->verified_by = auth()->id();
                $current->verified_at = now();
                $current->rejection_reason = $validated['rejection_reason'] ?? null;
                $current->save();

                $this->auditService->log('permohonan_rejected', $current);

                return true;
            }
        });

        if (! $verified) {
            return back()->with('error', $conflictError ?? 'Permohonan sudah diverifikasi sebelumnya.');
        }

        return redirect()->route('permohonans.show', $permohonan)
            ->with('success', $validated['decision'] === 'approved'
                ? 'Permohonan berhasil disetujui, data masuk ke Mustahik dan dicatat ke Kas Keluar Program.'
                : 'Permohonan berhasil ditolak.');
    }

    public function convert(Request $request, Permohonan $permohonan)
    {
        abort_unless($request->user()?->hasPermission(PermissionEnum::VERIFY_PERMOHONANS), 403);

        $validated = $request->validate([
            'kategori' => ['required', 'in:fakir,miskin,lainnya'],
        ]);

        if ($permohonan->status !== StatusPermohonanEnum::APPROVED) {
            return back()->with('error', 'Hanya permohonan disetujui yang bisa didaftarkan sebagai mustahik.');
        }

        if ($permohonan->mustahik_id) {
            return back()->with('error', 'Permohonan ini sudah terdaftar sebagai mustahik.');
        }

        DB::transaction(function () use ($validated, $permohonan) {
            $mustahik = $permohonan->nik
                ? Mustahik::withTrashed()->whereNik($permohonan->nik)->first()
                : null;

            if ($mustahik) {
                if ($mustahik->trashed()) {
                    $mustahik->restore();
                }

                $mustahik->update([
                    'nama' => $permohonan->nama,
                    'no_hp' => $permohonan->no_hp,
                    'email' => $permohonan->email,
                    'alamat' => $permohonan->alamat,
                    'kecamatan' => $permohonan->kecamatan ?? $mustahik->kecamatan,
                    'kelurahan' => $permohonan->kelurahan ?? $mustahik->kelurahan,
                    'rt' => $permohonan->rt ?? $mustahik->rt,
                    'rw' => $permohonan->rw ?? $mustahik->rw,
                    'kategori' => $validated['kategori'],
                    'status' => StatusMustahikEnum::AKTIF->value,
                ]);
            } else {
                $mustahik = Mustahik::create([
                    'nama' => $permohonan->nama,
                    'nik' => $permohonan->nik,
                    'no_hp' => $permohonan->no_hp,
                    'email' => $permohonan->email,
                    'alamat' => $permohonan->alamat,
                    'kecamatan' => $permohonan->kecamatan,
                    'kelurahan' => $permohonan->kelurahan,
                    'rt' => $permohonan->rt,
                    'rw' => $permohonan->rw,
                    'kategori' => $validated['kategori'],
                    'status' => StatusMustahikEnum::AKTIF->value,
                    'keterangan' => 'Terdaftar dari permohonan '.$permohonan->reference_number,
                ]);
            }

            $permohonan->mustahik_id = $mustahik->id;
            $permohonan->status = StatusPermohonanEnum::PROCESSED->value;
            $permohonan->save();

            $this->auditService->log('permohonan_converted', $permohonan, ['mustahik_id' => $mustahik->id]);
        });

        return redirect()->route('permohonans.show', $permohonan)
            ->with('success', 'Permohonan didaftarkan sebagai mustahik (kategori '.KategoriMustahikEnum::from($validated['kategori'])->label().').');
    }
}
