<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentException;
use App\Interfaces\PaymentInterface;

/** Materi 7 (Polymorphism): perilaku berbeda dari CashPayment, transfer wajib punya nomor referensi. */
class TransferPayment implements PaymentInterface
{
    public function __construct(private ?string $referensi)
    {
    }

    public function metode(): string
    {
        return 'transfer';
    }

    public function label(): string
    {
        return 'Transfer';
    }

    public function bayar(int $jumlah): string
    {
        if (blank($this->referensi)) {
            throw new PaymentException('Pembayaran transfer wajib mengisi nomor referensi.');
        }

        return 'Transfer Rp '.number_format($jumlah, 0, ',', '.')." (ref {$this->referensi}) tercatat.";
    }
}
