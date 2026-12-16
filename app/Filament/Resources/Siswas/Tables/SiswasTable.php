<?php

namespace App\Filament\Resources\Siswas\Tables;

use App\Models\Siswa;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SiswasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nama')
            ->columns([
                TextColumn::make('nis')->label('NIS')->searchable()->sortable(),
                TextColumn::make('nisn')->label('NISN')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nama')->searchable()->sortable(),
                TextColumn::make('jenis_kelamin')->label('L/P'),
                TextColumn::make('kelas.nama')->label('Kelas')->sortable()->placeholder('-'),
                TextColumn::make('telepon_ortu')->label('HP orang tua')->placeholder('-')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('kelas_id')->label('Kelas')->relationship('kelas', 'nama')->searchable()->preload(),
            ])
            ->recordActions([
                Action::make('rapor')
                    ->label('Rapor')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (Siswa $record) => route('rapor.pdf', $record))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
