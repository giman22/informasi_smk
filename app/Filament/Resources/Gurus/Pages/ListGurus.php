<?php

namespace App\Filament\Resources\Gurus\Pages;

use App\Filament\Resources\Gurus\GuruResource;
use App\Models\Guru;
use App\Services\AkunGuruService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListGurus extends ListRecords
{
    protected static string $resource = GuruResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('akunOtomatis')
                ->label('Buat akun guru otomatis')
                ->icon('heroicon-o-key')
                ->color('success')
                ->visible(fn () => (bool) auth()->user()?->isAdmin())
                ->requiresConfirmation()
                ->modalHeading('Buat akun login untuk guru yang belum punya akun?')
                ->modalDescription(fn () => Guru::whereNull('user_id')->count().' guru akan dibuatkan akun (email dari nama, password acak). Daftar email & password langsung terunduh sebagai PDF dan hanya tampil sekali.')
                ->action(function () {
                    $akun = app(AkunGuruService::class)->buat();
                    if (! $akun) {
                        Notification::make()->title('Semua guru sudah punya akun')->info()->send();

                        return null;
                    }
                    Notification::make()->title(count($akun).' akun guru dibuat')->success()->send();

                    return self::unduh($akun, 'akun-guru.pdf');
                }),
            CreateAction::make(),
        ];
    }

    /** @param array<int, array{nama: string, email: string, password: string}> $akun */
    public static function unduh(array $akun, string $nama)
    {
        $pdf = Pdf::loadView('pdf.akun-guru', ['akun' => $akun])->setPaper('a4');

        return response()->streamDownload(fn () => print ($pdf->output()), $nama);
    }
}
