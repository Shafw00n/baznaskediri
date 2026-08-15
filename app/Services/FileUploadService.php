<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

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

    public function storeAssessmentFile(UploadedFile $file): string
    {
        return Storage::disk('private')->putFile('assessment', $file);
    }

    public function getSecureUrl(string $path, int $expirationMinutes = 60): string
    {
        return URL::temporarySignedRoute(
            'file.download',
            now()->addMinutes($expirationMinutes),
            ['path' => $path]
        );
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