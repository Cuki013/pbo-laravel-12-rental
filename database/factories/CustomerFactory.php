<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        $nama = fake()->firstName().' '.fake()->lastName();

        return [
            'nama' => $nama,
            // 3578 = kode wilayah Kota Surabaya, sisanya 12 digit acak
            'nik' => '3578'.fake()->unique()->numerify('############'),
            'email' => Str::slug($nama, '.').fake()->unique()->numerify('###').'@example.com',
            'nomor_telepon' => fake()->numerify('08##########'),
            'alamat' => fake()->address(),
        ];
    }
}
