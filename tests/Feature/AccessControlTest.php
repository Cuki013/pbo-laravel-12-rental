<?php

namespace Tests\Feature;

use Tests\DatabaseTestCase;

class AccessControlTest extends DatabaseTestCase
{
    public function test_tamu_dialihkan_ke_halaman_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/rentals')->assertRedirect('/login');
    }

    public function test_tamu_tidak_bisa_mencatat_pembayaran(): void
    {
        $this->post('/rentals/1/pembayaran', ['metode' => 'cash', 'jumlah' => 1000])
            ->assertRedirect('/login');
    }

    public function test_petugas_ditolak_di_halaman_khusus_admin(): void
    {
        $this->actingAs($this->buatUser('petugas'))->get('/vehicle-types')->assertForbidden();
    }

    public function test_admin_boleh_membuka_halaman_khusus_admin(): void
    {
        $this->actingAs($this->buatUser('admin'))->get('/vehicle-types')->assertOk();
    }

    public function test_petugas_boleh_membuka_daftar_penyewaan(): void
    {
        $this->actingAs($this->buatUser('petugas'))->get('/rentals')->assertOk();
    }
}
