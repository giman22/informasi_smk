<?php

namespace App\Filament\Resources\Pengajarans;

use App\Filament\Concerns\HanyaAdmin;
use App\Filament\Resources\Pengajarans\Schemas\PengajaranForm;
use App\Filament\Resources\Pengajarans\Tables\PengajaransTable;
use App\Models\Pengajaran;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PengajaranResource extends Resource
{
    use HanyaAdmin;

    protected static ?string $model = Pengajaran::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'pembagian mengajar';

    protected static ?string $pluralModelLabel = 'Pembagian Mengajar';

    protected static ?int $navigationSort = 1;

    /** Guru boleh melihat daftar pengajarannya sendiri (tanpa mengubah). */
    public static function canViewAny(): bool
    {
        return static::isAdmin() || (bool) auth()->user()?->guru;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['guru', 'mapel', 'kelas']);
        $user = auth()->user();

        return $user?->isAdmin() ? $query : $query->where('guru_id', $user?->guru?->id ?? 0);
    }

    public static function form(Schema $schema): Schema
    {
        return PengajaranForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PengajaransTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPengajarans::route('/'),
            'create' => Pages\CreatePengajaran::route('/create'),
            'edit' => Pages\EditPengajaran::route('/{record}/edit'),
        ];
    }
}
