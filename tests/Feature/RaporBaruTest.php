<?php

namespace Tests\Feature;

use App\Enums\JenisPenilaian;
use App\Filament\Pages\CatatanWaliPage;
use App\Filament\Pages\EkskulSiswaPage;
use App\Filament\Pages\KehadiranRaporPage;
use App\Filament\Pages\NilaiRaporPage;
use App\Models\CatatanRapor;
use App\Models\Ekskul;
use App\Models\EkskulSiswa;
use App\Models\KehadiranRapor;
use App\Models\NilaiRapor;
use App\Models\Penilaian;
use App\Models\User;
use App\Services\PenilaianService;
use App\Services\RaporService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RaporBaruTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatDataSekolah();
    }

    private function nilai($siswa, JenisPenilaian $jenis, float $n): void
    {
        $p = Penilaian::create(['pengajaran_id' => $this->pengajaran->id, 'jenis' => $jenis, 'judul' => $jenis->value, 'tanggal' => '2026-12-01']);
        $p->nilais()->create(['siswa_id' => $siswa->id, 'nilai' => $n]);
    }

    public function test_pengetahuan_gabungan_pg_dan_esai_sesuai_persen(): void
    {
        $this->assertSame(82.0, RaporService::pengetahuan(80, 90, 80));
        $this->assertSame(80.0, RaporService::pengetahuan(80, null, 70));
        $this->assertNull(RaporService::pengetahuan(null, 90, 70));
        $this->assertSame(90.0, RaporService::pengetahuan(null, 90, 0));
        $this->assertSame(80.0, RaporService::pengetahuan(80, 10, 100));
        $this->assertNull(RaporService::pengetahuan(null, null, 70));
    }

    public function test_nilai_akhir_dan_keterangan_remedial(): void
    {
        $ani = $this->buatSiswa('Ani');
        $this->pengajaran->update(['persen_pg' => 70, 'bobot_nh' => 30, 'bobot_uts_p' => 15, 'bobot_uts_k' => 10, 'bobot_uas_p' => 30, 'bobot_uas_k' => 15]);
        $this->nilai($ani, JenisPenilaian::UlanganHarian, 80);
        $this->nilai($ani, JenisPenilaian::Uts, 60);   // PG CBT
        NilaiRapor::create(['pengajaran_id' => $this->pengajaran->id, 'siswa_id' => $ani->id, 'uts_esai' => 70, 'uts_keterampilan' => 85]);

        $b = app(RaporService::class)->barisPengajaran($this->pengajaran->fresh('mapel'), [$ani->id])[$ani->id];

        $this->assertEquals(63.0, $b['kolom']['uts_p']);   // 60*0.7 + 70*0.3
        // (80*30 + 63*15 + 85*10) / 55 = 76,27: nilai akhir tuntas, jadi tidak wajib remedial.
        $this->assertEquals(round((80 * 30 + 63 * 15 + 85 * 10) / 55, 2), $b['nilai_akhir']);
        $this->assertFalse($b['wajib_remedial']);
        $this->assertFalse($b['remedial']);
        $this->assertTrue($b['rekomendasi']);
        $this->assertStringStartsWith('Tuntas. Rekomendasi:', $b['keterangan']);
        $this->assertStringContainsString('perbaikan UTS pengetahuan (di bawah KKM)', $b['keterangan']);
        $this->assertStringContainsString('susulan UAS pengetahuan, UAS keterampilan', $b['keterangan']);

        $rapor = app(RaporService::class)->rapor($ani->fresh('kelas'));
        $this->assertCount(3, $rapor['perbaikan']);
        $this->assertSame(['rekomendasi'], array_values(array_unique(array_column($rapor['perbaikan'], 'jenis'))));
    }

    public function test_remedial_bila_nilai_akhir_di_bawah_kkm(): void
    {
        $ani = $this->buatSiswa('Ani');
        $budi = $this->buatSiswa('Budi');
        $citra = $this->buatSiswa('Citra');
        $this->pengajaran->update(['persen_pg' => 0, 'bobot_nh' => 50, 'bobot_uts_p' => 0, 'bobot_uts_k' => 0, 'bobot_uas_p' => 50, 'bobot_uas_k' => 0]);
        foreach ([$ani->id => 60, $budi->id => 70, $citra->id => 80] as $id => $n) {
            NilaiRapor::create(['pengajaran_id' => $this->pengajaran->id, 'siswa_id' => $id, 'nh' => $n, 'uas_esai' => $n]);
        }

        $svc = app(RaporService::class);
        $baris = fn () => $svc->barisPengajaran($this->pengajaran->fresh('mapel'), [$ani->id, $budi->id, $citra->id]);
        $b = $baris();
        $this->assertTrue($b[$ani->id]['wajib_remedial']);
        $this->assertTrue($b[$ani->id]['remedial']);
        $this->assertSame('Remedial: Nilai akhir 60 di bawah KKM 75 (di bawah KKM: ulangan harian, UAS pengetahuan)', $b[$ani->id]['keterangan']);
        $this->assertSame('Tuntas', $b[$citra->id]['keterangan']);
        $this->assertFalse($b[$citra->id]['wajib_remedial']);

        // Guru mengisi nilai remedial lewat halaman Nilai Rapor.
        $this->actingAs($this->guruUser);
        Livewire::test(NilaiRaporPage::class)
            ->set("isi.{$ani->id}.remedial", '90')
            ->set("isi.{$budi->id}.remedial", '72')
            ->call('simpan')->assertHasNoErrors();

        $b = $baris();
        // Nilai remedial di rapor paling tinggi sebesar KKM; keterangan di bawah KKM tetap ada.
        $this->assertEquals(75.0, $b[$ani->id]['nilai_akhir']);
        $this->assertEquals(60.0, $b[$ani->id]['nilai_awal']);
        $this->assertFalse($b[$ani->id]['remedial']);
        $this->assertTrue($b[$ani->id]['wajib_remedial']);
        $this->assertStringStartsWith('Tuntas setelah remedial. Nilai akhir 60 di bawah KKM 75', $b[$ani->id]['keterangan']);
        $this->assertEquals(72.0, $b[$budi->id]['nilai_akhir']);
        $this->assertTrue($b[$budi->id]['remedial']);
        $this->assertStringStartsWith('Belum tuntas setelah remedial (nilai remedial 72). Nilai akhir 70 di bawah KKM 75', $b[$budi->id]['keterangan']);

        $rapor = $svc->rapor($ani->fresh('kelas'));
        $this->assertSame([['mapel' => 'Matematika', 'komponen' => 'nilai akhir', 'jenis' => 'remedial', 'nilai_awal' => 60.0, 'nilai_perbaikan' => 90.0]], $rapor['perbaikan']);
        $leger = app(PenilaianService::class)->leger($this->kelas)['baris'];
        $legerAni = collect($leger)->firstWhere('siswa.id', $ani->id);
        $this->assertEquals(75.0, $legerAni['nilai'][$this->pengajaran->id]);
        $this->assertArrayHasKey($this->pengajaran->id, $legerAni['remedial']);
        $this->get(route('rapor.pdf', $ani))->assertOk();
    }

    public function test_guru_mengisi_nilai_rapor_dan_bobot(): void
    {
        $ani = $this->buatSiswa('Ani');
        $this->actingAs($this->guruUser);

        Livewire::test(NilaiRaporPage::class)
            ->set('bobot.persen_pg', 60)
            ->set("isi.{$ani->id}.uas_esai", '75,5')
            ->set("isi.{$ani->id}.uas_keterampilan", '88')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame(60, $this->pengajaran->fresh()->persen_pg);
        $this->assertEquals(75.5, NilaiRapor::where('siswa_id', $ani->id)->value('uas_esai'));

        Livewire::test(NilaiRaporPage::class)
            ->assertSee('Komposisi soal UTS/UAS: PG + Esai = 100%')
            ->assertSee('Bobot nilai akhir')
            ->set('bobot.nh', 50)
            ->assertSee('lebih 20')   // 50 + 15 + 10 + 30 + 15 = 120%, terlihat langsung di layar
            ->call('simpan')->assertHasErrors('bobot.nh');
    }

    public function test_nilai_harian_manual_dan_kkm_dari_guru(): void
    {
        $ani = $this->buatSiswa('Ani');
        $this->nilai($ani, JenisPenilaian::UlanganHarian, 60);   // dari CBT
        $this->actingAs($this->guruUser);

        Livewire::test(NilaiRaporPage::class)
            ->assertSet('bobot.kkm', $this->mapel->kkm)
            ->set('bobot.kkm', 80)
            ->set("isi.{$ani->id}.nh", '85')
            ->call('simpan')->assertHasNoErrors();

        $p = $this->pengajaran->fresh('mapel');
        $this->assertSame(80, $p->kkmBerlaku());
        $b = app(RaporService::class)->barisPengajaran($p, [$ani->id])[$ani->id];
        $this->assertEquals(85.0, $b['kolom']['nh']);      // manual menggantikan CBT
        $this->assertEquals(60.0, $b['nh_cbt']);
        $this->assertSame(80, $b['kkm']);

        Livewire::test(NilaiRaporPage::class)->set('bobot.kkm', 0)->call('simpan')->assertHasErrors('bobot.kkm');
    }

    public function test_guru_lain_tidak_bisa_mengisi_pengajaran_orang_lain(): void
    {
        $this->buatSiswa('Ani');
        $this->actingAs($this->guruLain());

        Livewire::test(NilaiRaporPage::class)
            ->set('data.pengajaran_id', $this->pengajaran->id)
            ->assertSet('isi', []);
    }

    public function test_ekskul_dan_cetak_rapor_kelas(): void
    {
        $ani = $this->buatSiswa('Ani');
        $this->actingAs($this->guruUser);   // wali kelas

        Ekskul::create(['nama' => 'Pramuka']);
        Ekskul::create(['nama' => 'Hadroh']);
        Livewire::test(EkskulSiswaPage::class)
            ->assertSee('Hadroh')
            ->set("isi.{$ani->id}.0.nama", 'Pramuka')
            ->set("isi.{$ani->id}.0.predikat", 'B')
            ->assertSet("isi.{$ani->id}.0.keterangan", EkskulSiswa::keteranganOtomatis('Pramuka', 'B'))
            ->set("isi.{$ani->id}.0.predikat", 'A')
            ->assertSet("isi.{$ani->id}.0.keterangan", EkskulSiswa::keteranganOtomatis('Pramuka', 'A'))
            ->set("isi.{$ani->id}.1.nama", 'Hadroh')
            ->set("isi.{$ani->id}.1.keterangan", 'Juara 1 lomba hadroh')
            ->set("isi.{$ani->id}.1.predikat", 'A')
            ->assertSet("isi.{$ani->id}.1.keterangan", 'Juara 1 lomba hadroh')   // tulisan sendiri tidak ditimpa
            ->call('simpan')->assertHasNoErrors();
        $this->assertSame('Pramuka', EkskulSiswa::where('siswa_id', $ani->id)->orderBy('id')->value('nama'));
        $this->assertStringStartsWith('Sangat baik', EkskulSiswa::where('siswa_id', $ani->id)->orderBy('id')->value('keterangan'));

        Livewire::test(KehadiranRaporPage::class)
            ->set("hadir.{$ani->id}.sakit", 3)->set("hadir.{$ani->id}.alpa", 1)
            ->call('simpan')->assertHasNoErrors();
        $kh = KehadiranRapor::where('siswa_id', $ani->id)->first();
        $this->assertSame([3, 0, 1], [$kh->sakit, $kh->izin, $kh->alpa]);

        $this->get(route('rapor.kelas', $this->kelas))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('rapor.pdf', $ani))->assertOk();

        $this->actingAs($this->guruLain());
        $this->get(route('rapor.kelas', $this->kelas))->assertForbidden();
    }

    public function test_leger_sama_dengan_nilai_akhir_rapor(): void
    {
        $ani = $this->buatSiswa('Ani');
        $this->nilai($ani, JenisPenilaian::UlanganHarian, 80);
        $this->nilai($ani, JenisPenilaian::Uts, 60);
        NilaiRapor::create(['pengajaran_id' => $this->pengajaran->id, 'siswa_id' => $ani->id, 'uts_esai' => 70, 'uts_keterampilan' => 85, 'uas_keterampilan' => 90]);

        $rapor = app(RaporService::class)->rapor($ani->fresh('kelas'))['baris'][0]['nilai_akhir'];
        $leger = app(PenilaianService::class)->leger($this->kelas)['baris'][0]['nilai'][$this->pengajaran->id];
        $this->assertSame($rapor, $leger);
    }

    public function test_catatan_wali_otomatis_dan_bisa_diubah(): void
    {
        $ani = $this->buatSiswa('ani lestari');
        $this->pengajaran->update(['bobot_nh' => 0, 'bobot_uts_p' => 50, 'bobot_uts_k' => 0, 'bobot_uas_p' => 50, 'bobot_uas_k' => 0, 'persen_pg' => 100]);
        $this->nilai($ani, JenisPenilaian::Uts, 92);
        $this->nilai($ani, JenisPenilaian::Uas, 88);
        KehadiranRapor::create(['siswa_id' => $ani->id, 'tahun_ajaran_id' => $this->ta->id, 'sakit' => 0, 'izin' => 0, 'alpa' => 0]);
        EkskulSiswa::create(['siswa_id' => $ani->id, 'tahun_ajaran_id' => $this->ta->id, 'nama' => 'Pramuka', 'predikat' => 'A']);

        $svc = app(RaporService::class);
        $s = $ani->fresh('kelas.tahunAjaran');
        $auto = RaporService::catatanOtomatis($s, $svc->rapor($s), ['S' => 0, 'I' => 0, 'A' => 0]);
        $this->assertStringStartsWith('Ananda Ani menunjukkan hasil belajar yang sangat baik', $auto);
        $this->assertStringContainsString('Seluruh mata pelajaran telah tuntas.', $auto);
        $this->assertStringContainsString('Pramuka', $auto);
        $this->assertStringContainsString('Kehadiran sangat baik', $auto);

        $this->actingAs($this->guruUser);
        Livewire::test(CatatanWaliPage::class)
            ->assertSet("isi.{$ani->id}", $auto)
            ->set("isi.{$ani->id}", 'Ani rajin dan santun.')
            ->call('simpan')->assertHasNoErrors();
        $this->assertSame('Ani rajin dan santun.', CatatanRapor::where('siswa_id', $ani->id)->value('catatan'));
        $this->get(route('rapor.pdf', $ani))->assertOk();

        Livewire::test(CatatanWaliPage::class)->call('pakaiOtomatis', $ani->id)->call('simpan');
        $this->assertNull(CatatanRapor::where('siswa_id', $ani->id)->first());
    }

    public function test_menu_rapor_terbuka(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/nilai-rapor')->assertOk();
        $this->get('/admin/ekskul-siswa')->assertOk();
        $this->get('/admin/kehadiran-rapor')->assertOk();
        $this->get('/admin/catatan-wali')->assertOk();
        $this->get('/admin/ekskuls')->assertOk();
        $this->get('/admin/ekskuls/create')->assertOk();
        $this->get('/admin/identitas-sekolah')->assertOk();
        $this->actingAs($this->guruLain());
        $this->get('/admin/identitas-sekolah')->assertForbidden();
        $this->get('/admin/ekskuls')->assertForbidden();
        $this->get('/admin/nilai-rapor')->assertOk();
        $this->get('/admin/ekskul-siswa')->assertForbidden();
    }
}
