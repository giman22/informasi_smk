<?php

namespace App\Filament\Resources\TahunAjarans\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TahunAjaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nama', 'desc')
            ->columns([
                TextColumn::make('nama')->label('Tahun ajaran')->searchable()->sortable(),
                TextColumn::make('semester')->badge(),
                TextColumn::make('tanggal_mulai')->date('d M Y'),
                TextColumn::make('tanggal_selesai')->date('d M Y'),
                IconColumn::make('aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
