<?php

namespace App\Filament\Resources\Kelas\Tables;

use App\Models\TahunAjaran;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class KelasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nama')
            ->columns([
                TextColumn::make('nama')->label('Kelas')->searchable()->sortable(),
                TextColumn::make('tingkat')->sortable(),
                TextColumn::make('jurusan.kode')->label('Jurusan'),
                TextColumn::make('waliKelas.nama')->label('Wali kelas')->placeholder('-'),
                TextColumn::make('siswas_count')->counts('siswas')->label('Siswa'),
                TextColumn::make('tahunAjaran.label')->label('Tahun ajaran'),
            ])
            ->filters([
                SelectFilter::make('tahun_ajaran_id')->label('Tahun ajaran')
                    ->options(fn () => TahunAjaran::orderByDesc('nama')->get()->pluck('label', 'id'))
                    ->default(fn () => TahunAjaran::aktif()?->id),
                SelectFilter::make('jurusan_id')->label('Jurusan')->relationship('jurusan', 'nama'),
                SelectFilter::make('tingkat')->options(['X' => 'X', 'XI' => 'XI', 'XII' => 'XII', 'XIII' => 'XIII']),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
