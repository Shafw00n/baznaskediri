<?php

namespace App\Http\Requests;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSuratKeluarRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perm = $this->routeIs('*.update')
            ? PermissionEnum::UPDATE_ARSIP_SURAT
            : PermissionEnum::CREATE_ARSIP_SURAT;

        return (bool) $this->user()?->hasPermission($perm);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'no_agenda' => ['nullable', 'integer', 'min:1'],
            'status_proses' => ['required', Rule::in(['SUDAH', 'BELUM'])],
            'no_surat' => ['required', 'string', 'max:150'],
            'tanggal_surat_keluar' => ['nullable', 'date'],
            'tujuan' => ['required', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:500'],
            'link_berkas' => ['nullable', 'url', 'max:1000'],
            'berkas_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }
}
