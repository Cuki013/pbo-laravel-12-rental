<?php

namespace Tests\Unit;

use App\Exceptions\PaymentException;
use App\Exceptions\RentalException;
use App\Interfaces\PaymentInterface;
use App\Services\Payments\CashPayment;
use App\Services\Payments\PaymentFactory;
use App\Services\Payments\TransferPayment;
use PHPUnit\Framework\TestCase;

class PaymentTest extends TestCase
{
    public function test_cash_dan_transfer_mengimplementasikan_interface(): void
    {
        $this->assertInstanceOf(PaymentInterface::class, new CashPayment());
        $this->assertInstanceOf(PaymentInterface::class, new TransferPayment('TRX-1'));
    }

    public function test_polymorphism_bayar_menghasilkan_pesan_berbeda(): void
    {
        $cash = PaymentFactory::make('cash');
        $transfer = PaymentFactory::make('transfer', 'TRX-123');

        $this->assertStringContainsString('tunai', $cash->bayar(150000));
        $this->assertStringContainsString('TRX-123', $transfer->bayar(150000));
        $this->assertSame('cash', $cash->metode());
        $this->assertSame('transfer', $transfer->metode());
    }

    public function test_factory_mengembalikan_class_yang_sesuai(): void
    {
        $this->assertInstanceOf(CashPayment::class, PaymentFactory::make('cash'));
        $this->assertInstanceOf(TransferPayment::class, PaymentFactory::make('transfer', 'X'));
    }

    public function test_transfer_tanpa_referensi_melempar_exception(): void
    {
        $this->expectException(PaymentException::class);
        PaymentFactory::make('transfer', null)->bayar(1000);
    }

    public function test_metode_tidak_dikenal_melempar_exception(): void
    {
        $this->expectException(PaymentException::class);
        PaymentFactory::make('qris');
    }

    public function test_payment_exception_adalah_turunan_rental_exception(): void
    {
        $this->assertInstanceOf(RentalException::class, new PaymentException('x'));
    }
}
