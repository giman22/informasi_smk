<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Role;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required(),
            TextInput::make('email')->label('Email / username')->email()->required()->unique(ignoreRecord: true),
            Select::make('role')->label('Peran')->options(Role::class)->required()->default(Role::Guru),
            TextInput::make('password')->password()->revealable()
                ->minLength(8)
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Kosongkan bila tidak ingin mengganti password.' : null),
            Toggle::make('aktif')->default(true),
        ]);
    }
}
