<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Role: string implements HasLabel
{
    case Admin = 'admin';
    case Guru = 'guru';
    case Siswa = 'siswa';
    case Ortu = 'ortu';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Admin (TU)',
            self::Guru => 'Guru',
            self::Siswa => 'Siswa',
            self::Ortu => 'Orang Tua',
        };
    }
}
