<?php

namespace App\Services;

use App\Enums\JenisPenilaian;
use App\Enums\Semester;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengajaran;
use App\Models\Pengaturan;
use App\Models\Penilaian;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menerima nilai dari CBT (Moodle / Panel Lentera) dan menyimpannya sebagai penilaian di SIS.
 *
 * Setiap kuis dikirim bersama mapel SIS tujuannya. Siswa dicocokkan lewat NISN, lalu NIS
 * (username Moodle). Penilaian dibuat per kelas sesuai kelas siswa di SIS, memakai
 * pembagian mengajar mapel + kelas tersebut. Sinkron ulang memperbarui nilai yang sama.
 */
class SinkronCbtService
{
    /** Penilaian baru dari CBT langsung dikunci (bawaan: ya). Diatur admin di menu Integrasi CBT. */
    public static function kunciOtomatis(): bool
    {
        return Pengaturan::ambil('cbt_kunci_otomatis', '1') === '1';
    }

    /** Data rujukan untuk pemetaan di Panel Lentera. */
    public function referensi(): array
    {
        $ta = TahunAjaran::aktif();

        return [
            'tahun_ajaran' => $ta?->label,
            'jenis' => collect(JenisPenilaian::cases())->map(fn ($j) => ['kode' => $j->value, 'nama' => $j->getLabel()])->values(),
            'mapel' => Mapel::orderBy('urutan')->orderBy('nama')->get(['id', 'kode', 'nama']),
            'kelas' => Kelas::when($ta, fn ($q) => $q->where('tahun_ajaran_id', $ta->id))->orderBy('nama')->get(['id', 'nama']),
            'siswa' => Siswa::count(),
        ];
    }

    /**
     * @param  array{jenis:string, tanggal?:string, items:array}  $data
     * @return array<string, mixed>
     */
    public function impor(array $data): array
    {
        $jenis = JenisPenilaian::from($data['jenis']);
        $tanggal = $data['tanggal'] ?? now()->toDateString();
        $hasil = [];
        $total = ['penilaian' => 0, 'nilai' => 0, 'tidak_cocok' => 0, 'dipertahankan' => 0];

        DB::transaction(function () use ($data, $jenis, $tanggal, &$hasil, &$total) {
            foreach ($data['items'] as $item) {
                $hasil[] = $this->imporItem($item, $jenis, $tanggal, $total);
            }
        });

        $ringkas = [
            'waktu' => now()->toDateTimeString(),
            'jenis' => $jenis->getLabel(),
            'kuis' => count($data['items']),
        ] + $total;
        Pengaturan::simpan('cbt_terakhir', json_encode($ringkas));

        return ['ok' => true, 'ringkasan' => $ringkas, 'items' => $hasil];
    }

    private function imporItem(array $item, JenisPenilaian $jenis, string $tanggal, array &$total): array
    {
        $out = ['ref' => $item['ref'], 'judul' => $item['judul'], 'kelas' => [], 'tidak_cocok' => [], 'tanpa_pengajaran' => [], 'pengajaran_baru' => []];
        $mapel = Mapel::find($item['mapel_id'] ?? 0);
        if (! $mapel && trim((string) ($item['mapel_baru'] ?? '')) !== '') {
            $mapel = $this->mapelBaru(trim($item['mapel_baru']));
            $out['mapel_baru'] = true;
        }
        if (! $mapel) {
            $out['error'] = 'Mapel tujuan tidak ditemukan di SIS.';

            return $out;
        }
        $out['mapel'] = $mapel->nama;
        $out['mapel_id'] = $mapel->id;

        // Cocokkan siswa: NISN, lalu NIS (username Moodle biasanya NISN/NIS).
        $kunci = collect($item['nilai'])->flatMap(fn ($n) => array_filter([$n['nisn'] ?? null, $n['username'] ?? null]))
            ->map(fn ($v) => trim((string) $v))->filter()->unique()->values();
        $siswas = Siswa::whereIn('nisn', $kunci)->orWhereIn('nis', $kunci)->get(['id', 'nis', 'nisn', 'kelas_id', 'nama']);
        $byNisn = $siswas->whereNotNull('nisn')->keyBy(fn ($s) => (string) $s->nisn);
        $byNis = $siswas->keyBy(fn ($s) => (string) $s->nis);

        $perKelas = [];
        foreach ($item['nilai'] as $n) {
            $siswa = null;
            foreach ([$n['nisn'] ?? null, $n['username'] ?? null] as $k) {
                $k = trim((string) $k);
                if ($k !== '' && ($siswa = $byNisn->get($k) ?? $byNis->get($k))) {
                    break;
                }
            }
            if (! $siswa || ! $siswa->kelas_id) {
                $out['tidak_cocok'][] = trim(($n['username'] ?? '').' '.($n['nama'] ?? ''));
                $total['tidak_cocok']++;

                continue;
            }
            $perKelas[$siswa->kelas_id][$siswa->id] = $n['nilai'] === null ? null : round((float) $n['nilai'], 2);
        }

        foreach ($perKelas as $kelasId => $nilaiSiswa) {
            $pengajaran = Pengajaran::where('mapel_id', $mapel->id)->where('kelas_id', $kelasId)->first();
            $kelas = Kelas::find($kelasId);
            if (! $pengajaran) {
                // Buat pembagian mengajar otomatis; guru bisa diisi admin belakangan.
                $pengajaran = Pengajaran::create(['mapel_id' => $mapel->id, 'kelas_id' => $kelasId, 'guru_id' => null]);
                $out['pengajaran_baru'][] = $kelas?->nama;
            }
            $ref = Str::limit('cbt:'.$item['ref'].':'.$jenis->value.':'.$kelasId, 120, '');
            $penilaian = Penilaian::firstOrNew(['ref' => $ref]);
            if (! $penilaian->exists) {
                $penilaian->terkunci = self::kunciOtomatis();
            }
            $penilaian->fill(['pengajaran_id' => $pengajaran->id, 'jenis' => $jenis, 'judul' => $item['judul'], 'tanggal' => $tanggal])->save();
            $ada = $penilaian->nilais()->whereIn('siswa_id', array_keys($nilaiSiswa))->get()->keyBy('siswa_id');
            foreach ($nilaiSiswa as $siswaId => $nilai) {
                $baris = $ada->get($siswaId) ?? $penilaian->nilais()->make(['siswa_id' => $siswaId]);
                // Nilai yang pernah diubah guru dipertahankan (bisa dikembalikan ke nilai CBT); nilai asli CBT selalu diperbarui.
                $pertahankan = $baris->exists && $baris->diubahDariCbt();
                $baris->nilai_cbt = $nilai;
                if ($pertahankan) {
                    $total['dipertahankan']++;
                } else {
                    $baris->nilai = $nilai;
                }
                $baris->save();
            }
            $out['kelas'][] = ['kelas' => $kelas?->nama, 'siswa' => count($nilaiSiswa)];
            $total['penilaian']++;
            $total['nilai'] += count($nilaiSiswa);
        }
        $out['tidak_cocok'] = array_slice($out['tidak_cocok'], 0, 50);

        return $out;
    }

