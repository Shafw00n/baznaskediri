<?php

namespace App\Http\Requests;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSuratMasukRequest extends FormRequest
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
            'tanggal_penerimaan' => ['nullable', 'date'],
            'no_surat' => ['nullable', 'string', 'max:150'],
            'tanggal_surat' => ['nullable', 'date'],
            'asal_surat' => ['required', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:500'],
            'keterangan_disposisi' => ['nullable', 'string', 'max:2000'],
            'no_hp' => ['nullable', 'string', 'max:100'],
            'jam_pengajuan' => ['nullable', 'string', 'max:20'],
            'yang_mengajukan' => ['nullable', 'string', 'max:255'],
            'link_berkas' => ['nullable', 'url', 'max:1000'],
            'berkas_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }
}
