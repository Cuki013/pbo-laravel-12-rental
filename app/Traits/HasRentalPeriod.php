<?php

namespace App\Traits;

use Carbon\Carbon;
use DateTimeInterface;

/**
 * Materi 10 (Trait): perilaku reusable untuk menghitung periode sewa.
 * Dipakai oleh RentalService, dan bisa dipakai class lain tanpa menyalin kode.
 */
trait HasRentalPeriod
{
    /**
     * Lama sewa dalam hari. Sewa dan kembali di hari yang sama tetap dihitung 1 hari.
     */
    public function lamaHari(string|DateTimeInterface $tanggalSewa, string|DateTimeInterface $tanggalKembali): int
    {
        $hari = (int) Carbon::parse($tanggalSewa)->diffInDays(Carbon::parse($tanggalKembali), true);

        return max(1, $hari);
    }

    /**
     * Jumlah hari terlambat; 0 kalau dikembalikan tepat waktu atau lebih awal.
     */
    public function hariTelat(string|DateTimeInterface $jatuhTempo, string|DateTimeInterface $dikembalikan): int
    {
        $jatuhTempo = Carbon::parse($jatuhTempo)->startOfDay();
        $dikembalikan = Carbon::parse($dikembalikan)->startOfDay();

        return $dikembalikan->greaterThan($jatuhTempo)
            ? (int) $jatuhTempo->diffInDays($dikembalikan, true)
            : 0;
    }
}
