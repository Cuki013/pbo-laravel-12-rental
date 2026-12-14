<?php

namespace App\Exceptions;

/** Dilempar saat transaksi yang sudah dikembalikan diproses lagi. */
class RentalAlreadyReturnedException extends RentalException
{
    public function __construct()
    {
        parent::__construct('Transaksi ini sudah dikembalikan sebelumnya.');
    }
}
