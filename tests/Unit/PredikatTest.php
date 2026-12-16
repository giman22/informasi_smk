<?php

namespace Tests\Unit;

use App\Enums\JenisPenilaian;
use App\Services\PenilaianService;
use PHPUnit\Framework\TestCase;

class PredikatTest extends TestCase
{
    public function test_predikat_mengikuti_kkm(): void
    {
        $this->assertSame('A', PenilaianService::predikat(90));
        $this->assertSame('B', PenilaianService::predikat(89.99));
        $this->assertSame('C', PenilaianService::predikat(70, 70));
        $this->assertSame('D', PenilaianService::predikat(69.5, 70));
    }

    public function test_kolom_bobot_sesuai_jenis_penilaian(): void
    {
        $this->assertSame('bobot_ulangan_harian', JenisPenilaian::UlanganHarian->kolomBobot());
        $this->assertSame('bobot_uas', JenisPenilaian::Uas->kolomBobot());
    }
}
