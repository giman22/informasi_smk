<?php

// Identitas sekolah untuk kop rapor dan leger. Ubah lewat file .env.
return [
    'nama' => env('SEKOLAH_NAMA', 'SMKS PLUS PAGELARAN'),
    'alamat' => env('SEKOLAH_ALAMAT', 'Jl. Pendidikan No. 1'),
    'kota' => env('SEKOLAH_KOTA', 'Bandung'),
    // Logo di folder public, dipakai di panel, favicon, dan kop PDF.
    'logo' => env('SEKOLAH_LOGO', 'images/logo.png'),
];
