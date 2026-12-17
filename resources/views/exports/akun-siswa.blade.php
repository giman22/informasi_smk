<table>
    <tr><td><strong>DAFTAR AKUN SISWA</strong></td></tr>
    <tr><td>Alamat login: {{ rtrim(config('app.url'), '/') }}/admin (username = NIS)</td></tr>
    <tr><td></td></tr>
</table>
<table>
    <thead>
        <tr><th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Username</th><th>Password</th></tr>
    </thead>
    <tbody>
        @foreach ($akun as $i => $a)
            <tr><td>{{ $i + 1 }}</td><td data-format="@">{{ $a['nis'] }}</td><td>{{ $a['nama'] }}</td><td>{{ $a['kelas'] }}</td><td data-format="@">{{ $a['username'] }}</td><td data-format="@">{{ $a['password'] }}</td></tr>
        @endforeach
    </tbody>
</table>
