<?php

namespace App\Services;

use App\Models\Rental;
use Illuminate\Support\Facades\Log;

/**
 * Materi 4 (Constructor & Destructor):
 * - __construct menyiapkan data struk (state objek)
 * - __destruct dipanggil otomatis saat objek dilepas, di sini untuk mencatat log
 */
class RentalReceipt
{
    private array $baris;

    public function __construct(private Rental $rental)
    {
        $rental->loadMissing(['customer', 'rentalItems.vehicle', 'payments']);

        $rp = fn (int $n): string => 'Rp '.number_format($n, 0, ',', '.');

        $this->baris = [
            'STRUK '.$rental->kode(),
            'Pelanggan : '.$rental->customer->nama,
            'Periode   : '.\Carbon\Carbon::parse($rental->tanggal_sewa)->format('d/m/Y')
                .' - '.\Carbon\Carbon::parse($rental->tanggal_kembali)->format('d/m/Y'),
        ];

        foreach ($rental->rentalItems as $item) {
            $this->baris[] = '- '.$item->vehicle->nama.' ('.$item->vehicle->plat_nomor.') '.$rp((int) $item->subtotal);
        }

        $this->baris[] = 'Biaya sewa: '.$rp((int) $rental->total_harga);
        $this->baris[] = 'Denda     : '.$rp((int) $rental->denda);
        $this->baris[] = 'Dibayar   : '.$rp($rental->totalDibayar());
        $this->baris[] = 'Sisa      : '.$rp($rental->sisaTagihan());
    }

    public function render(): string
    {
        return implode("\n", $this->baris);
    }

    public function __destruct()
    {
        Log::info('Struk '.$this->rental->kode().' selesai dibuat dan dilepas dari memori.');
    }
}
