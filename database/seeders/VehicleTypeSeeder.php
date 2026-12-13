<?php

namespace Database\Seeders;

use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['nama_jenis' => 'Mobil', 'deskripsi' => 'Mobil penumpang 4-7 kursi untuk keluarga atau perjalanan dalam kota.'],
            ['nama_jenis' => 'Motor', 'deskripsi' => 'Sepeda motor matic untuk mobilitas harian.'],
            ['nama_jenis' => 'Pickup', 'deskripsi' => 'Kendaraan bak terbuka untuk angkut barang.'],
            ['nama_jenis' => 'Minibus', 'deskripsi' => 'Kendaraan penumpang 12-16 kursi untuk rombongan.'],
        ];

        foreach ($types as $type) {
            VehicleType::updateOrCreate(['nama_jenis' => $type['nama_jenis']], $type);
        }
    }
}
