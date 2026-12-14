<?php

namespace Tests\Feature;

use App\Models\Rental;
use App\Services\RentalService;
use Tests\DatabaseTestCase;

class RentalPageTest extends DatabaseTestCase
{
    /** Sewa 2 hari lalu, jatuh tempo kemarin: lama sewa 1 hari (Rp 300.000), terlambat 1 hari kalau dikembalikan hari ini. */
    private function rental(): Rental
    {
        return app(RentalService::class)->buatSewa([
            'customer_id' => $this->buatPelanggan()->id,
            'tanggal_sewa' => now()->subDays(2)->toDateString(),
            'tanggal_kembali' => now()->subDay()->toDateString(),
            'vehicle_ids' => [$this->buatKendaraan('Mobil', 300000)->id],
        ], $this->buatUser()->id);
    }

    public function test_halaman_detail_menampilkan_struk_dan_form_pembayaran(): void
    {
        $rental = $this->rental();

        $this->actingAs($this->buatUser())
            ->get(route('rentals.show', $rental->id))
            ->assertOk()
            ->assertSee('Struk')
            ->assertSee($rental->kode())
            ->assertSee('Catat Pembayaran')
            ->assertSee('Sisa tagihan');
    }

    public function test_pembayaran_tunai_lewat_form_tersimpan(): void
    {
        $rental = $this->rental();

        $this->actingAs($this->buatUser())
            ->post(route('payments.store', $rental->id), ['metode' => 'cash', 'jumlah' => 100000])
            ->assertRedirect(route('rentals.show', $rental->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('payments', ['rental_id' => $rental->id, 'metode' => 'cash', 'jumlah' => 100000]);
    }

    public function test_transfer_tanpa_referensi_ditolak_validasi(): void
    {
        $rental = $this->rental();

        $this->actingAs($this->buatUser())
            ->post(route('payments.store', $rental->id), ['metode' => 'transfer', 'jumlah' => 100000])
            ->assertSessionHasErrors('referensi');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_jumlah_melebihi_tagihan_menampilkan_pesan_error(): void
    {
        $rental = $this->rental(); // tagihan 300.000 (1 hari)

        $this->actingAs($this->buatUser())
            ->post(route('payments.store', $rental->id), ['metode' => 'cash', 'jumlah' => 9999999])
            ->assertRedirect(route('rentals.show', $rental->id))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_pengembalian_kedua_kali_menampilkan_pesan_bukan_error_server(): void
    {
        $rental = $this->rental();
        $user = $this->buatUser();
        $data = ['tanggal_dikembalikan' => now()->toDateString()];

        $this->actingAs($user)->put(route('rentals.return', $rental->id), $data)->assertSessionHas('success');
        $this->actingAs($user)->put(route('rentals.return', $rental->id), $data)->assertSessionHas('error');

        // terlambat 1 hari: 300.000 x 1,5
        $this->assertSame(450000, (int) $rental->fresh()->denda);
    }
}
