<?php

namespace App\Filament\Resources\Pengajarans\Schemas;

use App\Enums\JenisPenilaian;
use App\Models\Kelas;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class PengajaranForm
{
    public static function configure(Schema $schema): Schema
    {
        $bobotFields = [];
        foreach (JenisPenilaian::cases() as $jenis) {
            $bobotFields[] = TextInput::make($jenis->kolomBobot())
                ->label($jenis->getLabel())
                ->numeric()->integer()->minValue(0)->maxValue(100)
                ->suffix('%')->required()->live(onBlur: true);
        }

        // Validasi total bobot = 100 dipasang di komponen terakhir.
        $bobotFields[array_key_last($bobotFields)]->rules([
            fn (Get $get) => function (string $attribute, $value, Closure $fail) use ($get) {
                if (self::total($get) !== 100) {
                    $fail('Total bobot harus 100%, sekarang '.self::total($get).'%.');
                }
            },
        ]);

        return $schema->columns(1)->components([
            Section::make('Pembagian mengajar')->columns(3)->schema([
                Select::make('guru_id')->label('Guru')->relationship('guru', 'nama')->searchable()->preload()->required(),
                Select::make('mapel_id')->label('Mata pelajaran')->relationship('mapel', 'nama')->searchable()->preload()->required()
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('kelas_id', $get('kelas_id')))
                    ->validationMessages(['unique' => 'Mapel ini sudah punya guru di kelas tersebut.']),
                Select::make('kelas_id')->label('Kelas')
                    ->relationship('kelas', 'nama')
                    ->getOptionLabelFromRecordUsing(fn (Kelas $record) => "{$record->nama} ({$record->tahunAjaran?->nama})")
                    ->searchable()->preload()->required(),
            ]),
            Section::make('Bobot nilai akhir')
                ->description('Total bobot harus 100%. Nilai akhir = rata-rata tiap komponen dikali bobotnya.')
                ->columns(5)
                ->schema([
                    ...$bobotFields,
                    Text::make(fn (Get $get) => 'Total: '.self::total($get).'%')
                        ->color(fn (Get $get) => self::total($get) === 100 ? 'success' : 'danger')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    private static function total(Get $get): int
    {
        $total = 0;
        foreach (JenisPenilaian::cases() as $jenis) {
            $total += (int) $get($jenis->kolomBobot());
        }

        return $total;
    }
}
