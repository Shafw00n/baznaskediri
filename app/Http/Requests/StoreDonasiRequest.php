<?php

namespace App\Http\Requests;

use App\Enums\JenisDanaEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDonasiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasPermission('create_donasi');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'muzaki_id' => 'required|exists:muzakis,id',
            'jenis_dana' => ['required', Rule::enum(JenisDanaEnum::class)],
            'jumlah' => 'required|numeric|gt:0',
            'tanggal' => 'required|date',
            'metode' => 'nullable|string|max:255',
            'bukti_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ];
    }
}