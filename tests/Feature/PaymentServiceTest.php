<?php

namespace Tests\Feature;

use App\Exceptions\PaymentException;
use App\Models\Rental;
use App\Services\PaymentService;
use App\Services\RentalService;
use Tests\DatabaseTestCase;

class PaymentServiceTest extends DatabaseTestCase
{
    private PaymentService $payments;
    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->payments = app(PaymentService::class);
        $this->userId = $this->buatUser()->id;
    }

    /** Tagihan awal Rp 600.000 (2 hari x 300.000). */
    private function rental(): Rental
    {
        return app(RentalService::class)->buatSewa([
            'customer_id' => $this->buatPelanggan()->id,
            'tanggal_sewa' => '2026-01-01',
            'tanggal_kembali' => '2026-01-03',
            'vehicle_ids' => [$this->buatKendaraan('Mobil', 300000)->id],
        ], $this->userId);
    }

    public function test_bayar_tunai_sebagian_mengurangi_sisa_tagihan(): void
    {
        $rental = $this->rental();

        $payment = $this->payments->bayar($rental, 'cash', 200000, null, $this->userId);

        $this->assertSame('cash', $payment->metode);
        $this->assertStringContainsString('tunai', $payment->keterangan);
        $this->assertSame(400000, $rental->fresh()->sisaTagihan());
    }

    public function test_bayar_transfer_dengan_referensi_berhasil(): void
    {
        $rental = $this->rental();

        $payment = $this->payments->bayar($rental, 'transfer', 600000, 'TRX-777', $this->userId);

        $this->assertSame('transfer', $payment->metode);
        $this->assertSame('TRX-777', $payment->referensi);
        $this->assertSame(0, $rental->fresh()->sisaTagihan());
    }

    public function test_transfer_tanpa_referensi_ditolak_dan_tidak_tersimpan(): void
    {
        $rental = $this->rental();

        try {
            $this->payments->bayar($rental, 'transfer', 100000, null, $this->userId);
            $this->fail('PaymentException seharusnya dilempar.');
        } catch (PaymentException $e) {
            $this->assertDatabaseCount('payments', 0);
        }
    }

    public function test_jumlah_melebihi_sisa_tagihan_ditolak(): void
    {
        $rental = $this->rental();

        $this->expectException(PaymentException::class);
        $this->payments->bayar($rental, 'cash', 600001, null, $this->userId);
    }

    public function test_transaksi_yang_sudah_lunas_tidak_bisa_dibayar_lagi(): void
    {
        $rental = $this->rental();
        $this->payments->bayar($rental, 'cash', 600000, null, $this->userId);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('lunas');
        $this->payments->bayar($rental, 'cash', 1000, null, $this->userId);
    }

    public function test_denda_menambah_tagihan(): void
    {
        $rental = $this->rental();
        $rental = app(RentalService::class)->kembalikan($rental, '2026-01-05'); // telat 2 hari

        // 600.000 sewa + 900.000 denda (300.000 x 1,5 x 2)
        $this->assertSame(1500000, $rental->totalTagihan());

        $this->payments->bayar($rental, 'cash', 1500000, null, $this->userId);
        $this->assertSame(0, $rental->fresh()->sisaTagihan());
    }
}
