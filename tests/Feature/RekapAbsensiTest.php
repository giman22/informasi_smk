<?php

namespace Tests\Feature;

use App\Services\RekapAbsensiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapAbsensiTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    public function test_rekap_menghitung_status_dalam_rentang_tanggal(): void
    {
        $this->buatDataSekolah();
        $siswa = $this->buatSiswa('Ani');

        foreach ([['2026-12-01', 'H'], ['2026-12-02', 'S'], ['2026-12-03', 'A'], ['2026-12-04', 'H'], ['2026-11-30', 'A']] as [$tanggal, $status]) {
            $this->pengajaran->pertemuans()->create(['tanggal' => $tanggal])
                ->absensis()->create(['siswa_id' => $siswa->id, 'status' => $status]);
        }

        $rekap = app(RekapAbsensiService::class)->rekapKelas($this->kelas, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'));

        $this->assertSame(2, $rekap[0]['H']);
        $this->assertSame(1, $rekap[0]['S']);
        $this->assertSame(0, $rekap[0]['I']);
        $this->assertSame(1, $rekap[0]['A']);
        $this->assertSame(4, $rekap[0]['total']);
        $this->assertSame(50.0, $rekap[0]['persen_hadir']);
    }

    public function test_rentang_semester_default_dari_nama_tahun_ajaran(): void
    {
        $this->buatDataSekolah();
        [$dari, $sampai] = $this->ta->rentang();

        $this->assertSame('2026-07-01', $dari->toDateString());
        $this->assertSame('2026-12-31', $sampai->toDateString());
    }
}
