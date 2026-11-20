<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PesananController;
use Illuminate\Support\Facades\Route;

// Prefix "api" otomatis dari bootstrap/app.php. API ini hanya untuk Pelanggan (APK).
Route::name('api.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1')->name('register');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')->name('login');

    Route::middleware(['auth:sanctum', 'role:pelanggan'])->group(function () {
        // Boleh diakses walau pelanggan masih wajib mengganti password sementara.
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/password', [AuthController::class, 'gantiPassword'])->name('password');

        // Diblokir sampai password sementara diganti.
        Route::middleware('password.diganti')->group(function () {
            Route::get('/menu', [MenuController::class, 'index'])->name('menu');
            Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
            Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
            Route::get('/pesanan/{id}', [PesananController::class, 'show'])
                ->whereNumber('id')->name('pesanan.show');
        });
    });
});