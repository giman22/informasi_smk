<?php

namespace App\Filament\Pages;

use App\Filament\Support\OpsiKelas;
use App\Models\KehadiranRapor;
use App\Models\Kelas;
use App\Models\Siswa;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Wali kelas / admin mengisi kehadiran rapor: jumlah hari sakit, izin, alpa selama satu semester.
 *
 * @property-read Schema $form
 */
class KehadiranRaporPage extends Page
{
    protected string $view = 'filament.pages.kehadiran-rapor';

    protected static ?string $slug = 'kehadiran-rapor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Kehadiran Rapor';

    protected static ?string $title = 'Kehadiran Rapor (Satu Semester)';

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<int|string, array<string, int|string>> */
    public array $hadir = [];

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

        return $k ? Siswa::where('kelas_id', $k->id)->orderBy('nama')->get(['id', 'nama', 'nis']) : collect();
    }

    public function muat(): void
    {
        $this->hadir = [];
        $k = $this->kelas();
        if (! $k) {
            return;
        }
        $ada = KehadiranRapor::where('tahun_ajaran_id', $k->tahun_ajaran_id)->whereIn('siswa_id', $this->siswa()->pluck('id'))->get()->keyBy('siswa_id');
        foreach ($this->siswa() as $s) {
            $h = $ada->get($s->id);
            $this->hadir[$s->id] = ['sakit' => $h->sakit ?? '', 'izin' => $h->izin ?? '', 'alpa' => $h->alpa ?? ''];
        }
    }

    public function simpan(): void
    {
        $k = $this->kelas();
        if (! $k) {
            return;
        }
        $this->validate(['hadir.*.*' => ['nullable', 'integer', 'between:0,365']], [], ['hadir.*.*' => 'kehadiran']);
        $sah = $this->siswa()->pluck('id')->flip();
        foreach ($this->hadir as $siswaId => $h) {
            if (! $sah->has((int) $siswaId)) {
                continue;
            }
            $nilai = array_map(fn ($v) => $v === '' || $v === null ? null : (int) $v, $h);
            if (array_filter($nilai, fn ($v) => $v !== null) === []) {
                KehadiranRapor::where('siswa_id', $siswaId)->where('tahun_ajaran_id', $k->tahun_ajaran_id)->delete();

                continue;
            }
            KehadiranRapor::updateOrCreate(
                ['siswa_id' => (int) $siswaId, 'tahun_ajaran_id' => $k->tahun_ajaran_id],
                ['sakit' => $nilai['sakit'] ?? 0, 'izin' => $nilai['izin'] ?? 0, 'alpa' => $nilai['alpa'] ?? 0],
            );
        }
        Notification::make()->title('Kehadiran rapor tersimpan')->success()->send();
    }
}
