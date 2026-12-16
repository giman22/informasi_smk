@php
    $namaSekolah = \App\Support\Sekolah::get('nama');
    $judulShare = 'Sistem Informasi Sekolah · '.$namaSekolah;
    $deskripsiShare = 'Portal nilai, absensi, leger, dan rapor digital '.$namaSekolah.' — terhubung dengan ujian CBT Moodle. Untuk guru, wali kelas, siswa, dan orang tua.';
    $gambarShare = asset('images/og-sis.png');
    $urlShare = rtrim(config('app.url'), '/').'/';
@endphp
<meta name="description" content="{{ $deskripsiShare }}">
<meta name="theme-color" content="#312e81">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $namaSekolah }}">
<meta property="og:locale" content="id_ID">
<meta property="og:title" content="{{ $judulShare }}">
<meta property="og:description" content="{{ $deskripsiShare }}">
<meta property="og:url" content="{{ $urlShare }}">
<meta property="og:image" content="{{ $gambarShare }}">
<meta property="og:image:secure_url" content="{{ $gambarShare }}">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ $judulShare }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $judulShare }}">
<meta name="twitter:description" content="{{ $deskripsiShare }}">
<meta name="twitter:image" content="{{ $gambarShare }}">
