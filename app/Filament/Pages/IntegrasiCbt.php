<?php

namespace App\Filament\Pages;

use App\Models\Pengaturan;
use App\Services\SinkronCbtService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use UnitEnum;

/** Token & status sinkron nilai dari CBT (Moodle / Panel Lentera). Khusus admin. */
class IntegrasiCbt extends Page
{
    protected string $view = 'filament.pages.integrasi-cbt';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Integrasi CBT';

    protected static ?string $title = 'Integrasi CBT (Moodle)';

    protected static ?string $slug = 'integrasi-cbt';

    protected static ?int $navigationSort = 2;

    /** Token baru, hanya tampil sekali setelah dibuat. */
    public ?string $tokenBaru = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function adaToken(): bool
    {
        return (bool) Pengaturan::ambil('cbt_token_hash');
    }

    /** @return array<string, mixed>|null */
    public function sinkronTerakhir(): ?array
    {
        $j = Pengaturan::ambil('cbt_terakhir');

        return $j ? json_decode($j, true) : null;
    }

    public function alamatApi(): string
    {
        return rtrim(config('app.url'), '/').'/api/cbt';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kunciOtomatis')
                ->label(fn () => SinkronCbtService::kunciOtomatis() ? 'Kunci otomatis: aktif' : 'Kunci otomatis: mati')
                ->icon(fn () => SinkronCbtService::kunciOtomatis() ? Heroicon::OutlinedLockClosed : Heroicon::OutlinedLockOpen)
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Kunci otomatis nilai CBT')
                ->modalDescription(fn () => SinkronCbtService::kunciOtomatis()
                    ? 'Matikan? Penilaian baru dari CBT langsung bisa diedit guru. Penilaian yang sudah ada tidak berubah.'
                    : 'Aktifkan? Penilaian baru dari CBT langsung dikunci sehingga guru tidak bisa mengubahnya. Penilaian yang sudah ada tidak berubah.')
                ->action(function () {
                    $aktif = ! SinkronCbtService::kunciOtomatis();
                    Pengaturan::simpan('cbt_kunci_otomatis', $aktif ? '1' : '0');
                    Notification::make()->title($aktif ? 'Kunci otomatis diaktifkan' : 'Kunci otomatis dimatikan')->success()->send();
                }),
            Action::make('buatToken')
                ->label(fn () => $this->adaToken() ? 'Buat token baru' : 'Buat token')
                ->icon(Heroicon::OutlinedKey)
                ->requiresConfirmation(fn () => $this->adaToken())
                ->modalDescription('Token lama langsung tidak berlaku. Panel Lentera harus diisi token yang baru.')
                ->action(function () {
                    $token = 'cbt_'.Str::random(40);
                    Pengaturan::simpan('cbt_token_hash', hash('sha256', $token));
                    $this->tokenBaru = $token;
                    Notification::make()->title('Token dibuat. Salin sekarang, token hanya tampil sekali.')->success()->send();
                }),
            Action::make('cabutToken')
                ->label('Cabut token')
                ->color('danger')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->visible(fn () => $this->adaToken())
                ->requiresConfirmation()
                ->action(function () {
                    Pengaturan::simpan('cbt_token_hash', null);
                    $this->tokenBaru = null;
                    Notification::make()->title('Token dicabut. Sinkron dari CBT dihentikan.')->send();
                }),
        ];
    }
}
