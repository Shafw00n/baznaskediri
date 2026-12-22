<?php

namespace App\Http\Controllers\MuzakiUpz;

use App\Enums\DonationStatusEnum;
use App\Enums\JenisDanaEnum;
use App\Enums\JenisMuzakiEnum;
use App\Enums\MetodePembayaranEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\LandingPageSetting;
use App\Models\Muzaki;
use App\Models\User;
use App\Notifications\DonasiPendingNotification;
use App\Rules\UniqueEncrypted;
use App\Services\AccountSecurityService;
use App\Services\FileUploadService;
use App\Services\MidtransService;
use App\Support\PiiCrypto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private FileUploadService $fileUploadService,
        private MidtransService $midtransService
    ) {}

    /**
     * Dapatkan record Muzaki untuk user yang sedang login.
     */
    private function getMuzaki(): ?Muzaki
    {
        $user = Auth::user();

        if ($user->muzaki_id && $user->muzaki) {
            return $user->muzaki;
        }

        // Fallback jika belum terlink di column
        $emailHash = PiiCrypto::hashEmail($user->email);
        $phoneHash = PiiCrypto::hashPhone($user->email);

        $muzaki = Muzaki::query()
            ->where(function ($q) use ($emailHash, $phoneHash) {
                if ($emailHash !== null) {
                    $q->where('email_hash', $emailHash);
                }
                if ($phoneHash !== null) {
                    $q->orWhere('no_hp_hash', $phoneHash);
                }
            })
            ->first();

        if ($muzaki && ! $user->muzaki_id) {
            $user->update(['muzaki_id' => $muzaki->id]);
        }

        return $muzaki;
    }

    /**
     * Dashboard utama Muzaki UPZ
     */
    public function index(): View
    {
        $user = Auth::user();
        $muzaki = $this->getMuzaki();

        $muzakiId = $muzaki?->id;

        $totalDonasi = $muzakiId
            ? Donasi::where('muzaki_id', $muzakiId)->where('status', DonationStatusEnum::APPROVED)->sum('jumlah')
            : 0;

        $totalTransaksi = $muzakiId
            ? Donasi::where('muzaki_id', $muzakiId)->count()
            : 0;

        $donasiBulanIni = $muzakiId
            ? Donasi::where('muzaki_id', $muzakiId)
                ->where('status', DonationStatusEnum::APPROVED)
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->sum('jumlah')
            : 0;

        $pendingCount = $muzakiId
            ? Donasi::where('muzaki_id', $muzakiId)->where('status', DonationStatusEnum::PENDING)->count()
            : 0;

        $recentDonasis = $muzakiId
            ? Donasi::where('muzaki_id', $muzakiId)
                ->latest('tanggal')
                ->latest('id')
                ->take(5)
                ->get()
            : collect();

        $recentBatches = $muzaki?->isLembaga()
            ? DonasiBatch::query()
                ->where(function ($q) use ($user, $muzaki) {
                    $q->where('uploaded_by', $user->id)
                        ->orWhere('muzaki_upz_id', $muzaki->id);
                })
                ->withCount([
                    'donasis as pending_count' => fn ($q) => $q->where('status', DonationStatusEnum::PENDING->value),
                    'donasis as approved_count' => fn ($q) => $q->where('status', DonationStatusEnum::APPROVED->value),
                    'donasis as rejected_count' => fn ($q) => $q->where('status', DonationStatusEnum::REJECTED->value),
                ])
                ->latest()
                ->take(3)
                ->get()
            : collect();

        return view('muzaki-upz.dashboard', compact(
            'user',
            'muzaki',
            'totalDonasi',
            'totalTransaksi',
            'donasiBulanIni',
            'pendingCount',
            'recentDonasis',
            'recentBatches'
        ));
    }

    /**
     * Riwayat kas masuk / pembayaran ZIS donatur
     */
    public function riwayat(Request $request): View
    {
        $user = Auth::user();
        $muzaki = $this->getMuzaki();

        $this->syncPendingMidtransPayments($muzaki);

        $query = Donasi::query()
            ->with(['muzaki:id,nama,npwz', 'batch:id,file_name,status', 'verifier:id,name'])
            ->when($muzaki, function ($q) use ($muzaki, $user) {
                if ($muzaki->isLembaga()) {
                    $q->where(fn ($sub) => $sub->where('muzaki_id', $muzaki->id)->orWhere('created_by', $user->id));
                } else {
                    $q->where('muzaki_id', $muzaki->id);
                }
            })
            ->when(! $muzaki, fn ($q) => $q->whereRaw('1 = 0'));

        if ($request->filled('status')) {
            $status = DonationStatusEnum::tryFrom($request->string('status'));
            if ($status) {
                $query->where('status', $status);
            }
        }

        if ($request->filled('jenis_dana')) {
            $jenis = JenisDanaEnum::tryFrom($request->string('jenis_dana'));
            if ($jenis) {
                $query->where('jenis_dana', $jenis);
            }
        }

        if ($request->filled('dari_tanggal')) {
            $query->whereDate('tanggal', '>=', $request->string('dari_tanggal'));
        }

        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('tanggal', '<=', $request->string('sampai_tanggal'));
        }

        $donasis = $query->latest('tanggal')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $statuses = DonationStatusEnum::cases();
        $jenisDanases = JenisDanaEnum::cases();

        return view('muzaki-upz.riwayat', compact('user', 'muzaki', 'donasis', 'statuses', 'jenisDanases'));
    }

    /**
     * Fallback webhook: sinkronkan status pembayaran Midtrans yang masih pending.
     */
    private function syncPendingMidtransPayments(?Muzaki $muzaki): void
    {
        if (! $muzaki) {
            return;
        }

        $pendings = Donasi::query()
            ->where('muzaki_id', $muzaki->id)
            ->where('status', DonationStatusEnum::PENDING)
            ->where('metode', MetodePembayaranEnum::MIDTRANS)
            ->whereNotNull('midtrans_order_id')
            ->latest('id')
            ->limit(5)
            ->get();

        foreach ($pendings as $donasi) {
            $this->midtransService->syncDonation($donasi);
        }
    }

    /**
     * Halaman Bayar ZIS khusus Muzaki UPZ
     */
    public function bayar(Request $request): View
    {
        $user = Auth::user();
        $muzaki = $this->getMuzaki();
        $settings = LandingPageSetting::allAsArray();

        $jenisOptions = [
            'zakat_maal' => [
                'label' => 'Zakat Maal',
                'desc' => 'Zakat atas simpanan, emas, tabungan, perdagangan (2.5%)',
                'badge' => '2.5% Harta',
                'icon' => 'cash',
            ],
            'zakat_fitrah' => [
                'label' => 'Zakat Fitrah',
                'desc' => 'Zakat jiwa yang ditunaikan di bulan Ramadhan (Rp 45.000 / jiwa)',
                'badge' => 'Per Jiwa',
                'icon' => 'wheat',
            ],
            'ist' => [
                'label' => 'Infaq Sedekah Terikat (IST)',
                'desc' => 'Infaq/sedekah untuk program atau mustahik tertentu',
                'badge' => 'Program Khusus',
                'icon' => 'heart-handshake',
            ],
            'istt' => [
                'label' => 'Infaq Sedekah Tidak Terikat (ISTT)',
                'desc' => 'Infaq/sedekah umum untuk kemaslahatan umat',
                'badge' => 'Umum',
                'icon' => 'coins',
            ],
            'dskl' => [
                'label' => 'DSKL (Dana Sosial Keagamaan Lainnya)',
                'desc' => 'CSR, dana sosial instansi, fidyah, denda keagamaan',
                'badge' => 'Sosial Keagamaan',
                'icon' => 'building-bank',
            ],
            'fidyah' => [
                'label' => 'Fidyah',
                'desc' => 'Pengganti puasa bagi yang berhalangan tetap (Rp 30.000 / hari)',
                'badge' => 'Per Hari',
                'icon' => 'calendar',
            ],
        ];

        $selectedJenis = array_key_exists((string) $request->query('jenis', ''), $jenisOptions)
            ? (string) $request->query('jenis')
            : 'zakat_maal';
        $prefillNominal = is_numeric($request->query('nominal')) && (int) $request->query('nominal') >= 5000
            ? (int) $request->query('nominal')
            : 100000;

        return view('muzaki-upz.bayar', compact('user', 'muzaki', 'settings', 'jenisOptions', 'selectedJenis', 'prefillNominal'));
    }

    /**
     * Proses transaksi ZIS Muzaki UPZ
     */
    public function prosesBayar(Request $request): RedirectResponse
    {
        $muzaki = $this->getMuzaki();
        abort_if(! $muzaki, 400, 'Data Muzaki Anda tidak ditemukan.');

        if (! $muzaki->isLembaga()) {
            $request->merge(['untuk' => 'diri', 'npwz' => null, 'nama' => null]);
        }

        $validated = $request->validate([
            'untuk' => 'required|in:diri,lain',
            'npwz' => ['nullable', 'required_if:untuk,lain', 'numeric', 'digits_between:6,30'],
            'nama' => ['nullable', 'required_if:untuk,lain', 'string', 'max:255'],
            'jenis_dana' => ['required', Rule::enum(JenisDanaEnum::class)],
            'jumlah' => 'required|numeric|min:5000',
            'tanggal' => 'required|date',
            'periode' => 'nullable|string|max:20',
            'metode' => 'required|string|in:transfer,qris,tunai,midtrans',
            'catatan' => 'nullable|string|max:500',
            'bukti_file' => 'nullable|required_unless:metode,midtrans|file|mimes:jpg,jpeg,png,pdf|max:3072',
        ], [
            'untuk.required' => 'Pilih atas nama siapa setoran ini dicatat.',
            'npwz.required_if' => 'NPWZ muzaki wajib diisi untuk setoran atas nama muzaki lain.',
            'npwz.numeric' => 'NPWZ harus berupa angka (6-30 digit).',
            'npwz.digits_between' => 'NPWZ harus berupa angka (6-30 digit).',
            'nama.required_if' => 'Nama muzaki wajib diisi untuk setoran atas nama muzaki lain.',
            'jenis_dana.required' => 'Pilih jenis transaksi ZIS terlebih dahulu.',
            'jumlah.required' => 'Nominal pembayaran wajib diisi.',
            'jumlah.min' => 'Nominal minimal pembayaran adalah Rp 5.000.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'metode.required' => 'Pilih metode pembayaran.',
            'catatan.max' => 'Catatan / doa maksimal 500 karakter.',
            'bukti_file.required' => 'Bukti pembayaran wajib dilampirkan untuk transfer, QRIS, dan tunai (JPG, PNG, atau PDF).',
        ]);

        $donasi = DB::transaction(function () use ($request, $validated, $muzaki) {
            $penyumbang = $validated['untuk'] === 'lain'
                ? $this->resolvePenyumbang((string) $validated['npwz'], (string) $validated['nama'], $muzaki)
                : $muzaki;

            $buktiPath = $request->hasFile('bukti_file')
                ? $this->fileUploadService->storeDonationProof($request->file('bukti_file'))
                : null;

            return Donasi::create([
                'muzaki_id' => $penyumbang->id,
                'created_by' => Auth::id(),
                'jumlah' => $validated['jumlah'],
                'jenis_dana' => $validated['jenis_dana'],
                'tanggal' => $validated['tanggal'],
                'periode' => $validated['periode'] ?? null,
                'metode' => $validated['metode'],
                'bukti_file' => $buktiPath,
                'status' => DonationStatusEnum::PENDING,
                'catatan' => collect([
                    $validated['catatan'] ?? null,
                    $validated['untuk'] === 'lain' ? 'Input manual UPZ: '.$muzaki->nama : null,
                ])
                    ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                    ->implode("\n") ?: null,
            ]);
        });

        if ($validated['metode'] === MetodePembayaranEnum::MIDTRANS->value) {
            $riwayatUrl = route('muzaki-upz.riwayat');
            $snapResult = $this->midtransService->createSnapRedirect(
                $donasi,
                [
                    'first_name' => $muzaki->nama,
                    'email' => Auth::user()->email,
                    'phone' => $muzaki->no_hp,
                ],
                [
                    'finish' => $riwayatUrl,
                    'unfinish' => $riwayatUrl,
                    'error' => $riwayatUrl,
                ]
            );

            if ($snapResult['ok'] && ! empty($snapResult['redirect_url'])) {
                return redirect()->away($snapResult['redirect_url']);
            }

            if (($snapResult['outcome'] ?? null) === 'deleted') {
                return back()->withInput()->with('error', $snapResult['message'] ?? 'Gagal membuat transaksi Midtrans. Silakan coba lagi.');
            }

            $flashType = ($snapResult['outcome'] ?? null) === 'approved' ? 'success' : 'error';

            return redirect()->route('muzaki-upz.riwayat')
                ->with($flashType, $snapResult['message'] ?? 'Transaksi Midtrans sudah dibuat tetapi belum selesai. Cek Riwayat Kas Masuk.');
        }

        User::notificationRecipientsForPermission(PermissionEnum::VERIFY_DONASI)
            ->each(fn (User $verifier) => $verifier->notify(new DonasiPendingNotification($donasi, Auth::user())));

        return redirect()->route('muzaki-upz.bayar')
            ->with('success', 'Setoran dicatat dan menunggu verifikasi admin. Anda bisa langsung mencatat setoran berikutnya.');
    }

    /**
     * Cari muzaki berdasarkan NPWZ; buat baru bila belum terdaftar.
     */
    private function resolvePenyumbang(string $npwz, string $nama, Muzaki $upzMuzaki): Muzaki
    {
        return Muzaki::whereNpwz($npwz)->first() ?? Muzaki::create([
            'npwz' => $npwz,
            'nama' => Str::limit($nama, 255, ''),
            'jenis' => JenisMuzakiEnum::INDIVIDU,
            'lembaga_instansi' => $upzMuzaki->nama,
        ]);
    }

    /**
     * Halaman Profil Muzaki UPZ
     */
    public function profil(): View
    {
        $user = Auth::user();
        $muzaki = $this->getMuzaki();

        return view('muzaki-upz.profil', compact('user', 'muzaki'));
    }

    /**
     * Update Profil Muzaki UPZ
     */
    public function updateProfil(Request $request, AccountSecurityService $accountSecurity): RedirectResponse
    {
        $user = Auth::user();
        $muzaki = $this->getMuzaki();

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
                new UniqueEncrypted('muzakis', 'email_hash', PiiCrypto::TYPE_EMAIL, ignoreId: $muzaki?->id, message: 'Email sudah digunakan akun lain.'),
            ],
            'no_hp' => 'required|string|max:20',
            'alamat_rumah' => 'required|string|max:1000',
            'lembaga_instansi' => 'nullable|string|max:255',
            'nip' => 'nullable|string|max:30',
            'npwp' => 'nullable|string|max:25',
            'current_password' => 'nullable|required_with:password|string',
            'password' => 'nullable|string|min:8|confirmed',
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'alamat_rumah.required' => 'Alamat rumah wajib diisi.',
            'current_password.required_with' => 'Password saat ini wajib diisi jika ingin mengubah password.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $emailChanged = mb_strtolower(trim($validated['email'])) !== mb_strtolower(trim((string) $user->email));
        $passwordChanged = ! empty($validated['password']);

        if ($emailChanged || $passwordChanged) {
            $currentPassword = (string) ($validated['current_password'] ?? '');
            if ($currentPassword === '' || ! Hash::check($currentPassword, $user->password)) {
                return back()
                    ->withInput($request->except(['current_password', 'password', 'password_confirmation']))
                    ->withErrors([
                        'current_password' => $emailChanged && ! $passwordChanged
                            ? 'Kata sandi saat ini wajib diisi dan sesuai untuk mengganti email akun.'
                            : 'Kata sandi saat ini tidak sesuai.',
                    ]);
            }
        }

        if ($passwordChanged) {
            $user->password = Hash::make($validated['password']);
            $user->must_change_password = false;
        }

        $user->name = $validated['nama'];
        $user->email = $validated['email'];
        $user->save();

        if ($emailChanged || $passwordChanged) {
            $accountSecurity->rotateSessionAfterCredentialChange($user, $request);
        }

        if ($muzaki) {
            $muzaki->update([
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'no_hp' => $validated['no_hp'],
                'alamat' => $validated['alamat_rumah'],
                'alamat_rumah' => $validated['alamat_rumah'],
                'lembaga_instansi' => $validated['lembaga_instansi'] ?? null,
                'nip' => $validated['nip'] ?? null,
                'npwp' => $validated['npwp'] ?? null,
            ]);
        }

        return back()->with('success', 'Profil Anda berhasil diperbarui.');
    }
}
