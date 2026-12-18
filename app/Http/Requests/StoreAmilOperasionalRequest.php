<?php

namespace App\Http\Requests;

use App\Enums\PermissionEnum;
use App\Models\AmilOperasional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAmilOperasionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perm = $this->routeIs('*.update')
            ? PermissionEnum::UPDATE_AMIL_OPERASIONAL
            : PermissionEnum::CREATE_AMIL_OPERASIONAL;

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
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'uraian' => ['required', 'string', 'max:500'],
            'penerima' => ['required', 'string', 'max:255'],
            'sumber_amil' => ['required', Rule::in([AmilOperasional::SUMBER_ZAKAT, AmilOperasional::SUMBER_INFAK])],
            'kategori_sdm' => ['required', Rule::in([AmilOperasional::KATEGORI_SDM, AmilOperasional::KATEGORI_NON_SDM])],
            'nominal' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ];
    }
}
