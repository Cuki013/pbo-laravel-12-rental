<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk store() dan update() sekaligus.
 */
class VehicleTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Saat edit, abaikan baris milik jenis ini sendiri supaya tidak dianggap duplikat
            'nama_jenis' => ['required', 'string', 'max:50', Rule::unique('vehicle_types', 'nama_jenis')->ignore($this->route('vehicle_type'))],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_jenis.required' => 'Nama jenis wajib diisi.',
            'nama_jenis.max' => 'Nama jenis maksimal 50 karakter.',
            'nama_jenis.unique' => 'Jenis kendaraan ini sudah ada.',
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
        ];
    }
}
