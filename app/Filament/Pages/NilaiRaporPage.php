<?php

namespace App\Filament\Pages;

use App\Filament\Support\OpsiPengajaran;
use App\Models\NilaiRapor;
use App\Models\Pengajaran;
use App\Models\Siswa;
use App\Services\RaporService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * Guru mengisi nilai esai & keterampilan UTS/UAS, serta mengatur persen PG dan bobot kolom rapor.
 *
 * @property-read Schema $form
 */
class NilaiRaporPage extends Page
{
    protected string $view = 'filament.pages.nilai-rapor';

    protected static ?string $slug = 'nilai-rapor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $navigationLabel = 'Olah Nilai Rapor';

    protected static ?string $title = 'Olah Nilai Rapor';

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<string, int> */
    public array $bobot = [];

    /** @var array<int|string, array<string, mixed>> */
    public array $isi = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && ($user->isAdmin() || $user->isGuru());
    }

    public function getSubheading(): ?string
    {
        return 'Langkah 2: olah bahan dari Daftar Penilaian jadi nilai rapor — atur KKM & bobot, isi nilai harian manual, esai, dan keterampilan.';
    }

    public function mount(): void
    {
        $opsi = OpsiPengajaran::untukUserLogin();
        $minta = (int) request()->query('pengajaran');   // dari tombol di dasbor guru
        $this->form->fill(['pengajaran_id' => array_key_exists($minta, $opsi) ? $minta : array_key_first($opsi)]);
        $this->muat();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Select::make('pengajaran_id')->label('Mapel & kelas')->options(fn () => OpsiPengajaran::untukUserLogin())
                ->searchable()->live()->required()
                ->afterStateUpdated(fn () => $this->muat()),
        ]);
    }

    public function pengajaran(): ?Pengajaran
    {
        $id = (int) ($this->data['pengajaran_id'] ?? 0);

        return $id && array_key_exists($id, OpsiPengajaran::untukUserLogin())
            ? Pengajaran::with(['mapel', 'kelas'])->find($id) : null;
    }

    public function muat(): void
    {
        $this->isi = [];
        $this->bobot = [];
        $p = $this->pengajaran();
        if (! $p) {
            return;
        }
        $this->bobot = ['kkm' => $p->kkmBerlaku(), 'persen_pg' => (int) $p->persen_pg] + $p->bobotRapor();
        $manual = NilaiRapor::where('pengajaran_id', $p->id)->get()->keyBy('siswa_id');
        foreach (Siswa::where('kelas_id', $p->kelas_id)->orderBy('nama')->pluck('id') as $id) {
            $m = $manual->get($id);
            foreach (NilaiRapor::KOLOM as $k) {
                $this->isi[$id][$k] = $m?->{$k} === null ? '' : rtrim(rtrim(number_format($m->{$k}, 2, '.', ''), '0'), '.');
            }
        }
    }

    /** @return array{siswa: Collection, baris: array} */
    public function tabel(): array
    {
        $p = $this->pengajaran();
        if (! $p) {
            return ['siswa' => collect(), 'baris' => []];
        }
        $siswa = Siswa::where('kelas_id', $p->kelas_id)->orderBy('nama')->get(['id', 'nama', 'nis', 'nisn']);

        return ['siswa' => $siswa, 'baris' => app(RaporService::class)->barisPengajaran($p, $siswa->pluck('id')->all())];
    }

    public function simpan(): void
    {
        $p = $this->pengajaran();
        if (! $p) {
            return;
        }
        foreach ($this->isi as $id => $kolom) {
            foreach ($kolom as $k => $v) {
                $this->isi[$id][$k] = trim(str_replace(',', '.', (string) $v));
            }
        }
        $this->validate([
            'bobot.kkm' => ['required', 'integer', 'between:1,100'],
            'bobot.persen_pg' => ['required', 'integer', 'between:0,100'],
            'bobot.nh' => ['required', 'integer', 'between:0,100'],
            'bobot.uts_p' => ['required', 'integer', 'between:0,100'],
            'bobot.uts_k' => ['required', 'integer', 'between:0,100'],
            'bobot.uas_p' => ['required', 'integer', 'between:0,100'],
            'bobot.uas_k' => ['required', 'integer', 'between:0,100'],
            'isi.*.*' => ['nullable', 'numeric', 'between:0,100'],
        ], [], ['isi.*.*' => 'nilai', 'bobot.persen_pg' => 'persen PG', 'bobot.kkm' => 'KKM']);

        $total = (int) $this->bobot['nh'] + (int) $this->bobot['uts_p'] + (int) $this->bobot['uts_k'] + (int) $this->bobot['uas_p'] + (int) $this->bobot['uas_k'];
        if ($total !== 100) {
            $this->addError('bobot.nh', "Bobot nilai akhir (②) harus berjumlah 100% (sekarang {$total}%).");

            return;
        }

        $kkm = (int) $this->bobot['kkm'];
        $p->update([
            'kkm' => $kkm === (int) ($p->mapel?->kkm ?? 75) ? null : $kkm,
            'persen_pg' => (int) $this->bobot['persen_pg'],
            'bobot_nh' => (int) $this->bobot['nh'], 'bobot_uts_p' => (int) $this->bobot['uts_p'], 'bobot_uts_k' => (int) $this->bobot['uts_k'],
            'bobot_uas_p' => (int) $this->bobot['uas_p'], 'bobot_uas_k' => (int) $this->bobot['uas_k'],
        ]);

        $sah = Siswa::where('kelas_id', $p->kelas_id)->pluck('id')->flip();
        foreach ($this->isi as $siswaId => $kolom) {
            if (! $sah->has((int) $siswaId)) {
                continue;
            }
            $nilai = [];
            foreach (NilaiRapor::KOLOM as $k) {
                $v = trim(str_replace(',', '.', (string) ($kolom[$k] ?? '')));
                $nilai[$k] = $v === '' ? null : round((float) $v, 2);
            }
            if (array_filter($nilai, fn ($v) => $v !== null)) {
                NilaiRapor::updateOrCreate(['pengajaran_id' => $p->id, 'siswa_id' => (int) $siswaId], $nilai);
            } else {
                NilaiRapor::where('pengajaran_id', $p->id)->where('siswa_id', (int) $siswaId)->delete();
            }
        }

        Notification::make()->title('Nilai rapor tersimpan')->success()->send();
    }
}
