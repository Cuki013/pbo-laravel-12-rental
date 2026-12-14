<?php

namespace Tests\Unit;

use App\Domain\Vehicles\Car;
use App\Domain\Vehicles\Motorcycle;
use App\Domain\Vehicles\Vehicle;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

class VehicleTest extends TestCase
{
    public function test_vehicle_adalah_abstract_dan_tidak_bisa_diinstansiasi(): void
    {
        $this->assertTrue((new ReflectionClass(Vehicle::class))->isAbstract());
        $this->assertFalse((new ReflectionClass(Vehicle::class))->isInstantiable());
    }

    public function test_car_dan_motorcycle_mewarisi_vehicle(): void
    {
        $this->assertInstanceOf(Vehicle::class, new Car('Avanza', 'L 1 A', 350000));
        $this->assertInstanceOf(Vehicle::class, new Motorcycle('Beat', 'L 2 B', 80000));
    }

    public function test_polymorphism_denda_mobil_dan_motor_berbeda(): void
    {
        $mobil = new Car('Avanza', 'L 1 A', 350000);
        $motor = new Motorcycle('Beat', 'L 2 B', 80000);

        $this->assertSame(1050000, $mobil->hitungDenda(2)); // 350.000 x 1,5 x 2
        $this->assertSame(160000, $motor->hitungDenda(2));  // 80.000 x 1 x 2
        $this->assertSame('mobil', $mobil->jenis());
        $this->assertSame('motor', $motor->jenis());
    }

    public function test_denda_tidak_pernah_negatif(): void
    {
        $this->assertSame(0, (new Car('Avanza', 'L 1 A', 350000))->hitungDenda(-3));
        $this->assertSame(0, (new Motorcycle('Beat', 'L 2 B', 80000))->hitungDenda(0));
    }

    public function test_hitung_sewa_bersifat_final_dan_minimal_satu_hari(): void
    {
        $this->assertTrue((new ReflectionMethod(Vehicle::class, 'hitungSewa'))->isFinal());

        $mobil = new Car('Avanza', 'L 1 A', 350000);
        $this->assertSame(1050000, $mobil->hitungSewa(3));
        $this->assertSame(350000, $mobil->hitungSewa(0));
    }

    public function test_encapsulation_setter_memvalidasi_tarif(): void
    {
        $mobil = new Car('Avanza', 'L 1 A', 350000);
        $mobil->setTarifPerHari(400000);
        $this->assertSame(400000, $mobil->getTarifPerHari());

        $this->expectException(InvalidArgumentException::class);
        $mobil->setTarifPerHari(0);
    }

    public function test_tarif_tidak_valid_ditolak_saat_constructor(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Motorcycle('Beat', 'L 2 B', -1);
    }

    public function test_plat_nomor_private_dan_hanya_bisa_dibaca_lewat_getter(): void
    {
        $this->assertTrue((new ReflectionProperty(Vehicle::class, 'platNomor'))->isPrivate());
        $this->assertSame('L 1 A', (new Car('Avanza', 'L 1 A', 350000))->getPlatNomor());
    }

    public function test_penghitung_static_bertambah_setiap_objek_dibuat(): void
    {
        $sebelum = Vehicle::jumlahDibuat();
        new Car('Avanza', 'L 1 A', 350000);
        new Motorcycle('Beat', 'L 2 B', 80000);

        $this->assertSame($sebelum + 2, Vehicle::jumlahDibuat());
    }
}
