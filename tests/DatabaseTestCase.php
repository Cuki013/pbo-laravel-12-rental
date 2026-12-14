<?php

namespace Tests;

use App\Models\Customer;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;

/**
 * Dasar untuk test yang memakai database.
 * Ada pengaman: test menolak berjalan kalau database-nya BUKAN database testing,
 * supaya data di db_rental (MySQL) tidak ikut terhapus oleh RefreshDatabase.
 */
abstract class DatabaseTestCase extends TestCase
{
    use RefreshDatabase;

    private static int $urut = 0;

    protected function beforeRefreshingDatabase(): void
    {
        $db = (string) config('database.connections.'.config('database.default').'.database');

        if ($db !== ':memory:' && ! str_contains($db, 'test')) {
            throw new RuntimeException(
                "Test dihentikan demi keamanan: database '{$db}' bukan database testing. "
                .'Pastikan phpunit.xml memakai DB_CONNECTION=sqlite dan DB_DATABASE=:memory:.'
            );
        }
    }

    protected function buatKendaraan(string $jenis = 'Mobil', int $harga = 300000): Vehicle
    {
        $type = VehicleType::firstOrCreate(['nama_jenis' => $jenis]);
        $n = ++self::$urut;

        return Vehicle::forceCreate([
            'vehicle_type_id' => $type->id,
            'nama' => "Tes {$jenis} {$n}",
            'merk' => 'Tes',
            'plat_nomor' => 'T '.str_pad((string) $n, 4, '0', STR_PAD_LEFT).' TS',
            'tahun' => 2022,
            'harga_per_hari' => $harga,
            'status' => 'tersedia',
        ]);
    }

    protected function buatPelanggan(): Customer
    {
        $n = ++self::$urut;

        return Customer::forceCreate([
            'nama' => "Pelanggan {$n}",
            'nik' => '3578'.str_pad((string) $n, 12, '0', STR_PAD_LEFT),
            'email' => "pelanggan{$n}@example.com",
            'nomor_telepon' => '081234567890',
            'alamat' => 'Surabaya',
        ]);
    }

    protected function buatUser(string $role = 'petugas'): User
    {
        return User::factory()->create(['role' => $role]);
    }
}
