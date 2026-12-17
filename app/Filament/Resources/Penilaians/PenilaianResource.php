<?php

namespace App\Filament\Resources\Penilaians;

use App\Filament\Concerns\MilikGuru;
use App\Filament\Resources\Penilaians\Schemas\PenilaianForm;
use App\Filament\Resources\Penilaians\Tables\PenilaiansTable;
use App\Models\Penilaian;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PenilaianResource extends Resource
{
    use MilikGuru;

    protected static ?string $model = Penilaian::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'penilaian';

    protected static ?string $pluralModelLabel = 'Daftar Penilaian';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Daftar Penilaian';

    /** Penilaian terkunci tidak bisa dihapus; admin harus membuka kuncinya dulu. */
    public static function canDelete(Model $record): bool
    {
        return static::bolehMengelola() && ! $record->terkunci;
    }

    public static function getEloquentQuery(): Builder
    {
        return static::batasiKeGuru(parent::getEloquentQuery()->with(['pengajaran.mapel', 'pengajaran.kelas'])->withAvg('nilais', 'nilai'));
    }

    public static function form(Schema $schema): Schema
    {
        return PenilaianForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PenilaiansTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPenilaians::route('/'),
            'create' => Pages\CreatePenilaian::route('/create'),
            'edit' => Pages\EditPenilaian::route('/{record}/edit'),
        ];
    }
}
