<?php

namespace App\Filament\Pages;

use App\Exports\ViewExport;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\LaporanPengisianService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

/**
 * Laporan untuk admin: sejauh mana tiap guru sudah mengisi nilai dan absensi per mapel-kelas.
 *
 * @property-read Schema $form
 */
class LaporanPengisian extends Page
{
    protected string $view = 'filament.pages.laporan-pengisian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Pengisian Nilai Guru';

    protected static ?string $title = 'Laporan Pengisian Nilai Guru';

    protected static ?int $navigationSort = 6;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    private ?array $laporanCache = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $this->form->fill([
            'tahun_ajaran_id' => TahunAjaran::aktif()?->id ?? TahunAjaran::max('id'),
            'status' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $reset = fn () => $this->laporanCache = null;

        return $schema->statePath('data')->components([
            Grid::make(4)->schema([
                Select::make('tahun_ajaran_id')->label('Tahun ajaran')
                    ->options(fn () => TahunAjaran::orderByDesc('id')->get()->mapWithKeys(fn ($t) => [$t->id => $t->label]))
                    ->live()->afterStateUpdated(function ($set) use ($reset) {
                        $set('kelas_id', null);
                        $reset();
                    }),
                Select::make('kelas_id')->label('Kelas')->placeholder('Semua kelas')
                    ->options(fn () => Kelas::query()
                        ->when($this->data['tahun_ajaran_id'] ?? null, fn ($q, $id) => $q->where('tahun_ajaran_id', $id))
                        ->orderBy('nama')->pluck('nama', 'id'))
                    ->searchable()->live()->afterStateUpdated($reset),
                Select::make('guru_id')->label('Guru')->placeholder('Semua guru')
                    ->options(fn () => ['tanpa' => '(Belum ada guru)'] + Guru::orderBy('nama')->pluck('nama', 'id')->all())
                    ->searchable()->live()->afterStateUpdated($reset),
                Select::make('status')->label('Status')->placeholder('Semua status')
                    ->options([
                        'belum_lengkap' => 'Belum lengkap (belum diisi + sebagian)',
                        'belum' => 'Belum diisi sama sekali',
                        'sebagian' => 'Sebagian',
                        'lengkap' => 'Lengkap',
                    ])
                    ->live()->afterStateUpdated($reset),
            ]),
        ]);
    }

    public function laporan(): array
    {
        return $this->laporanCache ??= app(LaporanPengisianService::class)->laporan([
            'tahun_ajaran_id' => $this->data['tahun_ajaran_id'] ?? null,
            'kelas_id' => $this->data['kelas_id'] ?? null,
            'guru_id' => $this->data['guru_id'] ?? null,
            'status' => $this->data['status'] ?? null,
        ]);
    }

    public function judulFilter(): string
    {
        $bagian = [TahunAjaran::find($this->data['tahun_ajaran_id'] ?? null)?->label ?? 'Semua tahun ajaran'];
        if ($id = $this->data['kelas_id'] ?? null) {
            $bagian[] = 'Kelas '.Kelas::find($id)?->nama;
        }
        if ($id = $this->data['guru_id'] ?? null) {
            $bagian[] = $id === 'tanpa' ? 'Belum ada guru' : Guru::find($id)?->nama;
        }

        return implode(', ', array_filter($bagian));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('excel')
                ->label('Unduh Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn () => Excel::download(
                    new ViewExport('exports.laporan-pengisian', [
                        'laporan' => $this->laporan(),
                        'judul' => $this->judulFilter(),
                    ], 'Pengisian Nilai'),
                    'laporan-pengisian-nilai-'.now()->format('Ymd').'.xlsx',
                )),
        ];
    }
}
