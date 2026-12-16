<?php

namespace App\Filament\Support;

use App\Enums\Role;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

/** Select akun login dengan tombol "buat akun baru" langsung dari form guru/siswa. */
class AkunLogin
{
    public static function select(string $field, string $relasi, Role $role, string $label = 'Akun login'): Select
    {
        return Select::make($field)
            ->label($label)
            ->relationship($relasi, 'email', fn ($query) => $query->where('role', $role->value))
            ->getOptionLabelFromRecordUsing(fn (User $record) => "{$record->name} ({$record->email})")
            ->searchable(['name', 'email'])
            ->preload()
            ->createOptionForm([
                TextInput::make('name')->label('Nama')->required(),
                TextInput::make('email')->label('Email / username')->email()->required()->unique('users', 'email'),
                TextInput::make('password')->password()->revealable()->required()->minLength(8),
            ])
            ->createOptionUsing(fn (array $data) => User::create([...$data, 'role' => $role, 'aktif' => true])->getKey());
    }
}
