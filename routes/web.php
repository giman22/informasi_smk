<?php

use App\Http\Controllers\RaporController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::middleware('auth')->group(function () {
    Route::get('/rapor/kelas/{kelas}', [RaporController::class, 'kelas'])->name('rapor.kelas');
    Route::get('/rapor/{siswa}', RaporController::class)->name('rapor.pdf');
});
