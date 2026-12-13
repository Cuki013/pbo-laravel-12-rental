<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\RentalRequest;

/**
 * Sama seperti RentalRequest (web), ditambah user_id.
 * Di web, petugas diambil dari auth()->id(). API belum punya login,
 * jadi petugas pencatat dikirim lewat body.
 */
class StoreRentalRequest extends RentalRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'user_id.required' => 'Petugas (user_id) wajib diisi.',
            'user_id.exists' => 'Petugas tidak valid.',
        ]);
    }
}
