<?php

namespace App\Filament\Resources\Pertemuans;

use App\Filament\Concerns\MilikGuru;
use App\Filament\Resources\Pertemuans\Schemas\PertemuanForm;
use App\Filament\Resources\Pertemuans\Tables\PertemuansTable;
use App\Models\Pertemuan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PertemuanResource extends Resource
{
    use MilikGuru;

    protected static ?string $model = Pertemuan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'absensi';

    protected static ?string $pluralModelLabel = 'Absensi';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Riwayat Absensi';

    public static function getEloquentQuery(): Builder
    {
        return static::batasiKeGuru(parent::getEloquentQuery()->with(['pengajaran.mapel', 'pengajaran.kelas'])->withCount([
            'absensis as hadir_count' => fn (Builder $q) => $q->where('status', 'H'),
            'absensis as tidak_hadir_count' => fn (Builder $q) => $q->where('status', '!=', 'H'),
        ]));
    }

    public static function form(Schema $schema): Schema
    {
        return PertemuanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PertemuansTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPertemuans::route('/'),
            'create' => Pages\CreatePertemuan::route('/create'),
            'edit' => Pages\EditPertemuan::route('/{record}/edit'),
        ];
    }
}
