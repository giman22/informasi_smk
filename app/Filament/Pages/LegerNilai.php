<?php

namespace App\Filament\Pages;

use App\Exports\ViewExport;
use App\Filament\Support\OpsiKelas;
use App\Models\Kelas;
use App\Services\PenilaianService;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class LegerNilai extends Page
{
    protected string $view = 'filament.pages.leger-nilai';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Leger Nilai';

    protected static ?string $title = 'Leger Nilai';

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<string, mixed>|null */
    private ?array $legerCache = null;

    public static function canAccess(): bool
    {
        return OpsiKelas::bolehLihatRekap();
    }

    public function mount(): void
    {
        $this->form->fill(['kelas_id' => array_key_first(OpsiKelas::untukUserLogin())]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Select::make('kelas_id')->label('Kelas')->options(fn () => OpsiKelas::untukUserLogin())
                ->searchable()->live()->required()
                ->afterStateUpdated(fn () => $this->legerCache = null),
        ]);
    }

    public function kelas(): ?Kelas
    {
        $id = $this->data['kelas_id'] ?? null;

        return $id && array_key_exists((int) $id, OpsiKelas::untukUserLogin()) ? Kelas::with('tahunAjaran', 'waliKelas')->find($id) : null;
    }

    public function leger(): ?array
    {
        $kelas = $this->kelas();

        return $kelas ? ($this->legerCache ??= app(PenilaianService::class)->leger($kelas)) : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rapor')
                ->label('Cetak rapor kelas')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('success')
                ->disabled(fn () => ! $this->kelas())
                ->url(fn () => $this->kelas() ? route('rapor.kelas', $this->kelas()) : null, shouldOpenInNewTab: true),
            Action::make('excel')
                ->label('Unduh Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->disabled(fn () => ! $this->kelas())
                ->action(fn () => Excel::download(
                    new ViewExport('exports.leger', ['kelas' => $this->kelas(), 'leger' => $this->leger()], 'Leger '.$this->kelas()->nama),
                    'leger-'.str($this->kelas()->nama)->slug().'.xlsx',
                )),
            Action::make('pdf')
                ->label('Unduh PDF')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->disabled(fn () => ! $this->kelas())
                ->action(function () {
                    $pdf = Pdf::loadView('pdf.leger', ['kelas' => $this->kelas(), 'leger' => $this->leger()])
                        ->setPaper('a4', 'landscape');

                    return response()->streamDownload(fn () => print ($pdf->output()), 'leger-'.str($this->kelas()->nama)->slug().'.pdf');
                }),
        ];
    }
}
