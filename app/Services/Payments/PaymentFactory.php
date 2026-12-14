<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentException;
use App\Interfaces\PaymentInterface;

/** Memilih class pembayaran berdasarkan kode metode. Metode baru cukup ditambah satu baris di sini. */
class PaymentFactory
{
    public static function make(string $metode, ?string $referensi = null): PaymentInterface
    {
        return match ($metode) {
            'cash' => new CashPayment(),
            'transfer' => new TransferPayment($referensi),
            default => throw new PaymentException("Metode pembayaran tidak dikenal: {$metode}"),
        };
    }
}
