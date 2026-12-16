<?php

namespace App\Filament\Resources\Pertemuans\Schemas;

use App\Enums\StatusAbsensi;
use App\Filament\Support\OpsiPengajaran;
use App\Models\Pertemuan;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PertemuanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Pertemuan')->columns(4)->schema([
                Select::make('pengajaran_id')->label('Mapel & kelas')
                    ->options(fn () => OpsiPengajaran::untukUserLogin())
                    ->in(fn () => array_keys(OpsiPengajaran::untukUserLogin()))
                    ->searchable()->required()->live()
                    ->disabledOn('edit')
                    ->columnSpan(2)
                    ->afterStateUpdated(function ($state, Set $set) {
                        $set('absensis', OpsiPengajaran::barisSiswa((int) $state, ['status' => StatusAbsensi::Hadir->value, 'keterangan' => null]));
                        $set('pertemuan_ke', $state ? Pertemuan::where('pengajaran_id', (int) $state)->count() + 1 : null);
                    }),
                DatePicker::make('tanggal')->default(now())->required()->maxDate(now()->addDay()),
                TextInput::make('pertemuan_ke')->label('Pertemuan ke')->numeric()->minValue(1),
                TextInput::make('materi')->columnSpanFull(),
            ]),
            Section::make('Kehadiran siswa')
                ->description('Semua siswa otomatis Hadir. Ubah hanya yang Sakit, Izin, atau Alpa.')
                ->schema([
                    Repeater::make('absensis')
                        ->hiddenLabel()
                        ->relationship()
                        ->table([
                            TableColumn::make('Siswa'),
                            TableColumn::make('Status'),
                            TableColumn::make('Keterangan'),
                        ])
                        ->schema([
                            Select::make('siswa_id')->relationship('siswa', 'nama')
                                ->disabled()->dehydrated()->required()
                                ->in(fn (Get $get) => OpsiPengajaran::siswaIdsKelas($get('../../pengajaran_id'))),
                            ToggleButtons::make('status')->options(StatusAbsensi::class)->inline()->grouped()
                                ->default(StatusAbsensi::Hadir->value)->required(),
                            TextInput::make('keterangan'),
                        ])
                        ->addable(false)->deletable(false)->reorderable(false)
                        ->minItems(1)
                        ->validationMessages(['min' => 'Kelas ini belum punya siswa.']),
                ]),
        ]);
    }
}
