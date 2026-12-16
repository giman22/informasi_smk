<?php

namespace App\Filament\Resources\Penilaians\Tables;

use App\Enums\JenisPenilaian;
use App\Filament\Support\OpsiPengajaran;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PenilaiansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('tanggal', 'desc')
            ->columns([
                TextColumn::make('tanggal')->date('d M Y')->sortable()->placeholder('-'),
                TextColumn::make('pengajaran.kelas.nama')->label('Kelas'),
                TextColumn::make('pengajaran.mapel.nama')->label('Mapel'),
                TextColumn::make('jenis')->badge(),
                TextColumn::make('judul')->searchable(),
                TextColumn::make('nilais_avg_nilai')->label('Rata-rata')->numeric(2)->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('pengajaran_id')->label('Mapel & kelas')->options(fn () => OpsiPengajaran::untukUserLogin()),
                SelectFilter::make('jenis')->options(JenisPenilaian::class),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
