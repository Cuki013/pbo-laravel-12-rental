<?php

namespace Tests\Unit;

use App\Traits\HasRentalPeriod;
use PHPUnit\Framework\TestCase;

class HasRentalPeriodTest extends TestCase
{
    private object $obj;

    protected function setUp(): void
    {
        parent::setUp();

        // class anonim yang memakai trait, membuktikan trait bisa dipakai class apa saja
        $this->obj = new class {
            use HasRentalPeriod;
        };
    }

    public function test_lama_hari(): void
    {
        $this->assertSame(3, $this->obj->lamaHari('2026-01-01', '2026-01-04'));
    }

    public function test_sewa_dan_kembali_di_hari_yang_sama_dihitung_satu_hari(): void
    {
        $this->assertSame(1, $this->obj->lamaHari('2026-01-01', '2026-01-01'));
    }

    public function test_hari_telat(): void
    {
        $this->assertSame(2, $this->obj->hariTelat('2026-01-03', '2026-01-05'));
    }

    public function test_tepat_waktu_atau_lebih_awal_tidak_telat(): void
    {
        $this->assertSame(0, $this->obj->hariTelat('2026-01-03', '2026-01-03'));
        $this->assertSame(0, $this->obj->hariTelat('2026-01-03', '2026-01-01'));
    }
}
