<?php

namespace Tests\Feature;

use App\Filament\Pages\AbsensiHarian;
use App\Models\Absensi;
use App\Models\Pertemuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AbsensiHarianTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatDataSekolah();
    }

    public function test_mapel_muncul_tiap_hari_dan_hanya_yang_disimpan_jadi_pertemuan(): void
    {
        $ani = $this->buatSiswa('Ani');
        $budi = $this->buatSiswa('Budi');
        $this->actingAs($this->guruUser);

        $lw = Livewire::test(AbsensiHarian::class)
            ->assertSee($this->mapel->nama)
            ->assertSee('Belum diisi')
            ->call('bukaForm', $this->pengajaran->id)
            ->assertSet("status.{$ani->id}", 'H')
            ->set("status.{$budi->id}", 'S')
            ->set("ket.{$budi->id}", 'demam')
            ->set('materi', 'Bab 1')
            ->call('simpan')->assertHasNoErrors();

        $pt = Pertemuan::where('pengajaran_id', $this->pengajaran->id)->first();
        $this->assertSame(today()->toDateString(), $pt->tanggal->toDateString());
        $this->assertSame(1, $pt->pertemuan_ke);
        $this->assertSame('S', Absensi::where('siswa_id', $budi->id)->first()->status->value);
        $this->assertSame(2, Absensi::count());

        // ubah lagi: tidak membuat pertemuan baru
        $lw->call('bukaForm', $this->pengajaran->id)->assertSet("status.{$budi->id}", 'S')
            ->call('semuaHadir')->call('simpan');
        $this->assertSame(1, Pertemuan::count());
        $this->assertSame(0, Absensi::where('status', '!=', 'H')->count());

        // hari lain tidak diisi = tidak ada pertemuan
        $lw->call('geserHari', -1)->assertSee('Belum diisi');
        $this->assertSame(1, Pertemuan::count());

        $lw->call('geserHari', 1)->call('tidakAdaJadwal', $this->pengajaran->id);
        $this->assertSame(0, Pertemuan::count());
    }

    public function test_tanggal_masa_depan_dan_mapel_orang_lain_ditolak(): void
    {
        $this->buatSiswa('Ani');
        $this->actingAs($this->guruLain());
        Livewire::test(AbsensiHarian::class)
            ->set('tanggal', today()->addDays(3)->toDateString())->assertSet('tanggal', today()->toDateString())
            ->call('bukaForm', $this->pengajaran->id)->assertSet('buka', null);
    }
}
