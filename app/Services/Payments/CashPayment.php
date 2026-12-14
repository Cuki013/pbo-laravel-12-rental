<?php

namespace App\Services\Payments;

use App\Interfaces\PaymentInterface;

/** Materi 7 (Polymorphism): implementasi pembayaran tunai. */
class CashPayment implements PaymentInterface
{
    public function metode(): string
    {
        return 'cash';
    }

    public function label(): string
    {
        return 'Tunai';
    }

    public function bayar(int $jumlah): string
    {
        return 'Pembayaran tunai Rp '.number_format($jumlah, 0, ',', '.').' diterima.';
    }
}
