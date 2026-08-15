<?php

namespace App\Http\Controllers\Public;

use App\Events\PermohonanSubmitted;
use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use App\Models\Mustahik;
use App\Models\Permohonan;
use App\Models\Program;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PermohonanController extends Controller
{
    public function __construct(private FileUploadService $fileUploadService) {}

    public function create()
    {
        $programs = Program::all();
        $settings = LandingPageSetting::allAsArray();

        return view('public.permohonan.create', compact('programs', 'settings'));
    }

    public function cekNik(string $nik)
    {
        if (! preg_match('/^\d{16}$/', $nik)) {
            return response()->json(['message' => 'NIK harus 16 digit.'], 422);
        }

        $mustahik = Mustahik::query()->where('nik', $nik)->first();

        if (! $mustahik) {
            return response()->json(['message' => 'NIK tidak ditemukan.'], 404);
        }

        return response()->json([
            'nama' => $mustahik->nama,
            'nik' => $mustahik->nik,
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
            'nik' => 'required|digits:16',
            'nama' => 'required|string|max:255',
            'no_hp' => 'required|regex:/^(08)\d{8,11}$/',
            'email' => 'nullable|email|max:255',
            'program_id' => 'required|exists:programs,id',
            'surat_permohonan' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'sktm' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'ktp' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'kk' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'dokumen_lainnya' => 'nullable|file|mimes:pdf,jpg,jpeg|max:2048',
        ]);

        // Create permohonan record
        $permohonan = Permohonan::create([
            'reference_number' => 'PRQ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(16)),
            'nik' => $validated['nik'],
            'nama' => $validated['nama'],
            'no_hp' => $validated['no_hp'],
            'email' => $validated['email'] ?? null,
            'program_id' => $validated['program_id'],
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
                $filePath = $this->fileUploadService->storePermohonanFile($file, $fileType->value);
                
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