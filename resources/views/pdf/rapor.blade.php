@extends('pdf.layout')

@section('judul', 'Rapor '.$siswa->nama)

@section('isi')
    <h1>LAPORAN HASIL BELAJAR</h1>
    <h2>Tahun ajaran {{ $siswa->kelas?->tahunAjaran?->label }}</h2>

    <table class="info">
        <tr><td style="width: 18%">Nama</td><td style="width: 32%">: {{ $siswa->nama }}</td><td style="width: 18%">Kelas</td><td>: {{ $siswa->kelas?->nama }}</td></tr>
        <tr><td>NIS / NISN</td><td>: {{ $siswa->nis }} / {{ $siswa->nisn ?? '-' }}</td><td>Kompetensi keahlian</td><td>: {{ $siswa->kelas?->jurusan?->nama }}</td></tr>
    </table>
    <br>

    <table class="smk-table">
        <thead>
            <tr>
                <th style="width: 4%">No</th>
                <th>Mata Pelajaran</th>
                <th style="width: 7%">KKM</th>
                <th style="width: 7%">Tugas</th>
                <th style="width: 7%">UH</th>
                <th style="width: 7%">UTS</th>
                <th style="width: 7%">UAS</th>
                <th style="width: 7%">Praktik</th>
                <th style="width: 9%">Nilai Akhir</th>
                <th style="width: 8%">Predikat</th>
            </tr>
        </thead>
        <tbody>
            @php $kelompokLabel = \App\Filament\Resources\Mapels\Schemas\MapelForm::KELOMPOK; $no = 0; @endphp
            @foreach (collect($rapor)->groupBy('kelompok') as $kelompok => $baris)
                <tr><td colspan="10"><strong>{{ $kelompokLabel[$kelompok] ?? $kelompok }}</strong></td></tr>
                @foreach ($baris as $r)
                    <tr>
                        <td class="num">{{ ++$no }}</td>
                        <td>{{ $r['mapel'] }}</td>
                        <td class="num">{{ $r['kkm'] }}</td>
                        @foreach (['tugas', 'ulangan_harian', 'uts', 'uas', 'praktik'] as $k)
                            <td class="num">{{ isset($r['komponen'][$k]) ? number_format($r['komponen'][$k], 0) : '-' }}</td>
                        @endforeach
                        <td class="num @if ($r['nilai_akhir'] !== null && $r['nilai_akhir'] < $r['kkm']) bawah-kkm @endif">{{ $r['nilai_akhir'] !== null ? number_format($r['nilai_akhir'], 0) : '-' }}</td>
                        <td class="num">{{ $r['predikat'] }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
    <br>

    <table class="smk-table" style="width: 45%">
        <thead><tr><th colspan="2">Ketidakhadiran (jumlah jam pelajaran)</th></tr></thead>
        <tbody>
            <tr><td>Sakit</td><td class="num">{{ $absensi['S'] }}</td></tr>
            <tr><td>Izin</td><td class="num">{{ $absensi['I'] }}</td></tr>
            <tr><td>Tanpa keterangan (Alpa)</td><td class="num">{{ $absensi['A'] }}</td></tr>
        </tbody>
    </table>
    <p style="font-size: 9px">Predikat: A = 90-100, B = 80-89, C = KKM-79, D = di bawah KKM.</p>

    <table class="ttd">
        <tr>
            <td>
                Mengetahui,<br>Orang Tua / Wali<br><br><br><br>
                <strong>{{ $siswa->nama_ortu ?? '........................' }}</strong>
            </td>
            <td>
                {{ config('sekolah.kota') }}, {{ now()->translatedFormat('d F Y') }}<br>
                Wali Kelas<br><br><br><br>
                <strong>{{ $siswa->kelas?->waliKelas?->nama ?? '........................' }}</strong><br>
                NIP. {{ $siswa->kelas?->waliKelas?->nip ?? '-' }}
            </td>
        </tr>
    </table>
@endsection
