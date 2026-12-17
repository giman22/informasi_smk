@php
    $warna = ['lengkap' => ['#dcfce7', '#166534'], 'sebagian' => ['#fef3c7', '#92400e'], 'belum' => ['#fee2e2', '#991b1b'], 'tanpa_data' => ['#f3f4f6', '#4b5563']];
@endphp
<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Tugas mengajar saya</x-slot>
        <x-slot name="description">
            {{ $guru->nama }} · {{ $ringkasan['pengajaran'] }} mapel-kelas ·
            @if ($ringkasan['persen'] !== null) nilai rapor terisi <strong>{{ str_replace('.', ',', $ringkasan['persen']) }}%</strong> @else belum ada kolom nilai yang perlu diisi @endif
            · {{ $ringkasan['lengkap'] }} lengkap, {{ $ringkasan['sebagian'] }} sebagian, {{ $ringkasan['belum'] }} belum
        </x-slot>
        <x-slot name="afterHeader">
            <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                <x-filament::button size="sm" color="gray" tag="a" :href="\App\Filament\Resources\Penilaians\PenilaianResource::getUrl()" icon="heroicon-o-clipboard-document-list">Daftar Penilaian</x-filament::button>
                @if (class_exists(\App\Filament\Resources\Pertemuans\PertemuanResource::class))
                    <x-filament::button size="sm" color="gray" tag="a" :href="\App\Filament\Resources\Pertemuans\PertemuanResource::getUrl()" icon="heroicon-o-calendar">Absensi{{ $pertemuanHariIni ? ' ('.$pertemuanHariIni.' hari ini)' : '' }}</x-filament::button>
                @endif
            </div>
        </x-slot>

        @if (! $baris)
            <p style="font-size:.875rem;opacity:.7">Belum ada pembagian mengajar untuk Anda. Hubungi admin.</p>
        @else
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(16rem,1fr));gap:.75rem">
                @foreach ($baris as $b)
                    @php
                        [$bg, $fg] = $warna[$b['status']] ?? $warna['tanpa_data'];
                    @endphp
                    <div style="border:1px solid rgb(128 128 128 / .2);border-radius:.75rem;padding:.85rem 1rem;display:flex;flex-direction:column;gap:.5rem">
                        <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:flex-start">
                            <div>
                                <div style="font-weight:600">{{ $b['mapel'] }}</div>
                                <div style="font-size:.8rem;opacity:.7">{{ $b['kelas'] }} · {{ $b['jumlah_siswa'] }} siswa · KKM {{ $b['pengajaran']->kkmBerlaku() }}</div>
                            </div>
                            <span style="font-size:.72rem;padding:.1rem .5rem;border-radius:999px;background:{{ $bg }};color:{{ $fg }};white-space:nowrap">{{ \App\Services\LaporanPengisianService::labelStatus($b['status']) }}</span>
                        </div>
                        @if ($b['persen'] !== null)
                            <div style="height:.45rem;background:rgb(128 128 128 / .15);border-radius:999px;overflow:hidden">
                                <div style="height:100%;width:{{ min(100, $b['persen']) }}%;background:{{ $fg }}"></div>
                            </div>
                            <div style="font-size:.78rem;opacity:.8">
                                {{ str_replace('.', ',', $b['persen']) }}% terisi
                                @if ($b['kurang']) · belum: {{ implode(', ', $b['kurang']) }} @endif
                            </div>
                        @endif
                        <div style="font-size:.78rem;opacity:.7">
                            PG CBT:
                            UTS {{ $b['pg']['uts_pg'] ? $b['pg']['uts_pg']['terisi'].'/'.$b['pg']['uts_pg']['total'] : '-' }},
                            UAS {{ $b['pg']['uas_pg'] ? $b['pg']['uas_pg']['terisi'].'/'.$b['pg']['uas_pg']['total'] : '-' }}
                        </div>
                        <div style="margin-top:auto">
                            <x-filament::button size="sm" tag="a" :href="$urlOlah($b['pengajaran']->id)" icon="heroicon-o-pencil-square">Olah nilai</x-filament::button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
