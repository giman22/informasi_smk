<?php

namespace App\Services;

use App\Enums\JenisPenilaian;
use App\Models\EkskulSiswa;
use App\Models\Nilai;
use App\Models\NilaiRapor;
use App\Models\Pengajaran;
use App\Models\Siswa;

/**
 * Rapor format sekolah.
 *
 * - Nilai harian   = rata-rata nilai tugas + ulangan harian.
 * - Pengetahuan    = PG (nilai CBT UTS/UAS) x persen PG + esai guru x (100 - persen PG).
 *                    Tanpa nilai PG = belum mengikuti; esai yang belum dinilai sementara diabaikan.
 * - Keterampilan   = diisi guru.
 * - Nilai akhir    = jumlah (kolom x bobot) / jumlah bobot kolom yang sudah ada nilainya.
 * - Keterangan     = Remedial bila ada kolom berbobot yang belum diikuti atau di bawah KKM.
 */
class RaporService
{
    /** Nilai PG (CBT) dan nilai harian dari tabel penilaian. */
    public function nilaiPenilaian(Pengajaran $pengajaran, array $siswaIds): array
    {
        $rows = Nilai::query()
            ->join('penilaians', 'penilaians.id', '=', 'nilais.penilaian_id')
            ->where('penilaians.pengajaran_id', $pengajaran->id)
            ->whereIn('nilais.siswa_id', $siswaIds)
            ->whereNotNull('nilais.nilai')
            ->get(['nilais.siswa_id', 'penilaians.jenis', 'nilais.nilai']);

        $kumpul = [];
        foreach ($rows as $r) {
            $jenis = $r->jenis instanceof JenisPenilaian ? $r->jenis->value : $r->jenis;
            $kolom = match ($jenis) {
                JenisPenilaian::Tugas->value, JenisPenilaian::UlanganHarian->value => 'nh',
                JenisPenilaian::Uts->value => 'uts_pg',
                JenisPenilaian::Uas->value => 'uas_pg',
                default => null,
            };
            if ($kolom) {
                $kumpul[$r->siswa_id][$kolom][] = (float) $r->nilai;
            }
        }

        $hasil = [];
        foreach ($kumpul as $siswaId => $kolom) {
            foreach ($kolom as $k => $daftar) {
                $hasil[$siswaId][$k] = round(array_sum($daftar) / count($daftar), 2);
            }
        }

        return $hasil;
    }

    public static function pengetahuan(?float $pg, ?float $esai, int $persenPg): ?float
    {
        $persenPg = max(0, min(100, $persenPg));
        if ($persenPg > 0 && $pg === null) {
            return null;   // belum ikut ujian CBT: dianggap belum mengikuti
        }
        $bagian = [];
        if ($persenPg > 0 && $pg !== null) {
            $bagian[] = [$pg, $persenPg];
        }
        if ($persenPg < 100 && $esai !== null) {
            $bagian[] = [$esai, 100 - $persenPg];
        }
        if (! $bagian) {
            return null;
        }
        $total = array_sum(array_map(fn ($b) => $b[0] * $b[1], $bagian));

        return round($total / array_sum(array_column($bagian, 1)), 2);
    }

