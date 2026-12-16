<x-filament-panels::page>
    @include('partials.tabel-style')
    <style>
        .kh-in { width: 4.5rem; padding: .25rem .4rem; border: 1px solid rgb(128 128 128 / .35); border-radius: .375rem; background: transparent; text-align: center; }
    </style>
    {{ $this->form }}

    @php($siswa = $this->siswa())
    <form wire:submit="simpan" style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section>
            <x-slot name="heading">Kehadiran {{ $this->kelas()?->nama }}</x-slot>
            <x-slot name="description">Isi jumlah hari sakit, izin, dan alpha selama satu semester. Kosongkan ketiganya bila ingin rapor memakai rekap absensi pertemuan.</x-slot>
            @if ($siswa->isEmpty())
                <p class="smk-muted">Belum ada siswa.</p>
            @else
                <div class="smk-wrap">
                    <table class="smk-table">
                        <thead><tr><th>No</th><th>NISN/NIS</th><th>Nama siswa</th><th>Sakit</th><th>Izin</th><th>Alpha</th></tr></thead>
                        <tbody>
                            @foreach ($siswa as $n => $s)
                                <tr wire:key="h{{ $s->id }}">
                                    <td class="num">{{ $n + 1 }}</td>
                                    <td>{{ $s->nis }}</td>
                                    <td>{{ $s->nama }}</td>
                                    @foreach (['sakit', 'izin', 'alpa'] as $hk)
                                        <td class="num"><input class="kh-in" type="number" min="0" wire:model="hadir.{{ $s->id }}.{{ $hk }}"></td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @error('hadir.*.*')<div style="color:rgb(220 38 38);font-size:.85rem;margin-top:.5rem">{{ $message }}</div>@enderror
            @endif
        </x-filament::section>
        <div><x-filament::button type="submit" icon="heroicon-o-check">Simpan</x-filament::button></div>
    </form>
</x-filament-panels::page>
