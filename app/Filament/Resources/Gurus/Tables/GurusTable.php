<?php

namespace App\Filament\Resources\Gurus\Tables;

use App\Filament\Resources\Gurus\Pages\ListGurus;
use App\Models\Guru;
use App\Services\AkunGuruService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GurusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nama')
            ->columns([
                TextColumn::make('nama')->searchable()->sortable(),
                TextColumn::make('nip')->label('NIP')->searchable()->placeholder('-'),
                TextColumn::make('telepon')->placeholder('-'),
                TextColumn::make('kelasWali.nama')->label('Wali kelas')->badge()->placeholder('-'),
                TextColumn::make('user.email')->label('Akun login')->placeholder('Belum ada'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('resetPassword')
                    ->label(fn (Guru $record) => $record->user_id ? 'Reset password' : 'Buat akun')
                    ->icon('heroicon-o-key')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('Password baru dibuat acak dan diunduh sebagai PDF. Password lama tidak berlaku lagi.')
                    ->action(fn (Guru $record) => ListGurus::unduh([app(AkunGuruService::class)->resetPassword($record)], 'akun-'.str($record->nama)->before(',')->slug().'.pdf')),
                DeleteAction::make(),
            ]);
    }
}
