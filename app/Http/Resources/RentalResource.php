<?php

namespace App\Http\Resources;

use App\Services\RentalService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode' => $this->kode(),
            'pelanggan' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'nama' => $this->customer->nama,
                'nomor_telepon' => $this->customer->nomor_telepon,
            ]),
            'petugas' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'tanggal_sewa' => $this->tanggal_sewa,
            'tanggal_kembali' => $this->tanggal_kembali,
            'tanggal_dikembalikan' => $this->tanggal_dikembalikan,
            'lama_hari' => app(RentalService::class)->lamaHari($this->tanggal_sewa, $this->tanggal_kembali),
            'status' => $this->status,              // nilai asli di database: disewa / dikembalikan
            'status_tampil' => $this->statusTampil(), // + "terlambat" kalau lewat jatuh tempo
            'kendaraan' => $this->whenLoaded('rentalItems', fn () => $this->rentalItems->map(fn ($item) => [
                'id' => $item->vehicle_id,
                'nama' => $item->vehicle?->nama,
                'plat_nomor' => $item->vehicle?->plat_nomor,
                'harga_per_hari' => (int) $item->harga_per_hari, // harga saat transaksi (snapshot)
                'subtotal' => (int) $item->subtotal,
            ])),
            'total_harga' => (int) $this->total_harga,
            'denda' => (int) $this->denda,
            'total_bayar' => (int) $this->total_harga + (int) $this->denda,
        ];
    }
}
