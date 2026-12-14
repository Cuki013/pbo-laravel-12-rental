<?php

namespace App\Domain\Vehicles;

/**
 * Materi 6 (Inheritance): Car mewarisi Vehicle.
 * Materi 7 (Polymorphism): override hitungDenda() dengan aturan mobil.
 */
class Car extends Vehicle
{
    public const DENDA_MULTIPLIER = 1.5;

    public function hitungDenda(int $hariTelat): int
    {
        return (int) round($this->tarifPerHari * self::DENDA_MULTIPLIER * max(0, $hariTelat));
    }

    public function jenis(): string
    {
        return 'mobil';
    }
}
