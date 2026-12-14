<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Models\Rental;
use App\Services\Payments\PaymentFactory;
use Illuminate\Support\Facades\DB;

/** Materi 13: logika pembayaran ada di service, controller hanya memanggil. */
class PaymentService
{
    public function bayar(Rental $rental, string $metode, int $jumlah, ?string $referensi, int $userId): Payment
    {
        return DB::transaction(function () use ($rental, $metode, $jumlah, $referensi, $userId) {
            // kunci baris transaksi supaya dua pembayaran tidak melewati batas tagihan bersamaan
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);

            $sisa = $rental->totalTagihan() - (int) $rental->payments()->sum('jumlah');

            if ($sisa <= 0) {
                throw new PaymentException('Transaksi ini sudah lunas.');
            }
            if ($jumlah > $sisa) {
                throw new PaymentException('Jumlah melebihi sisa tagihan (Rp '.number_format($sisa, 0, ',', '.').').');
            }

            // Polymorphism: $pembayaran bisa CashPayment atau TransferPayment
            $pembayaran = PaymentFactory::make($metode, $referensi);
            $keterangan = $pembayaran->bayar($jumlah);

            return $rental->payments()->create([
                'user_id' => $userId,
                'metode' => $pembayaran->metode(),
                'jumlah' => $jumlah,
                'referensi' => $referensi,
                'keterangan' => $keterangan,
            ]);
        });
    }
}
