<?php

namespace App\Filament\Support;

use App\Models\Kelas;

class OpsiKelas
{
    /**
     * Kelas yang rekapnya boleh dilihat user login: admin semua kelas, wali kelas hanya kelasnya.
     *
     * @return array<int, string>
     */
    public static function untukUserLogin(): array
    {
        $kelasIds = auth()->user()?->kelasYangDiwalikan();

        return Kelas::query()
            ->with('tahunAjaran')
            ->when($kelasIds !== null, fn ($q) => $q->whereIn('id', $kelasIds))
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('nama')
            ->get()
            ->mapWithKeys(fn (Kelas $k) => [$k->id => "{$k->nama} ({$k->tahunAjaran?->label})"])
            ->all();
    }

    public static function bolehLihatRekap(): bool
    {
        $user = auth()->user();

        return $user && ($user->isAdmin() || $user->isWaliKelas());
    }
}
