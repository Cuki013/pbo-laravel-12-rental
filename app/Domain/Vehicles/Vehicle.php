<?php

namespace App\Domain\Vehicles;

use InvalidArgumentException;

/**
 * Materi 8 (Abstraction): abstract class, tidak bisa di-new langsung.
 * Materi 5 (Encapsulation): $platNomor private, $nama & $tarifPerHari protected,
 * diakses lewat getter/setter.
 */
abstract class Vehicle
{
    // Materi 4 (Constructor): menyiapkan state objek saat dibuat
    public function __construct(
        protected string $nama,
        private string $platNomor,
        protected int $tarifPerHari
    ) {
        $this->setTarifPerHari($tarifPerHari);
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getPlatNomor(): string
    {
        return $this->platNomor;
    }

    public function getTarifPerHari(): int
    {
        return $this->tarifPerHari;
    }

    public function setTarifPerHari(int $tarif): void
    {
        if ($tarif <= 0) {
            throw new InvalidArgumentException('Tarif per hari harus lebih dari 0.');
        }

        $this->tarifPerHari = $tarif;
    }

    // Materi 3 (Method): proses bisnis, sama untuk semua jenis kendaraan
    public function hitungSewa(int $hari): int
    {
        return $this->tarifPerHari * max(1, $hari);
    }

    // Materi 7 (Polymorphism): tiap child class punya aturan denda sendiri
    abstract public function hitungDenda(int $hariTelat): int;

    abstract public function jenis(): string;
}
