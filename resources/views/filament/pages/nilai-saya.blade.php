<x-filament-panels::page>
    @include('partials.tabel-style')

    @forelse ($this->dataSiswa() as $item)
        @php $siswa = $item['siswa']; @endphp
        <x-filament::section>
            <x-slot name="heading">{{ $siswa->nama }} &middot; {{ $siswa->kelas?->nama ?? 'Belum ada kelas' }}</x-slot>
            <x-slot name="description">
                NIS {{ $siswa->nis }} &middot; Tahun ajaran {{ $siswa->kelas?->tahunAjaran?->label ?? '-' }}
                &middot; Wali kelas {{ $siswa->kelas?->waliKelas?->nama ?? '-' }}
            </x-slot>
            <x-slot name="afterHeader">
                <x-filament::button tag="a" :href="route('rapor.pdf', $siswa)" target="_blank" icon="heroicon-o-printer" size="sm">
                    Unduh rapor
                </x-filament::button>
            </x-slot>

            @if ($item['absensi'])
                <p style="margin-bottom: .75rem">
                    <strong>Kehadiran semester ini:</strong>
                    @if ($item['absensi']['H'] !== null)Hadir {{ $item['absensi']['H'] }}, @endif Sakit {{ $item['absensi']['S'] }},
                    Izin {{ $item['absensi']['I'] }}, Alpa {{ $item['absensi']['A'] }}
                    @if ($item['absensi']['persen_hadir'] !== null)
                        ({{ $item['absensi']['persen_hadir'] }}% hadir)
                    @endif
                </p>
            @endif

            <div class="smk-wrap">
                <table class="smk-table">
                    <thead>
                        <tr>
                            <th rowspan="2">Mata pelajaran</th><th rowspan="2">KKM</th><th rowspan="2">Nilai harian</th><th colspan="2">UTS</th><th colspan="2">UAS</th><th rowspan="2">Nilai akhir</th><th rowspan="2">Keterangan</th>
                        </tr>
                        <tr>
                            <th>Pengetahuan</th><th>Keterampilan</th><th>Pengetahuan</th><th>Keterampilan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($item['rapor'] as $r)
                            <tr>
                                <td>{{ $r['mapel'] }}</td>
                                <td class="num">{{ $r['kkm'] }}</td>
                                @foreach (['nh', 'uts_p', 'uts_k', 'uas_p', 'uas_k'] as $k)
                                    <td class="num @if ($r['kolom'][$k] !== null && $r['kolom'][$k] < $r['kkm']) bawah-kkm @endif">{{ $r['kolom'][$k] ?? '-' }}</td>
                                @endforeach
                                <td class="num @if ($r['nilai_akhir'] !== null && $r['nilai_akhir'] < $r['kkm']) bawah-kkm @endif">{{ $r['nilai_akhir'] ?? '-' }}</td>
                                <td style="font-size:.8rem">{{ $r['keterangan'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="num">Belum ada mata pelajaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @empty
        <x-filament::section>
            Akun ini belum dihubungkan ke data siswa. Silakan hubungi admin sekolah.
        </x-filament::section>
    @endforelse
</x-filament-panels::page>
