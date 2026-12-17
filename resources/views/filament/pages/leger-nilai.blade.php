<x-filament-panels::page>
    @include('partials.tabel-style')

    {{ $this->form }}

    @php
        $kelas = $this->kelas();
        $leger = $this->leger();
    @endphp

    <x-filament::section>
        <x-slot name="heading">Leger {{ $kelas?->nama ?? '' }}</x-slot>
        <x-slot name="description">
            Nilai per mapel = Nilai Akhir di rapor (bobot diatur guru di menu Nilai Rapor). Nilai merah berada di bawah KKM. Nilai miring bergaris bawah = nilai awal di bawah KKM dan sudah/perlu remedial.
        </x-slot>

        @if (! $leger || empty($leger['baris']))
            <p class="smk-muted">Belum ada data siswa untuk kelas ini.</p>
        @else
            <div class="smk-wrap">
                @include('exports.leger-tabel')
            </div>
            <p class="smk-muted" style="margin-top: .75rem">
                @foreach ($leger['pengajarans'] as $pengajaran)
                    <strong>{{ $pengajaran->mapel->kode }}</strong>: {{ $pengajaran->mapel->nama }}@if (! $loop->last), @endif
                @endforeach
            </p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
