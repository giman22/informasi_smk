<?php

namespace App\Filament\Pages;

use App\Enums\StatusAbsensi;
use App\Filament\Support\OpsiPengajaran;
use App\Models\Absensi;
use App\Models\Pengajaran;
use App\Models\Pertemuan;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use BackedEnum;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Absensi harian: setiap hari semua mapel-kelas guru langsung tampil dengan siswa terisi "Hadir".
 * Guru menyimpan hanya mapel yang ada jadwalnya hari itu; yang tidak disimpan = tidak ada pertemuan
 * (tidak tercatat, tidak memengaruhi rekap absensi).
 */
class AbsensiHarian extends Page
{
    protected string $view = 'filament.pages.absensi-harian';

    protected static ?string $slug = 'absensi-harian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $navigationLabel = 'Absensi Hari Ini';

    protected static ?string $title = 'Absensi Hari Ini';

    protected static ?int $navigationSort = 1;

    public string $tanggal = '';

    public ?int $buka = null;

    public string $materi = '';

    /** @var array<int|string, string> */
    public array $status = [];

    /** @var array<int|string, string> */
    public array $ket = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && ($user->isAdmin() || $user->isGuru());
    }

    public function getSubheading(): ?string
    {
        return 'Semua mapel-kelas Anda tampil setiap hari dengan siswa terisi Hadir. Simpan hanya yang ada jadwalnya hari ini; yang tidak disimpan dianggap tidak ada jadwal.';
    }

    public function mount(): void
    {
        $this->tanggal = today()->toDateString();
    }

    public function updatedTanggal(): void
    {
        $t = rescue(fn () => Carbon::parse($this->tanggal), null, false);
        $this->tanggal = (! $t || $t->isFuture()) ? today()->toDateString() : $t->toDateString();
        $this->buka = null;
    }

    public function geserHari(int $n): void
    {
        $this->tanggal = Carbon::parse($this->tanggal)->addDays($n)->min(today())->toDateString();
        $this->buka = null;
    }

    /** Mapel-kelas milik user di tahun ajaran aktif, beserta pertemuan pada tanggal terpilih. */
    public function daftar(): array
    {
        $ids = array_keys(OpsiPengajaran::untukUserLogin());
        $ta = TahunAjaran::aktif();
        $pengajarans = Pengajaran::with(['mapel', 'kelas'])->whereIn('id', $ids)
            ->when($ta, fn ($q) => $q->whereHas('kelas', fn ($k) => $k->where('tahun_ajaran_id', $ta->id)))
            ->get()->sortBy(fn ($p) => $p->kelas->nama.' '.$p->mapel->nama);
        $pertemuan = Pertemuan::withCount(['absensis', 'absensis as tidak_hadir_count' => fn ($q) => $q->where('status', '!=', 'H')])
            ->whereIn('pengajaran_id', $pengajarans->pluck('id'))->whereDate('tanggal', $this->tanggal)
            ->get()->keyBy('pengajaran_id');
        $jumlahSiswa = Siswa::whereIn('kelas_id', $pengajarans->pluck('kelas_id'))->selectRaw('kelas_id, count(*) n')->groupBy('kelas_id')->pluck('n', 'kelas_id');

        return $pengajarans->map(fn ($p) => [
            'p' => $p,
            'pertemuan' => $pertemuan->get($p->id),
            'siswa' => (int) ($jumlahSiswa[$p->kelas_id] ?? 0),
        ])->values()->all();
    }

    private function bolehPengajaran(int $id): ?Pengajaran
    {
        return array_key_exists($id, OpsiPengajaran::untukUserLogin()) ? Pengajaran::with(['mapel', 'kelas'])->find($id) : null;
    }

    public function bukaForm(int $pengajaranId): void
    {
        $p = $this->bolehPengajaran($pengajaranId);
        if (! $p) {
            return;
        }
        $this->buka = $p->id;
        $pt = Pertemuan::where('pengajaran_id', $p->id)->whereDate('tanggal', $this->tanggal)->first();
        $ada = $pt ? $pt->absensis()->get()->keyBy('siswa_id') : collect();
        $this->materi = (string) ($pt?->materi ?? '');
        $this->status = [];
        $this->ket = [];
        foreach (Siswa::where('kelas_id', $p->kelas_id)->orderBy('nama')->pluck('id') as $sid) {
            $a = $ada->get($sid);
            $this->status[$sid] = $a ? $a->status->value : StatusAbsensi::Hadir->value;
            $this->ket[$sid] = (string) ($a?->keterangan ?? '');
        }
    }

    public function semuaHadir(): void
    {
        foreach (array_keys($this->status) as $sid) {
            $this->status[$sid] = StatusAbsensi::Hadir->value;
        }
    }

    public function tutup(): void
    {
        $this->buka = null;
    }

    public function simpan(): void
    {
        $p = $this->buka ? $this->bolehPengajaran($this->buka) : null;
        if (! $p) {
            return;
        }
        $this->validate([
            'status.*' => ['required', 'in:H,S,I,A'],
            'ket.*' => ['nullable', 'string', 'max:255'],
            'materi' => ['nullable', 'string', 'max:255'],
        ]);
        $sah = Siswa::where('kelas_id', $p->kelas_id)->pluck('id')->flip();

        DB::transaction(function () use ($p, $sah) {
            $pt = Pertemuan::where('pengajaran_id', $p->id)->whereDate('tanggal', $this->tanggal)->first();
            if (! $pt) {
                $pt = Pertemuan::create([
                    'pengajaran_id' => $p->id,
                    'tanggal' => $this->tanggal,
                    'pertemuan_ke' => Pertemuan::where('pengajaran_id', $p->id)->whereDate('tanggal', '<', $this->tanggal)->count() + 1,
                    'materi' => trim($this->materi) ?: null,
                ]);
            } else {
                $pt->update(['materi' => trim($this->materi) ?: null]);
            }
            foreach ($this->status as $sid => $st) {
                if (! $sah->has((int) $sid)) {
                    continue;
                }
                Absensi::updateOrCreate(
                    ['pertemuan_id' => $pt->id, 'siswa_id' => (int) $sid],
                    ['status' => $st, 'keterangan' => trim($this->ket[$sid] ?? '') ?: null],
                );
            }
        });

        $tidak = collect($this->status)->filter(fn ($s) => $s !== 'H')->count();
        Notification::make()->success()->title("Absensi {$p->mapel->nama} {$p->kelas->nama} tersimpan")
            ->body($tidak ? "{$tidak} siswa tidak hadir." : 'Semua siswa hadir.')->send();
        $this->buka = null;
    }

    /** Hapus pertemuan tanggal ini (mis. salah simpan padahal tidak ada jadwal). */
    public function tidakAdaJadwal(int $pengajaranId): void
    {
        if (! $this->bolehPengajaran($pengajaranId)) {
            return;
        }
        Pertemuan::where('pengajaran_id', $pengajaranId)->whereDate('tanggal', $this->tanggal)->delete();
        $this->buka = null;
        Notification::make()->title('Absensi dihapus — dianggap tidak ada jadwal')->send();
    }
}
