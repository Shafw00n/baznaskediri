<?php

namespace App\Http\Requests;

use App\Enums\PermissionEnum;
use App\Models\HibahOperasional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHibahOperasionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perm = $this->routeIs('*.update')
            ? PermissionEnum::UPDATE_HIBAH_OPERASIONAL
            : PermissionEnum::CREATE_HIBAH_OPERASIONAL;

        return (bool) $this->user()?->hasPermission($perm);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nominal') && is_string($this->input('nominal'))) {
            $raw = trim($this->input('nominal'));
            $raw = str_ireplace(['rp', ' '], '', $raw);
            if (str_contains($raw, ',') && preg_match('/,\d{1,2}$/', $raw)) {
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
            } elseif (substr_count($raw, '.') > 1 || preg_match('/^\d{1,3}(\.\d{3})+$/', $raw)) {
                $raw = str_replace('.', '', $raw);
            }
            $this->merge(['nominal' => $raw]);
        }

        if ($this->input('jenis_transaksi') === HibahOperasional::JENIS_KAS_MASUK) {
            $this->merge(['kategori_sdm' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'jenis_transaksi' => ['required', Rule::in([HibahOperasional::JENIS_KAS_MASUK, HibahOperasional::JENIS_KAS_KELUAR])],
            'sumber_dana' => ['required', Rule::in([HibahOperasional::SUMBER_HIBAH, HibahOperasional::SUMBER_APBD])],
            'tanggal' => ['required', 'date'],
            'kategori_kegiatan' => ['nullable', 'string', 'max:150'],
            'sub_kegiatan' => ['nullable', 'string', 'max:150'],
            'uraian' => ['required', 'string', 'max:500'],
            'nama_penerima' => ['nullable', 'string', 'max:255'],
            'nominal' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'kategori_sdm' => [
                'nullable',
                Rule::requiredIf($this->input('jenis_transaksi') === HibahOperasional::JENIS_KAS_KELUAR),
                Rule::in([HibahOperasional::KATEGORI_SDM, HibahOperasional::KATEGORI_NON_SDM]),
            ],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ];
    }
}
