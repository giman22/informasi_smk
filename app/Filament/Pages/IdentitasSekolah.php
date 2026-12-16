<?php

namespace App\Filament\Pages;

use App\Models\Pengaturan;
use App\Support\Sekolah;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Kop rapor & nama kepala sekolah. Khusus admin.
 *
 * @property-read Schema $form
 */
class IdentitasSekolah extends Page
{
    protected string $view = 'filament.pages.identitas-sekolah';

    protected static ?string $slug = 'identitas-sekolah';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Identitas Sekolah';

    protected static ?string $title = 'Identitas Sekolah (Kop Rapor)';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $isi = [];
        foreach (array_keys(Sekolah::KOLOM) as $k) {
            $isi[$k] = Sekolah::get($k);
        }
        $this->form->fill($isi);
    }

    public function form(Schema $schema): Schema
    {
        $c = [];
        foreach (Sekolah::KOLOM as $k => $label) {
            $c[] = TextInput::make($k)->label($label)->maxLength(255)->required(in_array($k, ['nama', 'kota'], true));
        }

        return $schema->statePath('data')->columns(2)->components($c);
    }

    public function simpan(): void
    {
        $data = $this->form->getState();
        foreach (array_keys(Sekolah::KOLOM) as $k) {
            Pengaturan::simpan('sekolah.'.$k, trim((string) ($data[$k] ?? '')));
        }
        Sekolah::lupakan();
        Notification::make()->title('Identitas sekolah tersimpan')->success()->send();
    }
}
