<?php

namespace Tests\Feature;

use App\Exceptions\RentalAlreadyReturnedException;
use App\Exceptions\VehicleNotAvailableException;
use App\Models\Rental;
use App\Models\Vehicle;
use App\Services\RentalService;
use Tests\DatabaseTestCase;

class RentalServiceTest extends DatabaseTestCase
{
    private RentalService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RentalService::class);
    }

    /** Sewa 1-3 Januari 2026 (2 hari), jatuh tempo 3 Januari. */
    private function sewa(Vehicle ...$vehicles): Rental
    {
        return $this->service->buatSewa([
            'customer_id' => $this->buatPelanggan()->id,
            'tanggal_sewa' => '2026-01-01',
            'tanggal_kembali' => '2026-01-03',
            'vehicle_ids' => collect($vehicles)->pluck('id')->all(),
        ], $this->buatUser()->id);
    }

    public function test_buat_sewa_menghitung_total_dan_mengubah_status_kendaraan(): void
    {
        $mobil = $this->buatKendaraan('Mobil', 300000);

        $rental = $this->sewa($mobil);

        $this->assertSame(600000, (int) $rental->total_harga); // 2 hari x 300.000
        $this->assertSame('disewa', $rental->status);
        $this->assertCount(1, $rental->rentalItems);
        $this->assertSame('disewa', $mobil->fresh()->status);
    }

    public function test_pengembalian_tepat_waktu_tanpa_denda(): void
    {
        $mobil = $this->buatKendaraan('Mobil', 300000);
        $rental = $this->sewa($mobil);

        $hasil = $this->service->kembalikan($rental, '2026-01-03');

        $this->assertSame(0, (int) $hasil->denda);
        $this->assertSame('dikembalikan', $hasil->status);
        $this->assertSame('tersedia', $mobil->fresh()->status);
    }

    public function test_denda_mobil_1_5x_dan_motor_1x_tarif_harian(): void
    {
        $mobil = $this->buatKendaraan('Mobil', 300000);
        $motor = $this->buatKendaraan('Motor', 100000);

        // terlambat 2 hari (jatuh tempo 3 Jan, kembali 5 Jan)
        $dendaMobil = $this->service->kembalikan($this->sewa($mobil), '2026-01-05')->denda;
        $dendaMotor = $this->service->kembalikan($this->sewa($motor), '2026-01-05')->denda;

        $this->assertSame(900000, (int) $dendaMobil); // 300.000 x 1,5 x 2
        $this->assertSame(200000, (int) $dendaMotor); // 100.000 x 1 x 2
    }

    public function test_satu_transaksi_berisi_mobil_dan_motor_dendanya_dijumlahkan(): void
    {
        $mobil = $this->buatKendaraan('Mobil', 300000);
        $motor = $this->buatKendaraan('Motor', 100000);

        $hasil = $this->service->kembalikan($this->sewa($mobil, $motor), '2026-01-05');

        $this->assertSame(1100000, (int) $hasil->denda);
    }

    public function test_denda_memakai_harga_saat_transaksi_bukan_harga_terbaru(): void
    {
        $mobil = $this->buatKendaraan('Mobil', 300000);
        $rental = $this->sewa($mobil);

        $mobil->update(['harga_per_hari' => 999999]); // harga naik setelah transaksi

        $this->assertSame(900000, (int) $this->service->kembalikan($rental, '2026-01-05')->denda);
    }

    public function test_kendaraan_yang_sedang_disewa_tidak_bisa_disewa_lagi(): void
    {
        $mobil = $this->buatKendaraan('Mobil');
        $this->sewa($mobil);

        $this->expectException(VehicleNotAvailableException::class);
        $this->expectExceptionMessage($mobil->nama);
        $this->sewa($mobil->fresh());
    }

    public function test_pengembalian_dua_kali_melempar_exception(): void
    {
        $rental = $this->sewa($this->buatKendaraan());
        $this->service->kembalikan($rental, '2026-01-03');

        $this->expectException(RentalAlreadyReturnedException::class);
        $this->service->kembalikan($rental->fresh(), '2026-01-03');
    }

    public function test_kendaraan_yang_dipilih_perawatan_berstatus_perawatan(): void
    {
        $mobil = $this->buatKendaraan();
        $rental = $this->sewa($mobil);

        $this->service->kembalikan($rental, '2026-01-03', [$mobil->id]);

        $this->assertSame('perawatan', $mobil->fresh()->status);
    }
}
