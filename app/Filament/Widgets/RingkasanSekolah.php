<?php

namespace App\Filament\Widgets;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class RingkasanSekolah extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user && ($user->isAdmin() || $user->isGuru());
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $ta = TahunAjaran::aktif();
        $kelasIds = $user->isAdmin()
            ? Kelas::when($ta, fn ($q) => $q->where('tahun_ajaran_id', $ta->id))->pluck('id')
            : collect($user->kelasYangDiwalikan() ?? []);

        $hariIni = fn (string $status) => Absensi::where('status', $status)
            ->whereHas('pertemuan', function (Builder $q) use ($user) {
                $q->whereDate('tanggal', today());
                if (! $user->isAdmin()) {
                    $q->whereHas('pengajaran', fn (Builder $p) => $p->where('guru_id', $user->guru?->id ?? 0));
                }
            })
            ->count();

        $stats = [
            Stat::make('Tahun ajaran aktif', $ta?->label ?? 'Belum diatur')
                ->description($ta ? null : 'Atur di menu Data Master > Tahun Ajaran'),
        ];

        if ($user->isAdmin()) {
            $stats[] = Stat::make('Siswa', Siswa::whereIn('kelas_id', $kelasIds)->count())->description($kelasIds->count().' kelas');
            $stats[] = Stat::make('Guru', Guru::count());
        } else {
            $stats[] = Stat::make('Mapel yang diajar', $user->guru?->pengajarans()->count() ?? 0);
        }

        $stats[] = Stat::make('Alpa hari ini', $hariIni('A'))
            ->description('Sakit '.$hariIni('S').', izin '.$hariIni('I'))
            ->color('danger');

        return $stats;
    }
}
