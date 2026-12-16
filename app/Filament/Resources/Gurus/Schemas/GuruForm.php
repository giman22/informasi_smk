<?php

namespace App\Filament\Resources\Gurus\Schemas;

use App\Enums\Role;
use App\Filament\Support\AkunLogin;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GuruForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->label('Nama lengkap')->required(),
            TextInput::make('nip')->label('NIP / NUPTK')->unique(ignoreRecord: true),
            Select::make('jenis_kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
            TextInput::make('telepon')->tel(),
            AkunLogin::select('user_id', 'user', Role::Guru)
                ->helperText('Akun yang dipakai guru untuk login. Bisa dibuat langsung dari sini.'),
        ]);
    }
}
