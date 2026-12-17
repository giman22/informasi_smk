<table>
    <tr><td><strong>LAPORAN PENGISIAN NILAI GURU</strong></td></tr>
    <tr><td>{{ $judul }}. Dicetak {{ now()->format('d-m-Y H:i') }}</td></tr>
    <tr><td>Kelengkapan keseluruhan: {{ $laporan['ringkasan']['persen'] === null ? '-' : $laporan['ringkasan']['persen'].'%' }}, lengkap {{ $laporan['ringkasan']['lengkap'] }} dari {{ $laporan['ringkasan']['pengajaran'] }} mapel-kelas</td></tr>
    <tr><td></td></tr>
</table>
@include('exports.laporan-pengisian-tabel')
<table>
    <tr><td></td></tr>
    <tr><td><strong>Rekap per guru</strong></td></tr>
    <tr><th>Guru</th><th>Mapel-kelas</th><th>Lengkap</th><th>Persen</th><th>Pertemuan</th></tr>
    @foreach ($laporan['ringkasan']['per_guru'] as $g)
        <tr><td>{{ $g['guru'] }}</td><td>{{ $g['pengajaran'] }}</td><td>{{ $g['lengkap'] }}</td><td>{{ $g['persen'] === null ? '-' : $g['persen'].'%' }}</td><td>{{ $g['pertemuan'] }}</td></tr>
    @endforeach
    <tr><td></td></tr>
    <tr><td>Keterangan: "-" = kolom tidak dipakai di rapor (bobot 0, atau UTS/UAS 100% PG). PG CBT diisi otomatis dari CBT, tidak dihitung dalam persen guru.</td></tr>
</table>
