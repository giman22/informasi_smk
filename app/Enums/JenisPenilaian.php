<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum JenisPenilaian: string implements HasLabel
{
    case Tugas = 'tugas';
    case UlanganHarian = 'ulangan_harian';
    case Uts = 'uts';
    case Uas = 'uas';
    case Praktik = 'praktik';

    public function getLabel(): string
    {
        return match ($this) {
            self::Tugas => 'Tugas',
            self::UlanganHarian => 'Ulangan Harian',
            self::Uts => 'UTS',
            self::Uas => 'UAS',
            self::Praktik => 'Praktik',
        };
    }

    /** Nama kolom bobot di tabel pengajarans. */
    public function kolomBobot(): string
    {
        return 'bobot_'.$this->value;
    }
}
