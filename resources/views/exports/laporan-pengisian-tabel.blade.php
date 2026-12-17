@php
    use App\Services\LaporanPengisianService as L;
    $sel = fn ($c) => $c === null ? '-' : $c['terisi'].'/'.$c['total'];
    $kelasSel = fn ($c) => $c === null ? 'tidak-dipakai' : ($c['total'] > 0 && $c['terisi'] >= $c['total'] ? 'penuh' : ($c['terisi'] === 0 ? 'bawah-kkm' : ''));
@endphp
<table class="smk-table">
    <thead>
        <tr>
            <th rowspan="2">No</th>
            <th rowspan="2">Guru</th>
            <th rowspan="2">Mapel</th>
            <th rowspan="2">Kelas</th>
            <th rowspan="2">Siswa</th>
            <th colspan="{{ count(L::KOLOM) }}">Isian guru (siswa terisi / jumlah siswa)</th>
            <th rowspan="2">Persen</th>
            <th rowspan="2">Status</th>
            <th colspan="2">PG CBT</th>
            <th colspan="3">Absensi</th>
            <th rowspan="2">Nilai terakhir diubah</th>
        </tr>
        <tr>
            @foreach (L::KOLOM as $label)
                <th>{{ $label }}</th>
            @endforeach
            <th>UTS</th>
            <th>UAS</th>
            <th>Pertemuan</th>
            <th>Belum lengkap</th>
            <th>Terakhir</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($laporan['baris'] as $i => $b)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td>{{ $b['guru'] ?? '(belum ada guru)' }}</td>
                <td>{{ $b['mapel'] }}</td>
                <td>{{ $b['kelas'] }}</td>
                <td class="num">{{ $b['jumlah_siswa'] }}</td>
                @foreach (array_keys(L::KOLOM) as $k)
                    <td class="num {{ $kelasSel($b['kolom'][$k]) }}">{{ $sel($b['kolom'][$k]) }}</td>
                @endforeach
                <td class="num">{{ $b['persen'] === null ? '-' : $b['persen'].'%' }}</td>
                <td class="status-{{ $b['status'] }}">{{ L::labelStatus($b['status']) }}</td>
                <td class="num">{{ $sel($b['pg']['uts_pg']) }}</td>
                <td class="num">{{ $sel($b['pg']['uas_pg']) }}</td>
                <td class="num">{{ $b['pertemuan'] }}</td>
                <td class="num @if ($b['pertemuan_belum_lengkap'] > 0) bawah-kkm @endif">{{ $b['pertemuan_belum_lengkap'] }}</td>
                <td class="num">{{ $b['pertemuan_terakhir']?->format('d-m-Y') ?? '-' }}</td>
                <td class="num">{{ $b['terakhir_diisi']?->timezone(config('app.timezone'))->format('d-m-Y H:i') ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
