<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            // NIK disamarkan: API ini belum pakai autentikasi, jadi data pribadi jangan dibuka penuh
            'nik' => substr($this->nik, 0, 4).str_repeat('*', 8).substr($this->nik, -4),
            'email' => $this->email,
            'nomor_telepon' => $this->nomor_telepon,
            'alamat' => $this->alamat,
            'jumlah_transaksi' => $this->whenCounted('rentals'),
        ];
    }
}
