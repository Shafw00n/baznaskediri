<?php

namespace App\Http\Controllers\MuzakiUpz;

use App\Enums\StatusRegistrasiEnum;
use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use App\Models\Registration;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Tampilkan form registrasi Muzaki UPZ
     */
    public function showForm(): View
    {
        $settings = LandingPageSetting::allAsArray();

        return view('muzaki-upz.register', compact('settings'));
    }

    /**
     * Simpan pendaftaran Muzaki UPZ baru ke antrean verifikasi
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('muzakis', 'email'),
            ],
            'no_hp' => [
                'required',
                'string',
                'max:20',
                'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/',
            ],
            'password' => 'required|string|min:6|confirmed',
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('muzakis', 'nik'),
                Rule::unique('registrations', 'nik'),
            ],
            'npwp' => 'nullable|string|max:25',
            'nip' => 'nullable|string|max:30',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'required|in:L,P',
            'alamat_rumah' => 'required|string|max:1000',
            'lembaga_instansi' => 'nullable|string|max:255',
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi untuk login akun.',
            'email.unique' => 'Email sudah terdaftar dalam sistem.',
            'no_hp.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'no_hp.regex' => 'Format nomor HP tidak valid (contoh: 081234567890).',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'nik.required' => 'NIK wajib diisi (16 digit).',
            'nik.digits' => 'NIK harus 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar dalam sistem.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'alamat_rumah.required' => 'Alamat rumah wajib diisi.',
        ]);

        $data = collect($validated)->except(['password', 'password_confirmation'])->toArray();
        $data['nama_daftar'] = $validated['nama'];
        $data['alamat'] = $validated['alamat_rumah'];
        $data['password_hash'] = Hash::make($validated['password']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                $registration = Registration::create([
                    'kode' => 'REG-UPZ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                    'tipe' => 'muzaki_upz',
                    'kategori' => 'perorangan',
                    'nik' => $validated['nik'],
                    'data' => $data,
                    'status' => StatusRegistrasiEnum::PENDING_VERIFIKASI,
                ]);
                break;
            } catch (QueryException $e) {
                $msg = $e->getMessage();

                if (str_contains($msg, 'registrations_nik_unique')) {
                    throw ValidationException::withMessages([
                        'nik' => 'NIK sudah terdaftar (aktif atau dalam proses verifikasi).',
                    ]);
                }

                $isKodeCollision = str_contains($msg, 'registrations_kode_unique');
                if (! $isKodeCollision || $attempt === 4) {
                    throw $e;
                }
            }
        }

        return redirect()->route('muzaki-upz.register.success', ['kode' => $registration->kode]);
    }

    /**
     * Halaman sukses registrasi
     */
    public function success(Request $request): View
    {
        $kode = $request->query('kode');
        $registration = null;
        if ($kode) {
            $registration = Registration::where('kode', $kode)->first();
        }

        $settings = LandingPageSetting::allAsArray();

        return view('muzaki-upz.register-success', compact('registration', 'kode', 'settings'));
    }
}
