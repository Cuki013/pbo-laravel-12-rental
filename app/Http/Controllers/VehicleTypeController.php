<?php

namespace App\Http\Controllers;

use App\Http\Requests\VehicleTypeRequest;
use App\Models\VehicleType;

class VehicleTypeController extends Controller
{
    public function index()
    {
        // withCount -> jumlah kendaraan per jenis dihitung dalam query yang sama (tanpa N+1)
        $types = VehicleType::withCount('vehicles')->orderBy('nama_jenis')->paginate(10);

        return view('vehicle-types.index', compact('types'));
    }

    public function create()
    {
        return view('vehicle-types.create');
    }

    public function store(VehicleTypeRequest $request)
    {
        $type = VehicleType::create($request->validated());

        return redirect()->route('vehicle-types.index')
            ->with('success', "Jenis \"{$type->nama_jenis}\" berhasil ditambahkan.");
    }

    public function edit(string $id)
    {
        $type = VehicleType::findOrFail($id);

        return view('vehicle-types.edit', compact('type'));
    }

    public function update(VehicleTypeRequest $request, string $id)
    {
        $type = VehicleType::findOrFail($id);
        $type->update($request->validated());

        return redirect()->route('vehicle-types.index')
            ->with('success', "Jenis \"{$type->nama_jenis}\" berhasil diperbarui.");
    }

    public function destroy(string $id)
    {
        $type = VehicleType::findOrFail($id);

        if ($type->vehicles()->exists()) {
            return back()->with('error', "Jenis \"{$type->nama_jenis}\" masih dipakai kendaraan, tidak bisa dihapus.");
        }

        $type->delete();

        return redirect()->route('vehicle-types.index')
            ->with('success', 'Jenis kendaraan berhasil dihapus.');
    }
}
