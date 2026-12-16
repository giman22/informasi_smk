<?php

namespace App\Filament\Resources\Mapels\Tables;

use App\Filament\Resources\Mapels\Schemas\MapelForm;
use App\Models\Mapel;
use App\Services\ImporMengajarService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MapelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('urutan')
            ->columns([
                TextColumn::make('urutan')->label('#')->sortable(),
                TextColumn::make('kode')->searchable(),
                TextColumn::make('nama')->label('Mata pelajaran')->searchable(),
                TextColumn::make('kelompok')->badge()->formatStateUsing(fn ($state) => MapelForm::KELOMPOK[$state] ?? $state),
                TextColumn::make('kkm')->label('KKM'),
            ])
            ->filters([SelectFilter::make('kelompok')->options(MapelForm::KELOMPOK)])
            ->recordActions([
                EditAction::make(),
                Action::make('gabung')
                    ->label('Gabungkan')
                    ->icon('heroicon-o-arrows-pointing-in')
                    ->color('warning')
                    ->modalHeading(fn (Mapel $record) => 'Gabungkan "'.$record->nama.'" ke mapel lain')
                    ->modalDescription('Pembagian mengajar, nilai, dan absensi mapel ini dipindah ke mapel tujuan, lalu mapel ini dihapus. Dipakai untuk mapel dobel.')
                    ->schema([
                        Select::make('ke')->label('Gabungkan ke')->required()->searchable()
                            ->options(fn (Mapel $record) => Mapel::whereKeyNot($record->id)->orderBy('nama')->get()->mapWithKeys(fn ($m) => [$m->id => "{$m->nama} ({$m->kode})"])),
                    ])
                    ->action(function (Mapel $record, array $data) {
                        $h = app(ImporMengajarService::class)->gabungMapel($record, Mapel::findOrFail($data['ke']));
                        Notification::make()->success()->title('Mapel digabungkan')
                            ->body("{$h['dipindah']} pembagian mengajar dipindah, {$h['digabung']} digabung.")->send();
                    }),
                DeleteAction::make(),
            ]);
    }
}
