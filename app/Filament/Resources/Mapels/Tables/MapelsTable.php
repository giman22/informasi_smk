<?php

namespace App\Filament\Resources\Mapels\Tables;

use App\Filament\Resources\Mapels\Schemas\MapelForm;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MapelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('urutan')
            ->columns([
                TextColumn::make('urutan')->label('#')->sortable(),
                TextColumn::make('kode')->searchable(),
                TextColumn::make('nama')->label('Mata pelajaran')->searchable(),
                TextColumn::make('kelompok')->badge()->formatStateUsing(fn ($state) => MapelForm::KELOMPOK[$state] ?? $state),
                TextColumn::make('kkm')->label('KKM'),
            ])
            ->filters([SelectFilter::make('kelompok')->options(MapelForm::KELOMPOK)])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
