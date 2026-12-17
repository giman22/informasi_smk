<?php

namespace App\Filament\Resources\Siswas\Tables;

use App\Filament\Resources\Siswas\Pages\ListSiswas;
use App\Models\Siswa;
use App\Services\AkunSiswaService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class SiswasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nama')
            ->columns([
                TextColumn::make('nis')->label('NIS')->searchable()->sortable(),
                TextColumn::make('nisn')->label('NISN')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nama')->searchable()->sortable(),
                TextColumn::make('jenis_kelamin')->label('L/P'),
                TextColumn::make('kelas.nama')->label('Kelas')->sortable()->placeholder('-'),
                TextColumn::make('telepon_ortu')->label('HP orang tua')->placeholder('-')->toggleable(),
                TextColumn::make('user_id')
                    ->label('Akun')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Ada' : 'Belum')
                    ->color(fn ($state) => $state ? 'success' : 'gray')
                    ->default(0)
                    ->visible(fn () => (bool) auth()->user()?->isAdmin()),
            ])
            ->filters([
                SelectFilter::make('kelas_id')->label('Kelas')->relationship('kelas', 'nama')->searchable()->preload(),
            ])
            ->recordActions([
                Action::make('rapor')
                    ->label('Rapor')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (Siswa $record) => route('rapor.pdf', $record))
                    ->openUrlInNewTab(),
                EditAction::make(),
                Action::make('resetPassword')
                    ->label(fn (Siswa $record) => $record->user_id ? 'Reset password' : 'Buat akun')
                    ->icon('heroicon-o-key')
                    ->color('gray')
                    ->visible(fn () => (bool) auth()->user()?->isAdmin())
                    ->requiresConfirmation()
                    ->modalDescription('Password baru dibuat acak dan diunduh sebagai kartu akun PDF. Password lama tidak berlaku lagi.')
                    ->action(fn (Siswa $record) => ListSiswas::kirimHasil(
                        app(AkunSiswaService::class)->resetPassword([$record]),
                        'pdf',
                        'Siswa ini belum punya NIS',
                    )),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('resetPasswordMassal')
                        ->label('Buat akun / reset password')
                        ->icon('heroicon-o-key')
                        ->visible(fn () => (bool) auth()->user()?->isAdmin())
                        ->modalHeading('Buat akun / reset password siswa terpilih')
                        ->modalDescription('Siswa yang sudah punya akun mendapat password baru (password lama tidak berlaku). Yang belum punya akun dibuatkan.')
                        ->schema([ListSiswas::pilihanFormat()])
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records, array $data) => ListSiswas::kirimHasil(
                            app(AkunSiswaService::class)->resetPassword($records->load(['kelas', 'user'])->sortBy([fn ($s) => $s->kelas?->nama, 'nama'])),
                            $data['format'],
                            'Tidak ada akun yang dibuat',
                        )),
                ]),
            ]);
    }
}
