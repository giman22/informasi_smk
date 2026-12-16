<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

/** Resource yang hanya boleh dikelola oleh admin (TU). */
trait HanyaAdmin
{
    protected static function isAdmin(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function canViewAny(): bool
    {
        return static::isAdmin();
    }

    public static function canCreate(): bool
    {
        return static::isAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::isAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return static::isAdmin();
    }

    public static function canDeleteAny(): bool
    {
        return static::isAdmin();
    }
}
