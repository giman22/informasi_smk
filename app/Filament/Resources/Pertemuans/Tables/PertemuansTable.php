<?php

namespace App\Filament\Resources\Pertemuans\Tables;

use App\Filament\Support\OpsiPengajaran;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PertemuansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('tanggal', 'desc')
            ->columns([
                TextColumn::make('tanggal')->date('d M Y')->sortable(),
                TextColumn::make('pengajaran.kelas.nama')->label('Kelas'),
                TextColumn::make('pengajaran.mapel.nama')->label('Mapel'),
                TextColumn::make('pertemuan_ke')->label('Ke'),
                TextColumn::make('materi')->limit(40)->placeholder('-'),
                TextColumn::make('hadir_count')->label('Hadir')->badge()->color('success'),
                TextColumn::make('tidak_hadir_count')->label('Tidak hadir')->badge()->color('danger'),
            ])
            ->filters([
                SelectFilter::make('pengajaran_id')->label('Mapel & kelas')->options(fn () => OpsiPengajaran::untukUserLogin()),
                Filter::make('tanggal')->schema([
                    DatePicker::make('dari'),
                    DatePicker::make('sampai'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['dari'] ?? null, fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
                    ->when($data['sampai'] ?? null, fn ($q, $d) => $q->whereDate('tanggal', '<=', $d))),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
