<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Format</x-slot>
        <div style="font-size:.875rem;line-height:1.6">
            Satu baris satu tugas, kolom dipisah titik koma <code>;</code>, kelas dipisah koma:<br>
            <code>Nama Guru ; Mata Pelajaran ; X RPL, X BDP</code> — mengajar<br>
            <code>WALI ; Nama Guru ; XI RPL</code> — wali kelas<br>
            <code>GURU ; Nama Guru</code> — guru tanpa jam mengajar<br>
            Mapel dicocokkan dengan nama atau kode yang sudah ada (bila belum ada, dibuat). Kelas = nama kelas di tahun ajaran aktif. Pembagian mengajar yang sudah ada diperbarui gurunya. Baris diawali <code>#</code> diabaikan.
        </div>
    </x-filament::section>

    <x-filament::section>
        <textarea wire:model="teks" rows="18" style="width:100%;font-family:monospace;font-size:.85rem;padding:.6rem;border:1px solid rgb(128 128 128 / .35);border-radius:.5rem;background:transparent" placeholder="Eti Hartati, S.Pd ; Matematika ; X RPL, X BDP, XI RPL, XI BDP, XII RPL, XII BDP"></textarea>
        <div style="display:flex;gap:.75rem;margin-top:.75rem">
            <x-filament::button color="gray" wire:click="periksa" icon="heroicon-o-eye">Periksa dulu</x-filament::button>
            <x-filament::button wire:click="impor" icon="heroicon-o-arrow-up-tray">Impor</x-filament::button>
        </div>
    </x-filament::section>

    @if ($hasil)
        <x-filament::section>
            <x-slot name="heading">{{ $sudahImpor ? 'Impor selesai' : 'Hasil pemeriksaan (belum disimpan)' }}</x-slot>
            <ul style="font-size:.9rem;line-height:1.7;list-style:disc;padding-left:1.25rem">
                <li>Pembagian mengajar diperbarui: <strong>{{ $hasil['diperbarui'] }}</strong>, dibuat baru: <strong>{{ $hasil['dibuat'] }}</strong>, wali kelas: <strong>{{ $hasil['wali'] }}</strong></li>
                <li>Guru baru ({{ count($hasil['guru_baru']) }}): {{ implode(', ', $hasil['guru_baru']) ?: '-' }}</li>
                <li>Mapel baru ({{ count($hasil['mapel_baru']) }}): {{ implode(', ', $hasil['mapel_baru']) ?: '-' }}</li>
                @foreach ($hasil['catatan'] as $c)<li style="color:rgb(217 119 6)">{{ $c }}</li>@endforeach
                @foreach ($hasil['galat'] as $g)<li style="color:rgb(220 38 38)">{{ $g }}</li>@endforeach
            </ul>
        </x-filament::section>
    @endif
</x-filament-panels::page>
