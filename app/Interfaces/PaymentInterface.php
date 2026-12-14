<?php

namespace App\Interfaces;

/**
 * Materi 9 (Interface): kontrak perilaku untuk semua metode pembayaran.
 * Class yang ingin jadi metode pembayaran wajib mengimplementasikan 3 method ini.
 */
interface PaymentInterface
{
    /** Kode metode yang disimpan di database (cash / transfer). */
    public function metode(): string;

    /** Nama untuk ditampilkan ke pengguna. */
    public function label(): string;

    /** Memproses pembayaran, mengembalikan pesan hasil. */
    public function bayar(int $jumlah): string;
}
