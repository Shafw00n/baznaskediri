<?php

namespace App\Services;

use App\Enums\FileTypeEnum;
use App\Enums\StatusPermohonanEnum;
use App\Models\Permohonan;
use App\Models\Program;
use App\Support\PiiCrypto;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PermohonanSubmissionService
{
    public function __construct(private FileUploadService $fileUploadService) {}

    /**
     * Cek aturan batas 1 permohonan per mustahik dalam kurun 1 tahun (365 hari).
     * Dikecualikan untuk program berkelanjutan (seperti Bantuan Biaya Hidup Bulanan Fakir).
     */
    public function findAnnualConflict(
        ?string $nik,
        ?int $mustahikId,
        ?Program $targetProgram,
        ?int $ignorePermohonanId = null,
        bool $onlyApprovedOrProcessed = false,
    ): ?Permohonan {
        $nikHash = PiiCrypto::hashId($nik);
        if ($mustahikId === null && $nikHash === null) {
            return null;
        }

        $baseQuery = Permohonan::query()
            ->when($ignorePermohonanId !== null, fn ($q) => $q->where('id', '!=', $ignorePermohonanId))
            ->where(function ($q) use ($mustahikId, $nikHash): void {
                if ($mustahikId !== null && $nikHash !== null) {
                    $q->where('mustahik_id', $mustahikId)->orWhere('nik_hash', $nikHash);
                } elseif ($mustahikId !== null) {
                    $q->where('mustahik_id', $mustahikId);
                } else {
                    $q->where('nik_hash', $nikHash);
                }
            });

        if ($targetProgram?->is_recurring) {
            if ($onlyApprovedOrProcessed) {
                return null;
            }

            // Program berkelanjutan fakir boleh diajukan berulang tiap bulan,
            // hanya cegah pengajuan ganda yang masih berstatus menunggu untuk program yang sama.
            return (clone $baseQuery)
                ->where('program_id', $targetProgram->id)
                ->whereIn('status', [
                    StatusPermohonanEnum::PENDING_VERIFIKASI->value,
                    StatusPermohonanEnum::VERIFIED->value,
                ])
                ->latest('id')
                ->first();
        }

        $query = (clone $baseQuery)
            ->where('created_at', '>=', now()->subYear())
            ->where(function ($q): void {
                $q->whereNull('program_id')
                    ->orWhereHas('program', fn ($p) => $p->where('is_recurring', false));
            });

        if ($onlyApprovedOrProcessed) {
            $query->whereIn('status', [
                StatusPermohonanEnum::APPROVED->value,
                StatusPermohonanEnum::PROCESSED->value,
            ]);
        } else {
            $query->where('status', '!=', StatusPermohonanEnum::REJECTED->value);
        }

        return $query->with('program')->latest('id')->first();
    }

    public function formatConflictMessage(Permohonan $conflict, bool $isApproval = false): string
    {
        $progName = $conflict->program?->nama ?? 'Program Bantuan';
        $tanggal = $conflict->created_at?->format('d/m/Y') ?? '-';

        if ($isApproval) {
            return "Gagal menyetujui: Mustahik sudah memiliki permohonan {$conflict->reference_number} ({$progName}) yang disetujui pada {$tanggal}. Batas maksimal 1 permohonan per tahun (kecuali Bantuan Biaya Hidup Bulanan Fakir).";
        }

        return "1 mustahik hanya dapat mengajukan maksimal 1 permohonan dalam 1 tahun. Anda sudah memiliki permohonan {$conflict->reference_number} ({$progName} · {$conflict->status->label()}) pada {$tanggal}. Pengecualian hanya berlaku untuk Bantuan Biaya Hidup Bulanan (Fakir).";
    }

    /**
     * Aturan validasi berkas dinamis sesuai persyaratan program yang dipilih.
     *
     * @return array<string, mixed>
     */
    public function extraDocumentRules(?Program $program): array
    {
        $requiresRab = $program?->requiresExtraDoc('rab') ?? false;

        return [
            'bukti_desil' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
            'foto_kondisi' => ['required', 'array', 'min:1', 'max:5'],
            'foto_kondisi.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
            'rab' => [$requiresRab ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia untuk berkas dinamis & umum.
     *
     * @return array<string, string>
     */
    public function extraDocumentMessages(): array
    {
        return [
            'bukti_desil.required' => 'Lampiran Desil terbaru wajib diunggah.',
            'foto_kondisi.required' => 'Minimal 1 foto bukti kondisi/rumah/usaha wajib diunggah.',
            'foto_kondisi.min' => 'Minimal 1 foto bukti kondisi/rumah/usaha wajib diunggah.',
            'foto_kondisi.max' => 'Maksimal 5 file foto bukti kondisi yang dapat diunggah sekaligus.',
            'foto_kondisi.*.mimes' => 'Foto bukti kondisi harus berformat JPG, PNG, atau PDF.',
            'foto_kondisi.*.max' => 'Ukuran setiap foto bukti kondisi maksimal 3 MB.',
            'rab.required' => 'Lampiran RAB wajib diunggah untuk program yang dipilih.',
        ];
    }

    /**
     * Simpan seluruh dokumen tunggal + multi-upload ke disk private dan relasi permohonan_files.
     *
     * @param  array<string, string>  $savedMustahikDocs
     */
    public function storeAttachedFiles(Permohonan $permohonan, Request $request, array $savedMustahikDocs = []): void
    {
        $singleMapping = [
            'surat_permohonan' => FileTypeEnum::SURAT_PERMOHONAN,
            'sktm' => FileTypeEnum::SKTM,
            'ktp' => FileTypeEnum::KTP,
            'kk' => FileTypeEnum::KK,
            'bukti_desil' => FileTypeEnum::BUKTI_DESIL,
            'rab' => FileTypeEnum::RAB,
            'dokumen_lainnya' => FileTypeEnum::DOKUMEN_LAINNYA,
        ];

        foreach ($singleMapping as $inputKey => $fileType) {
            if ($request->hasFile($inputKey)) {
                $this->persistSingleFile($permohonan, $fileType, $request->file($inputKey));
            } elseif (in_array($inputKey, ['ktp', 'kk'], true)
                && ! empty($savedMustahikDocs[$inputKey])
                && Storage::disk('private')->exists($savedMustahikDocs[$inputKey])) {
                $reusedPath = $savedMustahikDocs[$inputKey];
                $permohonan->files()->create([
                    'file_type' => $fileType,
                    'file_path' => $reusedPath,
                    'file_size' => Storage::disk('private')->size($reusedPath),
                    'mime_type' => Storage::disk('private')->mimeType($reusedPath) ?: 'application/octet-stream',
                ]);
            }
        }

        $photos = $request->file('foto_kondisi', []);
        if ($photos instanceof UploadedFile) {
            $photos = [$photos];
        }

        if (is_array($photos)) {
            foreach ($photos as $photo) {
                if ($photo instanceof UploadedFile) {
                    $this->persistSingleFile($permohonan, FileTypeEnum::FOTO_KONDISI, $photo);
                }
            }
        }
    }

    private function persistSingleFile(Permohonan $permohonan, FileTypeEnum $fileType, UploadedFile $file): void
    {
        $filePath = $this->fileUploadService->storeDocumentProof($file);

        $permohonan->files()->create([
            'file_type' => $fileType,
            'file_path' => $filePath,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ]);
    }
}
