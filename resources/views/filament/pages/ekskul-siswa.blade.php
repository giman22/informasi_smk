<x-filament-panels::page>
    @include('partials.tabel-style')
    <style>
        .ek-in { width: 100%; min-width: 7rem; padding: .25rem .4rem; border: 1px solid rgb(128 128 128 / .35); border-radius: .375rem; background: transparent; }
    </style>
    {{ $this->form }}

    @php($siswa = $this->siswa())
    <form wire:submit="simpan" style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section>
            <x-slot name="heading">Ekstrakurikuler {{ $this->kelas()?->nama }}</x-slot>
            <x-slot name="description">Pilih ekskul dan predikat; keterangan terisi otomatis (A sangat baik, B baik, C cukup, D kurang) dan masih bisa diubah. Pilih "-" untuk menghapus baris. Daftar ekskul diatur admin di Data Master → Ekstrakurikuler.</x-slot>
            @php($opsi = $this->opsiEkskul())
            @if (! $opsi)
                <p style="color:rgb(217 119 6);font-size:.875rem;margin-bottom:.75rem">Master ekstrakurikuler masih kosong. Admin perlu mengisi daftar ekskul di Data Master → Ekstrakurikuler.</p>
            @endif
            @if ($siswa->isEmpty())
                <p class="smk-muted">Belum ada siswa.</p>
            @else
                <div class="smk-wrap">
                    <table class="smk-table">
                        <thead><tr><th>No</th><th>Nama siswa</th><th>Ekskul</th><th>Predikat</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            @foreach ($siswa as $n => $s)
                                @for ($i = 0; $i < \App\Filament\Pages\EkskulSiswaPage::BARIS; $i++)
                                    <tr wire:key="e{{ $s->id }}-{{ $i }}">
                                        @if ($i === 0)
                                            <td class="num" rowspan="{{ \App\Filament\Pages\EkskulSiswaPage::BARIS }}">{{ $n + 1 }}</td>
                                            <td rowspan="{{ \App\Filament\Pages\EkskulSiswaPage::BARIS }}">{{ $s->nama }}</td>
                                        @endif
                                        @php($sekarang = $isi[$s->id][$i]['nama'] ?? '')
                                        <td><select class="ek-in" wire:model.live="isi.{{ $s->id }}.{{ $i }}.nama"><option value="">-</option>@foreach ($opsi as $o)<option value="{{ $o }}">{{ $o }}</option>@endforeach @if ($sekarang !== '' && ! in_array($sekarang, $opsi, true))<option value="{{ $sekarang }}">{{ $sekarang }}</option>@endif</select></td>
                                        <td><select class="ek-in" style="min-width:4rem" wire:model.live="isi.{{ $s->id }}.{{ $i }}.predikat"><option value="">-</option>@foreach (['A', 'B', 'C', 'D'] as $pr)<option>{{ $pr }}</option>@endforeach</select></td>
                                        <td><textarea class="ek-in" rows="2" style="min-width:18rem" wire:model="isi.{{ $s->id }}.{{ $i }}.keterangan"></textarea></td>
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
