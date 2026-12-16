<?php

namespace App\Filament\Pages;

use App\Models\KehadiranRapor;
use App\Models\Siswa;
use App\Services\RaporService;
use App\Services\RekapAbsensiService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Halaman untuk akun siswa dan orang tua: lihat nilai dan absensi (hanya baca). */
class NilaiSaya extends Page
{
    protected string $view = 'filament.pages.nilai-saya';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'Nilai & Absensi';

    protected static ?string $title = 'Nilai & Absensi';

    protected static ?string $slug = 'nilai-saya';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSiswaAtauOrtu();
    }

    /** @return array<int, array{siswa: Siswa, rapor: array, absensi: array|null}> */
    public function dataSiswa(): array
    {
        $penilaian = app(RaporService::class);
        $rekap = app(RekapAbsensiService::class);

        return Siswa::with('kelas.tahunAjaran', 'kelas.waliKelas')
            ->whereIn('id', auth()->user()->siswaTerkaitIds())
            ->orderBy('nama')
            ->get()
            ->map(function (Siswa $siswa) use ($penilaian, $rekap) {
                $absensi = null;
                if ($ta = $siswa->kelas?->tahunAjaran) {
                    [$dari, $sampai] = $ta->rentang();
                    $absensi = $rekap->rekapSiswa($siswa, $dari, $sampai);
                    $m = KehadiranRapor::where('siswa_id', $siswa->id)->where('tahun_ajaran_id', $ta->id)->first();
                    if ($m) {
                        $absensi = ['H' => null, 'S' => $m->sakit, 'I' => $m->izin, 'A' => $m->alpa, 'persen_hadir' => null];
                    }
                }

                return ['siswa' => $siswa, 'rapor' => $penilaian->rapor($siswa)['baris'], 'absensi' => $absensi];
            })
            ->all();
    }
}
