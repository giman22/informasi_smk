<?php

namespace App\Services;

use App\Enums\JenisPenilaian;
use App\Models\CatatanRapor;
use App\Models\EkskulSiswa;
use App\Models\KehadiranRapor;
use App\Models\Nilai;
use App\Models\NilaiRapor;
use App\Models\Pengajaran;
use App\Models\Siswa;
use Illuminate\Support\Str;

/**
 * Rapor format sekolah.
 *
 * - Nilai harian   = isian guru (Nilai Rapor) bila ada; selain itu rata-rata nilai tugas + ulangan harian.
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
        $kkm = $pengajaran->kkmBerlaku();
        $persen = (int) $pengajaran->persen_pg;
        $bobot = $pengajaran->bobotRapor();

        $hasil = [];
        foreach ($siswaIds as $id) {
            $p = $pen[$id] ?? [];
            $m = $manual->get($id);
            $kolom = [
                // Nilai harian manual dari guru menggantikan rata-rata UH/tugas bila diisi.
                'nh' => $m?->nh ?? ($p['nh'] ?? null),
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
                'nh_cbt' => $p['nh'] ?? null,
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

    /**
     * Kehadiran rapor banyak siswa: isian wali kelas; bila kosong, rekap absensi pertemuan.
     *
     * @param  iterable<Siswa>  $siswas  (dengan relasi kelas.tahunAjaran)
     * @return array<int, array{S: int, I: int, A: int}>
     */
    public function kehadiranBanyak(iterable $siswas): array
    {
        $siswas = collect($siswas);
        $manual = KehadiranRapor::whereIn('siswa_id', $siswas->pluck('id'))->get()->groupBy('siswa_id');
        $hasil = [];
        $perlu = [];
        foreach ($siswas as $s) {
            $ta = $s->kelas?->tahunAjaran;
            $m = $ta ? $manual->get($s->id)?->firstWhere('tahun_ajaran_id', $ta->id) : null;
            $hasil[$s->id] = $m ? ['S' => $m->sakit, 'I' => $m->izin, 'A' => $m->alpa] : ['S' => 0, 'I' => 0, 'A' => 0];
            if (! $m && $ta) {
                $perlu[$ta->id][] = $s->id;
            }
        }
        foreach ($perlu as $ids) {
            [$dari, $sampai] = $siswas->firstWhere('id', $ids[0])->kelas->tahunAjaran->rentang();
            foreach (app(RekapAbsensiService::class)->hitung($ids, $dari, $sampai) as $id => $j) {
                $hasil[$id] = ['S' => $j['S'], 'I' => $j['I'], 'A' => $j['A']];
            }
        }

        return $hasil;
    }

    /** Catatan wali kelas otomatis dari nilai, ekskul, dan kehadiran. */
    public static function catatanOtomatis(Siswa $siswa, array $rapor, array $absensi): string
    {
        $panggilan = 'Ananda '.Str::of($siswa->nama)->title()->explode(' ')->first();
        $nilai = collect($rapor['baris'])->filter(fn ($b) => $b['nilai_akhir'] !== null);
        $kal = [];

        if ($nilai->isEmpty()) {
            $kal[] = "{$panggilan} belum memiliki nilai akhir pada semester ini.";
        } else {
            $rata = $nilai->avg('nilai_akhir');
            $kkm = (int) round($nilai->avg('kkm'));
            $mutu = match (true) {
                $rata >= 90 => 'sangat baik',
                $rata >= 80 => 'baik',
                $rata >= $kkm => 'cukup baik',
                default => 'masih perlu ditingkatkan',
            };
            $terbaik = $nilai->sortByDesc('nilai_akhir')->take(2)->pluck('mapel')->all();
            $kal[] = "{$panggilan} menunjukkan hasil belajar yang {$mutu} dengan rata-rata nilai ".number_format($rata, 1, ',', '')
                .', terutama pada mata pelajaran '.implode(' dan ', $terbaik).'.';
        }

        $remedial = collect($rapor['baris'])->filter(fn ($b) => $b['remedial'])->pluck('mapel')->unique()->values();
        if ($remedial->isNotEmpty()) {
            $daftar = $remedial->count() > 3 ? $remedial->take(3)->implode(', ').' dan '.($remedial->count() - 3).' mapel lainnya' : $remedial->implode(', ');
            $kal[] = "Perlu mengikuti perbaikan pada {$daftar}.";
        } elseif ($nilai->isNotEmpty()) {
            $kal[] = 'Seluruh mata pelajaran telah tuntas.';
        }

        $ekskul = collect($rapor['ekskul']);
        if ($ekskul->isNotEmpty()) {
            $baik = $ekskul->filter(fn ($e) => in_array($e->predikat, ['A', 'B'], true))->pluck('nama');
            $kal[] = $baik->isNotEmpty()
                ? 'Aktif dan berprestasi dalam kegiatan '.$baik->implode(', ').'.'
                : 'Perlu lebih aktif dalam kegiatan '.$ekskul->pluck('nama')->implode(', ').'.';
        } else {
            $kal[] = 'Diharapkan ikut aktif dalam kegiatan ekstrakurikuler.';
        }

        $alpa = (int) ($absensi['A'] ?? 0);
        $tidakHadir = $alpa + (int) ($absensi['S'] ?? 0) + (int) ($absensi['I'] ?? 0);
        $kal[] = match (true) {
            $alpa >= 3 => "Kedisiplinan kehadiran perlu ditingkatkan (alpha {$alpa} hari).",
            $alpa > 0 => 'Hindari ketidakhadiran tanpa keterangan.',
            $tidakHadir === 0 => 'Kehadiran sangat baik, pertahankan.',
            default => 'Kehadiran baik.',
        };
        $kal[] = 'Terus semangat belajar dan tingkatkan prestasimu.';

        return implode(' ', $kal);
    }

    /**
     * Catatan yang tercetak untuk banyak siswa: tulisan wali kelas bila ada, selain itu otomatis.
     *
     * @return array<int, array{teks: string, manual: bool, otomatis: string}>
     */
    public function catatanBanyak(iterable $siswas, array $rapor, array $absensi): array
    {
        $siswas = collect($siswas);
        $manual = CatatanRapor::whereIn('siswa_id', $siswas->pluck('id'))->get()->groupBy('siswa_id');
        $hasil = [];
        foreach ($siswas as $s) {
            $auto = self::catatanOtomatis($s, $rapor[$s->id], $absensi[$s->id] ?? []);
            $m = $manual->get($s->id)?->firstWhere('tahun_ajaran_id', $s->kelas?->tahun_ajaran_id);
            $hasil[$s->id] = ['teks' => $m?->catatan ?: $auto, 'manual' => (bool) $m, 'otomatis' => $auto];
        }

        return $hasil;
    }
}
