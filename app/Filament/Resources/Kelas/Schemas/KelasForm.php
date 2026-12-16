<?php

namespace App\Filament\Resources\Kelas\Schemas;

use App\Models\TahunAjaran;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class KelasForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->label('Nama kelas')->placeholder('X TKJ 1')->required(),
            Select::make('tingkat')->options(['X' => 'X', 'XI' => 'XI', 'XII' => 'XII', 'XIII' => 'XIII'])->required(),
            Select::make('jurusan_id')->label('Jurusan')->relationship('jurusan', 'nama')->searchable()->preload()->required(),
            Select::make('tahun_ajaran_id')->label('Tahun ajaran')
                ->relationship('tahunAjaran', 'nama')
                ->getOptionLabelFromRecordUsing(fn (TahunAjaran $record) => $record->label)
                ->default(fn () => TahunAjaran::aktif()?->id)
                ->required(),
            Select::make('wali_kelas_id')->label('Wali kelas')->relationship('waliKelas', 'nama')->searchable()->preload(),
        ]);
    }
}
