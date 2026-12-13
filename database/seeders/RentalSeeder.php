<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class RentalSeeder extends Seeder
{
    /** Jadwal pemakaian tiap kendaraan: [vehicle_id => [[mulai, selesai], ...]] */
    private array $jadwal = [];

    /**
     * Data transaksi dibuat manual (bukan Factory) supaya konsisten dengan aturan bisnis:
     * - total = harga per hari x lama sewa, denda = hari telat x harga per hari
     * - satu kendaraan tidak disewa dua kali di tanggal yang bertabrakan
     * - kendaraan yang masih disewa berstatus 'disewa'
     * Transaksi disebar ke 6 bulan terakhir supaya grafik dashboard terisi.
     */
    public function run(): void
    {
        $customerIds = Customer::pluck('id');
        $userIds = User::pluck('id');
        $vehicles = Vehicle::all();

        $rencana = collect();

        // 1. Transaksi selesai: 6 bulan terakhir, paling lambat dikembalikan kemarin
        for ($i = 0; $i < 36; $i++) {
            $sewa = now()->subDays(fake()->numberBetween(8, 180))->startOfDay();
            $lama = fake()->numberBetween(1, 5);
            $telat = fake()->randomElement([0, 0, 0, 0, 1, 2]);

            $rencana->push(['sewa' => $sewa, 'lama' => $lama, 'telat' => $telat, 'jenis' => 'selesai']);
        }

        // 2. Transaksi berjalan (belum jatuh tempo)
        for ($i = 0; $i < 3; $i++) {
            $rencana->push(['sewa' => now()->subDays(fake()->numberBetween(0, 2))->startOfDay(), 'lama' => fake()->numberBetween(3, 5), 'telat' => 0, 'jenis' => 'berjalan']);
        }

        // 3. Transaksi terlambat (masih disewa, sudah lewat jatuh tempo)
        for ($i = 0; $i < 2; $i++) {
            $rencana->push(['sewa' => now()->subDays(fake()->numberBetween(5, 7))->startOfDay(), 'lama' => fake()->numberBetween(1, 3), 'telat' => 0, 'jenis' => 'terlambat']);
        }

        // Urutkan dari yang paling lama supaya kode RNT-0001 adalah transaksi pertama
        foreach ($rencana->sortBy('sewa') as $r) {
            $sewa = $r['sewa'];
            $kembali = $sewa->copy()->addDays($r['lama']);
            $selesai = $r['jenis'] === 'selesai';
            $dikembalikan = $selesai ? $kembali->copy()->addDays($r['telat']) : null;
            $akhirPakai = $dikembalikan ?? now()->addDays(30); // yang masih disewa dianggap terpakai ke depan

            $pilihan = $vehicles->shuffle()
                // Transaksi yang masih berjalan hanya boleh memakai kendaraan berstatus tersedia
                ->filter(fn ($v) => $selesai || $v->status === 'tersedia')
                ->filter(fn ($v) => $this->bebas($v->id, $sewa, $akhirPakai))
                ->take(fake()->randomElement([1, 1, 2]));

            if ($pilihan->isEmpty()) {
                continue;
            }

            $hargaPerHari = $pilihan->sum('harga_per_hari');

            $rental = Rental::create([
                'customer_id' => $customerIds->random(),
                'user_id' => $userIds->random(),
                'tanggal_sewa' => $sewa->toDateString(),
                'tanggal_kembali' => $kembali->toDateString(),
                'tanggal_dikembalikan' => $dikembalikan?->toDateString(),
                'total_harga' => $hargaPerHari * $r['lama'],
                'denda' => $r['telat'] * $hargaPerHari,
                'status' => $selesai ? 'dikembalikan' : 'disewa',
            ]);

            foreach ($pilihan as $vehicle) {
                $rental->rentalItems()->create([
                    'vehicle_id' => $vehicle->id,
                    'harga_per_hari' => $vehicle->harga_per_hari,
                    'subtotal' => $vehicle->harga_per_hari * $r['lama'],
                ]);

                $this->jadwal[$vehicle->id][] = [$sewa, $akhirPakai];

                if (! $selesai) {
                    $vehicle->update(['status' => 'disewa']);
                }
            }
        }
    }

    /**
     * True kalau kendaraan tidak sedang dipakai di rentang tanggal tersebut.
     * Dua rentang bertabrakan bila mulai1 <= selesai2 DAN mulai2 <= selesai1.
     */
    private function bebas(int $vehicleId, Carbon $mulai, Carbon $selesai): bool
    {
        foreach ($this->jadwal[$vehicleId] ?? [] as [$m, $s]) {
            if ($mulai->lte($s) && $m->lte($selesai)) {
                return false;
            }
        }

        return true;
    }
}
