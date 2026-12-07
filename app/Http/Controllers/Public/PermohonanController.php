<?php

namespace App\Http\Controllers\Public;

use App\Events\PermohonanSubmitted;
use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use App\Models\Mustahik;
use App\Models\Permohonan;
use App\Models\Program;
use App\Services\FileUploadService;
use App\Support\WilayahKediri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PermohonanController extends Controller
{
    public function __construct(private FileUploadService $fileUploadService) {}

    public function create()
    {
        $programs = Program::where('status', \App\Enums\StatusMustahikEnum::AKTIF->value)->get();
        if ($programs->isEmpty()) {
            $programs = Program::all();
        }
        $settings = LandingPageSetting::allAsArray();
        $kecamatanList = WilayahKediri::getKecamatanList();
        $wilayahData = WilayahKediri::DATA;

        return view('public.permohonan.create', compact('programs', 'settings', 'kecamatanList', 'wilayahData'));
    }

    public function cekNik(string $nik)
    {
        $key = 'cek-nik:' . request()->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            return response()->json(['message' => 'Terlalu banyak percobaan. Coba lagi nanti.'], 429);
        }

        RateLimiter::hit($key, 60);

        if (! preg_match('/^\d{16}$/', $nik)) {
            return response()->json(['message' => 'NIK harus 16 digit.'], 422);
        }

        $mustahik = Mustahik::query()
            ->where('nik', $nik)
            ->where('status', \App\Enums\StatusMustahikEnum::AKTIF->value)
            ->first();

        if (! $mustahik) {
            return response()->json(['message' => 'NIK belum terdaftar sebagai mustahik aktif. Daftarkan diri terlebih dahulu.'], 422);
        }

        return response()->json([
            'nama' => $mustahik->nama,
        ]);
    }

    public function track(string $referenceNumber)
    {
        $permohonan = Permohonan::where('reference_number', $referenceNumber)->firstOrFail();
        $settings = LandingPageSetting::allAsArray();

        return view('public.permohonan.track', compact('permohonan', 'settings'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:1000',
            'kecamatan' => 'nullable|string|max:50',
            'kelurahan' => 'nullable|string|max:50',
            'rt' => 'nullable|string|max:10',
            'rw' => 'nullable|string|max:10',
            'kode_pos' => 'nullable|string|max:10',
            'jenis_kelamin' => 'nullable|in:L,P,LAKI-LAKI,PEREMPUAN',
            'no_hp' => 'required|regex:/^(08)\d{8,11}$/',
            'email' => 'nullable|email|max:255',
            'program_id' => 'required|exists:programs,id',
            'nominal_pengajuan' => 'required|numeric|min:10000',
            'keterangan' => 'nullable|string|max:1000',
            'surat_permohonan' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'sktm' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'ktp' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'kk' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'dokumen_lainnya' => 'nullable|file|mimes:pdf,jpg,jpeg|max:2048',
        ], [
            'nominal_pengajuan.required' => 'Nominal permohonan bantuan wajib diisi.',
            'nominal_pengajuan.min' => 'Nominal minimal permohonan adalah Rp 10.000.',
        ]);

        $mustahik = Mustahik::where('nik', $validated['nik'])->first();

        // Create permohonan record
        $permohonan = Permohonan::create([
            'reference_number' => 'PRQ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(16)),
            'mustahik_id' => $mustahik?->id,
            'nik' => $validated['nik'],
            'nama' => $validated['nama'],
            'alamat' => $validated['alamat'],
            'kecamatan' => $validated['kecamatan'] ?? null,
            'kelurahan' => $validated['kelurahan'] ?? null,
            'rt' => $validated['rt'] ?? null,
            'rw' => $validated['rw'] ?? null,
            'kode_pos' => $validated['kode_pos'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'no_hp' => $validated['no_hp'],
            'email' => $validated['email'] ?? $mustahik?->email,
            'program_id' => $validated['program_id'],
            'nominal_pengajuan' => $validated['nominal_pengajuan'],
            'keterangan' => $validated['keterangan'] ?? null,
            'status' => 'pending_verifikasi',
        ]);

        // Upload files using FileTypeEnum mapping
        $fileMapping = [
            'surat_permohonan' => \App\Enums\FileTypeEnum::SURAT_PERMOHONAN,
            'sktm' => \App\Enums\FileTypeEnum::SKTM,
            'ktp' => \App\Enums\FileTypeEnum::KTP,
            'kk' => \App\Enums\FileTypeEnum::KK,
            'dokumen_lainnya' => \App\Enums\FileTypeEnum::DOKUMEN_LAINNYA,
        ];

        foreach ($fileMapping as $inputKey => $fileType) {
            if ($request->hasFile($inputKey)) {
                $file = $request->file($inputKey);
                $filePath = $this->fileUploadService->storeDocumentProof($file);
                
                $permohonan->files()->create([
                    'file_type' => $fileType,
                    'file_path' => $filePath,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                ]);
            }
        }

        PermohonanSubmitted::dispatch($permohonan);

        return redirect()->route('public.permohonan.track', $permohonan->reference_number)
            ->with('success', 'Permohonan berhasil terkirim. Nomor: ' . $permohonan->reference_number);
    }
}