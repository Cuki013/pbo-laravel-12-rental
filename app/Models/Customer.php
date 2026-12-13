<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama', 'nik', 'email', 'nomor_telepon', 'alamat',
    ];

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    /**
     * Dua huruf awal nama untuk avatar, contoh: "Wardi Kusmawati" -> "WK".
     */
    public function inisial(): string
    {
        return collect(explode(' ', $this->nama))
            ->filter()
            ->take(2)
            ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('');
    }
}
