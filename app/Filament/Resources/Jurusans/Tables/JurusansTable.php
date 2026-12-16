<?php

namespace App\Filament\Resources\Jurusans\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class JurusansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->searchable()->sortable(),
                TextColumn::make('nama')->label('Kompetensi keahlian')->searchable(),
                TextColumn::make('kelas_count')->counts('kelas')->label('Jumlah kelas'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
