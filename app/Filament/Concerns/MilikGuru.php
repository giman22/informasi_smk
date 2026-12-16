<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Resource yang dipakai guru untuk data pengajarannya sendiri (absensi, nilai).
 * Admin melihat semua data, guru hanya data dari pengajaran miliknya.
 */
trait MilikGuru
{
    protected static function bolehMengelola(): bool
    {
        $user = auth()->user();

        return $user && ($user->isAdmin() || ($user->isGuru() && $user->guru !== null));
    }

    public static function canViewAny(): bool
    {
        return static::bolehMengelola();
    }

    public static function canCreate(): bool
    {
        return static::bolehMengelola();
    }

    public static function canEdit(Model $record): bool
    {
        return static::bolehMengelola();
    }

    public static function canDelete(Model $record): bool
    {
        return static::bolehMengelola();
    }

    public static function canDeleteAny(): bool
    {
        return static::bolehMengelola();
    }

    /** Batasi query ke pengajaran milik guru yang login. */
    public static function batasiKeGuru(Builder $query, string $relasiPengajaran = 'pengajaran'): Builder
    {
        $user = auth()->user();

        if ($user?->isAdmin()) {
            return $query;
        }

        $guruId = $user?->guru?->id ?? 0;

        return $relasiPengajaran === ''
            ? $query->where('guru_id', $guruId)
            : $query->whereHas($relasiPengajaran, fn (Builder $q) => $q->where('guru_id', $guruId));
    }
}
