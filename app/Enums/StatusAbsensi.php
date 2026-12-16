<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusAbsensi: string implements HasColor, HasLabel
{
    case Hadir = 'H';
    case Sakit = 'S';
    case Izin = 'I';
    case Alpa = 'A';

    public function getLabel(): string
    {
        return $this->name;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Hadir => 'success',
            self::Sakit => 'info',
            self::Izin => 'warning',
            self::Alpa => 'danger',
        };
    }
}
