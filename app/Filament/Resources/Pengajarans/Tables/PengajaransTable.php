<?php

namespace App\Filament\Resources\Pengajarans\Tables;

use App\Models\Pengajaran;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PengajaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kelas.nama')->label('Kelas')->searchable()->sortable(),
                TextColumn::make('mapel.nama')->label('Mata pelajaran')->searchable()->sortable(),
                TextColumn::make('guru.nama')->label('Guru')->placeholder('Belum ditentukan')->searchable()->sortable(),
                TextColumn::make('bobot')->label('Bobot (Tgs/UH/UTS/UAS/Prak)')
                    ->state(fn (Pengajaran $record) => implode(' / ', $record->bobot())),
            ])
            ->filters([
                SelectFilter::make('kelas_id')->label('Kelas')->relationship('kelas', 'nama')->searchable()->preload(),
                SelectFilter::make('guru_id')->label('Guru')->relationship('guru', 'nama')->searchable()->preload(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
