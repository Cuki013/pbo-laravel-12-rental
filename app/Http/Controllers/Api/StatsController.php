<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Rental;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

/**
 * GET /api/stats — angka ringkasan untuk dashboard.
 * Tidak memakai API Resource karena bentuknya bukan satu model, tapi gabungan hitungan.
 */
class StatsController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        // Jumlah kendaraan per status dalam satu query GROUP BY
        $perStatus = Vehicle::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $selesai = Rental::where('status', 'dikembalikan');

        // Pendapatan 6 bulan terakhir (berdasarkan tanggal dikembalikan)
        $awal = now()->subMonths(5)->startOfMonth();
        $perBulan = Rental::where('status', 'dikembalikan')
            ->whereDate('tanggal_dikembalikan', '>=', $awal)
            ->get(['tanggal_dikembalikan', 'total_harga', 'denda'])
            ->groupBy(fn ($r) => substr($r->tanggal_dikembalikan, 0, 7)); // "2026-11"

        $pendapatanBulanan = collect(range(0, 5))->map(function ($i) use ($awal, $perBulan) {
            $bulan = $awal->copy()->addMonths($i);
            $key = $bulan->format('Y-m');

            return [
                'bulan' => $key,
                'label' => $bulan->locale('id')->translatedFormat('M Y'),
                'total' => (int) ($perBulan[$key] ?? collect())->sum(fn ($r) => $r->total_harga + $r->denda),
            ];
        });

        $terpopuler = Vehicle::withCount('rentalItems')
            ->orderByDesc('rental_items_count')
            ->take(5)
            ->get()
            ->map(fn ($v) => [
                'id' => $v->id,
                'nama' => $v->nama,
                'plat_nomor' => $v->plat_nomor,
                'jumlah_disewa' => $v->rental_items_count,
            ]);

        return response()->json([
            'kendaraan' => [
                'total' => (int) $perStatus->sum(),
                'tersedia' => (int) ($perStatus['tersedia'] ?? 0),
                'disewa' => (int) ($perStatus['disewa'] ?? 0),
                'perawatan' => (int) ($perStatus['perawatan'] ?? 0),
            ],
            'transaksi' => [
                'aktif' => Rental::where('status', 'disewa')->where('tanggal_kembali', '>=', $today)->count(),
                'terlambat' => Rental::where('status', 'disewa')->where('tanggal_kembali', '<', $today)->count(),
                'selesai' => (clone $selesai)->count(),
            ],
            'pendapatan' => [
                'total' => (int) (clone $selesai)->sum(DB::raw('total_harga + denda')),
                'denda' => (int) (clone $selesai)->sum('denda'),
                'bulan_ini' => (int) (clone $selesai)
                    ->whereYear('tanggal_dikembalikan', now()->year)
                    ->whereMonth('tanggal_dikembalikan', now()->month)
                    ->sum(DB::raw('total_harga + denda')),
            ],
            'pendapatan_bulanan' => $pendapatanBulanan,
            'kendaraan_terpopuler' => $terpopuler,
        ]);
    }
}
