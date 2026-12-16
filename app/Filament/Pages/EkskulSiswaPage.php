<?php

namespace App\Filament\Pages;

use App\Filament\Support\OpsiKelas;
use App\Models\Ekskul;
use App\Models\EkskulSiswa;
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
 * Wali kelas / admin mengisi ekstrakurikuler siswa untuk rapor (maks. 3 per siswa).
 *
 * @property-read Schema $form
 */
class EkskulSiswaPage extends Page
{
    public const BARIS = 3;

    protected string $view = 'filament.pages.ekskul-siswa';

    protected static ?string $slug = 'ekskul-siswa';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Ekstrakurikuler';

    protected static ?string $title = 'Ekstrakurikuler (Rapor)';

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<int|string, array<int, array<string, string>>> */
    public array $isi = [];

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

        return $k ? Siswa::where('kelas_id', $k->id)->orderBy('nama')->get(['id', 'nama']) : collect();
    }

    /** @return array<int, string> nama ekskul aktif (master) */
    public function opsiEkskul(): array
    {
        return Ekskul::where('aktif', true)->orderBy('nama')->pluck('nama')->all();
    }

    /** Saat ekskul/predikat diganti, keterangan otomatis diisi (kecuali sudah ditulis sendiri). */
    public function updatedIsi($nilai, string $kunci): void
    {
        $bagian = explode('.', $kunci);   // siswa.baris.kolom
        if (count($bagian) !== 3 || ! in_array($bagian[2], ['nama', 'predikat'], true)) {
            return;
        }
        $baris = &$this->isi[$bagian[0]][$bagian[1]];
        if (EkskulSiswa::otomatis($baris['keterangan'] ?? '')) {
            $baris['keterangan'] = trim($baris['nama'] ?? '') === '' ? '' : EkskulSiswa::keteranganOtomatis($baris['nama'], $baris['predikat'] ?? null);
        }
    }

    public function muat(): void
    {
        $this->isi = [];
        $k = $this->kelas();
        if (! $k) {
            return;
        }
        $ada = EkskulSiswa::where('tahun_ajaran_id', $k->tahun_ajaran_id)->whereIn('siswa_id', $this->siswa()->pluck('id'))
            ->orderBy('id')->get()->groupBy('siswa_id');
        foreach ($this->siswa() as $s) {
            for ($i = 0; $i < self::BARIS; $i++) {
                $e = $ada->get($s->id)?->values()->get($i);
                $this->isi[$s->id][$i] = ['nama' => $e->nama ?? '', 'predikat' => $e->predikat ?? '', 'keterangan' => $e->keterangan ?? ''];
            }
        }
    }

    public function simpan(): void
    {
        $k = $this->kelas();
        if (! $k) {
            return;
        }
        $this->validate([
            'isi.*.*.nama' => ['nullable', 'string', 'max:100'],
            'isi.*.*.predikat' => ['nullable', 'in:A,B,C,D'],
            'isi.*.*.keterangan' => ['nullable', 'string', 'max:255'],
        ]);
        $sah = $this->siswa()->pluck('id')->flip();
        foreach ($this->isi as $siswaId => $baris) {
            if (! $sah->has((int) $siswaId)) {
                continue;
            }
            EkskulSiswa::where('siswa_id', $siswaId)->where('tahun_ajaran_id', $k->tahun_ajaran_id)->delete();
            foreach ($baris as $b) {
                if (trim($b['nama'] ?? '') === '') {
                    continue;
                }
                EkskulSiswa::create([
                    'siswa_id' => (int) $siswaId, 'tahun_ajaran_id' => $k->tahun_ajaran_id,
                    'nama' => trim($b['nama']), 'predikat' => ($b['predikat'] ?? '') ?: null,
                    'keterangan' => trim($b['keterangan'] ?? '') ?: (EkskulSiswa::keteranganOtomatis($b['nama'], ($b['predikat'] ?? '') ?: null) ?: null),
                ]);
            }
        }
        Notification::make()->title('Data ekstrakurikuler tersimpan')->success()->send();
    }
}
