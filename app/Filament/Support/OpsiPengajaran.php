<?php

namespace App\Filament\Support;

use App\Models\Pengajaran;
use App\Models\Siswa;
use Illuminate\Support\Str;

class OpsiPengajaran
{
    /**
     * Pengajaran yang boleh dipilih user login: admin semua, guru hanya miliknya.
     * Diurutkan supaya tahun ajaran aktif muncul lebih dulu.
     *
     * @return array<int, string>
     */
    public static function untukUserLogin(): array
    {
        $user = auth()->user();

        return Pengajaran::query()
            ->with(['mapel', 'kelas.tahunAjaran'])
            ->when(! $user?->isAdmin(), fn ($q) => $q->where('guru_id', $user?->guru?->id ?? 0))
            ->get()
            ->sortBy([
                fn ($a, $b) => ($b->kelas->tahunAjaran?->aktif <=> $a->kelas->tahunAjaran?->aktif),
                fn ($a, $b) => strcmp($a->kelas->nama.$a->mapel->nama, $b->kelas->nama.$b->mapel->nama),
            ])
            ->mapWithKeys(fn (Pengajaran $p) => [$p->id => "{$p->mapel->nama} - {$p->kelas->nama} ({$p->kelas->tahunAjaran?->nama})"])
            ->all();
    }

    /** @return array<int> */
    public static function siswaIdsKelas($pengajaranId): array
    {
        $kelasId = Pengajaran::find($pengajaranId)?->kelas_id;

        return $kelasId ? Siswa::where('kelas_id', $kelasId)->pluck('id')->all() : [];
    }

    /**
     * Baris repeater untuk semua siswa di kelas pengajaran.
     *
     * @param  array<string, mixed>  $default
     * @return array<string, array<string, mixed>>
     */
    public static function barisSiswa($pengajaranId, array $default): array
    {
        $kelasId = Pengajaran::find($pengajaranId)?->kelas_id;
        if (! $kelasId) {
            return [];
        }

        return Siswa::where('kelas_id', $kelasId)->orderBy('nama')->pluck('id')
            ->mapWithKeys(fn (int $id) => [(string) Str::uuid() => ['siswa_id' => $id, ...$default]])
            ->all();
    }
}
