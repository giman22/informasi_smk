<?php

namespace App\Filament\Resources\Siswas\Schemas;

use App\Enums\Role;
use App\Filament\Support\AkunLogin;
use App\Models\Kelas;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SiswaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data siswa')->columns(2)->schema([
                TextInput::make('nis')->label('NIS')->required()->unique(ignoreRecord: true),
                TextInput::make('nisn')->label('NISN')->unique(ignoreRecord: true),
                TextInput::make('nama')->label('Nama lengkap')->required()->columnSpanFull(),
                Select::make('jenis_kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                Select::make('kelas_id')->label('Kelas')
                    ->relationship('kelas', 'nama')
                    ->getOptionLabelFromRecordUsing(fn (Kelas $record) => "{$record->nama} ({$record->tahunAjaran?->nama})")
                    ->searchable()->preload(),
                TextInput::make('tempat_lahir'),
                DatePicker::make('tanggal_lahir'),
                Textarea::make('alamat')->columnSpanFull(),
            ]),
            Section::make('Orang tua / wali')->columns(2)->schema([
                TextInput::make('nama_ortu')->label('Nama orang tua'),
                TextInput::make('telepon_ortu')->label('No. HP / WhatsApp')->tel(),
            ]),
            Section::make('Akun login (opsional)')->columns(2)->collapsed()
                ->description('Isi bila siswa atau orang tua perlu login untuk melihat nilai dan absensi.')
                ->schema([
                    AkunLogin::select('user_id', 'user', Role::Siswa, 'Akun siswa'),
                    AkunLogin::select('ortu_user_id', 'ortu', Role::Ortu, 'Akun orang tua'),
                ]),
        ]);
    }
}
