<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan mengikuti foreign key: tabel induk harus terisi duluan.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            VehicleTypeSeeder::class,
            VehicleSeeder::class,
            CustomerSeeder::class,
            RentalSeeder::class,
        ]);
    }
}
