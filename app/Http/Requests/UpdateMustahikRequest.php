<?php

namespace App\Http\Requests;

use App\Rules\UniqueEncrypted;
use App\Support\PiiCrypto;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMustahikRequest extends FormRequest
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
            'nama' => 'required|string|max:255',
            'alamat' => 'nullable|string|max:1000',
            'kecamatan' => 'nullable|string|max:50',
            'kelurahan' => 'nullable|string|max:50',
            'rt' => 'nullable|string|max:10',
            'rw' => 'nullable|string|max:10',
            'kode_pos' => 'nullable|string|max:10',
            'jenis_kelamin' => 'nullable|in:L,P,LAKI-LAKI,PEREMPUAN',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'pekerjaan' => 'nullable|string|max:100',
            'penanggung_jawab' => 'nullable|string|max:255',
            'kontak' => 'nullable|string|max:255',
            'nik' => [
                'nullable',
                'digits:16',
                new UniqueEncrypted(
                    'mustahiks',
                    'nik_hash',
                    PiiCrypto::TYPE_ID,
                    ignoreId: is_object($this->route('mustahik')) ? $this->route('mustahik')->id : $this->route('mustahik'),
                    message: 'NIK sudah terdaftar.'
                ),
            ],
            'no_hp' => ['nullable', 'regex:/^(08)\d{8,11}$/'],
            'email' => 'nullable|email|max:255',
            'kategori' => 'required|in:fakir,miskin,lainnya',
            'status' => 'required|in:aktif,nonaktif',
            'desil' => 'nullable|integer|between:1,10',
            'keterangan' => 'nullable|string|max:1000',
        ];
    }
}
