<?php

namespace App\Services;

use App\Enums\JenisPenilaian;
use App\Models\Absensi;
use App\Models\Nilai;
use App\Models\NilaiRapor;
use App\Models\Pengajaran;
use App\Models\Pertemuan;
use App\Models\Siswa;
use Illuminate\Support\Collection;

/**
 * Laporan pengisian nilai & absensi oleh guru, per pengajaran (guru - mapel - kelas).
 *
 * Kolom yang dihitung hanya kolom rapor yang dipakai (bobot > 0) dan yang memang diisi guru:
 * - Nilai harian: isian manual di Nilai Rapor, atau ada nilai tugas/ulangan harian.
 * - UTS/UAS esai: bila persen PG < 100 (bagian PG berasal dari CBT).
 * - UTS/UAS keterampilan.
 * Nilai PG CBT (UTS/UAS) ditampilkan sebagai informasi, tidak masuk persentase guru.
 * Absensi: jumlah pertemuan tercatat dan pertemuan yang absensinya belum lengkap.
 */
class LaporanPengisianService
{
    /** Kolom isian guru => label. */
    public const KOLOM = [
        'nh' => 'Nilai harian',
        'uts_esai' => 'UTS esai',
        'uts_k' => 'UTS keterampilan',
        'uas_esai' => 'UAS esai',
        'uas_k' => 'UAS keterampilan',
    ];

    /**
     * @param  array{tahun_ajaran_id?: int|null, kelas_id?: int|null, guru_id?: int|null, status?: string|null}  $filter
     * @return array{baris: array<int, array<string, mixed>>, ringkasan: array<string, mixed>}
     */
    public function laporan(array $filter = []): array
    {
        $pengajarans = Pengajaran::query()
            ->with(['guru', 'mapel', 'kelas.tahunAjaran'])
            ->whereHas('kelas', fn ($q) => $q
                ->when($filter['tahun_ajaran_id'] ?? null, fn ($q, $id) => $q->where('tahun_ajaran_id', $id)))
            ->when($filter['kelas_id'] ?? null, fn ($q, $id) => $q->where('kelas_id', $id))
            ->when($filter['guru_id'] ?? null, fn ($q, $id) => $id === 'tanpa' ? $q->whereNull('guru_id') : $q->where('guru_id', $id))
            ->get();

        $ids = $pengajarans->pluck('id')->all();
        $siswaPerKelas = Siswa::whereIn('kelas_id', $pengajarans->pluck('kelas_id')->unique())
            ->get(['id', 'kelas_id'])->groupBy('kelas_id')->map(fn (Collection $c) => $c->pluck('id')->all());

        // [pengajaran_id][kolom][siswa_id] = true
        $terisi = [];
        $tandai = function (int $p, string $k, int $s) use (&$terisi) {
            $terisi[$p][$k][$s] = true;
        };

        Nilai::query()
            ->join('penilaians', 'penilaians.id', '=', 'nilais.penilaian_id')
            ->whereIn('penilaians.pengajaran_id', $ids)
            ->whereNotNull('nilais.nilai')
            ->select('penilaians.pengajaran_id', 'penilaians.jenis', 'nilais.siswa_id')
            ->distinct()
            ->toBase()
            ->get()
            ->each(function ($r) use ($tandai) {
                $kolom = match ($r->jenis) {
                    JenisPenilaian::Tugas->value, JenisPenilaian::UlanganHarian->value => 'nh',
                    JenisPenilaian::Uts->value => 'uts_pg',
                    JenisPenilaian::Uas->value => 'uas_pg',
                    default => null,
                };
                if ($kolom) {
                    $tandai((int) $r->pengajaran_id, $kolom, (int) $r->siswa_id);
                }
            });

        $terakhir = [];
        NilaiRapor::whereIn('pengajaran_id', $ids)->get()->each(function (NilaiRapor $m) use ($tandai, &$terakhir) {
            $p = $m->pengajaran_id;
            foreach (['nh' => 'nh', 'uts_esai' => 'uts_esai', 'uts_keterampilan' => 'uts_k', 'uas_esai' => 'uas_esai', 'uas_keterampilan' => 'uas_k'] as $kolom => $k) {
                if ($m->{$kolom} !== null) {
                    $tandai($p, $k, $m->siswa_id);
                }
            }
            if ($m->updated_at && (! isset($terakhir[$p]) || $m->updated_at->gt($terakhir[$p]))) {
                $terakhir[$p] = $m->updated_at;
            }
        });

        // Absensi: pertemuan per pengajaran dan jumlah siswa yang sudah diabsen per pertemuan.
        $pertemuans = Pertemuan::whereIn('pengajaran_id', $ids)->get(['id', 'pengajaran_id', 'tanggal'])->groupBy('pengajaran_id');
        $diabsen = Absensi::whereIn('pertemuan_id', $pertemuans->flatten()->pluck('id'))
            ->selectRaw('pertemuan_id, count(*) as jumlah')->groupBy('pertemuan_id')->pluck('jumlah', 'pertemuan_id');

        $baris = [];
        foreach ($pengajarans as $p) {
            $siswa = $siswaPerKelas->get($p->kelas_id, []);
            $jumlahSiswa = count($siswa);
            $bobot = $p->bobotRapor();
            $persenPg = (int) $p->persen_pg;
            $dipakai = [
                'nh' => $bobot['nh'] > 0,
                'uts_esai' => $bobot['uts_p'] > 0 && $persenPg < 100,
                'uts_k' => $bobot['uts_k'] > 0,
                'uas_esai' => $bobot['uas_p'] > 0 && $persenPg < 100,
                'uas_k' => $bobot['uas_k'] > 0,
            ];

            $kolom = [];
            $wajib = 0;
            $isi = 0;
            foreach (self::KOLOM as $k => $label) {
                if (! $dipakai[$k]) {
                    $kolom[$k] = null;   // tidak dipakai di rapor

                    continue;
                }
                $n = count(array_intersect_key($terisi[$p->id][$k] ?? [], array_flip($siswa)));
                $kolom[$k] = ['terisi' => $n, 'total' => $jumlahSiswa];
                $wajib += $jumlahSiswa;
                $isi += $n;
            }
            $pg = [];
            foreach (['uts_pg' => 'uts_p', 'uas_pg' => 'uas_p'] as $k => $b) {
                $pg[$k] = $bobot[$b] > 0 && $persenPg > 0
                    ? ['terisi' => count(array_intersect_key($terisi[$p->id][$k] ?? [], array_flip($siswa))), 'total' => $jumlahSiswa]
                    : null;
            }

            $daftarPertemuan = $pertemuans->get($p->id, collect());
            $belumLengkap = $daftarPertemuan->filter(fn ($t) => (int) ($diabsen[$t->id] ?? 0) < $jumlahSiswa)->count();

            $persen = $wajib > 0 ? round($isi / $wajib * 100, 1) : null;
            $status = match (true) {
                $jumlahSiswa === 0 || $wajib === 0 => 'tanpa_data',
                $isi === 0 => 'belum',
                $isi >= $wajib => 'lengkap',
                default => 'sebagian',
            };

            $baris[] = [
                'pengajaran' => $p,
                'guru' => $p->guru?->nama,
                'mapel' => $p->mapel?->nama,
                'kelas' => $p->kelas?->nama,
                'jumlah_siswa' => $jumlahSiswa,
                'kolom' => $kolom,
                'pg' => $pg,
                'terisi' => $isi,
                'wajib' => $wajib,
                'persen' => $persen,
                'status' => $status,
                'kurang' => collect(self::KOLOM)->filter(fn ($l, $k) => $kolom[$k] && $kolom[$k]['terisi'] < $kolom[$k]['total'])->values()->all(),
                'pertemuan' => $daftarPertemuan->count(),
                'pertemuan_belum_lengkap' => $belumLengkap,
                'pertemuan_terakhir' => $daftarPertemuan->max('tanggal'),
                'terakhir_diisi' => $terakhir[$p->id] ?? null,
            ];
        }

        $status = $filter['status'] ?? null;
        if ($status === 'belum_lengkap') {
            $baris = array_filter($baris, fn ($b) => in_array($b['status'], ['belum', 'sebagian'], true));
        } elseif ($status) {
            $baris = array_filter($baris, fn ($b) => $b['status'] === $status);
        }

        usort($baris, fn ($a, $b) => [$a['guru'] === null, $a['guru'], $a['kelas'], $a['mapel']] <=> [$b['guru'] === null, $b['guru'], $b['kelas'], $b['mapel']]);

        return ['baris' => $baris, 'ringkasan' => $this->ringkasan($baris)];
    }

