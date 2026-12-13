<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'merk' => $this->merk,
            'plat_nomor' => $this->plat_nomor,
            'tahun' => (int) $this->tahun,
            'harga_per_hari' => (int) $this->harga_per_hari,
            'status' => $this->status,
            // whenLoaded: relasi hanya ditampilkan kalau sudah di-eager load (cegah N+1 query)
            'jenis' => new VehicleTypeResource($this->whenLoaded('vehicleType')),
        ];
    }
}
