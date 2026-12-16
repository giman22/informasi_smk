<?php

namespace App\Services;

use App\Enums\JenisPenilaian;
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
        $total = ['penilaian' => 0, 'nilai' => 0, 'tidak_cocok' => 0];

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
        $out = ['ref' => $item['ref'], 'judul' => $item['judul'], 'kelas' => [], 'tidak_cocok' => [], 'tanpa_pengajaran' => []];
        $mapel = Mapel::find($item['mapel_id'] ?? 0);
        if (! $mapel) {
            $out['error'] = 'Mapel tujuan tidak ditemukan di SIS.';

            return $out;
        }
        $out['mapel'] = $mapel->nama;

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
                $out['tanpa_pengajaran'][] = $kelas?->nama;

                continue;
            }
            $ref = Str::limit('cbt:'.$item['ref'].':'.$jenis->value.':'.$kelasId, 120, '');
            $penilaian = Penilaian::updateOrCreate(['ref' => $ref], [
                'pengajaran_id' => $pengajaran->id, 'jenis' => $jenis, 'judul' => $item['judul'], 'tanggal' => $tanggal,
            ]);
            foreach ($nilaiSiswa as $siswaId => $nilai) {
                $penilaian->nilais()->updateOrCreate(['siswa_id' => $siswaId], ['nilai' => $nilai]);
            }
            $out['kelas'][] = ['kelas' => $kelas?->nama, 'siswa' => count($nilaiSiswa)];
            $total['penilaian']++;
            $total['nilai'] += count($nilaiSiswa);
        }
        $out['tidak_cocok'] = array_slice($out['tidak_cocok'], 0, 50);

        return $out;
    }
}
