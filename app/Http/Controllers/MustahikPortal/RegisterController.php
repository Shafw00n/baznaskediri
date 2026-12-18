<?php

namespace App\Http\Controllers\MustahikPortal;

use App\Enums\RoleEnum;
use App\Enums\StatusRegistrasiEnum;
use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use App\Models\Mustahik;
use App\Models\Registration;
use App\Models\User;
use App\Services\FileUploadService;
use App\Support\PiiCrypto;
use App\Support\WilayahKediri;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(private FileUploadService $fileUploadService) {}

    public function showForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isMustahik()) {
            return redirect()->route('portal-mustahik.dashboard');
        }

        $settings = LandingPageSetting::allAsArray();
        $kecamatanList = WilayahKediri::getKecamatanList();
        $wilayahData = WilayahKediri::DATA;

        return view('portal-mustahik.register', compact('settings', 'kecamatanList', 'wilayahData'));
    }

    /**
     * Daftar akun Portal Mustahik; otomatis login ke Dashboard Mustahik setelah mendaftar.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nik' => ['required', 'digits:16'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => 'required|string|min:8|confirmed',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'pekerjaan' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:50',
            'kelurahan' => 'nullable|string|max:50',
            'rt' => 'nullable|string|max:10',
            'rw' => 'nullable|string|max:10',
            'alamat' => 'required|string|max:1000',
            'ktp' => 'required|file|mimes:pdf,jpg,jpeg,png|max:3072',
            'kk' => 'required|file|mimes:pdf,jpg,jpeg,png|max:3072',
            'sktm' => 'required|file|mimes:pdf,jpg,jpeg,png|max:3072',
            'accept_terms' => 'accepted',
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nik.required' => 'NIK wajib diisi (16 digit).',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'no_hp.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'no_hp.regex' => 'Format nomor HP tidak valid (contoh: 081234567890).',
            'email.required' => 'Email wajib diisi untuk akun login.',
            'email.unique' => 'Email sudah terdaftar dalam sistem.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'ktp.required' => 'Foto/scan KTP wajib diunggah untuk verifikasi.',
            'kk.required' => 'Foto/scan Kartu Keluarga (KK) wajib diunggah untuk verifikasi.',
            'sktm.required' => 'Scan Surat Keterangan Tidak Mampu (SKTM) wajib diunggah.',
            'accept_terms.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan serta Kebijakan Privasi Data terlebih dahulu.',
        ]);

        $nikHash = PiiCrypto::hashId($validated['nik']);
        $existingMustahik = Mustahik::where('nik_hash', $nikHash)->first();

        if ($existingMustahik && $existingMustahik->user()->exists()) {
            throw ValidationException::withMessages([
                'nik' => 'NIK ini sudah memiliki akun Portal Mustahik. Silakan masuk di halaman login.',
            ]);
        }

        if (! $existingMustahik && Registration::where('nik_hash', $nikHash)->exists()) {
            throw ValidationException::withMessages([
                'nik' => 'NIK ini sudah terdaftar dan sedang menunggu verifikasi admin.',
            ]);
        }

        $dokumen = [
            'ktp' => $this->fileUploadService->storeMustahikDocument($request->file('ktp')),
            'kk' => $this->fileUploadService->storeMustahikDocument($request->file('kk')),
            'sktm' => $this->fileUploadService->storeMustahikDocument($request->file('sktm')),
        ];

        $user = DB::transaction(function () use ($validated, $existingMustahik, $dokumen) {
            $user = User::create([
                'name' => $validated['nama'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => RoleEnum::MUSTAHIK,
                'mustahik_id' => $existingMustahik?->id,
                'is_active' => true,
            ]);

            if ($existingMustahik) {
                $updates = [
                    'dokumen_persyaratan' => array_merge($existingMustahik->dokumen_persyaratan ?? [], $dokumen),
                ];
                if (empty($existingMustahik->email)) {
                    $updates['email'] = $validated['email'];
                }
                if (empty($existingMustahik->no_hp)) {
                    $updates['no_hp'] = $validated['no_hp'];
                }
                $existingMustahik->update($updates);

                return $user;
            }

            $data = collect($validated)->except(['password', 'password_confirmation', 'accept_terms', 'ktp', 'kk', 'sktm'])->toArray();
            $data['nama_daftar'] = $validated['nama'];
            $data['dokumen'] = $dokumen;

            Registration::create([
                'kode' => 'REG-MST-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                'tipe' => 'mustahik',
                'kategori' => 'perorangan',
                'nik' => $validated['nik'],
                'data' => $data,
                'status' => StatusRegistrasiEnum::PENDING_VERIFIKASI,
                'terms_accepted_at' => now(),
                'terms_version' => PiiCrypto::TERMS_VERSION,
                'user_id' => $user->id,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('portal-mustahik.dashboard')
            ->with('success', $existingMustahik
                ? 'Akun Portal Mustahik berhasil dibuat dan terhubung dengan data NRM Anda.'
                : 'Pendaftaran berhasil! Anda dapat langsung memantau status verifikasi dan pengajuan bantuan di dashboard ini.');
    }
}
