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
        table { width: 100%; border-collapse: collapse; }
        .smk-table th, .smk-table td { border: 1px solid #555; padding: 3px 4px; }
        .smk-table th { background: #e5e5e5; text-align: center; }
        .smk-table td.num { text-align: center; }
        .smk-table td.bawah-kkm { color: #c00; font-weight: bold; }
        .info td { padding: 1px 4px; }
        .ttd { margin-top: 30px; width: 100%; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="sekolah">{{ config('sekolah.nama') }}</div>
        <div>{{ config('sekolah.alamat') }}</div>
    </div>
    @yield('isi')
</body>
</html>
