<table>
    <tr><td colspan="9"><strong>REKAP ABSENSI {{ strtoupper($kelas->nama) }}</strong></td></tr>
    <tr><td colspan="9">Tahun ajaran {{ $kelas->tahunAjaran?->label }}, wali kelas {{ $kelas->waliKelas?->nama ?? '-' }}</td></tr>
    <tr><td colspan="9">Periode {{ $dari->format('d/m/Y') }} - {{ $sampai->format('d/m/Y') }}</td></tr>
    <tr><td colspan="9"></td></tr>
</table>
@include('exports.rekap-absensi-tabel', ['rekap' => $rekap])
