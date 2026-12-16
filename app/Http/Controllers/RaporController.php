<?php

namespace App\Http\Controllers;

use App\Models\KehadiranRapor;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Services\RaporService;
use App\Services\RekapAbsensiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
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
        $siswas = (new Collection($siswas))->load('kelas.tahunAjaran', 'kelas.jurusan', 'kelas.waliKelas');
        $data = $rapor->raporBanyak($siswas->all());

        // Kehadiran: isian wali kelas; bila kosong, rekap absensi pertemuan.
        $manual = KehadiranRapor::whereIn('siswa_id', $siswas->pluck('id'))->get()->groupBy('siswa_id');
        $absensi = [];
        $rekapPerlu = [];
        foreach ($siswas as $s) {
            $ta = $s->kelas?->tahunAjaran;
            $m = $ta ? $manual->get($s->id)?->firstWhere('tahun_ajaran_id', $ta->id) : null;
            $absensi[$s->id] = $m ? ['S' => $m->sakit, 'I' => $m->izin, 'A' => $m->alpa] : ['S' => 0, 'I' => 0, 'A' => 0];
            if (! $m && $ta) {
                $rekapPerlu[$ta->id][] = $s->id;
            }
        }
        foreach ($rekapPerlu as $taId => $ids) {
            $ta = $siswas->firstWhere('id', $ids[0])->kelas->tahunAjaran;
            [$dari, $sampai] = $ta->rentang();
            foreach ($rekap->hitung($ids, $dari, $sampai) as $id => $j) {
                $absensi[$id] = ['S' => $j['S'], 'I' => $j['I'], 'A' => $j['A']];
            }
        }

        $daftar = $siswas->map(fn (Siswa $s) => ['siswa' => $s, 'rapor' => $data[$s->id], 'absensi' => $absensi[$s->id]])->all();

        return Pdf::loadView('pdf.rapor', ['daftar' => $daftar, 'tanggal' => now()->translatedFormat('d F Y')])
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true);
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
