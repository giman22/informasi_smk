<x-filament-panels::page>
    @include('partials.tabel-style')

    {{ $this->form }}

    @php
        $kelas = $this->kelas();
        [$dari, $sampai] = $this->rentang();
        $rekap = $this->rekap();
    @endphp

    <x-filament::section>
        <x-slot name="heading">
            {{ $kelas?->nama ?? 'Pilih kelas' }}
        </x-slot>
        <x-slot name="description">
            Periode {{ $dari->translatedFormat('d F Y') }} sampai {{ $sampai->translatedFormat('d F Y') }}.
            Angka adalah jumlah pertemuan (jam pelajaran).
        </x-slot>

        @if (empty($rekap))
            <p class="smk-muted">Belum ada data siswa untuk kelas ini.</p>
        @else
            <div class="smk-wrap">
                @include('exports.rekap-absensi-tabel', ['rekap' => $rekap])
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
