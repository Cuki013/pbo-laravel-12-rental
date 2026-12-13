<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_type_id', 'nama', 'merk', 'plat_nomor',
        'tahun', 'harga_per_hari', 'status',
    ];

    /**
     * Nilai default di sisi model. Default di migration hanya berlaku di database,
     * jadi tanpa ini $vehicle->status bernilai null tepat setelah create().
     */
    protected $attributes = [
        'status' => 'tersedia',
    ];

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function rentalItems(): HasMany
    {
        return $this->hasMany(RentalItem::class);
    }
}
