<?php

namespace App\Domain\Vehicles;

/** Child class kedua dari Vehicle, dengan aturan denda berbeda dari Car. */
class Motorcycle extends Vehicle
{
    public function hitungDenda(int $hariTelat): int
    {
        return $this->tarifPerHari * max(0, $hariTelat);
    }

    public function jenis(): string
    {
        return 'motor';
    }
}
