<?php

namespace Database\Seeders;

use App\Enums\JenisPenilaian;
use App\Enums\Role;
use App\Enums\Semester;
use App\Enums\StatusAbsensi;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk mencoba aplikasi. Semua akun contoh memakai password "password".
 * - admin@sekolah.test  (admin TU)
 * - budi@sekolah.test   (guru, wali kelas X TKJ 1)
 * - siti@sekolah.test   (guru)
 * - siswa1@sekolah.test (siswa)
 * - ortu1@sekolah.test  (orang tua siswa1)
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $ta = TahunAjaran::firstOrCreate(
            ['nama' => '2026/2027', 'semester' => Semester::Ganjil],
            ['tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2026-12-31', 'aktif' => true],
        );

        $tkj = Jurusan::firstOrCreate(['kode' => 'TKJ'], ['nama' => 'Teknik Komputer dan Jaringan']);
        Jurusan::firstOrCreate(['kode' => 'AKL'], ['nama' => 'Akuntansi dan Keuangan Lembaga']);

        $mapels = collect([
            ['PAI', 'Pendidikan Agama Islam', 'umum'],
            ['PP', 'Pendidikan Pancasila', 'umum'],
            ['BIND', 'Bahasa Indonesia', 'umum'],
            ['MTK', 'Matematika', 'umum'],
            ['BING', 'Bahasa Inggris', 'umum'],
            ['DKJ', 'Dasar-dasar Teknik Jaringan Komputer', 'kejuruan'],
            ['INF', 'Informatika', 'kejuruan'],
        ])->map(fn ($m, $i) => Mapel::firstOrCreate(['kode' => $m[0]], ['nama' => $m[1], 'kelompok' => $m[2], 'kkm' => 75, 'urutan' => $i + 1]));

        $budi = $this->guru('Budi Santoso, S.Kom.', 'budi@sekolah.test', '198501012010011001');
        $siti = $this->guru('Siti Aminah, S.Pd.', 'siti@sekolah.test', '198703152011012002');

        $kelas = Kelas::firstOrCreate(
            ['nama' => 'X TKJ 1', 'tahun_ajaran_id' => $ta->id],
            ['tingkat' => 'X', 'jurusan_id' => $tkj->id, 'wali_kelas_id' => $budi->id],
        );

        $nama = ['Ahmad Fauzi', 'Bayu Pratama', 'Citra Lestari', 'Dewi Anggraini', 'Eko Saputra', 'Fitri Handayani', 'Gilang Ramadhan', 'Hana Pertiwi', 'Indra Kurniawan', 'Joko Susilo'];
        $siswas = collect($nama)->map(fn ($n, $i) => Siswa::firstOrCreate(
            ['nis' => '2026'.str_pad($i + 1, 3, '0', STR_PAD_LEFT)],
            ['nama' => $n, 'kelas_id' => $kelas->id, 'jenis_kelamin' => $i % 2 ? 'P' : 'L', 'nama_ortu' => 'Orang tua '.$n, 'telepon_ortu' => '0812000000'.$i],
        ));

        // Akun siswa & orang tua untuk siswa pertama.
        $siswaUser = User::firstOrCreate(['email' => 'siswa1@sekolah.test'], ['name' => $siswas[0]->nama, 'password' => 'password', 'role' => Role::Siswa]);
        $ortuUser = User::firstOrCreate(['email' => 'ortu1@sekolah.test'], ['name' => $siswas[0]->nama_ortu, 'password' => 'password', 'role' => Role::Ortu]);
        $siswas[0]->update(['user_id' => $siswaUser->id, 'ortu_user_id' => $ortuUser->id]);

        if (Pengajaran::where('kelas_id', $kelas->id)->exists()) {
            return;
        }

        foreach ($mapels as $i => $mapel) {
            $pengajaran = Pengajaran::create([
                'guru_id' => $mapel->kelompok === 'kejuruan' ? $budi->id : $siti->id,
                'mapel_id' => $mapel->id,
                'kelas_id' => $kelas->id,
            ]);

            // 4 pertemuan dengan absensi acak (kebanyakan hadir).
            for ($p = 1; $p <= 4; $p++) {
                $pertemuan = $pengajaran->pertemuans()->create([
                    'tanggal' => now()->subWeeks(5 - $p)->startOfWeek()->addDays($i % 5),
                    'pertemuan_ke' => $p,
                    'materi' => 'Materi '.$p,
                ]);
                foreach ($siswas as $siswa) {
                    $acak = random_int(1, 100);
                    $status = $acak <= 88 ? StatusAbsensi::Hadir : ($acak <= 93 ? StatusAbsensi::Sakit : ($acak <= 97 ? StatusAbsensi::Izin : StatusAbsensi::Alpa));
                    $pertemuan->absensis()->create(['siswa_id' => $siswa->id, 'status' => $status]);
                }
            }

            // Satu penilaian untuk tiap komponen (tugas & UH dua kali).
            foreach (JenisPenilaian::cases() as $jenis) {
                $jumlah = in_array($jenis, [JenisPenilaian::Tugas, JenisPenilaian::UlanganHarian], true) ? 2 : 1;
                for ($k = 1; $k <= $jumlah; $k++) {
                    $penilaian = $pengajaran->penilaians()->create([
                        'jenis' => $jenis,
                        'judul' => $jenis->getLabel().($jumlah > 1 ? ' '.$k : ''),
                        'tanggal' => now()->subWeeks(3 - $k),
                    ]);
                    foreach ($siswas as $siswa) {
                        $penilaian->nilais()->create(['siswa_id' => $siswa->id, 'nilai' => random_int(65, 98)]);
                    }
                }
            }
        }
    }

    private function guru(string $nama, string $email, string $nip): Guru
    {
        $user = User::firstOrCreate(['email' => $email], ['name' => $nama, 'password' => 'password', 'role' => Role::Guru]);

        return Guru::firstOrCreate(['nip' => $nip], ['nama' => $nama, 'user_id' => $user->id]);
    }
}
