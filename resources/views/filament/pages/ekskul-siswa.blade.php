<x-filament-panels::page>
    @include('partials.tabel-style')
    <style>
        .ek-in { width: 100%; min-width: 7rem; padding: .25rem .4rem; border: 1px solid rgb(128 128 128 / .35); border-radius: .375rem; background: transparent; }
    </style>
    {{ $this->form }}

    @php($siswa = $this->siswa())
    <form wire:submit="simpan" style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section>
            <x-slot name="heading">Ekskul & kehadiran {{ $this->kelas()?->nama }}</x-slot>
            <x-slot name="description">Isi nama ekskul, predikat (A/B/C/D), keterangan, serta jumlah hari sakit, izin, dan alpha selama semester. Kosongkan nama ekskul untuk menghapus barisnya. Bila kehadiran dikosongkan, rapor memakai rekap absensi.</x-slot>
            @if ($siswa->isEmpty())
                <p class="smk-muted">Belum ada siswa.</p>
            @else
                <div class="smk-wrap">
                    <table class="smk-table">
                        <thead><tr><th>No</th><th>Nama siswa</th><th>Sakit</th><th>Izin</th><th>Alpha</th><th>Ekskul</th><th>Predikat</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            @foreach ($siswa as $n => $s)
                                @for ($i = 0; $i < \App\Filament\Pages\EkskulSiswaPage::BARIS; $i++)
                                    <tr wire:key="e{{ $s->id }}-{{ $i }}">
                                        @if ($i === 0)
                                            <td class="num" rowspan="{{ \App\Filament\Pages\EkskulSiswaPage::BARIS }}">{{ $n + 1 }}</td>
                                            <td rowspan="{{ \App\Filament\Pages\EkskulSiswaPage::BARIS }}">{{ $s->nama }}</td>
                                            @foreach (['sakit', 'izin', 'alpa'] as $hk)
                                                <td rowspan="{{ \App\Filament\Pages\EkskulSiswaPage::BARIS }}" class="num"><input class="ek-in" style="min-width:3.5rem;width:3.5rem;text-align:center" type="number" min="0" wire:model="hadir.{{ $s->id }}.{{ $hk }}"></td>
                                            @endforeach
                                        @endif
                                        <td><input class="ek-in" wire:model="isi.{{ $s->id }}.{{ $i }}.nama" placeholder="{{ $i === 0 ? 'mis. Pramuka' : '' }}"></td>
                                        <td><select class="ek-in" style="min-width:4rem" wire:model="isi.{{ $s->id }}.{{ $i }}.predikat"><option value="">-</option>@foreach (['A', 'B', 'C', 'D'] as $pr)<option>{{ $pr }}</option>@endforeach</select></td>
                                        <td><input class="ek-in" wire:model="isi.{{ $s->id }}.{{ $i }}.keterangan"></td>
                                    </tr>
                                @endfor
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
        <div><x-filament::button type="submit" icon="heroicon-o-check">Simpan</x-filament::button></div>
    </form>
</x-filament-panels::page>
