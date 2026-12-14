<?php

namespace App\Exceptions;

use Exception;

/**
 * Materi 11 (Custom Exception): kesalahan proses bisnis pembayaran.
 * Dilempar oleh PaymentService / TransferPayment, ditangkap di PaymentController.
 */
class PaymentException extends Exception
{
}
