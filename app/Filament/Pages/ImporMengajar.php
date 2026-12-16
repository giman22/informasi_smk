<?php

namespace App\Filament\Pages;

use App\Services\ImporMengajarService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Impor pembagian mengajar & wali kelas dari teks. Khusus admin. */
class ImporMengajar extends Page
{
    protected string $view = 'filament.pages.impor-mengajar';

    protected static ?string $slug = 'impor-mengajar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $navigationLabel = 'Impor Pembagian Mengajar';

    protected static ?string $title = 'Impor Pembagian Mengajar';

    protected static ?int $navigationSort = 2;

    public string $teks = '';

    /** @var array<string, mixed>|null */
    public ?array $hasil = null;

    public bool $sudahImpor = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function periksa(): void
    {
        $this->hasil = app(ImporMengajarService::class)->impor($this->teks, true);
        $this->sudahImpor = false;
    }

    public function impor(): void
    {
        $this->hasil = app(ImporMengajarService::class)->impor($this->teks);
        $this->sudahImpor = $this->hasil['ok'];
    }
}
