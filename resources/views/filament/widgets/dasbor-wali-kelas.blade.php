<x-filament-widgets::widget>
    @foreach ($data as $d)
        @php
            $k = $d['kelas'];
        @endphp
        <x-filament::section style="margin-bottom:1rem">
            <x-slot name="heading">Kesiapan rapor — wali kelas {{ $k->nama }}</x-slot>
            <x-slot name="description">{{ $d['siswa'] }} siswa · cetak rapor dari Leger Nilai setelah semua lengkap</x-slot>
            <x-slot name="afterHeader">
                <x-filament::button size="sm" tag="a" :href="$url['leger']" icon="heroicon-o-printer">Leger & cetak rapor</x-filament::button>
            </x-slot>

            @php
                $item = [
                    ['Nilai dari guru mapel', $d['nilai']['persen'] !== null ? (int) round($d['nilai']['persen']) : 0, $d['nilai']['lengkap'].' dari '.$d['nilai']['pengajaran'].' mapel lengkap', null],
                    ['Ekstrakurikuler', $d['persen']($d['ekskul']), $d['ekskul'].' dari '.$d['siswa'].' siswa diisi', $url['ekskul']],
                    ['Kehadiran', $d['persen']($d['hadir']), $d['hadir'].' dari '.$d['siswa'].' siswa diisi', $url['hadir']],
                    ['Catatan wali kelas', 100, $d['catatan'] ? $d['catatan'].' catatan diubah, sisanya otomatis' : 'Otomatis — periksa sebelum cetak', $url['catatan']],
                ];
            @endphp
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(14rem,1fr));gap:.75rem">
                @foreach ($item as [$judul, $persen, $ket, $link])
                    @php
                        $c = $persen >= 100 ? '#166534' : ($persen > 0 ? '#92400e' : '#991b1b');
                    @endphp
                    <div style="border:1px solid rgb(128 128 128 / .2);border-radius:.75rem;padding:.85rem 1rem;display:flex;flex-direction:column;gap:.45rem">
                        <div style="display:flex;justify-content:space-between"><span style="font-weight:600">{{ $judul }}</span><span style="font-weight:600;color:{{ $c }}">{{ $persen }}%</span></div>
                        <div style="height:.45rem;background:rgb(128 128 128 / .15);border-radius:999px;overflow:hidden"><div style="height:100%;width:{{ min(100, $persen) }}%;background:{{ $c }}"></div></div>
                        <div style="font-size:.78rem;opacity:.75">{{ $ket }}</div>
                        @if ($link)
                            <div><x-filament::link :href="$link" size="sm">Buka →</x-filament::link></div>
                        @endif
                    </div>
                @endforeach
            </div>
            @if ($d['belum'])
                <p style="font-size:.8rem;margin-top:.75rem;color:#92400e">Nilai belum lengkap: {{ implode('; ', array_slice($d['belum'], 0, 8)) }}{{ count($d['belum']) > 8 ? '; …' : '' }}</p>
            @endif
        </x-filament::section>
    @endforeach
</x-filament-widgets::widget>
