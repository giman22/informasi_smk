<?php

namespace App\Filament\Resources\TahunAjarans\Schemas;

use App\Enums\Semester;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TahunAjaranForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->label('Tahun ajaran')->placeholder('2026/2027')
                ->required()->regex('/^\d{4}\/\d{4}$/')->maxLength(20),
            Select::make('semester')->options(Semester::class)->required(),
            DatePicker::make('tanggal_mulai')->label('Tanggal mulai'),
            DatePicker::make('tanggal_selesai')->label('Tanggal selesai')->afterOrEqual('tanggal_mulai'),
            Toggle::make('aktif')->label('Jadikan tahun ajaran aktif')
                ->helperText('Hanya satu tahun ajaran yang aktif. Yang lain otomatis dinonaktifkan.'),
        ]);
    }
}
