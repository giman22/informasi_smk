<?php

namespace App\Filament\Pages;

use App\Filament\Support\OpsiKelas;
use App\Models\CatatanRapor;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\RaporService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Catatan wali kelas di rapor: dibuat otomatis dari nilai, ekskul, kehadiran; wali kelas boleh mengubahnya.
 *
 * @property-read Schema $form
 */
class CatatanWaliPage extends Page
{
    protected string $view = 'filament.pages.catatan-wali';

    protected static ?string $slug = 'catatan-wali';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Catatan Wali Kelas';

    protected static ?string $title = 'Catatan Wali Kelas (Rapor)';

    protected static ?int $navigationSort = 5;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<int|string, string> */
    public array $isi = [];

    /** @var array<int|string, string> */
    public array $otomatis = [];

    public static function canAccess(): bool
    {
        return OpsiKelas::bolehLihatRekap();
    }

    public function mount(): void
    {
        $this->form->fill(['kelas_id' => array_key_first(OpsiKelas::untukUserLogin())]);
        $this->muat();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Select::make('kelas_id')->label('Kelas')->options(fn () => OpsiKelas::untukUserLogin())
                ->searchable()->live()->required()->afterStateUpdated(fn () => $this->muat()),
        ]);
    }

    public function kelas(): ?Kelas
    {
        $id = (int) ($this->data['kelas_id'] ?? 0);

        return $id && array_key_exists($id, OpsiKelas::untukUserLogin()) ? Kelas::find($id) : null;
    }

    public function siswa()
    {
        $k = $this->kelas();

        return $k ? Siswa::with('kelas.tahunAjaran')->where('kelas_id', $k->id)->orderBy('nama')->get() : collect();
    }

    public function muat(): void
    {
        $this->isi = [];
        $this->otomatis = [];
        $siswa = $this->siswa();
        if ($siswa->isEmpty()) {
            return;
        }
        $svc = app(RaporService::class);
        $rapor = $svc->raporBanyak($siswa->all());
        foreach ($svc->catatanBanyak($siswa, $rapor, $svc->kehadiranBanyak($siswa)) as $id => $c) {
            $this->otomatis[$id] = $c['otomatis'];
            $this->isi[$id] = $c['teks'];
        }
    }

    /** Kembalikan satu siswa ke catatan otomatis. */
    public function pakaiOtomatis(int $siswaId): void
    {
        if (array_key_exists($siswaId, $this->otomatis)) {
            $this->isi[$siswaId] = $this->otomatis[$siswaId];
        }
    }

    public function simpan(): void
    {
        $k = $this->kelas();
        if (! $k) {
            return;
        }
        $this->validate(['isi.*' => ['nullable', 'string', 'max:1500']], [], ['isi.*' => 'catatan']);
        $sah = $this->siswa()->pluck('id')->flip();
        foreach ($this->isi as $siswaId => $teks) {
            if (! $sah->has((int) $siswaId)) {
                continue;
            }
            $teks = trim((string) $teks);
            $kunci = ['siswa_id' => (int) $siswaId, 'tahun_ajaran_id' => $k->tahun_ajaran_id];
            if ($teks === '' || $teks === trim($this->otomatis[$siswaId] ?? '')) {
                CatatanRapor::where($kunci)->delete();   // sama dengan otomatis: ikut berubah bila nilai berubah
            } else {
                CatatanRapor::updateOrCreate($kunci, ['catatan' => $teks]);
            }
        }
        Notification::make()->title('Catatan wali kelas tersimpan')->success()->send();
        $this->muat();
    }
}
