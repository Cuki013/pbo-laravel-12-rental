<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    /**
     * GET /api/vehicles?q=&vehicle_type_id=&status=&page=
     */
    public function index(Request $request)
    {
        $vehicles = Vehicle::with('vehicleType')
            ->when($request->query('q'), function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama', 'like', "%{$q}%")
                        ->orWhere('merk', 'like', "%{$q}%")
                        ->orWhere('plat_nomor', 'like', "%{$q}%");
                });
            })
            ->when($request->query('vehicle_type_id'), fn ($query, $type) => $query->where('vehicle_type_id', $type))
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return VehicleResource::collection($vehicles);
    }

    /**
     * POST /api/vehicles — validasi memakai VehicleRequest yang sama dengan web.
     * Status tidak bisa diisi dari luar: kendaraan baru selalu "tersedia".
     */
    public function store(VehicleRequest $request)
    {
        $vehicle = Vehicle::create($request->validated());

        return (new VehicleResource($vehicle->load('vehicleType')))
            ->response()
            ->setStatusCode(201); // 201 Created
    }

    public function show(string $id)
    {
        $vehicle = Vehicle::with('vehicleType')->findOrFail($id); // tidak ketemu -> 404

        return new VehicleResource($vehicle);
    }

    public function update(VehicleRequest $request, string $id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $vehicle->update($request->validated());

        return new VehicleResource($vehicle->load('vehicleType'));
    }

    public function destroy(string $id)
    {
        $vehicle = Vehicle::findOrFail($id);

        // Aturan bisnis sama dengan web: kendaraan yang punya riwayat sewa tidak boleh dihapus
        if ($vehicle->rentalItems()->exists()) {
            return response()->json([
                'message' => "Kendaraan \"{$vehicle->nama}\" tidak bisa dihapus karena memiliki riwayat transaksi.",
            ], 409); // 409 Conflict: request valid, tapi bertentangan dengan kondisi data
        }

        $vehicle->delete();

        return response()->json(['message' => "Kendaraan \"{$vehicle->nama}\" berhasil dihapus."]);
    }
}
