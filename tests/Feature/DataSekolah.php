<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\Semester;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;

/** Helper untuk membuat data sekolah minimal di tes. */
trait DataSekolah
{
    protected TahunAjaran $ta;

    protected Kelas $kelas;

    protected Guru $guru;

    protected User $guruUser;

    protected Mapel $mapel;

    protected Pengajaran $pengajaran;

    protected function buatDataSekolah(): void
    {
        $this->ta = TahunAjaran::create(['nama' => '2026/2027', 'semester' => Semester::Ganjil, 'aktif' => true]);
        $jurusan = Jurusan::create(['kode' => 'TKJ', 'nama' => 'Teknik Komputer dan Jaringan']);
        $this->guruUser = User::factory()->role(Role::Guru)->create();
        $this->guru = Guru::create(['nama' => 'Guru Wali', 'user_id' => $this->guruUser->id]);
        $this->kelas = Kelas::create([
            'nama' => 'X TKJ 1', 'tingkat' => 'X', 'jurusan_id' => $jurusan->id,
            'tahun_ajaran_id' => $this->ta->id, 'wali_kelas_id' => $this->guru->id,
        ]);
        $this->mapel = Mapel::create(['kode' => 'MTK', 'nama' => 'Matematika', 'kkm' => 75]);
        $this->pengajaran = Pengajaran::create([
            'guru_id' => $this->guru->id, 'mapel_id' => $this->mapel->id, 'kelas_id' => $this->kelas->id,
            'bobot_tugas' => 20, 'bobot_ulangan_harian' => 20, 'bobot_uts' => 20, 'bobot_uas' => 20, 'bobot_praktik' => 20,
        ]);
    }

    protected function buatSiswa(string $nama, ?Kelas $kelas = null): Siswa
    {
        static $nis = 1000;

        return Siswa::create(['nis' => (string) $nis++, 'nama' => $nama, 'kelas_id' => ($kelas ?? $this->kelas)->id]);
    }

    protected function guruLain(): User
    {
        $user = User::factory()->role(Role::Guru)->create();
        Guru::create(['nama' => 'Guru Lain', 'user_id' => $user->id]);

        return $user;
    }
}