    /** Ringkasan seluruh baris, plus rekap per guru. */
    private function ringkasan(array $baris): array
    {
        $c = collect($baris);
        $wajib = $c->sum('wajib');
        $perGuru = $c->groupBy(fn ($b) => $b['guru'] ?? '(belum ada guru)')->map(function (Collection $g, $nama) {
            $w = $g->sum('wajib');

            return [
                'guru' => $nama,
                'pengajaran' => $g->count(),
                'lengkap' => $g->where('status', 'lengkap')->count(),
                'persen' => $w > 0 ? round($g->sum('terisi') / $w * 100, 1) : null,
                'pertemuan' => $g->sum('pertemuan'),
            ];
        })->sortBy([['persen', 'asc'], ['guru', 'asc']])->values()->all();

        return [
            'pengajaran' => $c->count(),
            'lengkap' => $c->where('status', 'lengkap')->count(),
            'sebagian' => $c->where('status', 'sebagian')->count(),
            'belum' => $c->where('status', 'belum')->count(),
            'persen' => $wajib > 0 ? round($c->sum('terisi') / $wajib * 100, 1) : null,
            'per_guru' => $perGuru,
        ];
    }

    public static function labelStatus(string $status): string
    {
        return match ($status) {
            'lengkap' => 'Lengkap',
            'sebagian' => 'Sebagian',
            'belum' => 'Belum diisi',
            default => 'Tidak ada data',
        };
    }
}
