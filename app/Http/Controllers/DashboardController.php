<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Dashboard TIDAK query database langsung, tapi mengambil data dari REST API sendiri
 * (/api/stats dan /api/rentals) lewat HTTP Client Laravel.
 */
class DashboardController extends Controller
{
    public function index()
    {
        $stats = $this->ambil('/api/stats');
        $terlambat = $this->ambil('/api/rentals', ['status' => 'terlambat', 'per_page' => 5]);

        return view('dashboard', [
            'stats' => $stats,
            'terlambat' => $terlambat['data'] ?? [],
            'apiError' => $stats === null,
        ]);
    }

    /**
     * GET ke server API internal. Mengembalikan array hasil JSON, atau null kalau gagal.
     */
    private function ambil(string $path, array $query = []): ?array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(5)
                ->get(config('services.internal_api.base_url').$path, $query);

            return $response->successful() ? $response->json() : null;
        } catch (ConnectionException $e) {
            // Server API (port 8011) belum dinyalakan: halaman tetap tampil dengan pesan peringatan
            return null;
        }
    }
}
