<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class FileUploadService
{
    public function storeDonationProof(UploadedFile $file): string
    {
        return Storage::disk('private')->putFile('bukti_donasi', $file);
    }

    public function storeDistributionProof(UploadedFile $file): string
    {
        return Storage::disk('private')->putFile('bukti_penyaluran', $file);
    }

    public function storeDocumentProof(UploadedFile $file): string
    {
        return Storage::disk('private')->putFile('permohonan', $file);
    }

    public function storeMustahikDocument(UploadedFile $file): string
    {
        return Storage::disk('private')->putFile('mustahik_dokumen', $file);
    }

    public function storeAssessmentFile(UploadedFile $file): string
    {
        return Storage::disk('private')->putFile('assessment', $file);
    }

    public function delete(string $path): bool
    {
        if (Storage::disk('private')->exists($path)) {
            return Storage::disk('private')->delete($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->delete($path);
        }

        return false;
    }
}