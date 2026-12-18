<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePenyaluranRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mustahik_id' => 'required|exists:mustahiks,id',
            'jumlah' => 'required|numeric|gt:0',
            'jenis_bantuan' => 'required|string|max:255',
            'kategori_program' => 'nullable|string|max:255',
            'program_id' => 'nullable|exists:programs,id',
            'sumber_dana' => ['nullable', \Illuminate\Validation\Rule::in(['zakat', 'ist', 'istt', 'infaq', 'sedekah', 'lainnya'])],
            'asnaf' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
            'tanggal' => 'required|date',
            'bukti_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ];
    }
}
