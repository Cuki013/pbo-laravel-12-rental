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
    // Materi 10 (Static): penghitung milik class, bukan milik satu objek
    private static int $jumlahDibuat = 0;

    // Materi 4 (Constructor): menyiapkan state objek saat dibuat
    public function __construct(
        protected string $nama,
        private string $platNomor,
        protected int $tarifPerHari
    ) {
        $this->setTarifPerHari($tarifPerHari);
        self::$jumlahDibuat++;
    }

    public static function jumlahDibuat(): int
    {
        return self::$jumlahDibuat;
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

    // Materi 10 (Final): rumus sewa sama untuk semua kendaraan, child class dilarang meng-override
    final public function hitungSewa(int $hari): int
    {
        return $this->tarifPerHari * max(1, $hari);
    }

    // Materi 7 (Polymorphism): tiap child class punya aturan denda sendiri
    abstract public function hitungDenda(int $hariTelat): int;

    abstract public function jenis(): string;
}