    private function mapelBaru(string $nama): Mapel
    {
        $ada = Mapel::whereRaw('LOWER(nama) = ?', [Str::lower($nama)])->first();
        if ($ada) {
            return $ada;
        }
        $dasar = Str::upper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($nama)) ?: 'MAPEL', 16, ''));
        $kode = $dasar;
        for ($i = 2; Mapel::where('kode', $kode)->exists(); $i++) {
            $kode = Str::limit($dasar, 16, '').$i;
        }

        return Mapel::create(['kode' => $kode, 'nama' => $nama]);
    }

    /**
     * Impor data siswa dari akun Moodle: username = NISN, nama depan = nama, nama belakang = kelas.
     *
     * @param  array{tahun_ajaran:array{nama:string, semester:string}, siswa:array}  $data
     */
    public function imporSiswa(array $data): array
    {
        $r = ['tahun_ajaran' => null, 'kelas_baru' => 0, 'siswa_baru' => 0, 'siswa_diperbarui' => 0, 'dilewati' => []];

        DB::transaction(function () use ($data, &$r) {
            $ta = TahunAjaran::firstOrNew(['nama' => $data['tahun_ajaran']['nama'], 'semester' => $data['tahun_ajaran']['semester']]);
            $ta->aktif = true;
            $ta->save();
            $r['tahun_ajaran'] = $ta->label;

            $kelasCache = [];
            foreach ($data['siswa'] as $s) {
                $nisn = trim((string) $s['nisn']);
                $namaKelas = preg_replace('/\s+/', ' ', trim((string) ($s['kelas'] ?? '')));
                if ($nisn === '' || $namaKelas === '') {
                    $r['dilewati'][] = trim($nisn.' '.($s['nama'] ?? '')).' (kelas kosong)';

                    continue;
                }
                if (! isset($kelasCache[$namaKelas])) {
                    $kelas = Kelas::where('tahun_ajaran_id', $ta->id)->where('nama', $namaKelas)->first();
                    if (! $kelas) {
                        [$tingkat, $jur] = $this->uraiKelas($namaKelas);
                        $jurusan = Jurusan::firstOrCreate(['kode' => $jur], ['nama' => $jur]);
                        $kelas = Kelas::create(['nama' => $namaKelas, 'tingkat' => $tingkat, 'jurusan_id' => $jurusan->id, 'tahun_ajaran_id' => $ta->id]);
                        $r['kelas_baru']++;
                    }
                    $kelasCache[$namaKelas] = $kelas->id;
                }
                $siswa = Siswa::where('nisn', $nisn)->orWhere('nis', $nisn)->first();
                $isi = ['nama' => trim((string) $s['nama']) ?: $nisn, 'kelas_id' => $kelasCache[$namaKelas]];
                if ($siswa) {
                    $siswa->fill($isi + ['nisn' => $siswa->nisn ?: $nisn])->save();
                    $r['siswa_diperbarui']++;
                } else {
                    Siswa::create($isi + ['nis' => $nisn, 'nisn' => $nisn]);
                    $r['siswa_baru']++;
                }
            }
        });
        $r['dilewati'] = array_slice($r['dilewati'], 0, 50);

        return ['ok' => true] + $r;
    }

    /** "XI RPL 1" -> ['XI', 'RPL'], "10 TKJ" -> ['X', 'TKJ']. */
    private function uraiKelas(string $nama): array
    {
        $bagian = preg_split('/\s+/', Str::upper($nama));
        $angka = ['10' => 'X', '11' => 'XI', '12' => 'XII', '13' => 'XIII'];
        $tingkat = $angka[$bagian[0]] ?? (in_array($bagian[0], ['X', 'XI', 'XII', 'XIII'], true) ? $bagian[0] : Str::limit($bagian[0], 5, ''));
        $jur = Str::limit(preg_replace('/[^A-Z0-9]/', '', $bagian[1] ?? '') ?: 'UMUM', 20, '');

        return [$tingkat, $jur];
    }
}
