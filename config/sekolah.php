<?php

// Identitas sekolah untuk kop rapor dan leger. Ubah lewat file .env.
return [
    'nama' => env('SEKOLAH_NAMA', 'SMKS PLUS PAGELARAN'),
    'alamat' => env('SEKOLAH_ALAMAT', 'Jln. Pontren Pagelaran III Desa Gardusayang Kec. Cisalak Kab. Subang Kode Pos 41283'),
    'kota' => env('SEKOLAH_KOTA', 'Subang'),
    // Baris kop di atas & di bawah nama sekolah (rapor).
    'yayasan' => env('SEKOLAH_YAYASAN', 'YAYASAN SOSIAL DAN PENDIDIKAN ISLAM (YASODIKI)'),
    'akreditasi' => env('SEKOLAH_AKREDITASI', 'AKREDITASI A'),
    'program' => env('SEKOLAH_PROGRAM', 'Program Keahlian : Pengembangan Perangkat Lunak dan Gim & Bisnis Digital'),
    'kepala' => env('SEKOLAH_KEPALA', 'H. Arie Gifary, S.Ikom, ST., M.Pd'),
    'kepala_nip' => env('SEKOLAH_KEPALA_NIP', ''),
    // Logo di folder public, dipakai di panel, favicon, dan kop PDF.
    'logo' => env('SEKOLAH_LOGO', 'images/logo.png'),
];
