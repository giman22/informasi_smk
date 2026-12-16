<?php

use App\Http\Controllers\RaporController;
use Illuminate\Support\Facades\Route;

// Beranda: halaman kecil berisi meta pratinjau link (WhatsApp/Facebook), langsung diarahkan ke panel.
Route::view('/', 'beranda');

Route::middleware('auth')->group(function () {
    Route::get('/rapor/kelas/{kelas}', [RaporController::class, 'kelas'])->name('rapor.kelas');
    Route::get('/rapor/{siswa}', RaporController::class)->name('rapor.pdf');
});
