<?php

namespace Tests\Feature;

use App\Enums\JenisPenilaian;
use App\Filament\Pages\ImporMengajar;
use App\Filament\Resources\Mapels\Pages\ListMapels;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengajaran;
use App\Models\Penilaian;
use App\Models\User;
use App\Services\ImporMengajarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ImporMengajarTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatDataSekolah();
        $this->kelasB = $this->kelas->replicate()->fill(['nama' => 'X BDP', 'wali_kelas_id' => null]);
        $this->kelasB->save();
    }

    private Kelas $kelasB;

    public function test_impor_mengajar_wali_dan_guru(): void
    {
        $cbt = Pengajaran::create(['guru_id' => null, 'mapel_id' => $this->mapel->id, 'kelas_id' => $this->kelasB->id]);
        $teks = "# contoh\nEti Hartati, S.Pd ; Matematika ; X TKJ 1, x bdp\nDede Hendra, S.Pd ; PJOK ; X BDP\nWALI ; Eti Hartati, S.Pd ; X BDP\nGURU ; H. Arie Gifary\nSalah ; Matematika ; XII ZZZ";

        $coba = app(ImporMengajarService::class)->impor($teks, true);
        $this->assertSame(2, $coba['diperbarui']);
        $this->assertFalse(Guru::where('nama', 'Eti Hartati, S.Pd')->exists());   // periksa = tidak disimpan

        $r = app(ImporMengajarService::class)->impor($teks);
        $eti = Guru::where('nama', 'Eti Hartati, S.Pd')->first();
        $this->assertSame($eti->id, $cbt->fresh()->guru_id);
        $this->assertSame($eti->id, $this->pengajaran->fresh()->guru_id);
        $this->assertSame(1, $r['dibuat']);
        $this->assertSame(['PJOK'], $r['mapel_baru']);
        $this->assertSame($eti->id, $this->kelasB->fresh()->wali_kelas_id);
        $this->assertTrue(Guru::where('nama', 'H. Arie Gifary')->exists());
        $this->assertCount(1, $r['galat']);
        $this->assertCount(1, $r['catatan']);   // guru lama X TKJ 1 diganti
    }

    public function test_gabung_mapel_dobel(): void
    {
        $dobel = Mapel::create(['kode' => 'MTK2', 'nama' => 'Matematika']);
        $p2 = Pengajaran::create(['guru_id' => $this->guru->id, 'mapel_id' => $dobel->id, 'kelas_id' => $this->kelas->id]);
        $p3 = Pengajaran::create(['guru_id' => null, 'mapel_id' => $dobel->id, 'kelas_id' => $this->kelasB->id]);
        $pen = Penilaian::create(['pengajaran_id' => $p2->id, 'jenis' => JenisPenilaian::Uts, 'judul' => 'UTS', 'tanggal' => '2026-12-01']);

        $h = app(ImporMengajarService::class)->gabungMapel($dobel, $this->mapel);

        $this->assertSame(['dipindah' => 1, 'digabung' => 1], $h);
        $this->assertSame($this->pengajaran->id, $pen->fresh()->pengajaran_id);
        $this->assertSame($this->mapel->id, $p3->fresh()->mapel_id);
        $this->assertNull(Mapel::find($dobel->id));
    }

    public function test_halaman_khusus_admin(): void
    {
        $this->actingAs($this->guruUser);
        $this->get('/admin/impor-mengajar')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/impor-mengajar')->assertOk();
        Livewire::test(ImporMengajar::class)->set('teks', 'Ani ; Matematika ; X BDP')->call('impor')->assertSet('sudahImpor', true);
        $dobel = Mapel::create(['kode' => 'MTK2', 'nama' => 'Matematika']);
        Livewire::test(ListMapels::class)->callTableAction('gabung', $dobel, ['ke' => $this->mapel->id])->assertHasNoTableActionErrors();
        $this->assertNull(Mapel::find($dobel->id));
    }
}
