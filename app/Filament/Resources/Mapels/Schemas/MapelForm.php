<?php

namespace App\Filament\Resources\Mapels\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MapelForm
{
    public const KELOMPOK = [
        'umum' => 'Umum',
        'kejuruan' => 'Kejuruan',
        'muatan_lokal' => 'Muatan Lokal',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('nama')->label('Mata pelajaran')->required(),
            Select::make('kelompok')->options(self::KELOMPOK)->default('umum')->required(),
            TextInput::make('kkm')->label('KKM')->numeric()->minValue(0)->maxValue(100)->default(75)->required(),
            TextInput::make('urutan')->label('Urutan di rapor')->numeric()->default(0),
        ]);
    }
}
