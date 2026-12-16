<?php

namespace Tests\Feature;

use App\Enums\JenisPenilaian;
use App\Models\Pengaturan;
use App\Models\Penilaian;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SinkronCbtTest extends TestCase
{
    use DataSekolah, RefreshDatabase;

    private string $token = 'cbt_rahasia';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatDataSekolah();
        Pengaturan::simpan('cbt_token_hash', hash('sha256', $this->token));
    }

    private function kirim(array $body)
    {
        return $this->withToken($this->token)->postJson('/api/cbt/nilai', $body);
    }

    public function test_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/cbt/ping')->assertStatus(401);
        $this->withToken('salah')->getJson('/api/cbt/ping')->assertStatus(401);
        $this->withToken($this->token)->getJson('/api/cbt/ping')->assertOk()->assertJson(['ok' => true]);
    }

    public function test_referensi_berisi_mapel_dan_kelas(): void
    {
        $this->withToken($this->token)->getJson('/api/cbt/referensi')->assertOk()
            ->assertJsonPath('mapel.0.nama', 'Matematika')->assertJsonPath('kelas.0.nama', 'X TKJ 1');
    }

    public function test_nilai_masuk_sebagai_uas_dan_sinkron_ulang_tidak_dobel(): void
    {
        $ani = $this->buatSiswa('Ani');
        $ani->update(['nisn' => '0012345678']);
        $budi = $this->buatSiswa('Budi');

        $body = ['jenis' => 'uas', 'tanggal' => '2026-12-16', 'items' => [[
            'ref' => 'quiz:12', 'judul' => 'UAS Ganjil - Matematika', 'mapel_id' => $this->mapel->id,
            'nilai' => [
                ['username' => '0012345678', 'nama' => 'Ani', 'nilai' => 88.5],
                ['username' => $budi->nis, 'nama' => 'Budi', 'nilai' => 70],
                ['username' => '9999', 'nama' => 'Tidak Ada', 'nilai' => 50],
            ],
        ]]];

        $this->kirim($body)->assertOk()
            ->assertJsonPath('ringkasan.nilai', 2)
            ->assertJsonPath('ringkasan.tidak_cocok', 1)
            ->assertJsonPath('items.0.kelas.0.kelas', 'X TKJ 1');

        $p = Penilaian::where('pengajaran_id', $this->pengajaran->id)->sole();
        $this->assertSame(JenisPenilaian::Uas, $p->jenis);
        $this->assertSame(88.5, $p->nilais()->where('siswa_id', $ani->id)->value('nilai') + 0.0);

        // Kirim ulang dengan nilai baru: diperbarui, tidak menambah penilaian.
        $body['items'][0]['nilai'][0]['nilai'] = 90;
        $this->kirim($body)->assertOk();
        $this->assertSame(1, Penilaian::count());
        $this->assertEquals(90, $p->nilais()->where('siswa_id', $ani->id)->value('nilai'));
    }

    public function test_kelas_tanpa_pembagian_mengajar_dilaporkan(): void
    {
        $kelasLain = $this->kelas->replicate()->fill(['nama' => 'XI RPL 1']);
        $kelasLain->save();
        $siswa = Siswa::create(['nis' => '777', 'nama' => 'Cici', 'kelas_id' => $kelasLain->id]);

        $this->kirim(['jenis' => 'uts', 'items' => [[
            'ref' => 'quiz:5', 'judul' => 'UTS', 'mapel_id' => $this->mapel->id,
            'nilai' => [['username' => '777', 'nilai' => 80]],
        ]]])->assertOk()->assertJsonPath('items.0.tanpa_pengajaran.0', 'XI RPL 1');
        $this->assertSame(0, Penilaian::count());
    }

    public function test_jenis_tidak_dikenal_ditolak(): void
    {
        $this->kirim(['jenis' => 'kuis', 'items' => []])->assertStatus(422);
    }
}
