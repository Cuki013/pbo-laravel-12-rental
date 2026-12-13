<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_jenis' => $this->nama_jenis,
            'deskripsi' => $this->deskripsi,
            // Hanya muncul kalau query-nya pakai withCount('vehicles')
            'jumlah_kendaraan' => $this->whenCounted('vehicles'),
        ];
    }
}
