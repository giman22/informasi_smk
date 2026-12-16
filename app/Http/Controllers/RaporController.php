<?php

namespace App\Http\Controllers;

use App\Models\KehadiranRapor;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Services\RaporService;
use App\Services\RekapAbsensiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RaporController extends Controller
{
    public function __invoke(Request $request, Siswa $siswa, RaporService $rapor, RekapAbsensiService $rekap): Response
    {
        abort_unless(self::bolehLihat($request->user(), $siswa), 403);

        return $this->pdf([$siswa], $rapor, $rekap)->stream('rapor-'.$siswa->nis.'.pdf');
    }

    /** Rapor satu kelas dalam satu PDF (satu siswa per halaman). */
    public function kelas(Request $request, Kelas $kelas, RaporService $rapor, RekapAbsensiService $rekap): Response
    {
        $boleh = $request->user()?->kelasYangDiwalikan();
        abort_unless($request->user()?->aktif && ($boleh === null || in_array($kelas->id, array_map('intval', $boleh), true)), 403);

        $siswas = $kelas->siswas()->orderBy('nama')->get();
        abort_if($siswas->isEmpty(), 404, 'Belum ada siswa di kelas ini.');

        return $this->pdf($siswas->all(), $rapor, $rekap)->stream('rapor-'.str($kelas->nama)->slug().'.pdf');
    }

    /** @param array<int, Siswa> $siswas */
    private function pdf(array $siswas, RaporService $rapor, RekapAbsensiService $rekap)
    {
        @set_time_limit(300);
        $daftar = [];
        foreach ($siswas as $siswa) {
            $siswa->load('kelas.tahunAjaran', 'kelas.jurusan', 'kelas.waliKelas');
            $absensi = ['S' => 0, 'I' => 0, 'A' => 0];
            if ($tahunAjaran = $siswa->kelas?->tahunAjaran) {
                $manual = KehadiranRapor::where('siswa_id', $siswa->id)->where('tahun_ajaran_id', $tahunAjaran->id)->first();
                if ($manual) {
                    $absensi = ['S' => $manual->sakit, 'I' => $manual->izin, 'A' => $manual->alpa];
                } else {
                    [$dari, $sampai] = $tahunAjaran->rentang();
                    $absensi = $rekap->rekapSiswa($siswa, $dari, $sampai);
                }
            }
            $daftar[] = ['siswa' => $siswa, 'rapor' => $rapor->rapor($siswa), 'absensi' => $absensi];
        }

        return Pdf::loadView('pdf.rapor', ['daftar' => $daftar, 'tanggal' => now()->translatedFormat('d F Y')])->setPaper('a4');
    }

    public static function bolehLihat(?User $user, Siswa $siswa): bool
    {
        if (! $user || ! $user->aktif) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isGuru()) {
            return $siswa->kelas_id !== null && in_array((int) $siswa->kelas_id, array_map('intval', $user->kelasYangDiwalikan() ?? []), true);
        }

        return in_array((int) $siswa->id, array_map('intval', $user->siswaTerkaitIds()), true);
    }
}
