<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\LegerNilai;
use App\Filament\Pages\NilaiSaya;
use App\Filament\Pages\RekapAbsensi;
use App\Filament\Resources\Pertemuans\Pages\ListPertemuans;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatDataSekolah();
    }

    public function test_admin_bisa_membuka_semua_menu(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['siswas', 'gurus', 'kelas', 'mapels', 'jurusans', 'tahun-ajarans', 'users', 'pengajarans', 'pertemuans', 'penilaians', 'rekap-absensi', 'leger-nilai', 'integrasi-cbt'] as $path) {
            $this->get("/admin/{$path}")->assertOk();
        }
        $this->get('/admin/nilai-saya')->assertForbidden();
    }

    public function test_guru_tidak_bisa_mengelola_data_master(): void
    {
        $this->actingAs($this->guruLain());

        foreach (['gurus', 'kelas', 'mapels', 'users', 'siswas', 'rekap-absensi', 'leger-nilai', 'integrasi-cbt'] as $path) {
            $this->get("/admin/{$path}")->assertForbidden();
        }
        $this->get('/admin/pertemuans')->assertOk();
        $this->get('/admin/penilaians')->assertOk();
        $this->get('/admin/pengajarans')->assertOk();
        $this->get('/admin/pengajarans/create')->assertForbidden();
    }

    public function test_wali_kelas_bisa_melihat_rekap_dan_siswa_kelasnya(): void
    {
        $this->actingAs($this->guruUser);

        $this->get('/admin/rekap-absensi')->assertOk();
        $this->get('/admin/leger-nilai')->assertOk();
        $this->get('/admin/siswas')->assertOk();
        $this->get('/admin/siswas/create')->assertForbidden();
    }

    public function test_guru_hanya_melihat_absensi_dari_pengajarannya(): void
    {
        $milikSendiri = $this->pengajaran->pertemuans()->create(['tanggal' => '2026-12-01']);

        $guruLain = $this->guruLain();
        $this->actingAs($guruLain);
        Livewire::test(ListPertemuans::class)->assertCanNotSeeTableRecords([$milikSendiri]);
        $this->get("/admin/pertemuans/{$milikSendiri->id}/edit")->assertNotFound();

        $this->actingAs($this->guruUser);
        Livewire::test(ListPertemuans::class)->assertCanSeeTableRecords([$milikSendiri]);
    }

    public function test_siswa_dan_ortu_hanya_melihat_data_sendiri(): void
    {
        $siswaUser = User::factory()->role(Role::Siswa)->create();
        $ortuUser = User::factory()->role(Role::Ortu)->create();
        $ani = $this->buatSiswa('Ani');
        $ani->update(['user_id' => $siswaUser->id, 'ortu_user_id' => $ortuUser->id]);
        $budi = $this->buatSiswa('Budi');

        foreach ([$siswaUser, $ortuUser] as $user) {
            $this->actingAs($user);
            $this->get('/admin/nilai-saya')->assertOk()->assertSee('Ani')->assertDontSee('Budi');
            $this->get("/rapor/{$ani->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->get("/rapor/{$budi->id}")->assertForbidden();
            $this->get('/admin/pertemuans')->assertForbidden();
            $this->get('/admin/siswas')->assertForbidden();
        }
    }

    public function test_rapor_hanya_untuk_admin_dan_wali_kelasnya(): void
    {
        $ani = $this->buatSiswa('Ani');

        $this->get("/rapor/{$ani->id}")->assertRedirect();

        $this->actingAs($this->guruLain())->get("/rapor/{$ani->id}")->assertForbidden();
        $this->actingAs($this->guruUser)->get("/rapor/{$ani->id}")->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get("/rapor/{$ani->id}")->assertOk();
    }

    public function test_akun_nonaktif_tidak_bisa_masuk_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create(['aktif' => false]));

        $this->get('/admin')->assertForbidden();
    }

    public function test_halaman_laporan_bisa_dirender(): void
    {
        $this->buatSiswa('Ani');
        $this->actingAs($this->guruUser);

        Livewire::test(RekapAbsensi::class)->assertOk()->assertSee('Ani');
        Livewire::test(LegerNilai::class)->assertOk()->assertSee('Ani')
            ->callAction('excel')->assertFileDownloaded('leger-x-tkj-1.xlsx');
        Livewire::test(RekapAbsensi::class)->set('data.periode', 'semester')->callAction('excel')->assertHasNoErrors();

        $this->assertFalse(NilaiSaya::canAccess());
    }
}
