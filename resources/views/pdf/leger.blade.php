@extends('pdf.layout')

@section('judul', 'Leger '.$kelas->nama)

@section('isi')
    <h1>LEGER NILAI</h1>
    <h2>Kelas {{ $kelas->nama }} &middot; Tahun ajaran {{ $kelas->tahunAjaran?->label }}</h2>

    @include('exports.leger-tabel')

    <p>Merah: di bawah KKM. Miring bergaris bawah: nilai awal di bawah KKM (remedial).</p>
    <p>
        @foreach ($leger['pengajarans'] as $pengajaran)
            <strong>{{ $pengajaran->mapel->kode }}</strong>: {{ $pengajaran->mapel->nama }}@if (! $loop->last), @endif
        @endforeach
    </p>

    <table class="ttd">
        <tr>
            <td></td>
            <td>
                {{ \App\Support\Sekolah::get('kota') }}, {{ now()->translatedFormat('d F Y') }}<br>
                Wali Kelas<br><br><br><br>
                <strong>{{ $kelas->waliKelas?->nama ?? '........................' }}</strong><br>
                NIP. {{ $kelas->waliKelas?->nip ?? '-' }}
            </td>
        </tr>
    </table>
@endsection
