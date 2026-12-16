<?php

namespace App\Filament\Resources\Pengajarans\Pages;

use App\Filament\Resources\Pengajarans\PengajaranResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPengajarans extends ListRecords
{
    protected static string $resource = PengajaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
