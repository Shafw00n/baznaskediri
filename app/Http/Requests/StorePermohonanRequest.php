<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePermohonanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Public form
    }

    public function rules(): array
    {
        return [
            'nik' => 'required|regex:/^\d{16}$/|unique:permohonan,nik',
            'nama' => 'required|string|max:255',
            'no_hp' => 'required|regex:/^(08)\d{8,11}$/',
            'email' => 'nullable|email:rfc,dns',
            'program_id' => 'required|exists:programs,id',
            'surat_permohonan' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'sktm' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'ktp' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'kk' => 'required|file|mimes:pdf,jpg,jpeg|max:2048',
            'dokumen_lainnya' => 'nullable|file|mimes:pdf,jpg,jpeg|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'nik.required' => 'NIK harus diisi',
            'nik.regex' => 'NIK harus 16 digit',
            'nik.unique' => 'NIK sudah terdaftar',
            'nama.required' => 'Nama harus diisi',
            'no_hp.regex' => 'Format nomor HP tidak valid',
            'program_id.required' => 'Pilih program yang Anda minta',
            'surat_permohonan.required' => 'Surat permohonan harus diunggah',
            'sktm.required' => 'SKTM harus diunggah',
            'ktp.required' => 'KTP harus diunggah',
            'kk.required' => 'KK harus diunggah',
        ];
    }
}
