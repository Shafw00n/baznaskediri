<?php

namespace App\Http\Controllers\Public;

use App\Enums\StatusRegistrasiEnum;
use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrasiController extends Controller
{
    public function pilih()
    {
        $settings = LandingPageSetting::allAsArray();

        return view('public.registrasi.pilih', compact('settings'));
    }

    public function form(string $tipe, string $kategori)
    {
        abort_unless(in_array($tipe, ['muzaki', 'mustahik'], true), 404);
        abort_unless(in_array($kategori, ['perorangan', 'lembaga'], true), 404);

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
        $validated = $request->validate([
            'tipe' => 'required|in:muzaki,mustahik',
            'kategori' => 'required|in:perorangan,lembaga',
            'nama' => 'required_if:kategori,perorangan|nullable|string|max:255',
            'nik' => [
                'required_if:kategori,perorangan',
                'nullable',
                'digits:16',
                Rule::unique('muzakis', 'nik'),
                Rule::unique('mustahiks', 'nik'),
                Rule::unique('registrations', 'nik'),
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
        ], [
            'nik.required_if' => 'NIK wajib diisi untuk pendaftaran perorangan.',
            'nik.unique' => 'NIK sudah terdaftar (aktif atau masih dalam proses verifikasi).',
        ]);

        $data = collect($validated)->except(['tipe', 'kategori'])->toArray();
        $data['nama_daftar'] = $validated['kategori'] === 'lembaga'
            ? $validated['nama_lembaga']
            : $validated['nama'];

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
                ]);
                break;
            } catch (QueryException $e) {
                $msg = $e->getMessage();

                if (str_contains($msg, 'registrations_nik_unique')) {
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