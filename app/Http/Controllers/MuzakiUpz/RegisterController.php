<?php

namespace App\Http\Controllers\MuzakiUpz;

use App\Enums\StatusRegistrasiEnum;
use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use App\Models\Registration;
use App\Rules\UniqueEncrypted;
use App\Support\PiiCrypto;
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
     * Tampilkan form registrasi Muzaki (Perorangan / Lembaga UPZ)
     */
    public function showForm(Request $request): View
    {
        $settings = LandingPageSetting::allAsArray();
        $kategori = $request->query('kategori') === 'lembaga' ? 'lembaga' : 'perorangan';

        return view('muzaki-upz.register', compact('settings', 'kategori'));
    }

    /**
     * Simpan pendaftaran Muzaki baru (Perorangan / Lembaga UPZ) ke antrean verifikasi
     */
    public function store(Request $request): RedirectResponse
    {
        $kategori = $request->input('kategori') === 'lembaga' ? 'lembaga' : 'perorangan';

        $validated = $request->validate([
            'kategori' => 'nullable|in:perorangan,lembaga',
            'nama' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                new UniqueEncrypted('muzakis', 'email_hash', PiiCrypto::TYPE_EMAIL, message: 'Email sudah terdaftar dalam sistem.'),
            ],
            'no_hp' => [
                'required',
                'string',
                'max:20',
                'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/',
            ],
            'password' => 'required|string|min:8|confirmed',
            'nik' => [
                'required',
                'digits:16',
                new UniqueEncrypted('muzakis', 'nik_hash', PiiCrypto::TYPE_ID, message: 'NIK sudah terdaftar dalam sistem.'),
                new UniqueEncrypted('registrations', 'nik_hash', PiiCrypto::TYPE_ID, message: 'NIK sudah terdaftar dalam sistem.'),
            ],
            'npwp' => 'nullable|string|max:25',
            'nip' => 'nullable|string|max:30',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'required|in:L,P',
            'alamat_rumah' => 'required|string|max:1000',
            'lembaga_instansi' => [$kategori === 'lembaga' ? 'required' : 'nullable', 'string', 'max:255'],
            'accept_terms' => 'accepted',
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi untuk login akun.',
            'email.unique' => 'Email sudah terdaftar dalam sistem.',
            'no_hp.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'no_hp.regex' => 'Format nomor HP tidak valid (contoh: 081234567890).',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'nik.required' => 'NIK wajib diisi (16 digit).',
            'nik.digits' => 'NIK harus 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar dalam sistem.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'alamat_rumah.required' => 'Alamat rumah wajib diisi.',
            'lembaga_instansi.required' => 'Nama lembaga / perusahaan / instansi wajib diisi untuk pendaftaran lembaga.',
            'accept_terms.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan serta Kebijakan Privasi Data terlebih dahulu.',
        ]);

        $data = collect($validated)->except(['kategori', 'password', 'password_confirmation', 'accept_terms'])->toArray();
        if ($kategori === 'perorangan') {
            $data['lembaga_instansi'] = null;
            $data['nip'] = null;
        }
        $data['nama_daftar'] = $validated['nama'];
        $data['alamat'] = $validated['alamat_rumah'];
        $data['password_hash'] = Hash::make($validated['password']);

        $prefix = $kategori === 'lembaga' ? 'REG-UPZ-' : 'REG-MUZ-';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                $registration = Registration::create([
                    'kode' => $prefix . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                    'tipe' => 'muzaki_upz',
                    'kategori' => $kategori,
                    'nik' => $validated['nik'],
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
