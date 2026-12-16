<x-filament-panels::page>
    @include('partials.tabel-style')
    <style>
        .cw-in { width: 100%; min-width: 22rem; padding: .4rem .5rem; border: 1px solid rgb(128 128 128 / .35); border-radius: .375rem; background: transparent; font-size: .85rem; line-height: 1.45; }
        .cw-tag { font-size: .7rem; padding: .05rem .4rem; border-radius: 999px; }
    </style>
    {{ $this->form }}

    @php($siswa = $this->siswa())
    <form wire:submit="simpan" style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section>
            <x-slot name="heading">Catatan wali kelas {{ $this->kelas()?->nama }}</x-slot>
            <x-slot name="description">Catatan dibuat otomatis dari nilai akhir, mapel remedial, ekskul, dan kehadiran. Boleh diubah; catatan yang tidak diubah ikut menyesuaikan bila nilai berubah. Isi dulu nilai, ekskul, dan kehadiran agar catatannya tepat.</x-slot>
            @if ($siswa->isEmpty())
                <p class="smk-muted">Belum ada siswa.</p>
            @else
                <div class="smk-wrap">
                    <table class="smk-table">
                        <thead><tr><th>No</th><th>Nama siswa</th><th>Catatan</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($siswa as $n => $s)
                                @php($diubah = trim($isi[$s->id] ?? '') !== trim($otomatis[$s->id] ?? ''))
                                <tr wire:key="c{{ $s->id }}">
                                    <td class="num">{{ $n + 1 }}</td>
                                    <td style="min-width:9rem">{{ $s->nama }}<br>
                                        <span class="cw-tag" style="background:{{ $diubah ? 'rgb(254 243 199)' : 'rgb(224 231 255)' }};color:{{ $diubah ? 'rgb(146 64 14)' : 'rgb(55 48 163)' }}">{{ $diubah ? 'diubah wali kelas' : 'otomatis' }}</span></td>
                                    <td><textarea class="cw-in" rows="3" wire:model.live.debounce.500ms="isi.{{ $s->id }}"></textarea></td>
                                    <td>@if ($diubah)<x-filament::link tag="button" type="button" size="sm" wire:click="pakaiOtomatis({{ $s->id }})">Pakai otomatis</x-filament::link>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @error('isi.*')<div style="color:rgb(220 38 38);font-size:.85rem;margin-top:.5rem">{{ $message }}</div>@enderror
            @endif
        </x-filament::section>
        <div><x-filament::button type="submit" icon="heroicon-o-check">Simpan</x-filament::button></div>
    </form>
</x-filament-panels::page>
