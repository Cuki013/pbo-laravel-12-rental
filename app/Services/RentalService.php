<?php

namespace App\Services;

use App\Domain\Vehicles\VehicleFactory;
use App\Models\Rental;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika bisnis transaksi sewa. Dipisah dari Controller supaya:
 * - Controller tetap ringkas (skinny controller)
 * - Logika yang sama bisa dipakai ulang oleh Controller web maupun API
 */
class RentalService
{
    /**
     * Lama sewa dalam hari. Sewa dan kembali di hari yang sama tetap dihitung 1 hari.
     */
    public function lamaHari(string $tanggalSewa, string $tanggalKembali): int
    {
        $hari = (int) Carbon::parse($tanggalSewa)->diffInDays(Carbon::parse($tanggalKembali), true);

        return max(1, $hari);
    }

    /**
     * Hari terlambat & denda bila dikembalikan pada $tanggalDikembalikan.
     * Denda dihitung per kendaraan lewat objek domain (polymorphism):
     * Car dan Motorcycle punya aturan denda masing-masing.
     *
     * @return array{hari_telat: int, denda: int}
     */
    public function hitungDenda(Rental $rental, string $tanggalDikembalikan): array
    {
        $jatuhTempo = Carbon::parse($rental->tanggal_kembali)->startOfDay();
        $dikembalikan = Carbon::parse($tanggalDikembalikan)->startOfDay();

        $hariTelat = $dikembalikan->greaterThan($jatuhTempo)
            ? (int) $jatuhTempo->diffInDays($dikembalikan, true)
            : 0;

        $rental->loadMissing('rentalItems.vehicle.vehicleType');

        $denda = 0;
        foreach ($rental->rentalItems as $item) {
            // harga yang tersimpan di transaksi dipakai, bukan harga kendaraan saat ini
            $vehicle = VehicleFactory::fromModel($item->vehicle, (int) $item->harga_per_hari);
            $denda += $vehicle->hitungDenda($hariTelat);
        }

        return [
            'hari_telat' => $hariTelat,
            'denda' => $denda,
        ];
    }

    /**
     * Membuat transaksi sewa baru.
     * Semua langkah di dalam DB::transaction: kalau satu gagal, semuanya dibatalkan.
     */
    public function buatSewa(array $data, int $userId): Rental
    {
        return DB::transaction(function () use ($data, $userId) {
            $ids = array_unique($data['vehicle_ids']);

            // lockForUpdate: kunci baris kendaraan selama transaksi berjalan,
            // supaya dua petugas tidak bisa menyewakan kendaraan yang sama di waktu bersamaan
            $vehicles = Vehicle::whereIn('id', $ids)->lockForUpdate()->get();

            $tidakTersedia = $vehicles->where('status', '!=', 'tersedia');
            if ($tidakTersedia->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'vehicle_ids' => 'Kendaraan berikut sudah tidak tersedia: '.$tidakTersedia->pluck('nama')->implode(', ').'.',
                ]);
            }

            $lamaHari = $this->lamaHari($data['tanggal_sewa'], $data['tanggal_kembali']);

            $rental = Rental::create([
                'customer_id' => $data['customer_id'],
                'user_id' => $userId,
                'tanggal_sewa' => $data['tanggal_sewa'],
                'tanggal_kembali' => $data['tanggal_kembali'],
                'total_harga' => 0,
                'denda' => 0,
                'status' => 'disewa',
            ]);

            $total = 0;

            foreach ($vehicles as $vehicle) {
                // Harga disalin ke rental_items supaya transaksi lama tidak berubah kalau harga kendaraan naik
                $subtotal = $vehicle->harga_per_hari * $lamaHari;

                $rental->rentalItems()->create([
                    'vehicle_id' => $vehicle->id,
                    'harga_per_hari' => $vehicle->harga_per_hari,
                    'subtotal' => $subtotal,
                ]);

                $vehicle->update(['status' => 'disewa']);

                $total += $subtotal;
            }

            $rental->update(['total_harga' => $total]);

            return $rental;
        });
    }

    /**
     * Memproses pengembalian: hitung denda, ubah status transaksi & kendaraan.
     *
     * @param  int[]  $keperawatanIds  ID kendaraan yang langsung dimasukkan ke perawatan
     */
    public function kembalikan(Rental $rental, string $tanggalDikembalikan, array $keperawatanIds = []): Rental
    {
        return DB::transaction(function () use ($rental, $tanggalDikembalikan, $keperawatanIds) {
            // Kunci baris transaksi supaya tidak diproses dua kali bersamaan
            $rental = Rental::lockForUpdate()->with('rentalItems.vehicle')->findOrFail($rental->id);

            if ($rental->status !== 'disewa') {
                throw ValidationException::withMessages([
                    'tanggal_dikembalikan' => 'Transaksi ini sudah dikembalikan sebelumnya.',
                ]);
            }

            $denda = $this->hitungDenda($rental, $tanggalDikembalikan);

            $rental->update([
                'tanggal_dikembalikan' => $tanggalDikembalikan,
                'denda' => $denda['denda'],
                'status' => 'dikembalikan',
            ]);

            foreach ($rental->rentalItems as $item) {
                $item->vehicle->update([
                    'status' => in_array($item->vehicle_id, $keperawatanIds) ? 'perawatan' : 'tersedia',
                ]);
            }

            return $rental;
        });
    }
}
