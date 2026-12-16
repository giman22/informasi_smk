<?php

namespace App\Filament\Resources\Pengajarans\Pages;

use App\Filament\Resources\Pengajarans\PengajaranResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPengajaran extends EditRecord
{
    protected static string $resource = PengajaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
