<?php

use App\Http\Controllers\Api\CbtController;
use App\Http\Middleware\TokenCbt;
use Illuminate\Support\Facades\Route;

// Integrasi CBT (Moodle / Panel Lentera). Token dibuat di menu Pengaturan > Integrasi CBT.
Route::prefix('cbt')->middleware([TokenCbt::class, 'throttle:60,1'])->group(function () {
    Route::get('ping', [CbtController::class, 'ping']);
    Route::get('referensi', [CbtController::class, 'referensi']);
    Route::post('nilai', [CbtController::class, 'nilai']);
    Route::post('siswa', [CbtController::class, 'siswa']);
});
