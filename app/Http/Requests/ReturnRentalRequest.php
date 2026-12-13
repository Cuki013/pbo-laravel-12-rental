<?php

namespace App\Http\Requests;

use App\Models\Rental;
use Illuminate\Foundation\Http\FormRequest;

class ReturnRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tanggalSewa = Rental::find($this->route('rental'))?->tanggal_sewa;

        return [
            'tanggal_dikembalikan' => array_filter(['required', 'date', 'before_or_equal:today', $tanggalSewa ? 'after_or_equal:'.$tanggalSewa : null]),
            'perawatan_ids' => ['nullable', 'array'],
            'perawatan_ids.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_dikembalikan.required' => 'Tanggal pengembalian wajib diisi.',
            'tanggal_dikembalikan.before_or_equal' => 'Tanggal pengembalian tidak boleh di masa depan.',
            'tanggal_dikembalikan.after_or_equal' => 'Tanggal pengembalian tidak boleh sebelum tanggal sewa.',
        ];
    }
}
