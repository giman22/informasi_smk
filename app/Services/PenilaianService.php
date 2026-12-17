<?php

namespace App\Services;

use App\Enums\JenisPenilaian;
use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\Siswa;
use Illuminate\Support\Collection;

/**
 * Menghitung nilai akhir per mapel dan leger kelas.
 *
 * Rumus: nilai akhir = jumlah (rata-rata komponen x bobot komponen) / jumlah bobot komponen yang sudah ada nilainya.
 * Komponen yang belum punya nilai sama sekali tidak ikut dihitung, sehingga nilai akhir
 * tetap wajar di tengah semester (misalnya sebelum UAS).
 */
class PenilaianService
{
    /**
     * Rata-rata tiap komponen untuk banyak siswa sekaligus.
     *
     * @param  array<int>  $siswaIds
     * @return array<int, array<string, float>> [siswa_id => [jenis => rata-rata]]
     */
    public function rataRataKomponen(Pengajaran $pengajaran, array $siswaIds): array
    {
        $rows = Nilai::query()
            ->join('penilaians', 'penilaians.id', '=', 'nilais.penilaian_id')
            ->where('penilaians.pengajaran_id', $pengajaran->id)
            ->whereIn('nilais.siswa_id', $siswaIds)
            ->whereNotNull('nilais.nilai')
            ->groupBy('nilais.siswa_id', 'penilaians.jenis')
            ->selectRaw('nilais.siswa_id, penilaians.jenis, AVG(nilais.nilai) as rata')
            ->get();

        $hasil = [];
        foreach ($rows as $row) {
            $hasil[$row->siswa_id][$row->jenis] = round((float) $row->rata, 2);
        }

        return $hasil;
    }

    /** @param array<string, float> $rataKomponen */
    public function hitungNilaiAkhir(Pengajaran $pengajaran, array $rataKomponen): ?float
    {
        $bobot = $pengajaran->bobot();
        $total = 0.0;
        $totalBobot = 0;

        foreach (JenisPenilaian::cases() as $jenis) {
            $b = $bobot[$jenis->value] ?? 0;
            if ($b <= 0 || ! array_key_exists($jenis->value, $rataKomponen)) {
                continue;
            }
            $total += $rataKomponen[$jenis->value] * $b;
            $totalBobot += $b;
        }

        return $totalBobot > 0 ? round($total / $totalBobot, 2) : null;
    }

    public function nilaiAkhirSiswa(Pengajaran $pengajaran, Siswa $siswa): ?float
    {
        $rata = $this->rataRataKomponen($pengajaran, [$siswa->id])[$siswa->id] ?? [];

        return $this->hitungNilaiAkhir($pengajaran, $rata);
    }

    public static function predikat(?float $nilai, int $kkm = 75): string
    {
        return match (true) {
            $nilai === null => '-',
            $nilai >= 90 => 'A',
            $nilai >= 80 => 'B',
            $nilai >= $kkm => 'C',
            default => 'D',
        };
    }

    /**
     * Leger nilai satu kelas. Nilai per mapel = nilai akhir rapor (lihat RaporService).
     *
     * @return array{
     *     pengajarans: Collection<int, Pengajaran>,
     *     baris: array<int, array{siswa: Siswa, nilai: array<int, float|null>, jumlah: float, rata_rata: float|null, ranking: int|null}>
     * }
     */
    public function leger(Kelas $kelas): array
    {
        $pengajarans = $kelas->pengajarans()
            ->with('mapel')
            ->get()
            ->sortBy(fn (Pengajaran $p) => [$p->mapel->urutan, $p->mapel->nama])
            ->values();

        $siswas = $kelas->siswas()->get();
        $siswaIds = $siswas->pluck('id')->all();

        // Nilai akhir sama persis dengan rapor (NH, pengetahuan PG+esai, keterampilan, bobot Nilai Rapor).
        $raporService = app(RaporService::class);
        $nilaiPerPengajaran = [];
        $remedialPer = [];
        foreach ($pengajarans as $pengajaran) {
            foreach ($raporService->barisPengajaran($pengajaran, $siswaIds) as $id => $b) {
                $nilaiPerPengajaran[$pengajaran->id][$id] = $b['nilai_akhir'];
                if ($b['wajib_remedial']) {
                    $remedialPer[$id][$pengajaran->id] = true;   // nilai awal di bawah KKM
                }
            }
        }

        $baris = [];
        foreach ($siswas as $siswa) {
            $nilai = [];
            foreach ($pengajarans as $pengajaran) {
                $nilai[$pengajaran->id] = $nilaiPerPengajaran[$pengajaran->id][$siswa->id] ?? null;
            }
            $terisi = array_filter($nilai, fn ($n) => $n !== null);
            $baris[$siswa->id] = [
                'siswa' => $siswa,
                'nilai' => $nilai,
                'remedial' => $remedialPer[$siswa->id] ?? [],
                'jumlah' => round(array_sum($terisi), 2),
                'rata_rata' => $terisi ? round(array_sum($terisi) / count($terisi), 2) : null,
                'ranking' => null,
            ];
        }

        // Ranking berdasarkan jumlah nilai (yang belum punya nilai tidak diberi ranking).
        $urut = collect($baris)->filter(fn ($b) => $b['rata_rata'] !== null)->sortByDesc('jumlah')->values();
        $ranking = 0;
        $sebelumnya = null;
        foreach ($urut as $i => $b) {
            if ($b['jumlah'] !== $sebelumnya) {
                $ranking = $i + 1;
                $sebelumnya = $b['jumlah'];
            }
            $baris[$b['siswa']->id]['ranking'] = $ranking;
        }

        return ['pengajarans' => $pengajarans, 'baris' => array_values($baris)];
    }

    /**
     * Data rapor satu siswa.
     *
     * @return array<int, array{mapel: string, kelompok: string, kkm: int, guru: string|null, komponen: array<string, float>, nilai_akhir: float|null, predikat: string}>
     */
    public function rapor(Siswa $siswa): array
    {
        if (! $siswa->kelas) {
            return [];
        }

        return $siswa->kelas->pengajarans()
            ->with(['mapel', 'guru'])
            ->get()
            ->sortBy(fn (Pengajaran $p) => [$p->mapel->urutan, $p->mapel->nama])
            ->map(function (Pengajaran $pengajaran) use ($siswa) {
                $komponen = $this->rataRataKomponen($pengajaran, [$siswa->id])[$siswa->id] ?? [];
                $akhir = $this->hitungNilaiAkhir($pengajaran, $komponen);

                return [
                    'mapel' => $pengajaran->mapel->nama,
                    'kelompok' => $pengajaran->mapel->kelompok,
                    'kkm' => $pengajaran->kkmBerlaku(),
                    'guru' => $pengajaran->guru?->nama,
                    'komponen' => $komponen,
                    'nilai_akhir' => $akhir,
                    'predikat' => self::predikat($akhir, $pengajaran->kkmBerlaku()),
                ];
            })
            ->values()
            ->all();
    }
}
