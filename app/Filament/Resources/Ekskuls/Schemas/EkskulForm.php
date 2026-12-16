<?php

namespace App\Filament\Resources\Ekskuls\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EkskulForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->label('Nama ekstrakurikuler')->placeholder('Pramuka')->required()->maxLength(100)->unique(ignoreRecord: true),
            TextInput::make('pembina')->label('Pembina')->maxLength(255),
            Toggle::make('aktif')->label('Aktif (bisa dipilih wali kelas)')->default(true),
        ]);
    }
}
