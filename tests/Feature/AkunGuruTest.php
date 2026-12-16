<?php

namespace Tests\Feature;

use App\Filament\Resources\Gurus\Pages\ListGurus;
use App\Models\Guru;
use App\Models\User;
use App\Services\AkunGuruService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AkunGuruTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    public function test_akun_dibuat_dari_nama_dan_bisa_login(): void
    {
        config(['app.url' => 'https://sis.smkpag.sch.id']);
        $a = Guru::create(['nama' => 'H. Arie Gifary, S.Ikom.ST, M.Pd']);
        $b = Guru::create(['nama' => 'Eti Hartati, S.Pd']);
        Guru::create(['nama' => 'Eti Hartati Lain']);

        $akun = app(AkunGuruService::class)->buat();

        $this->assertCount(3, $akun);
        $this->assertSame('arie.gifary@smkpag.sch.id', $a->fresh()->user->email);
        $this->assertEqualsCanonicalizing(
            ['arie.gifary@smkpag.sch.id', 'eti.hartati@smkpag.sch.id', 'eti.hartati2@smkpag.sch.id'],
            array_column($akun, 'email'),
        );
        $this->assertTrue(Hash::check($akun[0]['password'], User::where('email', $akun[0]['email'])->value('password')));
        $this->assertTrue($b->fresh()->user->isGuru());
        $this->assertSame([], app(AkunGuruService::class)->buat());   // tidak dobel

        $lama = $a->fresh()->user->password;
        $baru = app(AkunGuruService::class)->resetPassword($a->fresh());
        $this->assertNotSame($lama, $a->fresh()->user->password);
        $this->assertTrue(Hash::check($baru['password'], $a->fresh()->user->password));
    }

    public function test_tombol_admin_mengunduh_pdf(): void
    {
        Guru::create(['nama' => 'Dede Hendra, S.Pd']);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListGurus::class)->callAction('akunOtomatis')->assertFileDownloaded('akun-guru.pdf');
        $this->assertNotNull(Guru::where('nama', 'Dede Hendra, S.Pd')->value('user_id'));
    }
}
