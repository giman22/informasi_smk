<?php

namespace Tests\Feature;

use App\Enums\JenisPenilaian;
use App\Filament\Pages\LaporanPengisian;
use App\Models\Guru;
use App\Models\Mapel;
use App\Models\NilaiRapor;
use App\Models\Pengajaran;
use App\Models\Penilaian;
use App\Models\Pertemuan;
use App\Models\User;
use App\Services\LaporanPengisianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LaporanPengisianTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatDataSekolah();
    }

    public function test_persentase_dan_status_pengisian(): void
    {
        $ani = $this->buatSiswa('Ani');
        $budi = $this->buatSiswa('Budi');
        // Hanya nilai harian dan UTS keterampilan yang dipakai; UTS 100% PG sehingga esai tidak dihitung.
        $this->pengajaran->update(['persen_pg' => 100, 'bobot_nh' => 50, 'bobot_uts_p' => 25, 'bobot_uts_k' => 25, 'bobot_uas_p' => 0, 'bobot_uas_k' => 0]);

        $uh = Penilaian::create(['pengajaran_id' => $this->pengajaran->id, 'jenis' => JenisPenilaian::UlanganHarian, 'judul' => 'UH 1']);
        $uh->nilais()->create(['siswa_id' => $ani->id, 'nilai' => 80]);
        $uts = Penilaian::create(['pengajaran_id' => $this->pengajaran->id, 'jenis' => JenisPenilaian::Uts, 'judul' => 'UTS CBT']);
        $uts->nilais()->create(['siswa_id' => $ani->id, 'nilai' => 70]);
        NilaiRapor::create(['pengajaran_id' => $this->pengajaran->id, 'siswa_id' => $budi->id, 'nh' => 85, 'uts_keterampilan' => 90]);

        $pertemuan = Pertemuan::create(['pengajaran_id' => $this->pengajaran->id, 'tanggal' => '2026-12-01']);
        $pertemuan->absensis()->create(['siswa_id' => $ani->id, 'status' => 'H']);

        // Pengajaran kedua tanpa isian sama sekali.
        $guru2 = Guru::create(['nama' => 'Bu Sari']);
        $ipa = Mapel::create(['kode' => 'IPA', 'nama' => 'IPA', 'kkm' => 75]);
        Pengajaran::create(['guru_id' => $guru2->id, 'mapel_id' => $ipa->id, 'kelas_id' => $this->kelas->id]);

        $hasil = app(LaporanPengisianService::class)->laporan(['tahun_ajaran_id' => $this->ta->id]);
        $mtk = collect($hasil['baris'])->firstWhere('mapel', 'Matematika');

        $this->assertSame(['terisi' => 2, 'total' => 2], $mtk['kolom']['nh']);
        $this->assertSame(['terisi' => 1, 'total' => 2], $mtk['kolom']['uts_k']);
        $this->assertNull($mtk['kolom']['uts_esai']);
        $this->assertNull($mtk['kolom']['uas_k']);
        $this->assertSame(['terisi' => 1, 'total' => 2], $mtk['pg']['uts_pg']);
        $this->assertEquals(75.0, $mtk['persen']);
        $this->assertSame('sebagian', $mtk['status']);
        $this->assertSame(['UTS keterampilan'], $mtk['kurang']);
        $this->assertSame(1, $mtk['pertemuan']);
        $this->assertSame(1, $mtk['pertemuan_belum_lengkap']);

        $ipaRow = collect($hasil['baris'])->firstWhere('mapel', 'IPA');
        $this->assertSame('belum', $ipaRow['status']);
        $this->assertEquals(0.0, $ipaRow['persen']);

        $this->assertSame(1, $hasil['ringkasan']['sebagian']);
        $this->assertSame(1, $hasil['ringkasan']['belum']);

        $filter = app(LaporanPengisianService::class)->laporan(['guru_id' => $guru2->id]);
        $this->assertCount(1, $filter['baris']);
        $this->assertCount(0, app(LaporanPengisianService::class)->laporan(['status' => 'lengkap'])['baris']);
        $this->assertCount(2, app(LaporanPengisianService::class)->laporan(['status' => 'belum_lengkap'])['baris']);
    }

    public function test_halaman_hanya_admin_dan_bisa_diekspor(): void
    {
        $this->buatSiswa('Ani');
        $this->actingAs($this->guruUser);
        $this->get('/admin/laporan-pengisian')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/laporan-pengisian')->assertOk()->assertSee('Matematika');

        Livewire::test(LaporanPengisian::class)
            ->set('data.status', 'belum')
            ->assertSee('Matematika')
            ->callAction('excel')
            ->assertFileDownloaded();
    }
}
