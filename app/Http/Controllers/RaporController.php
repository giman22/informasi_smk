<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\User;
use App\Services\PenilaianService;
use App\Services\RekapAbsensiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RaporController extends Controller
{
    public function __invoke(Request $request, Siswa $siswa, PenilaianService $penilaian, RekapAbsensiService $rekap): Response
    {
        abort_unless(self::bolehLihat($request->user(), $siswa), 403);

        $siswa->load('kelas.tahunAjaran', 'kelas.jurusan', 'kelas.waliKelas');

        $absensi = ['S' => 0, 'I' => 0, 'A' => 0];
        if ($tahunAjaran = $siswa->kelas?->tahunAjaran) {
            [$dari, $sampai] = $tahunAjaran->rentang();
            $absensi = $rekap->rekapSiswa($siswa, $dari, $sampai);
        }

        $pdf = Pdf::loadView('pdf.rapor', [
            'siswa' => $siswa,
            'rapor' => $penilaian->rapor($siswa),
            'absensi' => $absensi,
        ])->setPaper('a4');

        return $pdf->stream('rapor-'.$siswa->nis.'.pdf');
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
