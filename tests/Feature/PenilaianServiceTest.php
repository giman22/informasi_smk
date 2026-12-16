<?php

namespace Tests\Feature;

use App\Enums\JenisPenilaian;
use App\Services\PenilaianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenilaianServiceTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatDataSekolah();
    }

    private function nilai(JenisPenilaian $jenis, array $nilaiPerSiswa, string $judul = 'x'): void
    {
        $penilaian = $this->pengajaran->penilaians()->create(['jenis' => $jenis, 'judul' => $judul]);
        foreach ($nilaiPerSiswa as $siswaId => $nilai) {
            $penilaian->nilais()->create(['siswa_id' => $siswaId, 'nilai' => $nilai]);
        }
    }

    public function test_nilai_akhir_memakai_rata_rata_komponen_dan_bobot(): void
    {
        $this->pengajaran->update(['bobot_tugas' => 10, 'bobot_ulangan_harian' => 20, 'bobot_uts' => 20, 'bobot_uas' => 30, 'bobot_praktik' => 20]);
        $siswa = $this->buatSiswa('Ani');

        $this->nilai(JenisPenilaian::Tugas, [$siswa->id => 80], 'Tugas 1');
        $this->nilai(JenisPenilaian::Tugas, [$siswa->id => 100], 'Tugas 2'); // rata 90
        $this->nilai(JenisPenilaian::UlanganHarian, [$siswa->id => 70]);
        $this->nilai(JenisPenilaian::Uts, [$siswa->id => 80]);
        $this->nilai(JenisPenilaian::Uas, [$siswa->id => 60]);
        $this->nilai(JenisPenilaian::Praktik, [$siswa->id => 90]);

        // 90*10 + 70*20 + 80*20 + 60*30 + 90*20 = 7500 / 100 = 75
        $this->assertSame(75.0, app(PenilaianService::class)->nilaiAkhirSiswa($this->pengajaran->fresh(), $siswa));
    }

    public function test_komponen_tanpa_nilai_tidak_ikut_dihitung(): void
    {
        $siswa = $this->buatSiswa('Budi');
        $this->nilai(JenisPenilaian::Tugas, [$siswa->id => 80]);
        $this->nilai(JenisPenilaian::Uts, [$siswa->id => 90]);

        // Hanya tugas & UTS (bobot sama) -> (80 + 90) / 2
        $this->assertSame(85.0, app(PenilaianService::class)->nilaiAkhirSiswa($this->pengajaran, $siswa));
        $this->assertNull(app(PenilaianService::class)->nilaiAkhirSiswa($this->pengajaran, $this->buatSiswa('Kosong')));
    }

    public function test_predikat(): void
    {
        $this->assertSame('A', PenilaianService::predikat(95));
        $this->assertSame('B', PenilaianService::predikat(80));
        $this->assertSame('C', PenilaianService::predikat(75, 75));
        $this->assertSame('D', PenilaianService::predikat(74.99, 75));
        $this->assertSame('-', PenilaianService::predikat(null));
    }

    public function test_leger_memberi_ranking_berdasarkan_jumlah(): void
    {
        $a = $this->buatSiswa('A');
        $b = $this->buatSiswa('B');
        $c = $this->buatSiswa('C');
        $this->nilai(JenisPenilaian::Uas, [$a->id => 70, $b->id => 90, $c->id => null]);

        $leger = app(PenilaianService::class)->leger($this->kelas);
        $ranking = collect($leger['baris'])->mapWithKeys(fn ($r) => [$r['siswa']->nama => $r['ranking']]);

        $this->assertSame(['A' => 2, 'B' => 1, 'C' => null], $ranking->all());
    }
}
