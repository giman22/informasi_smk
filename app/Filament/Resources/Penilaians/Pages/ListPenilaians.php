<?php

namespace App\Filament\Resources\Penilaians\Pages;

use App\Filament\Resources\Penilaians\PenilaianResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPenilaians extends ListRecords
{
    protected static string $resource = PenilaianResource::class;

    public function getSubheading(): ?string
    {
        return 'Langkah 1: catat nilai tiap ulangan harian, tugas, atau ujian. Nilai dari CBT masuk ke sini otomatis. Setelah itu olah di menu Olah Nilai Rapor.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
