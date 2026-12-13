<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk store() dan update() sekaligus.
 */
class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rapikan input sebelum divalidasi: "l 1234  ab " -> "L 1234 AB"
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('plat_nomor')) {
            $this->merge([
                'plat_nomor' => strtoupper(preg_replace('/\s+/', ' ', trim($this->input('plat_nomor')))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'vehicle_type_id' => ['required', 'integer', 'exists:vehicle_types,id'],
            'nama' => ['required', 'string', 'max:100'],
            'merk' => ['required', 'string', 'max:50'],
            'plat_nomor' => ['required', 'string', 'max:15', Rule::unique('vehicles', 'plat_nomor')->ignore($this->route('vehicle'))],
            'tahun' => ['required', 'integer', 'min:1990', 'max:'.date('Y')],
            'harga_per_hari' => ['required', 'integer', 'min:10000', 'max:100000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_type_id.required' => 'Jenis kendaraan wajib dipilih.',
            'vehicle_type_id.exists' => 'Jenis kendaraan tidak valid.',
            'nama.required' => 'Nama kendaraan wajib diisi.',
            'nama.max' => 'Nama kendaraan maksimal 100 karakter.',
            'merk.required' => 'Merk wajib diisi.',
            'merk.max' => 'Merk maksimal 50 karakter.',
            'plat_nomor.required' => 'Plat nomor wajib diisi.',
            'plat_nomor.max' => 'Plat nomor maksimal 15 karakter.',
            'plat_nomor.unique' => 'Plat nomor ini sudah terdaftar.',
            'tahun.required' => 'Tahun wajib diisi.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.min' => 'Tahun minimal 1990.',
            'tahun.max' => 'Tahun tidak boleh melebihi tahun sekarang.',
            'harga_per_hari.required' => 'Harga sewa per hari wajib diisi.',
            'harga_per_hari.integer' => 'Harga harus berupa angka tanpa titik/koma.',
            'harga_per_hari.min' => 'Harga minimal Rp 10.000.',
            'harga_per_hari.max' => 'Harga terlalu besar.',
        ];
    }
}
