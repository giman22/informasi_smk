<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor</title>
    <style>
        @page { margin: 22px 28px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9.5px; color: #111; }
        table { width: 100%; border-collapse: collapse; }
        .kop2 td { vertical-align: middle; padding: 0; }
        .k-yys { font-size: 11px; font-weight: bold; }
        .k-nama { font-size: 17px; font-weight: bold; letter-spacing: .5px; }
        .k-akr { font-size: 10px; font-weight: bold; }
        .k-kecil { font-size: 8.5px; }
        .kop-garis { border-top: 2.5px solid #000; border-bottom: .8px solid #000; height: 1.5px; margin: 4px 0 8px; }
        h1 { font-size: 12.5px; text-align: center; margin: 0; }
        h2 { font-size: 10px; text-align: center; margin: 1px 0 8px; font-weight: normal; }
        .info td { padding: 1px 3px; }
        .t th, .t td { border: 1px solid #444; padding: 3px 4px; }
        .t th { background: #e8e8e8; text-align: center; }
        .t td.n { text-align: center; }
        .t td.merah { color: #c00; font-weight: bold; }
        .t td.ket { font-size: 8.5px; }
        .sub { font-weight: bold; margin: 9px 0 3px; }
        .ttd td { width: 33%; text-align: center; vertical-align: top; padding-top: 4px; }
        .pecah { page-break-after: always; }
        .jaga { page-break-inside: avoid; }
    </style>
</head>
<body>
@php($f = fn ($v) => $v === null ? '-' : rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ','))
@foreach ($daftar as $item)
    @php(['siswa' => $siswa, 'rapor' => $rapor, 'absensi' => $absensi] = $item)
    @php($catatan = $item['catatan'] ?? null)
    <div class="@if (! $loop->last) pecah @endif">
        @include('pdf.partials.kop')

        <h1>LAPORAN HASIL BELAJAR</h1>
        <h2>Tahun Ajaran {{ $siswa->kelas?->tahunAjaran?->label }}</h2>

        <table class="info">
            <tr><td style="width: 16%">Nama</td><td style="width: 38%">: <strong>{{ $siswa->nama }}</strong></td><td style="width: 16%">Kelas</td><td>: {{ $siswa->kelas?->nama }}</td></tr>
            <tr><td>NISN / NIS</td><td>: {{ $siswa->nisn ?? '-' }} / {{ $siswa->nis }}</td><td>Program keahlian</td><td>: {{ $siswa->kelas?->jurusan?->nama }}</td></tr>
        </table>
        <br>

        <table class="t">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 3%">No</th>
                    <th rowspan="2" style="width: 19%">Mata Pelajaran</th>
                    <th rowspan="2" style="width: 7%">Nilai Harian</th>
                    <th colspan="2">UTS</th>
                    <th colspan="2">UAS</th>
                    <th rowspan="2" style="width: 7%">Nilai Akhir</th>
                    <th rowspan="2">Keterangan</th>
                </tr>
                <tr>
                    <th style="width: 8%">Pengetahuan</th><th style="width: 8%">Keterampilan</th>
                    <th style="width: 8%">Pengetahuan</th><th style="width: 8%">Keterampilan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rapor['baris'] as $i => $b)
                    <tr>
                        <td class="n">{{ $i + 1 }}</td>
                        <td>{{ $b['mapel'] }}</td>
                        @foreach (['nh', 'uts_p', 'uts_k', 'uas_p', 'uas_k'] as $k)
                            <td class="n @if ($b['kolom'][$k] !== null && $b['kolom'][$k] < $b['kkm']) merah @endif">{{ $f($b['kolom'][$k]) }}</td>
                        @endforeach
                        <td class="n @if ($b['nilai_akhir'] !== null && $b['nilai_akhir'] < $b['kkm']) merah @endif"><strong>{{ $f($b['nilai_akhir']) }}</strong></td>
                        <td class="ket">{{ $b['keterangan'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="n">Belum ada mata pelajaran.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table style="margin-top: 8px;">
            <tr>
                <td style="width: 62%; vertical-align: top; padding-right: 10px;">
                    <div class="sub">Ekstrakurikuler</div>
                    <table class="t">
                        <thead><tr><th style="width: 5%">No</th><th style="width: 38%">Nama</th><th style="width: 14%">Predikat</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            @forelse ($rapor['ekskul'] as $i => $e)
                                <tr><td class="n">{{ $i + 1 }}</td><td>{{ $e->nama }}</td><td class="n">{{ $e->predikat ?? '-' }}</td><td>{{ $e->keterangan_rapor }}</td></tr>
                            @empty
                                <tr><td class="n">1</td><td>&nbsp;</td><td></td><td></td></tr>
                                <tr><td class="n">2</td><td>&nbsp;</td><td></td><td></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
                <td style="vertical-align: top;">
                    <div class="sub">Kehadiran</div>
                    <table class="t">
                        <tr><td>Sakit</td><td class="n" style="width: 35%">{{ $absensi['S'] }} hari</td></tr>
                        <tr><td>Alpha</td><td class="n">{{ $absensi['A'] }} hari</td></tr>
                        <tr><td>Izin</td><td class="n">{{ $absensi['I'] }} hari</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        @if ($catatan)
            <div class="sub">Catatan Wali Kelas</div>
            <table class="t"><tr><td style="padding: 6px 8px; line-height: 1.45;">{{ $catatan }}</td></tr></table>
        @endif

        <table class="ttd jaga" style="margin-top: 14px;">
            <tr>
                <td>Mengetahui,<br>Orang Tua / Wali<br><br><br><br><strong>{{ $siswa->nama_ortu ?: '........................' }}</strong></td>
                <td>Mengetahui,<br>Kepala {{ \App\Support\Sekolah::get('nama') }}<br><br><br><br><strong>{{ \App\Support\Sekolah::get('kepala') ?: '........................' }}</strong>@if (\App\Support\Sekolah::get('kepala_nip'))<br>NIP. {{ \App\Support\Sekolah::get('kepala_nip') }}@endif</td>
                <td>{{ \App\Support\Sekolah::get('kota') }}, {{ $tanggal }}<br>Wali Kelas<br><br><br><br><strong>{{ $siswa->kelas?->waliKelas?->nama ?? '........................' }}</strong>@if ($siswa->kelas?->waliKelas?->nip)<br>NIP. {{ $siswa->kelas->waliKelas->nip }}@endif</td>
            </tr>
        </table>

        <div class="jaga">
            <div class="sub" style="margin-top: 14px;">LEMBAR PERBAIKAN</div>
            <table class="t">
                <thead><tr><th style="width: 4%">No</th><th style="width: 13%">Tanggal Perbaikan</th><th style="width: 22%">Nama Mapel</th><th style="width: 9%">Nilai Awal</th><th style="width: 10%">Nilai Perbaikan</th><th style="width: 12%">TTD</th><th>Keterangan</th></tr></thead>
                <tbody>
                    @forelse ($rapor['perbaikan'] as $i => $r)
                        <tr style="height: 18px;"><td class="n">{{ $i + 1 }}</td><td></td><td>{{ $r['mapel'] }}</td><td class="n">{{ $f($r['nilai_awal']) }}</td><td class="n">{{ $r['nilai_perbaikan'] === null ? '' : $f($r['nilai_perbaikan']) }}</td><td></td><td>@if ($r['jenis'] === 'remedial')Remedial (nilai akhir di bawah KKM)@else Rekomendasi: {{ $r['komponen'] }}@if ($r['nilai_awal'] === null) (belum mengikuti)@else (di bawah KKM)@endif @endif</td></tr>
                    @empty
                        <tr><td colspan="7" class="n">Tidak ada nilai yang perlu diperbaiki.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endforeach
</body>
</html>
