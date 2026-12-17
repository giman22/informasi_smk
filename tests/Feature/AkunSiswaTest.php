<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Filament\Resources\Siswas\Pages\ListSiswas;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Services\AkunSiswaService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AkunSiswaTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://sis.smkpag.sch.id']);
        $this->buatDataSekolah();
    }

    public function test_akun_dibuat_dengan_nis_dan_tidak_dobel(): void
    {
        $a = Siswa::create(['nis' => '2425001', 'nama' => 'Ani', 'kelas_id' => $this->kelas->id]);
        Siswa::create(['nis' => '2425002', 'nama' => 'Budi', 'kelas_id' => $this->kelas->id]);

        $hasil = app(AkunSiswaService::class)->buat(Siswa::with('kelas')->get());

        $this->assertCount(2, $hasil['akun']);
        $this->assertSame('2425001@siswa.smkpag.sch.id', $a->fresh()->user->email);
        $this->assertSame('2425001', $hasil['akun'][0]['username']);
        $this->assertSame('X TKJ 1', $hasil['akun'][0]['kelas']);
        $this->assertTrue($a->fresh()->user->isSiswaAtauOrtu());
        $this->assertTrue(Hash::check($hasil['akun'][0]['password'], $a->fresh()->user->password));
        $this->assertSame([], app(AkunSiswaService::class)->buat(Siswa::all())['akun']);

        $lama = $a->fresh()->user->password;
        $baru = app(AkunSiswaService::class)->resetPassword([$a->fresh()])['akun'][0];
        $this->assertNotSame($lama, $a->fresh()->user->password);
        $this->assertTrue(Hash::check($baru['password'], $a->fresh()->user->password));
    }

    public function test_siswa_login_dengan_nis(): void
    {
        $a = Siswa::create(['nis' => '2425001', 'nisn' => '0081234567', 'nama' => 'Ani', 'kelas_id' => $this->kelas->id]);
        $akun = app(AkunSiswaService::class)->buat([$a])['akun'][0];

        Livewire::test(Login::class)
            ->fillForm(['email' => '2425001', 'password' => $akun['password']])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($a->fresh()->user);

        $this->assertSame($a->fresh()->user->email, AkunSiswaService::emailDariLogin('0081234567'));
        $this->assertSame('admin@x.id', AkunSiswaService::emailDariLogin('admin@x.id'));
    }

    public function test_login_email_admin_tetap_jalan(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@smkpag.sch.id', 'password' => 'rahasia123']);

        Livewire::test(Login::class)
            ->fillForm(['email' => 'admin@smkpag.sch.id', 'password' => 'rahasia123'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_tombol_admin_per_kelas_pdf_dan_excel(): void
    {
        $lain = Kelas::create(['nama' => 'XI TKJ 1', 'tingkat' => 'XI', 'jurusan_id' => $this->kelas->jurusan_id, 'tahun_ajaran_id' => $this->ta->id]);
        $a = $this->buatSiswa('Ani');
        $b = $this->buatSiswa('Budi', $lain);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListSiswas::class)
            ->callAction('akunSiswa', ['kelas_id' => $this->kelas->id, 'format' => 'pdf'])
            ->assertFileDownloaded('akun-siswa.pdf');
        $this->assertNotNull($a->fresh()->user_id);
        $this->assertNull($b->fresh()->user_id);

        Livewire::test(ListSiswas::class)
            ->callAction('akunSiswa', ['format' => 'excel'])
            ->assertFileDownloaded('akun-siswa.xlsx');
        $this->assertNotNull($b->fresh()->user_id);

        $lama = $a->fresh()->user->password;
        Livewire::test(ListSiswas::class)
            ->selectTableRecords([$a->id])
            ->callAction(TestAction::make('resetPasswordMassal')->table()->bulk(), ['format' => 'excel'])
            ->assertFileDownloaded('akun-siswa.xlsx');
        $this->assertNotSame($lama, $a->fresh()->user->password);

        Livewire::test(ListSiswas::class)
            ->callAction(TestAction::make('resetPassword')->table($b))
            ->assertFileDownloaded('akun-siswa.pdf');
    }

    public function test_wali_kelas_tidak_melihat_tombol(): void
    {
        $this->actingAs($this->guruUser);

        Livewire::test(ListSiswas::class)->assertActionHidden('akunSiswa');
    }
}
