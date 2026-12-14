<?php

namespace App\Exceptions;

/**
 * Kesalahan proses pembayaran. Turunan RentalException, jadi ikut
 * tertangkap oleh catch (RentalException $e).
 */
class PaymentException extends RentalException
{
}
