@extends('pdf.layout')

@section('judul', 'Akun Guru')

@section('isi')
    <h1>DAFTAR AKUN GURU SISTEM INFORMASI SEKOLAH</h1>
    <h2>Alamat login: {{ rtrim(config('app.url'), '/') }}/admin</h2>
    <table class="smk-table">
        <thead><tr><th style="width: 5%">No</th><th>Nama Guru</th><th style="width: 34%">Email (username)</th><th style="width: 16%">Password</th></tr></thead>
        <tbody>
            @foreach ($akun as $i => $a)
                <tr><td class="num">{{ $i + 1 }}</td><td>{{ $a['nama'] }}</td><td>{{ $a['email'] }}</td><td class="num"><strong style="font-family: DejaVu Sans Mono, monospace; font-size: 11px;">{{ $a['password'] }}</strong></td></tr>
            @endforeach
        </tbody>
    </table>
    <p style="font-size: 9px; margin-top: 10px;">Simpan dokumen ini baik-baik dan bagikan ke masing-masing guru secara pribadi. Password hanya tercetak sekali; bila lupa, admin dapat membuat password baru lewat menu Guru → Reset password. Dicetak {{ now()->translatedFormat('d F Y H:i') }}.</p>
@endsection
