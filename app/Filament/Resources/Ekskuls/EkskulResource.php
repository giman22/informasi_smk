<?php

namespace App\Filament\Resources\Ekskuls;

use App\Filament\Concerns\HanyaAdmin;
use App\Filament\Resources\Ekskuls\Schemas\EkskulForm;
use App\Filament\Resources\Ekskuls\Tables\EkskulsTable;
use App\Models\Ekskul;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EkskulResource extends Resource
{
    use HanyaAdmin;

    protected static ?string $model = Ekskul::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $modelLabel = 'ekstrakurikuler';

    protected static ?string $pluralModelLabel = 'Ekstrakurikuler';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return EkskulForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EkskulsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEkskuls::route('/'),
            'create' => Pages\CreateEkskul::route('/create'),
            'edit' => Pages\EditEkskul::route('/{record}/edit'),
        ];
    }
}
