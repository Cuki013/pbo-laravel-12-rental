<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rental extends Model
{
    protected $fillable = [
        'customer_id', 'user_id', 'tanggal_sewa', 'tanggal_kembali',
        'tanggal_dikembalikan', 'total_harga', 'denda', 'status',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rentalItems(): HasMany
    {
        return $this->hasMany(RentalItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function totalTagihan(): int
    {
        return (int) ($this->total_harga + $this->denda);
    }

    public function totalDibayar(): int
    {
        return (int) $this->payments->sum('jumlah');
    }

    public function sisaTagihan(): int
    {
        return max(0, $this->totalTagihan() - $this->totalDibayar());
    }

    /**
     * Status untuk ditampilkan: 'terlambat' kalau masih disewa tapi sudah lewat tanggal kembali.
     */
    public function statusTampil(): string
    {
        if ($this->status === 'disewa' && now()->startOfDay()->gt($this->tanggal_kembali)) {
            return 'terlambat';
        }

        return $this->status;
    }

    /**
     * Kode transaksi untuk ditampilkan, contoh: RNT-0007.
     */
    public function kode(): string
    {
        return 'RNT-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }
}
