<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Informasi Sekolah · {{ \App\Support\Sekolah::get('nama') }}</title>
    <link rel="icon" href="{{ asset(config('sekolah.logo')) }}">
    @include('partials.meta-share')
    <meta http-equiv="refresh" content="0; url={{ url('/admin') }}">
</head>
<body style="font-family: sans-serif; text-align: center; padding-top: 3rem;">
    <p><a href="{{ url('/admin') }}">Masuk ke Sistem Informasi Sekolah</a></p>
    <script>location.replace(@json(url('/admin')));</script>
</body>
</html>
