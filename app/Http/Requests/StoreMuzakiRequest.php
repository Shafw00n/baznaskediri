<?php

namespace App\Http\Requests;

use App\Enums\JenisMuzakiEnum;
use App\Rules\UniqueEncrypted;
use App\Support\PiiCrypto;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMuzakiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasPermission('create_muzaki');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::enum(JenisMuzakiEnum::class)],
            'npwp' => ['nullable', 'digits:15', new UniqueEncrypted('muzakis', 'npwp_hash', PiiCrypto::TYPE_ID, message: 'NPWP sudah terdaftar.')],
            'nik' => [
                Rule::requiredIf($this->input('jenis') === JenisMuzakiEnum::INDIVIDU->value),
                'nullable',
                'digits:16',
                new UniqueEncrypted('muzakis', 'nik_hash', PiiCrypto::TYPE_ID, message: 'NIK sudah terdaftar.'),
            ],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'alamat_rumah' => ['nullable', 'string'],
            'alamat_kerja' => ['nullable', 'string'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'kontak' => ['nullable', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30'],
            'lembaga_instansi' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi untuk muzaki individu dan harus 16 digit.',
            'npwp.unique' => 'NPWP sudah terdaftar.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'no_hp.regex' => 'Format nomor HP tidak valid.',
        ];
    }
}