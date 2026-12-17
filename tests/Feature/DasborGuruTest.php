<?php

namespace Tests\Feature;

use App\Filament\Pages\NilaiRaporPage;
use App\Models\Pengajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DasborGuruTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatDataSekolah();
        $this->buatSiswa('Ani');
    }

    public function test_dasbor_guru_dan_wali_kelas(): void
    {
        $this->actingAs($this->guruUser);   // guru mapel sekaligus wali kelas
        $this->get('/admin')->assertOk()
            ->assertSee('Tugas mengajar saya')
            ->assertSee($this->mapel->nama)
            ->assertSee('Olah nilai')
            ->assertSee('Kesiapan rapor')
            ->assertSee('Ekstrakurikuler');
    }

    public function test_admin_tidak_melihat_dasbor_guru(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin')->assertOk()->assertDontSee('Tugas mengajar saya');
    }

    public function test_tombol_olah_nilai_membuka_mapel_kelas_yang_dipilih(): void
    {
        $kelasLain = $this->kelas->replicate()->fill(['nama' => 'X ZZZ', 'wali_kelas_id' => null]);
        $kelasLain->save();
        $lain = Pengajaran::create(['guru_id' => $this->guru->id, 'mapel_id' => $this->mapel->id, 'kelas_id' => $kelasLain->id]);
        $this->actingAs($this->guruUser);
        $this->get(NilaiRaporPage::getUrl(['pengajaran' => $lain->id]))->assertOk()->assertSee('X ZZZ');
        Livewire::withQueryParams(['pengajaran' => $lain->id])->test(NilaiRaporPage::class)->assertSet('data.pengajaran_id', $lain->id);
    }

    public function test_nama_menu_baru(): void
    {
        $this->actingAs($this->guruUser);
        $this->get('/admin')->assertSee('Daftar Penilaian')->assertSee('Olah Nilai Rapor')->assertDontSee('Input Nilai');
    }
}
