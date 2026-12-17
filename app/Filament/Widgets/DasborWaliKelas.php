<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\CatatanWaliPage;
use App\Filament\Pages\EkskulSiswaPage;
use App\Filament\Pages\KehadiranRaporPage;
use App\Filament\Pages\LegerNilai;
use App\Models\CatatanRapor;
use App\Models\EkskulSiswa;
use App\Models\KehadiranRapor;
use App\Models\Kelas;
use App\Services\LaporanPengisianService;
use Filament\Widgets\Widget;

/** Dasbor wali kelas: kesiapan rapor kelas yang diwalikan (nilai guru, ekskul, kehadiran, catatan). */
class DasborWaliKelas extends Widget
{
    protected string $view = 'filament.widgets.dasbor-wali-kelas';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user && ! $user->isAdmin() && ! empty($user->kelasYangDiwalikan());
    }

    protected function getViewData(): array
    {
        $kelas = Kelas::withCount('siswas')->whereIn('id', auth()->user()->kelasYangDiwalikan())->orderBy('nama')->get();
        $data = [];
        foreach ($kelas as $k) {
            $ids = $k->siswas()->pluck('id');
            $n = max(1, $ids->count());
            $nilai = app(LaporanPengisianService::class)->laporan(['kelas_id' => $k->id]);
            $data[] = [
                'kelas' => $k,
                'siswa' => $ids->count(),
                'nilai' => $nilai['ringkasan'],
                'belum' => collect($nilai['baris'])->whereIn('status', ['belum', 'sebagian'])->map(fn ($b) => $b['mapel'].' ('.($b['guru'] ?? 'tanpa guru').')')->values()->all(),
                'ekskul' => EkskulSiswa::where('tahun_ajaran_id', $k->tahun_ajaran_id)->whereIn('siswa_id', $ids)->distinct('siswa_id')->count('siswa_id'),
                'hadir' => KehadiranRapor::where('tahun_ajaran_id', $k->tahun_ajaran_id)->whereIn('siswa_id', $ids)->count(),
                'catatan' => CatatanRapor::where('tahun_ajaran_id', $k->tahun_ajaran_id)->whereIn('siswa_id', $ids)->count(),
                'persen' => fn (int $x) => (int) round($x / $n * 100),
            ];
        }

        return [
            'data' => $data,
            'url' => [
                'ekskul' => EkskulSiswaPage::getUrl(),
                'hadir' => KehadiranRaporPage::getUrl(),
                'catatan' => CatatanWaliPage::getUrl(),
                'leger' => LegerNilai::getUrl(),
            ],
        ];
    }
}
