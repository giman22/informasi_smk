<?php

namespace App\Filament\Resources\Penilaians\Schemas;

use App\Enums\JenisPenilaian;
use App\Filament\Support\OpsiPengajaran;
use App\Models\Penilaian;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PenilaianForm
{
    public static function configure(Schema $schema): Schema
    {
        $terkunci = fn (?Penilaian $record) => (bool) $record?->terkunci;

        return $schema->columns(1)->components([
            Section::make('Kegiatan penilaian')->columns(4)->disabled($terkunci)->schema([
                Select::make('pengajaran_id')->label('Mapel & kelas')
                    ->options(fn () => OpsiPengajaran::untukUserLogin())
                    ->in(fn () => array_keys(OpsiPengajaran::untukUserLogin()))
                    ->searchable()->required()->live()
                    ->disabledOn('edit')
                    ->columnSpan(2)
                    ->afterStateUpdated(fn ($state, Set $set) => $set('nilais', OpsiPengajaran::barisSiswa((int) $state, ['nilai' => null]))),
                Select::make('jenis')->options(JenisPenilaian::class)->required(),
                DatePicker::make('tanggal')->default(now()),
                TextInput::make('judul')->label('Judul / keterangan')->placeholder('Contoh: UH 1 Jaringan Dasar')->required()->columnSpanFull(),
            ]),
            Section::make('Nilai siswa')
                ->disabled($terkunci)
                ->description(fn (?Penilaian $record) => match (true) {
                    (bool) $record?->terkunci => 'Nilai ini dikunci sehingga tidak bisa diubah. Admin bisa membuka kunci di daftar Input Nilai.',
                    (bool) $record?->dariCbt() => 'Nilai dari CBT dibuka untuk diedit. Nilai yang Anda ubah tidak tertimpa saat sinkron ulang; kolom "Nilai CBT" menunjukkan nilai asli dari CBT.',
                    default => 'Isi nilai 0 sampai 100. Kosongkan bila siswa belum mengikuti.',
                })
                ->schema([
                    Repeater::make('nilais')
                        ->hiddenLabel()
                        ->relationship()
                        ->table(fn (?Penilaian $record) => array_filter([
                            TableColumn::make('Siswa'),
                            $record?->dariCbt() ? TableColumn::make('Nilai CBT') : null,
                            TableColumn::make('Nilai'),
                        ]))
                        ->schema([
                            Select::make('siswa_id')->relationship('siswa', 'nama')
                                ->disabled()->dehydrated()->required()
                                ->in(fn (Get $get) => OpsiPengajaran::siswaIdsKelas($get('../../pengajaran_id'))),
                            TextInput::make('nilai_cbt')->disabled()->dehydrated(false)->placeholder('-')
                                ->visible(fn ($livewire) => (bool) ($livewire->record ?? null)?->dariCbt()),
                            TextInput::make('nilai')->numeric()->minValue(0)->maxValue(100)->step(0.01),
                        ])
                        ->addable(false)->deletable(false)->reorderable(false)
                        ->minItems(1)
                        ->validationMessages(['min' => 'Kelas ini belum punya siswa.']),
                ]),
        ]);
    }
}
