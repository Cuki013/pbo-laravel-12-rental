<?php

namespace App\Http\Controllers;

use App\Http\Requests\VehicleRequest;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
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
            ->when($request->query('type'), fn ($query, $type) => $query->where('vehicle_type_id', $type))
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        // Ringkasan jumlah per status, satu query GROUP BY
        $summary = Vehicle::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $types = VehicleType::orderBy('nama_jenis')->get();

        return view('vehicles.index', compact('vehicles', 'summary', 'types'));
    }

    public function create()
    {
        $types = VehicleType::orderBy('nama_jenis')->get();

        return view('vehicles.create', compact('types'));
    }

    public function store(VehicleRequest $request)
    {
        $vehicle = Vehicle::create($request->validated());

        return redirect()->route('vehicles.index')
            ->with('success', "Kendaraan \"{$vehicle->nama}\" ({$vehicle->plat_nomor}) berhasil ditambahkan.");
    }

    public function show(string $id)
    {
        $vehicle = Vehicle::with(['vehicleType', 'rentalItems.rental.customer'])->findOrFail($id);

        return view('vehicles.show', compact('vehicle'));
    }

    public function edit(string $id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $types = VehicleType::orderBy('nama_jenis')->get();

        return view('vehicles.edit', compact('vehicle', 'types'));
    }

    public function update(VehicleRequest $request, string $id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $vehicle->update($request->validated());

        return redirect()->route('vehicles.index')
            ->with('success', "Kendaraan \"{$vehicle->nama}\" berhasil diperbarui.");
    }

    /**
     * Pindah status tersedia <-> perawatan.
     *
     * Alur status kendaraan:
     *   tersedia  --(sewa)-->         disewa
     *   disewa    --(dikembalikan)--> tersedia / perawatan
     *   tersedia  --(tombol ini)-->   perawatan
     *   perawatan --(tombol ini)-->   tersedia
     */
    public function toggleMaintenance(string $id)
    {
        $vehicle = Vehicle::findOrFail($id);

        if ($vehicle->status === 'disewa') {
            return back()->with('error', "\"{$vehicle->nama}\" sedang disewa. Status akan berubah saat kendaraan dikembalikan.");
        }

        $kePerawatan = $vehicle->status === 'tersedia';
        $vehicle->update(['status' => $kePerawatan ? 'perawatan' : 'tersedia']);

        return back()->with('success', $kePerawatan
            ? "\"{$vehicle->nama}\" ({$vehicle->plat_nomor}) masuk perawatan dan tidak bisa disewa sementara."
            : "\"{$vehicle->nama}\" ({$vehicle->plat_nomor}) selesai perawatan dan siap disewa lagi.");
    }

    public function destroy(string $id)
    {
        $vehicle = Vehicle::findOrFail($id);

        if ($vehicle->rentalItems()->exists()) {
            return back()->with('error', "\"{$vehicle->nama}\" sudah punya riwayat sewa, tidak bisa dihapus. Ubah statusnya ke Perawatan kalau tidak ingin disewakan lagi.");
        }

        $vehicle->delete();

        return redirect()->route('vehicles.index')
            ->with('success', 'Kendaraan berhasil dihapus.');
    }
}
