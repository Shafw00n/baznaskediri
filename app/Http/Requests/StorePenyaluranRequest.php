<?php

namespace App\Http\Requests;

use App\Enums\PermissionEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePenyaluranRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasPermission(PermissionEnum::CREATE_PENYALURAN);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mustahik_id' => [
                'required',
                Rule::exists('mustahiks', 'id')->where('status', 'aktif'),
            ],
            'jenis_bantuan' => 'required|string|max:255',
            'kategori_program' => 'required|string|max:255',
            'program_id' => 'nullable|exists:programs,id',
            'sumber_dana' => ['required', Rule::in(['zakat', 'ist', 'istt', 'infaq', 'sedekah', 'lainnya'])],
            'asnaf' => 'required|string|max:100',
            'jumlah' => 'required|numeric|gt:0',
            'tanggal' => 'required|date',
            'bukti_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'keterangan' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'mustahik_id.exists' => 'Mustahik tidak ditemukan atau tidak aktif.',
            'jumlah.gt' => 'Nominal penyaluran harus lebih dari 0.',
        ];
    }
}