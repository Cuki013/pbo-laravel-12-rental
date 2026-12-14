<?php

namespace Tests\Unit;

use App\Domain\Vehicles\Car;
use App\Domain\Vehicles\Motorcycle;
use App\Domain\Vehicles\VehicleFactory;
use App\Models\Vehicle as VehicleModel;
use App\Models\VehicleType;
use Tests\TestCase;

/** Tidak menyentuh database: model dibuat di memori saja. */
class VehicleFactoryTest extends TestCase
{
    private function model(string $jenis, int $harga): VehicleModel
    {
        $model = new VehicleModel([
            'nama' => "Tes {$jenis}", 'plat_nomor' => 'L 1 AB', 'harga_per_hari' => $harga,
        ]);
        $model->setRelation('vehicleType', new VehicleType(['nama_jenis' => $jenis]));

        return $model;
    }

    public function test_jenis_motor_menjadi_motorcycle(): void
    {
        $this->assertInstanceOf(Motorcycle::class, VehicleFactory::fromModel($this->model('Motor', 80000)));
    }

    public function test_jenis_lain_diperlakukan_sebagai_car(): void
    {
        foreach (['Mobil', 'Pickup', 'Minibus'] as $jenis) {
            $this->assertInstanceOf(Car::class, VehicleFactory::fromModel($this->model($jenis, 300000)));
        }
    }

    public function test_tarif_bisa_ditimpa_untuk_transaksi_lama(): void
    {
        $vehicle = VehicleFactory::fromModel($this->model('Mobil', 999999), 300000);

        $this->assertSame(300000, $vehicle->getTarifPerHari());
    }
}
