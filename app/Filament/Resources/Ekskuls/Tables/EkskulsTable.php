<?php

namespace App\Filament\Resources\Ekskuls\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EkskulsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nama')
            ->columns([
                TextColumn::make('nama')->label('Ekstrakurikuler')->searchable()->sortable(),
                TextColumn::make('pembina')->placeholder('-'),
                IconColumn::make('aktif')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
