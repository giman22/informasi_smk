<?php

namespace App\Filament\Resources\Jurusans\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class JurusanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')->placeholder('TKJ')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('nama')->label('Kompetensi keahlian')->placeholder('Teknik Komputer dan Jaringan')->required(),
        ]);
    }
}
