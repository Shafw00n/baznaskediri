<?php

namespace App\Http\Controllers\Public;

use App\Enums\StatusRegistrasiEnum;
use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use App\Models\Registration;
use App\Rules\UniqueEncrypted;
use App\Services\FileUploadService;
use App\Support\PiiCrypto;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class RegistrasiController extends Controller
{
    public function __construct(private FileUploadService $fileUploadService) {}

    public function pilih()
    {
        $settings = LandingPageSetting::allAsArray();

        return view('public.registrasi.pilih', compact('settings'));
    }

    public function form(string $tipe, string $kategori)
    {
        abort_unless(in_array($tipe, ['muzaki', 'mustahik'], true), 404);
        abort_unless(in_array($kategori, ['perorangan', 'lembaga'], true), 404);

        if ($tipe === 'muzaki') {
            return redirect()->route('muzaki-upz.register', ['kategori' => $kategori]);
        }

        if ($kategori === 'perorangan') {
            return redirect()->route('portal-mustahik.register');
        }

        $settings = LandingPageSetting::allAsArray();

        return view('public.registrasi.form', compact('tipe', 'kategori', 'settings'));
    }

    public function track(string $kode)
    {
        $registration = Registration::where('kode', $kode)->firstOrFail();
        $settings = LandingPageSetting::allAsArray();

        return view('public.registrasi.track', compact('registration', 'settings'));
    }

    public function store(Request $request)
    {
        if ($request->input('tipe') === 'muzaki') {
            $kategori = $request->input('kategori') === 'lembaga' ? 'lembaga' : 'perorangan';

            return redirect()->route('muzaki-upz.register', ['kategori' => $kategori])
                ->with('info', 'Pendaftaran Muzaki dilakukan melalui formulir berakun agar Anda memiliki Dashboard Muzaki sendiri.');
        }

        if ($request->input('tipe') === 'mustahik' && $request->input('kategori') === 'perorangan') {
            return redirect()->route('portal-mustahik.register')
                ->with('info', 'Pendaftaran Mustahik perorangan wajib membuat akun Portal Mustahik untuk memantau pengajuan bantuan.');
        }

        $requireMustahikDocs = $request->input('tipe') === 'mustahik' && $request->input('kategori') === 'perorangan';
        $docRule = $requireMustahikDocs
            ? ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072']
            : ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'];

        $validated = $request->validate([
            'tipe' => 'required|in:muzaki,mustahik',
            'kategori' => 'required|in:perorangan,lembaga',
            'nama' => 'required_if:kategori,perorangan|nullable|string|max:255',
            'nik' => [
                'required_if:kategori,perorangan',
                'nullable',
                'digits:16',
                new UniqueEncrypted('muzakis', 'nik_hash', PiiCrypto::TYPE_ID, message: 'NIK sudah terdaftar (aktif atau masih dalam proses verifikasi).'),
                new UniqueEncrypted('mustahiks', 'nik_hash', PiiCrypto::TYPE_ID, message: 'NIK sudah terdaftar (aktif atau masih dalam proses verifikasi).'),
                new UniqueEncrypted('registrations', 'nik_hash', PiiCrypto::TYPE_ID, message: 'NIK sudah terdaftar (aktif atau masih dalam proses verifikasi).'),
            ],
            'tempat_lahir' => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:L,P',
            'alamat' => 'required|string|max:1000',
            'no_hp' => 'required|regex:/^(08)\d{8,11}$/',
            'email' => 'nullable|email|max:255',
            'npwp' => 'nullable|string|max:20',
            'nama_lembaga' => 'nullable|string|max:255',
            'nomor_akta' => 'nullable|string|max:100',
            'nama_pimpinan' => 'nullable|string|max:255',
            'ktp' => $docRule,
            'kk' => $docRule,
            'sktm' => $docRule,
            'accept_terms' => 'accepted',
        ], [
            'nik.required_if' => 'NIK wajib diisi untuk pendaftaran perorangan.',
            'nik.unique' => 'NIK sudah terdaftar (aktif atau masih dalam proses verifikasi).',
            'ktp.required' => 'Foto/scan KTP wajib diunggah untuk pendaftaran mustahik.',
            'kk.required' => 'Foto/scan Kartu Keluarga (KK) wajib diunggah untuk pendaftaran mustahik.',
            'sktm.required' => 'Scan Surat Keterangan Tidak Mampu (SKTM) wajib diunggah untuk pendaftaran mustahik.',
            'accept_terms.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan serta Kebijakan Privasi Data terlebih dahulu.',
        ]);

        $data = collect($validated)->except(['tipe', 'kategori', 'accept_terms', 'ktp', 'kk', 'sktm'])->toArray();
        $data['nama_daftar'] = $validated['kategori'] === 'lembaga'
            ? $validated['nama_lembaga']
            : $validated['nama'];

        $dokumen = [];
        foreach (['ktp', 'kk', 'sktm'] as $docKey) {
            if ($request->hasFile($docKey)) {
                $dokumen[$docKey] = $this->fileUploadService->storeMustahikDocument($request->file($docKey));
            }
        }
        if ($dokumen !== []) {
            $data['dokumen'] = $dokumen;
        }

        // Retry jika kode bentrok (banyak pendaftar bersamaan)
        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                $registration = Registration::create([
                    'kode' => 'REG-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8)),
                    'tipe' => $validated['tipe'],
                    'kategori' => $validated['kategori'],
                    'nik' => $validated['nik'] ?? null,
                    'data' => $data,
                    'status' => StatusRegistrasiEnum::PENDING_VERIFIKASI,
                    'terms_accepted_at' => now(),
                    'terms_version' => PiiCrypto::TERMS_VERSION,
                ]);
                break;
            } catch (QueryException $e) {
                $msg = $e->getMessage();

                if (str_contains($msg, 'registrations_nik_hash_unique') || str_contains($msg, 'registrations_nik_unique')) {
                    throw ValidationException::withMessages([
                        'nik' => 'NIK sudah terdaftar (aktif atau masih dalam proses verifikasi).',
                    ]);
                }

                $isKodeCollision = str_contains($msg, 'registrations_kode_unique');
                if (! $isKodeCollision || $attempt === 4) {
                    throw $e;
                }
            }
        }

        return redirect()->route('public.registrasi.track', $registration->kode)
            ->with('success', 'Pendaftaran terkirim. Simpan kode: ' . $registration->kode);
    }
}