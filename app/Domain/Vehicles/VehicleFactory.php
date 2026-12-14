<?php

namespace App\Domain\Vehicles;

use App\Models\Vehicle as VehicleModel;

/**
 * Materi 12 (Relasi objek & database): mengubah model Eloquent (data dari database)
 * menjadi objek domain (Car / Motorcycle) yang punya perilaku.
 */
final class VehicleFactory
{
    /**
     * @param  int|null  $tarif  tarif yang dipakai; kalau kosong pakai harga kendaraan saat ini
     *                           (untuk transaksi lama, kirim harga yang tersimpan di rental_items)
     */
    public static function fromModel(VehicleModel $kendaraan, ?int $tarif = null): Vehicle
    {
        $tarif ??= (int) $kendaraan->harga_per_hari;
        $jenis = strtolower($kendaraan->vehicleType?->nama_jenis ?? '');

        return match ($jenis) {
            'motor' => new Motorcycle($kendaraan->nama, $kendaraan->plat_nomor, $tarif),
            // Mobil, Pickup, Minibus diperlakukan sebagai mobil
            default => new Car($kendaraan->nama, $kendaraan->plat_nomor, $tarif),
        };
    }
}
