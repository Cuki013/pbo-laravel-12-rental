<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;

/**
 * Laporan transaksi, datanya diambil dari GET /api/rentals.
 */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'status' => ['nullable', 'in:disewa,terlambat,dikembalikan'],
        ], [
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $body = null;

        try {
            $response = Http::acceptJson()->timeout(5)->get(
                config('services.internal_api.base_url').'/api/rentals',
                array_filter($filter) + ['per_page' => 25, 'page' => $request->query('page', 1)]
            );

            $body = $response->successful() ? $response->json() : null;
        } catch (ConnectionException $e) {
            // Server API belum dinyalakan
        }

        // Data dari API berupa array biasa. Dibungkus LengthAwarePaginator supaya
        // tetap bisa memakai {{ $rentals->links() }} dan tampilan pagination yang sama.
        $rentals = new LengthAwarePaginator(
            $body['data'] ?? [],
            $body['meta']['total'] ?? 0,
            $body['meta']['per_page'] ?? 25,
            $body['meta']['current_page'] ?? 1,
            ['path' => route('reports.index'), 'query' => $request->query()]
        );

        return view('reports.index', [
            'rentals' => $rentals,
            'ringkasan' => $body['ringkasan'] ?? null,
            'filter' => $filter,
            'apiError' => $body === null,
        ]);
    }
}