    /**
     * Baris rapor satu pengajaran untuk banyak siswa.
     *
     * @return array<int, array<string, mixed>> [siswa_id => baris]
     */
    public function barisPengajaran(Pengajaran $pengajaran, array $siswaIds): array
    {
        $pen = $this->nilaiPenilaian($pengajaran, $siswaIds);
        $manual = NilaiRapor::where('pengajaran_id', $pengajaran->id)->whereIn('siswa_id', $siswaIds)->get()->keyBy('siswa_id');
        $kkm = (int) ($pengajaran->mapel?->kkm ?? 75);
        $persen = (int) $pengajaran->persen_pg;
        $bobot = $pengajaran->bobotRapor();

        $hasil = [];
        foreach ($siswaIds as $id) {
            $p = $pen[$id] ?? [];
            $m = $manual->get($id);
            $kolom = [
                'nh' => $p['nh'] ?? null,
                'uts_p' => self::pengetahuan($p['uts_pg'] ?? null, $m?->uts_esai, $persen),
                'uts_k' => $m?->uts_keterampilan,
                'uas_p' => self::pengetahuan($p['uas_pg'] ?? null, $m?->uas_esai, $persen),
                'uas_k' => $m?->uas_keterampilan,
            ];

            $total = 0.0;
            $totalBobot = 0;
            $belum = [];
            $bawah = [];
            foreach (Pengajaran::KOLOM_RAPOR as $k => $label) {
                if (($bobot[$k] ?? 0) <= 0) {
                    continue;
                }
                if ($kolom[$k] === null) {
                    $belum[] = $label;

                    continue;
                }
                $total += $kolom[$k] * $bobot[$k];
                $totalBobot += $bobot[$k];
                if ($kolom[$k] < $kkm) {
                    $bawah[] = $label;
                }
            }
            $akhir = $totalBobot > 0 ? round($total / $totalBobot, 2) : null;

            // Esai yang belum dinilai guru padahal PG sudah ada.
            $esaiKosong = [];
            if ($persen < 100) {
                foreach (['uts' => 'UTS', 'uas' => 'UAS'] as $u => $lbl) {
                    if (isset($p[$u.'_pg']) && $m?->{$u.'_esai'} === null) {
                        $esaiKosong[] = $lbl;
                    }
                }
            }

            $hasil[$id] = [
                'pengajaran_id' => $pengajaran->id,
                'mapel' => $pengajaran->mapel?->nama,
                'kelompok' => $pengajaran->mapel?->kelompok,
                'kkm' => $kkm,
                'guru' => $pengajaran->guru?->nama,
                'pg' => ['uts' => $p['uts_pg'] ?? null, 'uas' => $p['uas_pg'] ?? null],
                'kolom' => $kolom,
                'nilai_akhir' => $akhir,
                'predikat' => PenilaianService::predikat($akhir, $kkm),
                'belum' => $belum,
                'bawah_kkm' => $bawah,
                'esai_kosong' => $esaiKosong,
                'remedial' => (bool) ($belum || $bawah),
                'keterangan' => self::keterangan($belum, $bawah, $akhir),
            ];
        }

        return $hasil;
    }

    public static function keterangan(array $belum, array $bawah, ?float $akhir): string
    {
        if ($akhir === null && ! $bawah) {
            return 'Belum ada nilai';
        }
        if (! $belum && ! $bawah) {
            return 'Tuntas';
        }
        $isi = [];
        if ($belum) {
            $isi[] = 'Belum mengikuti '.implode(', ', $belum);
        }
        if ($bawah) {
            $isi[] = 'Di bawah KKM: '.implode(', ', $bawah);
        }

        return 'Remedial ('.implode('; ', $isi).')';
    }

    /** Data lengkap rapor satu siswa. */
    public function rapor(Siswa $siswa): array
    {
        return $this->raporBanyak([$siswa])[$siswa->id];
    }

    /**
     * Rapor banyak siswa sekaligus (mis. satu kelas): query dihitung per mapel, bukan per siswa.
     *
     * @param  array<int, Siswa>  $siswas
     * @return array<int, array> [siswa_id => rapor]
     */
    public function raporBanyak(array $siswas): array
    {
        $hasil = [];
        $perKelas = collect($siswas)->groupBy(fn (Siswa $s) => (int) $s->kelas_id);
        $ekskul = EkskulSiswa::whereIn('siswa_id', collect($siswas)->pluck('id'))->orderBy('id')->get()->groupBy('siswa_id');

        foreach ($perKelas as $kelasId => $kumpulan) {
            $ids = $kumpulan->pluck('id')->all();
            $barisPer = array_fill_keys($ids, []);
            $kelas = $kumpulan->first()->kelas;
            if ($kelas) {
                $pengajarans = $kelas->pengajarans()->with(['mapel', 'guru'])->get()
                    ->sortBy(fn (Pengajaran $p) => [$p->mapel->urutan, $p->mapel->nama]);
                foreach ($pengajarans as $p) {
                    foreach ($this->barisPengajaran($p, $ids) as $id => $b) {
                        $barisPer[$id][] = $b;
                    }
                }
            }
            foreach ($kumpulan as $siswa) {
                $hasil[$siswa->id] = $this->susun($barisPer[$siswa->id], ($ekskul->get($siswa->id) ?? collect())
                    ->when($kelas, fn ($c) => $c->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))->values());
            }
        }

        return $hasil;
    }

    private function susun(array $baris, $ekskul): array
    {
        // Lembar perbaikan: satu baris per kolom yang perlu diperbaiki.
        $perbaikan = [];
        foreach ($baris as $b) {
            foreach (Pengajaran::KOLOM_RAPOR as $k => $label) {
                if (in_array($label, $b['belum'], true) || in_array($label, $b['bawah_kkm'], true)) {
                    $perbaikan[] = ['mapel' => $b['mapel'], 'komponen' => $label, 'nilai_awal' => $b['kolom'][$k]];
                }
            }
        }

        return ['baris' => $baris, 'perbaikan' => $perbaikan, 'ekskul' => $ekskul];
    }
}
