<x-filament-panels::page>
    @include('partials.tabel-style')
    <style>
        .ah-kartu { border:1px solid rgb(128 128 128 / .22); border-radius:.75rem; padding:.85rem 1rem; display:flex; flex-direction:column; gap:.5rem; }
        .ah-pill { font-size:.72rem; padding:.1rem .5rem; border-radius:999px; white-space:nowrap; }
        .ah-st { display:inline-flex; gap:.25rem; }
        .ah-st label { cursor:pointer; }
        .ah-st input { position:absolute; opacity:0; pointer-events:none; }
        .ah-st span { display:inline-block; min-width:2rem; text-align:center; padding:.2rem .45rem; border-radius:.4rem; border:1px solid rgb(128 128 128 / .3); font-size:.8rem; font-weight:600; }
        .ah-in { width:100%; padding:.3rem .5rem; border:1px solid rgb(128 128 128 / .35); border-radius:.375rem; background:transparent; font-size:.85rem; }
    </style>
    @php
        $warnaSt = ['H' => ['#16a34a', '#dcfce7'], 'S' => ['#2563eb', '#dbeafe'], 'I' => ['#d97706', '#fef3c7'], 'A' => ['#dc2626', '#fee2e2']];
        $tgl = \Carbon\Carbon::parse($tanggal);
        $daftar = $this->daftar();
    @endphp

    <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
        <x-filament::button size="sm" color="gray" wire:click="geserHari(-1)" icon="heroicon-o-chevron-left">Kemarin</x-filament::button>
        <input type="date" class="ah-in" style="width:auto" max="{{ today()->toDateString() }}" wire:model.live="tanggal">
        @if (! $tgl->isToday())
            <x-filament::button size="sm" color="gray" wire:click="geserHari(1)" icon="heroicon-o-chevron-right" icon-position="after">Besok</x-filament::button>
        @endif
        <strong style="margin-left:.25rem">{{ $tgl->translatedFormat('l, d F Y') }}</strong>
        <span style="font-size:.8rem;opacity:.7">· {{ collect($daftar)->whereNotNull('pertemuan')->count() }} dari {{ count($daftar) }} mapel-kelas diisi</span>
    </div>

    @if (! $daftar)
        <x-filament::section><p style="opacity:.7">Belum ada mapel-kelas yang Anda ajar di tahun ajaran aktif.</p></x-filament::section>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(15rem,1fr));gap:.75rem">
        @foreach ($daftar as $d)
            @php
                $p = $d['p'];
                $pt = $d['pertemuan'];
            @endphp
            <div class="ah-kartu" wire:key="k{{ $p->id }}" style="{{ $buka === $p->id ? 'outline:2px solid rgb(99 102 241);' : '' }}">
                <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:flex-start">
                    <div>
                        <div style="font-weight:600">{{ $p->mapel->nama }}</div>
                        <div style="font-size:.8rem;opacity:.7">{{ $p->kelas->nama }} · {{ $d['siswa'] }} siswa</div>
                    </div>
                    @if ($pt)
                        <span class="ah-pill" style="background:#dcfce7;color:#166534">Sudah diisi</span>
                    @else
                        <span class="ah-pill" style="background:#f3f4f6;color:#4b5563">Belum diisi</span>
                    @endif
                </div>
                <div style="font-size:.78rem;opacity:.8">
                    @if ($pt)
                        Pertemuan ke-{{ $pt->pertemuan_ke ?? '?' }} · {{ $pt->tidak_hadir_count ? $pt->tidak_hadir_count.' tidak hadir' : 'semua hadir' }}@if ($pt->materi) · {{ \Illuminate\Support\Str::limit($pt->materi, 40) }}@endif
                    @else
                        Isi bila hari ini ada jadwal. Tidak diisi = tidak ada jadwal.
                    @endif
                </div>
                <div style="display:flex;gap:.5rem;margin-top:auto">
                    <x-filament::button size="sm" wire:click="bukaForm({{ $p->id }})" icon="heroicon-o-pencil-square">{{ $pt ? 'Ubah' : 'Isi absensi' }}</x-filament::button>
                    @if ($pt)
                        <x-filament::button size="sm" color="gray" wire:click="tidakAdaJadwal({{ $p->id }})" wire:confirm="Hapus absensi tanggal ini? Pertemuan dianggap tidak ada jadwal.">Tidak ada jadwal</x-filament::button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if ($buka)
        @php
            $pb = \App\Models\Pengajaran::with(['mapel', 'kelas'])->find($buka);
            $siswa = \App\Models\Siswa::where('kelas_id', $pb->kelas_id)->orderBy('nama')->get(['id', 'nama', 'nis']);
            $rekap = collect($status)->countBy();
        @endphp
        <form wire:submit="simpan" wire:key="form-{{ $buka }}" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })">
            <x-filament::section>
                <x-slot name="heading">Absensi {{ $pb->mapel->nama }} — {{ $pb->kelas->nama }}</x-slot>
                <x-slot name="description">{{ $tgl->translatedFormat('l, d F Y') }} · Hadir {{ $rekap['H'] ?? 0 }}, Sakit {{ $rekap['S'] ?? 0 }}, Izin {{ $rekap['I'] ?? 0 }}, Alpha {{ $rekap['A'] ?? 0 }}</x-slot>
                <x-slot name="afterHeader">
                    <x-filament::button size="sm" color="gray" wire:click="semuaHadir" type="button">Semua hadir</x-filament::button>
                </x-slot>
                <div style="margin-bottom:.75rem"><input class="ah-in" wire:model="materi" placeholder="Materi / kegiatan hari ini (opsional)"></div>
                <div class="smk-wrap">
                    <table class="smk-table">
                        <thead><tr><th>No</th><th>Nama siswa</th><th>Kehadiran</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            @foreach ($siswa as $n => $s)
                                <tr wire:key="s{{ $s->id }}">
                                    <td class="num">{{ $n + 1 }}</td>
                                    <td style="min-width:10rem">{{ $s->nama }}</td>
                                    <td>
                                        <div class="ah-st">
                                            @foreach (['H' => 'H', 'S' => 'S', 'I' => 'I', 'A' => 'A'] as $kode => $lbl)
                                                @php
                                                    $aktif = ($status[$s->id] ?? 'H') === $kode;
                                                    [$fg, $bg] = $warnaSt[$kode];
                                                @endphp
                                                <label title="{{ \App\Enums\StatusAbsensi::from($kode)->getLabel() }}">
                                                    <input type="radio" value="{{ $kode }}" wire:model.live="status.{{ $s->id }}">
                                                    <span style="{{ $aktif ? "background:$bg;color:$fg;border-color:$fg" : 'opacity:.55' }}">{{ $lbl }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td>@if (($status[$s->id] ?? 'H') !== 'H')<input class="ah-in" wire:model="ket.{{ $s->id }}" placeholder="keterangan">@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div style="display:flex;gap:.5rem;margin-top:1rem">
                    <x-filament::button type="submit" icon="heroicon-o-check">Simpan absensi</x-filament::button>
                    <x-filament::button color="gray" type="button" wire:click="tutup">Batal</x-filament::button>
                </div>
            </x-filament::section>
        </form>
    @endif
</x-filament-panels::page>
