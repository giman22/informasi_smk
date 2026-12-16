<?php

namespace App\Filament\Pages;

use App\Exports\ViewExport;
use App\Filament\Support\OpsiKelas;
use App\Models\Kelas;
use App\Services\RekapAbsensiService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class RekapAbsensi extends Page
{
    protected string $view = 'filament.pages.rekap-absensi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Rekap Absensi';

    protected static ?string $title = 'Rekap Absensi';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return OpsiKelas::bolehLihatRekap();
    }

    public function mount(): void
    {
        $this->form->fill([
            'kelas_id' => array_key_first(OpsiKelas::untukUserLogin()),
            'periode' => 'bulanan',
            'tanggal' => now()->toDateString(),
            'bulan' => now()->format('Y-m'),
            'dari' => now()->startOfMonth()->toDateString(),
            'sampai' => now()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Grid::make(4)->schema([
                    Select::make('kelas_id')->label('Kelas')->options(fn () => OpsiKelas::untukUserLogin())
                        ->searchable()->live()->required()->columnSpan(2),
                    ToggleButtons::make('periode')->inline()->live()->columnSpan(2)->options([
                        'harian' => 'Harian',
                        'bulanan' => 'Bulanan',
                        'semester' => 'Semester',
                        'rentang' => 'Rentang tanggal',
                    ]),
                    DatePicker::make('tanggal')->live()->visible(fn (Get $get) => $get('periode') === 'harian'),
                    Select::make('bulan')->live()->options(self::opsiBulan())->visible(fn (Get $get) => $get('periode') === 'bulanan'),
                    DatePicker::make('dari')->live()->visible(fn (Get $get) => $get('periode') === 'rentang'),
                    DatePicker::make('sampai')->live()->visible(fn (Get $get) => $get('periode') === 'rentang'),
                ]),
            ]);
    }

    /** @return array<string, string> */
    private static function opsiBulan(): array
    {
        $opsi = [];
        for ($i = -12; $i <= 1; $i++) {
            $bulan = now()->startOfMonth()->addMonths($i);
            $opsi[$bulan->format('Y-m')] = $bulan->translatedFormat('F Y');
        }

        return array_reverse($opsi, true);
    }

    public function kelas(): ?Kelas
    {
        $id = $this->data['kelas_id'] ?? null;

        return $id && array_key_exists((int) $id, OpsiKelas::untukUserLogin()) ? Kelas::with('tahunAjaran', 'waliKelas')->find($id) : null;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function rentang(): array
    {
        $d = $this->data;

        return match ($d['periode'] ?? 'bulanan') {
            'harian' => [Carbon::parse($d['tanggal'] ?? now())->startOfDay(), Carbon::parse($d['tanggal'] ?? now())->endOfDay()],
            'semester' => $this->kelas()?->tahunAjaran?->rentang() ?? [now()->startOfMonth(), now()],
            'rentang' => [Carbon::parse($d['dari'] ?? now())->startOfDay(), Carbon::parse($d['sampai'] ?? now())->endOfDay()],
            default => [
                Carbon::createFromFormat('Y-m', $d['bulan'] ?? now()->format('Y-m'))->startOfMonth()->startOfDay(),
                Carbon::createFromFormat('Y-m', $d['bulan'] ?? now()->format('Y-m'))->endOfMonth()->endOfDay(),
            ],
        };
    }

    public function rekap(): array
    {
        $kelas = $this->kelas();
        if (! $kelas) {
            return [];
        }
        [$dari, $sampai] = $this->rentang();

        return app(RekapAbsensiService::class)->rekapKelas($kelas, $dari, $sampai);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('excel')
                ->label('Unduh Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->disabled(fn () => ! $this->kelas())
                ->action(function () {
                    $kelas = $this->kelas();
                    [$dari, $sampai] = $this->rentang();

                    return Excel::download(
                        new ViewExport('exports.rekap-absensi', [
                            'kelas' => $kelas,
                            'dari' => $dari,
                            'sampai' => $sampai,
                            'rekap' => $this->rekap(),
                        ], 'Rekap Absensi'),
                        'rekap-absensi-'.str($kelas->nama)->slug().'-'.$dari->format('Ymd').'-'.$sampai->format('Ymd').'.xlsx',
                    );
                }),
        ];
    }
}
