<table>
    <tr><td><strong>LEGER NILAI {{ strtoupper($kelas->nama) }}</strong></td></tr>
    <tr><td>Tahun ajaran {{ $kelas->tahunAjaran?->label }}, wali kelas {{ $kelas->waliKelas?->nama ?? '-' }}</td></tr>
    <tr><td></td></tr>
</table>
@include('exports.leger-tabel')
<table>
    <tr><td></td></tr>
    <tr><td><strong>Keterangan kode mapel:</strong></td></tr>
    @foreach ($leger['pengajarans'] as $pengajaran)
        <tr><td>{{ $pengajaran->mapel->kode }}</td><td>{{ $pengajaran->mapel->nama }} (KKM {{ $pengajaran->kkmBerlaku() }})</td></tr>
    @endforeach
</table>
