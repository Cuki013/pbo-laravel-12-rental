<?php

namespace Database\Factories;

use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * Nama kendaraan dikurasi manual per jenis, plus rentang harga sewa per hari (Rupiah).
     */
    protected array $katalog = [
        'Mobil' => [
            'harga' => [300000, 600000],
            'model' => ['Toyota Avanza', 'Daihatsu Xenia', 'Honda Brio', 'Toyota Innova Reborn', 'Mitsubishi Xpander', 'Suzuki Ertiga', 'Honda Mobilio'],
        ],
        'Motor' => [
            'harga' => [75000, 150000],
            'model' => ['Honda Vario 160', 'Yamaha NMAX', 'Honda Beat', 'Yamaha Aerox', 'Honda Scoopy', 'Honda PCX'],
        ],
        'Pickup' => [
            'harga' => [250000, 400000],
            'model' => ['Suzuki Carry Pickup', 'Daihatsu Gran Max Pickup', 'Mitsubishi L300'],
        ],
        'Minibus' => [
            'harga' => [900000, 1500000],
            'model' => ['Toyota Hiace Commuter', 'Isuzu Elf Minibus'],
        ],
    ];

    public function definition(): array
    {
        $type = VehicleType::inRandomOrder()->first();
        $data = $this->katalog[$type?->nama_jenis] ?? $this->katalog['Mobil'];
        $nama = fake()->randomElement($data['model']);

        // Harga dibulatkan ke kelipatan 25.000 supaya terlihat wajar
        $harga = (int) (round(fake()->numberBetween(...$data['harga']) / 25000) * 25000);

        return [
            'vehicle_type_id' => $type?->id,
            'nama' => $nama,
            'merk' => strtok($nama, ' '),
            // Format plat Surabaya, contoh: L 1234 AB
            'plat_nomor' => strtoupper(fake()->unique()->bothify('L #### ??')),
            'tahun' => fake()->numberBetween(2015, (int) date('Y')),
            'harga_per_hari' => $harga,
            'status' => fake()->randomElement(['tersedia', 'tersedia', 'tersedia', 'tersedia', 'perawatan']),
        ];
    }
}
