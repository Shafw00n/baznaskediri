<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPenyaluranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'decision' => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:decision,rejected|nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan harus dipilih',
            'rejection_reason.required_if' => 'Alasan penolakan harus diisi jika ditolak',
        ];
    }
}
