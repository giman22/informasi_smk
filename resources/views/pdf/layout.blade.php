<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('judul')</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        h1 { font-size: 14px; text-align: center; margin: 0 0 2px; }
        h2 { font-size: 12px; text-align: center; margin: 0 0 10px; font-weight: normal; }
        .kop { text-align: center; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 10px; }
        .kop .sekolah { font-size: 15px; font-weight: bold; }
        .kop table td { vertical-align: middle; }
        .kop .logo { width: 60px; }
        table { width: 100%; border-collapse: collapse; }
        .smk-table th, .smk-table td { border: 1px solid #555; padding: 3px 4px; }
        .smk-table th { background: #e5e5e5; text-align: center; }
        .smk-table td.num { text-align: center; }
        .smk-table td.bawah-kkm { color: #c00; font-weight: bold; }
        .smk-table td.remedial { text-decoration: underline; font-style: italic; }
        .info td { padding: 1px 4px; }
        .ttd { margin-top: 30px; width: 100%; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
    </style>
</head>
<body>
    @php($logo = public_path(config('sekolah.logo')))
    <div class="kop">
        <table>
            <tr>
                <td style="width: 70px;">
                    @if (is_file($logo))
                        <img class="logo" src="data:image/{{ pathinfo($logo, PATHINFO_EXTENSION) }};base64,{{ base64_encode(file_get_contents($logo)) }}" alt="Logo">
                    @endif
                </td>
                <td style="text-align: center;">
                    <div class="sekolah">{{ \App\Support\Sekolah::get('nama') }}</div>
                    <div>{{ \App\Support\Sekolah::get('alamat') }}</div>
                </td>
                <td style="width: 70px;"></td>
            </tr>
        </table>
    </div>
    @yield('isi')
</body>
</html>
