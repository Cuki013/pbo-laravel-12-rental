<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::withCount('rentals')
            ->when($request->query('q'), function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama', 'like', "%{$q}%")
                        ->orWhere('nik', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('nomor_telepon', 'like', "%{$q}%");
                });
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(CustomerRequest $request)
    {
        $customer = Customer::create($request->validated());

        return redirect()->route('customers.index')
            ->with('success', "Pelanggan \"{$customer->nama}\" berhasil ditambahkan.");
    }

    public function show(string $id)
    {
        // Riwayat sewa terbaru di atas, lengkap dengan kendaraan & petugas (eager loading bersarang)
        $customer = Customer::with([
            'rentals' => fn ($query) => $query->orderByDesc('tanggal_sewa'),
            'rentals.rentalItems.vehicle',
            'rentals.user',
        ])->findOrFail($id);

        $stats = [
            'transaksi' => $customer->rentals->count(),
            'aktif' => $customer->rentals->where('status', 'disewa')->count(),
            'pembayaran' => $customer->rentals->sum(fn ($rental) => $rental->total_harga + $rental->denda),
        ];

        return view('customers.show', compact('customer', 'stats'));
    }

    public function edit(string $id)
    {
        $customer = Customer::findOrFail($id);

        return view('customers.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, string $id)
    {
        $customer = Customer::findOrFail($id);
        $customer->update($request->validated());

        return redirect()->route('customers.index')
            ->with('success', "Data \"{$customer->nama}\" berhasil diperbarui.");
    }

    public function destroy(string $id)
    {
        $customer = Customer::findOrFail($id);

        if ($customer->rentals()->exists()) {
            return back()->with('error', "\"{$customer->nama}\" sudah punya riwayat transaksi, tidak bisa dihapus.");
        }

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Pelanggan berhasil dihapus.');
    }
}
