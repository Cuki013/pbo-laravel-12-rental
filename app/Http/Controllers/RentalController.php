<?php

namespace App\Http\Controllers;

use App\Exceptions\RentalException;
use App\Http\Requests\RentalRequest;
use App\Http\Requests\ReturnRentalRequest;
use App\Models\Customer;
use App\Models\Rental;
use App\Models\Vehicle;
use App\Services\RentalReceipt;
use App\Services\RentalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RentalController extends Controller
{
    public function __construct(private RentalService $service)
    {
    }

    public function index(Request $request)
    {
        $today = now()->toDateString();

        $rentals = Rental::with(['customer', 'user', 'rentalItems.vehicle'])
            ->when($request->query('q'), function ($query, $q) {
                $query->whereHas('customer', fn ($sub) => $sub->where('nama', 'like', "%{$q}%"));
            })
            ->when($request->query('status'), function ($query, $status) use ($today) {
                match ($status) {
                    'terlambat' => $query->where('status', 'disewa')->where('tanggal_kembali', '<', $today),
                    'disewa' => $query->where('status', 'disewa')->where('tanggal_kembali', '>=', $today),
                    default => $query->where('status', $status),
                };
            })
            ->orderByRaw("status = 'disewa' desc")
            ->orderByDesc('tanggal_sewa')
            ->paginate(10)
            ->withQueryString();

        $summary = [
            'aktif' => Rental::where('status', 'disewa')->where('tanggal_kembali', '>=', $today)->count(),
            'terlambat' => Rental::where('status', 'disewa')->where('tanggal_kembali', '<', $today)->count(),
            'selesai' => Rental::where('status', 'dikembalikan')->count(),
            'pendapatan' => (int) Rental::where('status', 'dikembalikan')->sum(DB::raw('total_harga + denda')),
        ];

        return view('rentals.index', compact('rentals', 'summary'));
    }

    public function create()
    {
        $customers = Customer::orderBy('nama')->get();
        $vehicles = Vehicle::with('vehicleType')->where('status', 'tersedia')->orderBy('nama')->get();

        return view('rentals.create', compact('customers', 'vehicles'));
    }

    public function store(RentalRequest $request)
    {
        try {
            $rental = $this->service->buatSewa($request->validated(), auth()->id());
        } catch (RentalException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('rentals.show', $rental->id)
            ->with('success', 'Transaksi sewa berhasil dibuat.');
    }

    public function show(string $id)
    {
        $rental = Rental::with(['customer', 'user', 'rentalItems.vehicle.vehicleType', 'payments.user'])->findOrFail($id);
        $lamaHari = $this->service->lamaHari($rental->tanggal_sewa, $rental->tanggal_kembali);

        $struk = (new RentalReceipt($rental))->render();

        return view('rentals.show', compact('rental', 'lamaHari', 'struk'));
    }

    public function returnForm(string $id)
    {
        $rental = Rental::with(['customer', 'rentalItems.vehicle'])->findOrFail($id);

        if ($rental->status !== 'disewa') {
            return redirect()->route('rentals.show', $rental->id)
                ->with('error', 'Transaksi ini sudah dikembalikan.');
        }

        $hariIni = now()->toDateString();
        $denda = $this->service->hitungDenda($rental, $hariIni);

        // denda untuk 1 hari keterlambatan, dipakai pratinjau di browser
        $besok = \Carbon\Carbon::parse($rental->tanggal_kembali)->addDay()->toDateString();
        $dendaPerHari = $this->service->hitungDenda($rental, $besok)['denda'];

        return view('rentals.return', compact('rental', 'hariIni', 'denda', 'dendaPerHari'));
    }

    public function processReturn(ReturnRentalRequest $request, string $id)
    {
        $rental = Rental::findOrFail($id);

        try {
            $rental = $this->service->kembalikan(
                $rental,
                $request->validated('tanggal_dikembalikan'),
                $request->validated('perawatan_ids') ?? [],
            );
        } catch (RentalException $e) {
            return redirect()->route('rentals.show', $rental->id)->with('error', $e->getMessage());
        }

        $pesan = 'Pengembalian berhasil diproses.';
        if ($rental->denda > 0) {
            $pesan .= ' Denda keterlambatan Rp '.number_format($rental->denda, 0, ',', '.').'.';
        }

        return redirect()->route('rentals.show', $rental->id)->with('success', $pesan);
    }
}
