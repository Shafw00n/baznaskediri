<?php

namespace App\Http\Requests;

use App\Enums\PermissionEnum;
use App\Models\SuratPermohonan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSuratPermohonanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perm = $this->routeIs('*.update')
            ? PermissionEnum::UPDATE_ARSIP_SURAT
            : PermissionEnum::CREATE_ARSIP_SURAT;

        return (bool) $this->user()?->hasPermission($perm);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nominal') && is_string($this->input('nominal'))) {
            $raw = trim($this->input('nominal'));
            $raw = str_ireplace(['rp', ' '], '', $raw);
            if ($raw === '') {
                $this->merge(['nominal' => null]);

                return;
            }
            if (str_contains($raw, ',') && preg_match('/,\d{1,2}$/', $raw)) {
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
            } elseif (substr_count($raw, '.') > 1 || preg_match('/^\d{1,3}(\.\d{3})+$/', $raw)) {
                $raw = str_replace('.', '', $raw);
            }
            $this->merge(['nominal' => $raw]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mustahik_id' => ['nullable', 'integer', 'exists:mustahiks,id'],
            'no_proposal' => ['nullable', 'string', 'max:50'],
            'status_selesai' => ['required', Rule::in(['BELUM', 'SUDAH'])],
            'kategori_proposal' => ['required', Rule::in(['PERORANGAN', 'LEMBAGA'])],
            'jenis_proposal' => ['nullable', 'string', 'max:255'],
            'program_nama' => ['nullable', 'string', 'max:120'],
            'tanggal_masuk' => ['nullable', 'date'],
            'jam_pengajuan' => ['nullable', 'string', 'max:20'],
            'nama_instansi' => ['nullable', 'string', 'max:255'],
            'pimpinan_organisasi' => ['nullable', 'string', 'max:255'],
            'nama_pemohon' => ['nullable', 'string', 'max:255'],
            'nama_diusulkan' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:32'],
            'ttl' => ['nullable', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'rt' => ['nullable', 'string', 'max:15'],
            'rw' => ['nullable', 'string', 'max:15'],
            'kelurahan' => ['nullable', 'string', 'max:120'],
            'kecamatan' => ['nullable', 'string', 'max:120'],
            'pekerjaan' => ['nullable', 'string', 'max:150'],
            'no_hp' => ['nullable', 'string', 'max:32'],
            'nominal' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'keterangan' => ['required', Rule::in(SuratPermohonan::keteranganOptions())],
            'tanggal_realisasi' => ['nullable', 'string', 'max:120'],
            'link_berkas' => ['nullable', 'url', 'max:1000'],
            'berkas_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }
}
