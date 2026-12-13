<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@rental.test'],
            ['name' => 'Rudi Hartono', 'password' => Hash::make('password'), 'role' => 'admin']
        );

        User::updateOrCreate(
            ['email' => 'petugas1@rental.test'],
            ['name' => 'Dewi Kartika', 'password' => Hash::make('password'), 'role' => 'petugas']
        );

        User::updateOrCreate(
            ['email' => 'petugas2@rental.test'],
            ['name' => 'Agus Prasetyo', 'password' => Hash::make('password'), 'role' => 'petugas']
        );
    }
}
