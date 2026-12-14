<?php

namespace App\Exceptions;

/** Dilempar saat kendaraan yang dipilih sedang disewa atau dalam perawatan. */
class VehicleNotAvailableException extends RentalException
{
    public function __construct(string $daftarNama)
    {
        parent::__construct("Kendaraan berikut sudah tidak tersedia: {$daftarNama}.");
    }
}
