<?php

namespace App\Filament\Resources\Gurus\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GurusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nama')
            ->columns([
                TextColumn::make('nama')->searchable()->sortable(),
                TextColumn::make('nip')->label('NIP')->searchable()->placeholder('-'),
                TextColumn::make('telepon')->placeholder('-'),
                TextColumn::make('kelasWali.nama')->label('Wali kelas')->badge()->placeholder('-'),
                TextColumn::make('user.email')->label('Akun login')->placeholder('Belum ada'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
