<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Akun Siswa</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
        table.grid { width: 100%; border-collapse: separate; border-spacing: 6px 6px; }
        td.kartu { width: 50%; border: 1px dashed #777; padding: 6px 8px; vertical-align: top; page-break-inside: avoid; }
        .kepala { border-bottom: 1px solid #333; padding-bottom: 3px; margin-bottom: 4px; }
        .kepala img { width: 26px; vertical-align: middle; }
        .sekolah { font-weight: bold; font-size: 9.5px; }
        .judul { font-size: 8px; color: #444; }
        .isi td { padding: 1px 2px; font-size: 9px; }
        .isi td.l { width: 58px; color: #444; }
        .kode { font-family: DejaVu Sans Mono, monospace; font-size: 12px; font-weight: bold; letter-spacing: 1px; }
        .catatan { font-size: 7px; color: #555; margin-top: 3px; }
    </style>
</head>
<body>
    @php($logo = public_path(config('sekolah.logo')))
    @php($logoData = is_file($logo) ? 'data:image/'.pathinfo($logo, PATHINFO_EXTENSION).';base64,'.base64_encode(file_get_contents($logo)) : null)
    @php($url = rtrim(config('app.url'), '/').'/admin')
    <table class="grid">
        @foreach (array_chunk($akun, 2) as $baris)
            <tr>
                @foreach ($baris as $a)
                    <td class="kartu">
                        <div class="kepala">
                            <table><tr>
                                @if ($logoData)<td style="width: 30px;"><img src="{{ $logoData }}" alt="Logo"></td>@endif
                                <td><div class="sekolah">{{ \App\Support\Sekolah::get('nama') }}</div><div class="judul">KARTU AKUN SISTEM INFORMASI SEKOLAH</div></td>
                            </tr></table>
                        </div>
                        <table class="isi">
                            <tr><td class="l">Nama</td><td><strong>{{ $a['nama'] }}</strong></td></tr>
                            <tr><td class="l">Kelas / NIS</td><td>{{ $a['kelas'] ?: '-' }} / {{ $a['nis'] }}</td></tr>
                            <tr><td class="l">Alamat</td><td>{{ $url }}</td></tr>
                            <tr><td class="l">Username</td><td class="kode">{{ $a['username'] }}</td></tr>
                            <tr><td class="l">Password</td><td class="kode">{{ $a['password'] }}</td></tr>
                        </table>
                        <div class="catatan">Jaga kerahasiaan password. Bila lupa, minta reset ke admin/TU.</div>
                    </td>
                @endforeach
                @if (count($baris) === 1)<td style="width: 50%;"></td>@endif
            </tr>
        @endforeach
    </table>
</body>
</html>
