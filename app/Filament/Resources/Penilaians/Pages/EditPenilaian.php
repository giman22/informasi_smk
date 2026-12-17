<?php

namespace App\Filament\Resources\Penilaians\Pages;

use App\Filament\Resources\Penilaians\PenilaianResource;
use App\Filament\Resources\Penilaians\Tables\PenilaiansTable;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class EditPenilaian extends EditRecord
{
    protected static string $resource = PenilaianResource::class;

    protected function getHeaderActions(): array
    {
        $admin = fn () => (bool) auth()->user()?->isAdmin();

        return [
            Action::make('kunci')->label('Kunci')->icon(Heroicon::OutlinedLockClosed)->color('warning')
                ->visible(fn () => $admin() && ! $this->record->terkunci)
                ->requiresConfirmation()
                ->action(fn () => $this->ubahKunci(true)),
            Action::make('bukaKunci')->label('Buka kunci')->icon(Heroicon::OutlinedLockOpen)->color('gray')
                ->visible(fn () => $admin() && $this->record->terkunci)
                ->requiresConfirmation()
                ->action(fn () => $this->ubahKunci(false)),
            Action::make('kembalikanCbt')->label('Kembalikan ke nilai CBT')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                ->visible(fn () => $this->record->dariCbt() && ! $this->record->terkunci)
                ->requiresConfirmation()
                ->modalDescription('Semua nilai pada penilaian ini diganti dengan nilai asli dari CBT. Perubahan manual hilang.')
                ->action(function () {
                    $this->record->nilais()->whereNotNull('nilai_cbt')->update(['nilai' => DB::raw('nilai_cbt')]);
                    $this->fillForm();
                    Notification::make()->title('Nilai dikembalikan ke nilai CBT')->success()->send();
                }),
            DeleteAction::make()->hidden(fn () => $this->record->terkunci),
        ];
    }

    private function ubahKunci(bool $kunci): void
    {
        PenilaiansTable::setKunci(collect([$this->record]), $kunci);
        $this->record->refresh();
        $this->fillForm();
    }

    protected function getFormActions(): array
    {
        return $this->record->terkunci ? [$this->getCancelFormAction()] : parent::getFormActions();
    }

    protected function beforeSave(): void
    {
        if ($this->record->fresh()?->terkunci) {
            Notification::make()->title('Penilaian ini dikunci, nilai tidak bisa diubah.')->danger()->send();

            throw new Halt;
        }
    }
}
