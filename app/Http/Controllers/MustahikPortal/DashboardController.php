<?php

namespace App\Http\Controllers\MustahikPortal;

use App\Enums\DonationStatusEnum;
use App\Enums\StatusMustahikEnum;
use App\Enums\StatusPermohonanEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Events\PermohonanSubmitted;
use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use App\Models\Mustahik;
use App\Models\Penyaluran;
use App\Models\Permohonan;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use App\Services\AccountSecurityService;
use App\Services\PermohonanSubmissionService;
use App\Support\PiiCrypto;
use App\Support\WilayahKediri;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private PermohonanSubmissionService $submissionService) {}

    /**
     * Resolve profil Mustahik, registrasi terbaru, dan nik_hash milik user yang login.
     *
     * @return array{0: ?Mustahik, 1: ?Registration, 2: ?string}
     */
    private function resolveContext(User $user): array
    {
        $mustahik = $user->mustahik_id ? $user->mustahik : null;
        $registration = $user->registrations()->latest('id')->first();

        if (! $mustahik && $registration?->mustahik_id) {
            $mustahik = Mustahik::find($registration->mustahik_id);
            if ($mustahik) {
                $user->update(['mustahik_id' => $mustahik->id]);
            }
        }

        if (! $mustahik && $registration?->nik) {
            $found = Mustahik::whereNik($registration->nik)->first();
            if ($found) {
                $mustahik = $found;
                $user->update(['mustahik_id' => $found->id]);
            }
        }

        if (! $mustahik && $user->email) {
            $found = Mustahik::where('email_hash', PiiCrypto::hashEmail($user->email))->first();
            if ($found) {
                $mustahik = $found;
                $user->update(['mustahik_id' => $found->id]);
            }
        }

        $nik = $mustahik?->nik ?? $registration?->nik;
        $nikHash = PiiCrypto::hashId($nik);

        return [$mustahik, $registration, $nikHash];
    }

    /**
     * Query permohonan bantuan yang hanya dimiliki oleh mustahik yang login.
     *
     * @return Builder<Permohonan>
     */
    private function ownPermohonanQuery(?Mustahik $mustahik, ?string $nikHash): Builder
    {
        if (! $mustahik && $nikHash === null) {
            return Permohonan::query()->whereRaw('1 = 0');
        }

        return Permohonan::query()->where(function (Builder $query) use ($mustahik, $nikHash) {
            if ($mustahik) {
                $query->where('mustahik_id', $mustahik->id);
            }
            if ($nikHash !== null) {
                $mustahik
                    ? $query->orWhere('nik_hash', $nikHash)
                    : $query->where('nik_hash', $nikHash);
            }
        });
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        [$mustahik, $registration, $nikHash] = $this->resolveContext($user);

        $baseQuery = $this->ownPermohonanQuery($mustahik, $nikHash);

        $pendingVal = StatusPermohonanEnum::PENDING_VERIFIKASI->value;
        $verifiedVal = StatusPermohonanEnum::VERIFIED->value;
        $approvedVal = StatusPermohonanEnum::APPROVED->value;
        $processedVal = StatusPermohonanEnum::PROCESSED->value;
        $rejectedVal = StatusPermohonanEnum::REJECTED->value;

        $statsRow = (clone $baseQuery)
            ->selectRaw(
                'COUNT(*) as total_pengajuan, '
                .'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_count, '
                .'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as verified_count, '
                .'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as approved_count, '
                .'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as processed_count, '
                .'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as rejected_count, '
                .'COALESCE(SUM(CASE WHEN status IN (?, ?) THEN COALESCE(nominal_disetujui, 0) ELSE 0 END), 0) as total_nominal_disetujui',
                [$pendingVal, $verifiedVal, $approvedVal, $processedVal, $rejectedVal, $approvedVal, $processedVal]
            )
            ->first();

        $totalPengajuan = (int) ($statsRow->total_pengajuan ?? 0);
        $pendingCount = (int) ($statsRow->pending_count ?? 0);
        $verifiedCount = (int) ($statsRow->verified_count ?? 0);
        $approvedCount = (int) ($statsRow->approved_count ?? 0);
        $processedCount = (int) ($statsRow->processed_count ?? 0);
        $ditolakCount = (int) ($statsRow->rejected_count ?? 0);

        $menungguCount = $pendingCount + $verifiedCount;
        $disetujuiCount = $approvedCount + $processedCount;
        $totalNominalDisetujui = (float) ($statsRow->total_nominal_disetujui ?? 0);

        $statusCounts = [
            '' => $totalPengajuan,
            $pendingVal => $pendingCount,
            $verifiedVal => $verifiedCount,
            $approvedVal => $approvedCount,
            $processedVal => $processedCount,
            $rejectedVal => $ditolakCount,
        ];

        $selectedStatus = (string) $request->query('status', '');
        $listQuery = (clone $baseQuery)->with(['program', 'files'])->latest('created_at')->latest('id');

        if ($selectedStatus !== '' && StatusPermohonanEnum::tryFrom($selectedStatus)) {
            $listQuery->where('status', $selectedStatus);
        } else {
            $selectedStatus = '';
        }

        $permohonans = $listQuery->paginate(10)->withQueryString();

        $penyalurans = $mustahik
            ? Penyaluran::where('mustahik_id', $mustahik->id)
                ->with('program')
                ->latest('tanggal')
                ->latest('id')
                ->take(10)
                ->get()
            : collect();

        $penyaluranSummary = $mustahik
            ? Penyaluran::where('mustahik_id', $mustahik->id)
                ->where('status', DonationStatusEnum::APPROVED->value)
                ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(jumlah), 0) as total_jumlah')
                ->first()
            : null;

        $penyaluranApprovedCount = (int) ($penyaluranSummary?->total_count ?? 0);
        $totalBantuanDiterima = (float) ($penyaluranSummary?->total_jumlah ?? 0.0);

        $savedDocs = $mustahik?->dokumen_persyaratan ?? ($registration?->data['dokumen'] ?? []);
        $hasKtp = ! empty($savedDocs['ktp']) && Storage::disk('private')->exists($savedDocs['ktp']);
        $hasKk = ! empty($savedDocs['kk']) && Storage::disk('private')->exists($savedDocs['kk']);
        $hasAlamat = filled($mustahik?->alamat ?? ($registration?->data['alamat'] ?? null));
        $hasNoHp = filled($mustahik?->no_hp ?? ($registration?->data['no_hp'] ?? null));
        $profileCompleteness = [
            'ktp' => $hasKtp,
            'kk' => $hasKk,
            'alamat' => $hasAlamat,
            'no_hp' => $hasNoHp,
            'ready' => $hasKtp && $hasKk && $hasAlamat && $hasNoHp,
        ];

        return view('portal-mustahik.dashboard', compact(
            'user',
            'mustahik',
            'registration',
            'permohonans',
            'penyalurans',
            'selectedStatus',
            'totalPengajuan',
            'pendingCount',
            'verifiedCount',
            'menungguCount',
            'disetujuiCount',
            'ditolakCount',
            'statusCounts',
            'totalNominalDisetujui',
            'totalBantuanDiterima',
            'penyaluranApprovedCount',
            'profileCompleteness'
        ));
    }

    public function showPermohonan(Permohonan $permohonan): View
    {
        /** @var User $user */
        $user = Auth::user();
        [$mustahik, $registration, $nikHash] = $this->resolveContext($user);

        $ownsByMustahik = $mustahik !== null && (int) $permohonan->mustahik_id === (int) $mustahik->id;
        $ownsByNik = $nikHash !== null && $permohonan->nik_hash === $nikHash;

        abort_unless($ownsByMustahik || $ownsByNik, 403, 'Anda tidak berhak melihat pengajuan bantuan ini.');

        $permohonan->load(['program', 'verifier', 'mustahik']);
        $uploadedFiles = $permohonan->files()->get();

        return view('portal-mustahik.permohonan-show', compact('user', 'mustahik', 'registration', 'permohonan', 'uploadedFiles'));
    }

    public function ajukanForm(): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        [$mustahik, $registration] = $this->resolveContext($user);

        if ($registration && $registration->status === StatusRegistrasiEnum::REJECTED) {
            return redirect()
                ->route('portal-mustahik.dashboard')
                ->with('error', 'Pendaftaran akun Mustahik Anda berstatus Ditolak sehingga belum dapat mengajukan bantuan baru. Silakan hubungi petugas BAZNAS Kota Kediri.');
        }

        $programs = Program::where('status', StatusMustahikEnum::AKTIF->value)->get();
        if ($programs->isEmpty()) {
            $programs = Program::all();
        }

        $kecamatanList = WilayahKediri::getKecamatanList();
        $wilayahData = WilayahKediri::DATA;

        $prefill = [
            'nama' => $mustahik?->nama ?? ($registration?->data['nama'] ?? $user->name),
            'nik' => $mustahik?->nik ?? ($registration?->nik ?? ''),
            'no_hp' => $mustahik?->no_hp ?? ($registration?->data['no_hp'] ?? ''),
            'email' => $mustahik?->email ?? $user->email,
            'alamat' => $mustahik?->alamat ?? ($registration?->data['alamat'] ?? ''),
            'kecamatan' => $mustahik?->kecamatan ?? ($registration?->data['kecamatan'] ?? ''),
            'kelurahan' => $mustahik?->kelurahan ?? ($registration?->data['kelurahan'] ?? ''),
            'rt' => $mustahik?->rt ?? ($registration?->data['rt'] ?? ''),
            'rw' => $mustahik?->rw ?? ($registration?->data['rw'] ?? ''),
            'jenis_kelamin' => $mustahik?->jenis_kelamin ?? ($registration?->data['jenis_kelamin'] ?? ''),
        ];

        $savedDocs = $mustahik?->dokumen_persyaratan ?? ($registration?->data['dokumen'] ?? []);
        $hasSavedKtp = ! empty($savedDocs['ktp']) && Storage::disk('private')->exists($savedDocs['ktp']);
        $hasSavedKk = ! empty($savedDocs['kk']) && Storage::disk('private')->exists($savedDocs['kk']);
        $programMeta = $programs->mapWithKeys(fn (Program $p) => [(string) $p->id => $p->formRequirementMeta()])->all();
        $activeAnnualConflict = $this->submissionService->findAnnualConflict(
            $prefill['nik'] ?: null,
            $mustahik?->id,
            null
        );

        $settings = LandingPageSetting::allAsArray();

        return view('portal-mustahik.ajukan', compact(
            'user',
            'mustahik',
            'registration',
            'programs',
            'kecamatanList',
            'wilayahData',
            'prefill',
            'hasSavedKtp',
            'hasSavedKk',
            'programMeta',
            'activeAnnualConflict',
            'settings'
        ));
    }

    public function ajukanStore(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        [$mustahik, $registration] = $this->resolveContext($user);

        if ($registration && $registration->status === StatusRegistrasiEnum::REJECTED) {
            return redirect()
                ->route('portal-mustahik.dashboard')
                ->with('error', 'Pendaftaran akun Mustahik Anda berstatus Ditolak sehingga tidak dapat mengajukan bantuan baru.');
        }

        $lockedNik = $mustahik?->nik ?? $registration?->nik;
        $savedDocs = $mustahik?->dokumen_persyaratan ?? ($registration?->data['dokumen'] ?? []);
        $hasSavedKtp = ! empty($savedDocs['ktp']) && Storage::disk('private')->exists($savedDocs['ktp']);
        $hasSavedKk = ! empty($savedDocs['kk']) && Storage::disk('private')->exists($savedDocs['kk']);
        $selectedProgram = $request->filled('program_id')
            ? Program::find($request->input('program_id'))
            : null;

        $rules = array_merge([
            'nik' => [$lockedNik ? 'nullable' : 'required', 'digits:16'],
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:1000',
            'kecamatan' => 'nullable|string|max:50',
            'kelurahan' => 'nullable|string|max:50',
            'rt' => 'nullable|string|max:10',
            'rw' => 'nullable|string|max:10',
            'jenis_kelamin' => 'nullable|in:L,P,LAKI-LAKI,PEREMPUAN',
            'no_hp' => ['required', 'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/'],
            'program_id' => 'required|exists:programs,id',
            'nominal_pengajuan' => 'required|numeric|min:10000',
            'keterangan' => 'nullable|string|max:1000',
            'surat_permohonan' => 'required|file|mimes:pdf,jpg,jpeg,png|max:3072',
            'sktm' => 'required|file|mimes:pdf,jpg,jpeg,png|max:3072',
            'ktp' => [$hasSavedKtp ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
            'kk' => [$hasSavedKk ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
            'dokumen_lainnya' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:3072',
            'accept_terms' => 'accepted',
        ], $this->submissionService->extraDocumentRules($selectedProgram));

        $messages = array_merge([
            'nominal_pengajuan.required' => 'Nominal permohonan bantuan wajib diisi.',
            'nominal_pengajuan.min' => 'Nominal minimal permohonan adalah Rp 10.000.',
            'accept_terms.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan serta Kebijakan Privasi Data terlebih dahulu.',
        ], $this->submissionService->extraDocumentMessages());

        $validated = $request->validate($rules, $messages);

        $nikFinal = $lockedNik ?: $validated['nik'];
        $program = Program::find($validated['program_id']);
        $conflict = $this->submissionService->findAnnualConflict($nikFinal, $mustahik?->id, $program);

        if ($conflict) {
            return back()
                ->withInput()
                ->withErrors(['program_id' => $this->submissionService->formatConflictMessage($conflict)]);
        }

        $kodePos = ! empty($validated['kelurahan'])
            ? WilayahKediri::getKodePosByKelurahan($validated['kelurahan'])
            : ($mustahik?->kode_pos ?? null);

        $permohonan = Permohonan::create([
            'reference_number' => 'PRQ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(12)),
            'mustahik_id' => $mustahik?->id,
            'nik' => $nikFinal,
            'nama' => $validated['nama'],
            'alamat' => $validated['alamat'],
            'kecamatan' => $validated['kecamatan'] ?? null,
            'kelurahan' => $validated['kelurahan'] ?? null,
            'rt' => $validated['rt'] ?? null,
            'rw' => $validated['rw'] ?? null,
            'kode_pos' => $kodePos,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'no_hp' => $validated['no_hp'],
            'email' => $user->email,
            'program_id' => $validated['program_id'],
            'nominal_pengajuan' => $validated['nominal_pengajuan'],
            'keterangan' => $validated['keterangan'] ?? null,
            'status' => StatusPermohonanEnum::PENDING_VERIFIKASI->value,
            'terms_accepted_at' => now(),
            'terms_version' => PiiCrypto::TERMS_VERSION,
        ]);

        $this->submissionService->storeAttachedFiles($permohonan, $request, is_array($savedDocs) ? $savedDocs : []);

        PermohonanSubmitted::dispatch($permohonan);

        return redirect()->route('portal-mustahik.permohonan.show', $permohonan)
            ->with('success', 'Pengajuan bantuan berhasil dikirim dengan nomor ' . $permohonan->reference_number . '. Anda dapat memantau perkembangannya di halaman ini.');
    }

    public function profil(): View
    {
        /** @var User $user */
        $user = Auth::user();
        [$mustahik, $registration] = $this->resolveContext($user);

        return view('portal-mustahik.profil', compact('user', 'mustahik', 'registration'));
    }

    public function updateProfil(Request $request, AccountSecurityService $accountSecurity): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        [$mustahik] = $this->resolveContext($user);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/'],
            'alamat' => 'nullable|string|max:1000',
            'current_password' => 'nullable|required_with:password|string',
            'password' => 'nullable|string|min:8|confirmed',
        ], [
            'current_password.required_with' => 'Kata sandi saat ini wajib diisi untuk mengganti kata sandi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $passwordChanged = false;
        if (! empty($validated['password'])) {
            if (! Hash::check((string) ($validated['current_password'] ?? ''), $user->password)) {
                return back()
                    ->withInput($request->except(['current_password', 'password', 'password_confirmation']))
                    ->withErrors(['current_password' => 'Kata sandi saat ini tidak cocok.']);
            }
            $user->password = Hash::make($validated['password']);
            $user->must_change_password = false;
            $passwordChanged = true;
        }

        $user->name = $validated['name'];
        $user->save();

        if ($passwordChanged) {
            $accountSecurity->rotateSessionAfterCredentialChange($user, $request);
        }

        if ($mustahik) {
            $mustahik->update([
                'nama' => $validated['name'],
                'no_hp' => $validated['no_hp'] ?? $mustahik->no_hp,
                'alamat' => $validated['alamat'] ?? $mustahik->alamat,
            ]);
        }

        return back()->with('success', 'Profil Mustahik berhasil diperbarui.');
    }
}
