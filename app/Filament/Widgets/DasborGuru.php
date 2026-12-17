<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\NilaiRaporPage;
use App\Models\Pertemuan;
use App\Models\TahunAjaran;
use App\Services\LaporanPengisianService;
use Filament\Widgets\Widget;

/** Dasbor guru: mapel-kelas yang diajar beserta kemajuan pengisian nilai dan tombol ke Olah Nilai Rapor. */
class DasborGuru extends Widget
{
    protected string $view = 'filament.widgets.dasbor-guru';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user && ! $user->isAdmin() && $user->isGuru() && $user->guru;
    }

    protected function getViewData(): array
    {
        $guru = auth()->user()->guru;
        $ta = TahunAjaran::aktif();
        $laporan = app(LaporanPengisianService::class)->laporan(['guru_id' => $guru->id, 'tahun_ajaran_id' => $ta?->id]);
        $pengajaranIds = collect($laporan['baris'])->pluck('pengajaran.id');

        return [
            'guru' => $guru,
            'baris' => $laporan['baris'],
            'ringkasan' => $laporan['ringkasan'],
            'urlOlah' => fn (int $id) => NilaiRaporPage::getUrl(['pengajaran' => $id]),
            'pertemuanHariIni' => Pertemuan::whereIn('pengajaran_id', $pengajaranIds)->whereDate('tanggal', today())->count(),
        ];
    }
}
