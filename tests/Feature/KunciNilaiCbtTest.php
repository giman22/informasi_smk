<?php

namespace Tests\Feature;

use App\Filament\Pages\IntegrasiCbt;
use App\Filament\Resources\Penilaians\Pages\EditPenilaian;
use App\Filament\Resources\Penilaians\Pages\ListPenilaians;
use App\Filament\Resources\Penilaians\PenilaianResource;
use App\Models\Pengaturan;
use App\Models\Penilaian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KunciNilaiCbtTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    private string $token = 'cbt_rahasia';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatDataSekolah();
        Pengaturan::simpan('cbt_token_hash', hash('sha256', $this->token));
    }

    private function kirim(array $nilai)
    {
        return $this->withToken($this->token)->postJson('/api/cbt/nilai', ['jenis' => 'uts', 'items' => [[
            'ref' => 'quiz:7', 'judul' => 'UTS Matematika', 'mapel_id' => $this->mapel->id, 'nilai' => $nilai,
        ]]])->assertOk();
    }

    private function nilaiSiswa(Penilaian $p, int $siswaId): ?float
    {
        return $p->nilais()->where('siswa_id', $siswaId)->value('nilai') === null ? null
            : (float) $p->nilais()->where('siswa_id', $siswaId)->value('nilai');
    }

    public function test_nilai_cbt_baru_langsung_terkunci_dan_guru_tidak_bisa_mengubah(): void
    {
        $ani = $this->buatSiswa('Ani');
        $this->kirim([['username' => $ani->nis, 'nilai' => 80]]);
        $p = Penilaian::sole();
        $this->assertTrue($p->terkunci);
        $this->assertTrue($p->dariCbt());

        $this->actingAs($this->guruUser);
        $c = Livewire::test(EditPenilaian::class, ['record' => $p->getRouteKey()]);
        $key = array_key_first($c->get('data.nilais'));
        $c->set("data.nilais.{$key}.nilai", 95)->call('save');

        $this->assertSame(80.0, $this->nilaiSiswa($p, $ani->id));
        $this->assertFalse(PenilaianResource::canDelete($p));
    }

    public function test_kunci_otomatis_bisa_dimatikan(): void
    {
        Pengaturan::simpan('cbt_kunci_otomatis', '0');
        $ani = $this->buatSiswa('Ani');
        $this->kirim([['username' => $ani->nis, 'nilai' => 80]]);
        $this->assertFalse(Penilaian::sole()->terkunci);
    }

    public function test_admin_mengatur_kunci_otomatis_di_integrasi_cbt(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/integrasi-cbt')->assertOk()->assertSee('Kunci otomatis: aktif');
        Livewire::test(IntegrasiCbt::class)->callAction('kunciOtomatis');
        $this->assertSame('0', Pengaturan::ambil('cbt_kunci_otomatis'));
    }

    public function test_guru_tidak_bisa_membuka_kunci_admin_bisa(): void
    {
        $ani = $this->buatSiswa('Ani');
        $this->kirim([['username' => $ani->nis, 'nilai' => 80]]);
        $p = Penilaian::sole();

        $this->actingAs($this->guruUser);
        Livewire::test(ListPenilaians::class)->assertTableActionHidden('bukaKunci', $p);

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ListPenilaians::class)->callTableAction('bukaKunci', $p);
        $this->assertFalse($p->fresh()->terkunci);

        Livewire::test(ListPenilaians::class)->callTableBulkAction('kunciTerpilih', [$p]);
        $this->assertTrue($p->fresh()->terkunci);
    }

    public function test_nilai_yang_diedit_guru_tidak_tertimpa_sinkron_ulang_dan_bisa_dikembalikan(): void
    {
        $ani = $this->buatSiswa('Ani');
        $budi = $this->buatSiswa('Budi');
        $this->kirim([['username' => $ani->nis, 'nilai' => 60], ['username' => $budi->nis, 'nilai' => 70]]);
        $p = Penilaian::sole();
        $p->update(['terkunci' => false]);

        // Guru mengubah nilai Ani (mis. koreksi soal), Budi dibiarkan.
        $this->actingAs($this->guruUser);
        $c = Livewire::test(EditPenilaian::class, ['record' => $p->getRouteKey()]);
        foreach ($c->get('data.nilais') as $key => $row) {
            if ((int) $row['siswa_id'] === $ani->id) {
                $c->set("data.nilais.{$key}.nilai", 75);
            }
        }
        $c->call('save')->assertHasNoFormErrors();
        $this->assertSame(75.0, $this->nilaiSiswa($p, $ani->id));

        // Sinkron ulang dengan nilai CBT baru: Budi diperbarui, Ani tetap hasil edit guru.
        $this->kirim([['username' => $ani->nis, 'nilai' => 65], ['username' => $budi->nis, 'nilai' => 72]])
            ->assertJsonPath('ringkasan.dipertahankan', 1);
        $this->assertSame(75.0, $this->nilaiSiswa($p, $ani->id));
        $this->assertSame(72.0, $this->nilaiSiswa($p, $budi->id));
        $this->assertSame(65.0, (float) $p->nilais()->where('siswa_id', $ani->id)->value('nilai_cbt'));

        Livewire::test(EditPenilaian::class, ['record' => $p->getRouteKey()])->callAction('kembalikanCbt');
        $this->assertSame(65.0, $this->nilaiSiswa($p, $ani->id));
    }
}
