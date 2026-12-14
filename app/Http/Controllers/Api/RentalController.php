<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RentalException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRentalRequest;
use App\Http\Requests\ReturnRentalRequest;
use App\Http\Resources\RentalResource;
use App\Models\Rental;
use App\Services\RentalService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Logika hitung harga, denda, dan perubahan status TIDAK ditulis ulang di sini.
 * Semuanya memanggil RentalService yang sama dengan RentalController web.
 */
class RentalController extends Controller
{
    public function __construct(private RentalService $service) {}

    /**
     * GET /api/rentals?status=&customer_id=&dari=&sampai=&per_page=&page=
     * dari/sampai menyaring berdasarkan tanggal sewa.
     */
    public function index(Request $request)
    {
        $today = now()->toDateString();

        $query = Rental::query()
            ->when($request->query('status'), function ($query, $status) use ($today) {
                match ($status) {
                    'disewa' => $query->where('status', 'disewa')->where('tanggal_kembali', '>=', $today),
                    'terlambat' => $query->where('status', 'disewa')->where('tanggal_kembali', '<', $today),
                    'dikembalikan' => $query->where('status', 'dikembalikan'),
                    default => null,
                };
            })
            ->when($request->query('customer_id'), fn ($query, $id) => $query->where('customer_id', $id))
            ->when($request->query('dari'), fn ($query, $dari) => $query->whereDate('tanggal_sewa', '>=', $dari))
            ->when($request->query('sampai'), fn ($query, $sampai) => $query->whereDate('tanggal_sewa', '<=', $sampai));

        // Ringkasan dihitung dari SELURUH data hasil filter, bukan hanya halaman yang sedang tampil
        $ringkasan = [
            'jumlah_transaksi' => (clone $query)->count(),
            'total_harga' => (int) (clone $query)->sum('total_harga'),
            'total_denda' => (int) (clone $query)->sum('denda'),
        ];
        $ringkasan['total_bayar'] = $ringkasan['total_harga'] + $ringkasan['total_denda'];

        // per_page dibatasi 1-100 supaya klien tidak bisa minta ribuan baris sekaligus
        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);

        $rentals = $query->with(['customer', 'user', 'rentalItems.vehicle'])
            ->orderByDesc('tanggal_sewa')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        // additional(): menambah data di luar "data" pada response collection
        return RentalResource::collection($rentals)->additional(['ringkasan' => $ringkasan]);
    }

    public function show(string $id)
    {
        $rental = Rental::with(['customer', 'user', 'rentalItems.vehicle'])->findOrFail($id);

        return new RentalResource($rental);
    }

    /**
     * POST /api/rentals
     * Kendaraan yang sedang tidak tersedia -> service melempar ValidationException -> 422.
     */
    public function store(StoreRentalRequest $request)
    {
        $data = $request->validated();

        try {
            $rental = $this->service->buatSewa($data, $data['user_id']);
        } catch (RentalException $e) {
            // RentalException diubah jadi 422 supaya respons API tetap sama seperti sebelumnya
            throw ValidationException::withMessages(['vehicle_ids' => $e->getMessage()]);
        }

        return (new RentalResource($rental->load(['customer', 'user', 'rentalItems.vehicle'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PUT /api/rentals/{id}/kembalikan
     * Body: tanggal_dikembalikan, perawatan_ids[] (opsional)
     */
    public function kembalikan(ReturnRentalRequest $request, string $rental)
    {
        $model = Rental::findOrFail($rental);

        try {
            $hasil = $this->service->kembalikan(
                $model,
                $request->validated('tanggal_dikembalikan'),
                $request->validated('perawatan_ids') ?? []
            );
        } catch (RentalException $e) {
            throw ValidationException::withMessages(['tanggal_dikembalikan' => $e->getMessage()]);
        }

        return new RentalResource($hasil->load(['customer', 'user', 'rentalItems.vehicle']));
    }
}
