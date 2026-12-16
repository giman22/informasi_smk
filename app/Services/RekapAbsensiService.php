<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use Carbon\CarbonInterface;

/**
 * Rekap absensi per siswa dalam rentang tanggal tertentu.
 * Absensi dicatat per pertemuan (per jam mapel), jadi angka rekap = jumlah pertemuan.
 * Rentang tanggal menentukan jenis rekap: satu hari (harian), satu bulan (bulanan), atau satu semester.
 */
class RekapAbsensiService
{
    /**
     * @param  array<int>  $siswaIds
     * @return array<int, array{H: int, S: int, I: int, A: int}>
     */
    public function hitung(array $siswaIds, CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $rows = Absensi::query()
            ->join('pertemuans', 'pertemuans.id', '=', 'absensis.pertemuan_id')
            ->whereIn('absensis.siswa_id', $siswaIds)
            ->whereBetween('pertemuans.tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->groupBy('absensis.siswa_id', 'absensis.status')
            ->selectRaw('absensis.siswa_id, absensis.status, COUNT(*) as jumlah')
            ->get();

        $hasil = [];
        foreach ($siswaIds as $id) {
            $hasil[$id] = ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0];
        }
        foreach ($rows as $row) {
            $status = $row->status instanceof \BackedEnum ? $row->status->value : $row->status;
            $hasil[$row->siswa_id][$status] = (int) $row->jumlah;
        }

        return $hasil;
    }

    /**
     * @return array<int, array{siswa: Siswa, H: int, S: int, I: int, A: int, total: int, persen_hadir: float|null}>
     */
    public function rekapKelas(Kelas $kelas, CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $siswas = $kelas->siswas()->get();
        $rekap = $this->hitung($siswas->pluck('id')->all(), $dari, $sampai);

        return $siswas->map(fn (Siswa $siswa) => $this->baris($siswa, $rekap[$siswa->id]))->all();
    }

    public function rekapSiswa(Siswa $siswa, CarbonInterface $dari, CarbonInterface $sampai): array
    {
        return $this->baris($siswa, $this->hitung([$siswa->id], $dari, $sampai)[$siswa->id]);
    }

    /** @param array{H: int, S: int, I: int, A: int} $jumlah */
    private function baris(Siswa $siswa, array $jumlah): array
    {
        $total = array_sum($jumlah);

        return [
            'siswa' => $siswa,
            ...$jumlah,
            'total' => $total,
            'persen_hadir' => $total > 0 ? round($jumlah['H'] / $total * 100, 1) : null,
        ];
    }
}
