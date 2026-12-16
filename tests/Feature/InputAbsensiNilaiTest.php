<?php

namespace Tests\Feature;

use App\Enums\JenisPenilaian;
use App\Filament\Resources\Pengajarans\Pages\EditPengajaran;
use App\Filament\Resources\Penilaians\Pages\CreatePenilaian;
use App\Filament\Resources\Pertemuans\Pages\CreatePertemuan;
use App\Models\Absensi;
use App\Models\Nilai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InputAbsensiNilaiTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatDataSekolah();
    }

    public function test_guru_mengisi_absensi_semua_siswa_otomatis_terisi(): void
    {
        $ani = $this->buatSiswa('Ani');
        $budi = $this->buatSiswa('Budi');
        $this->actingAs($this->guruUser);

        $component = Livewire::test(CreatePertemuan::class)
            ->fillForm(['pengajaran_id' => $this->pengajaran->id, 'tanggal' => '2026-12-15', 'materi' => 'Persamaan linear']);

        $absensis = $component->get('data.absensis');
        $this->assertCount(2, $absensis);
        $this->assertSame(1, $component->get('data.pertemuan_ke'));

        // Ubah status Budi menjadi Alpa.
        $keyBudi = collect($absensis)->search(fn ($row) => $row['siswa_id'] === $budi->id);
        $component->set("data.absensis.{$keyBudi}.status", 'A')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('H', Absensi::where('siswa_id', $ani->id)->first()->status->value);
        $this->assertSame('A', Absensi::where('siswa_id', $budi->id)->first()->status->value);
    }

    public function test_guru_tidak_bisa_memilih_pengajaran_guru_lain(): void
    {
        $this->buatSiswa('Ani');
        $this->actingAs($this->guruLain());

        Livewire::test(CreatePertemuan::class)
            ->fillForm(['pengajaran_id' => $this->pengajaran->id, 'tanggal' => '2026-12-15'])
            ->call('create')
            ->assertHasFormErrors(['pengajaran_id']);
    }

    public function test_input_nilai_per_kelas(): void
    {
        $ani = $this->buatSiswa('Ani');
        $budi = $this->buatSiswa('Budi');
        $this->actingAs($this->guruUser);

        $component = Livewire::test(CreatePenilaian::class)
            ->fillForm(['pengajaran_id' => $this->pengajaran->id, 'jenis' => JenisPenilaian::UlanganHarian->value, 'judul' => 'UH 1']);

        foreach ($component->get('data.nilais') as $key => $row) {
            $component->set("data.nilais.{$key}.nilai", $row['siswa_id'] === $ani->id ? 88 : 72.5);
        }
        $component->call('create')->assertHasNoFormErrors();

        $this->assertSame(88.0, Nilai::where('siswa_id', $ani->id)->first()->nilai);
        $this->assertSame(72.5, Nilai::where('siswa_id', $budi->id)->first()->nilai);
    }

    public function test_nilai_di_atas_100_ditolak(): void
    {
        $this->buatSiswa('Ani');
        $this->actingAs($this->guruUser);

        $component = Livewire::test(CreatePenilaian::class)
            ->fillForm(['pengajaran_id' => $this->pengajaran->id, 'jenis' => 'uts', 'judul' => 'UTS']);
        $key = array_key_first($component->get('data.nilais'));

        $component->set("data.nilais.{$key}.nilai", 120)->call('create')->assertHasFormErrors(["nilais.{$key}.nilai"]);
    }

    public function test_total_bobot_harus_100(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(EditPengajaran::class, ['record' => $this->pengajaran->getRouteKey()])
            ->fillForm(['bobot_tugas' => 50])
            ->call('save')
            ->assertHasFormErrors(['bobot_praktik']);

        Livewire::test(EditPengajaran::class, ['record' => $this->pengajaran->getRouteKey()])
            ->fillForm(['bobot_tugas' => 10, 'bobot_ulangan_harian' => 20, 'bobot_uts' => 20, 'bobot_uas' => 30, 'bobot_praktik' => 20])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(30, $this->pengajaran->fresh()->bobot_uas);
    }
}
