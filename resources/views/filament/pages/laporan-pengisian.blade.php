<x-filament-panels::page>
    @include('partials.tabel-style')
    <style>
        .smk-table th, .smk-table td { white-space: nowrap; }
        .smk-table td.penuh { color: rgb(22 163 74); font-weight: 600; }
        .smk-table td.tidak-dipakai { opacity: .4; }
        .smk-table td.status-lengkap { color: rgb(22 163 74); font-weight: 600; }
        .smk-table td.status-sebagian { color: rgb(217 119 6); font-weight: 600; }
        .smk-table td.status-belum { color: rgb(220 38 38); font-weight: 600; }
        .smk-kartu { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: .75rem; }
        .smk-kartu div { border: 1px solid rgb(128 128 128 / .25); border-radius: .5rem; padding: .75rem; }
        .smk-kartu strong { display: block; font-size: 1.5rem; }
    </style>

    {{ $this->form }}

    @php
        $laporan = $this->laporan();
        $r = $laporan['ringkasan'];
    @endphp

    <div class="smk-kartu">
        <div><span class="smk-muted">Kelengkapan</span><strong>{{ $r['persen'] === null ? '-' : $r['persen'].'%' }}</strong></div>
        <div><span class="smk-muted">Mapel-kelas</span><strong>{{ $r['pengajaran'] }}</strong></div>
        <div><span class="smk-muted">Lengkap</span><strong style="color: rgb(22 163 74)">{{ $r['lengkap'] }}</strong></div>
        <div><span class="smk-muted">Sebagian</span><strong style="color: rgb(217 119 6)">{{ $r['sebagian'] }}</strong></div>
        <div><span class="smk-muted">Belum diisi</span><strong style="color: rgb(220 38 38)">{{ $r['belum'] }}</strong></div>
    </div>

    <x-filament::section>
        <x-slot name="heading">Rincian per mapel-kelas</x-slot>
        <x-slot name="description">
            Angka = jumlah siswa yang sudah punya nilai / jumlah siswa di kelas. "-" berarti kolom tidak dipakai di rapor (bobot 0, atau UTS/UAS 100% PG).
            Nilai harian dihitung terisi bila diisi di Nilai Rapor atau sudah ada nilai tugas/ulangan harian. PG CBT berasal dari sinkron CBT dan tidak masuk persen guru.
            Absensi "belum lengkap" = pertemuan yang belum mengabsen semua siswa.
        </x-slot>

        @if (empty($laporan['baris']))
            <p class="smk-muted">Tidak ada data pengajaran untuk filter ini.</p>
        @else
            <div class="smk-wrap">
                @include('exports.laporan-pengisian-tabel')
            </div>
        @endif
    </x-filament::section>

    @if (! empty($r['per_guru']))
        <x-filament::section collapsible>
            <x-slot name="heading">Rekap per guru</x-slot>
            <div class="smk-wrap">
                <table class="smk-table">
                    <thead><tr><th>Guru</th><th>Mapel-kelas</th><th>Lengkap</th><th>Persen</th><th>Pertemuan tercatat</th></tr></thead>
                    <tbody>
                        @foreach ($r['per_guru'] as $g)
                            <tr>
                                <td>{{ $g['guru'] }}</td>
                                <td class="num">{{ $g['pengajaran'] }}</td>
                                <td class="num">{{ $g['lengkap'] }}</td>
                                <td class="num">{{ $g['persen'] === null ? '-' : $g['persen'].'%' }}</td>
                                <td class="num">{{ $g['pertemuan'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
