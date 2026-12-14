<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'metode' => ['required', Rule::in(['cash', 'transfer'])],
            'jumlah' => ['required', 'integer', 'min:1'],
            'referensi' => ['nullable', 'string', 'max:100', 'required_if:metode,transfer'],
        ];
    }

    public function messages(): array
    {
        return [
            'metode.required' => 'Metode pembayaran wajib dipilih.',
            'jumlah.required' => 'Jumlah pembayaran wajib diisi.',
            'jumlah.min' => 'Jumlah pembayaran minimal Rp 1.',
            'referensi.required_if' => 'Nomor referensi wajib diisi untuk pembayaran transfer.',
        ];
    }
}
