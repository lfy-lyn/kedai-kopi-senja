<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
});

Route::middleware('auth')->group(function () {
    Route::livewire('/dashboard', 'pages::dashboard')
        ->middleware('role:manager,kasir')
        ->name('dashboard');

    Route::post('/logout', function (Request $request) {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    Route::livewire('/account/change-password', 'pages::account.change-password')
        ->middleware('role:manager,kasir')
        ->name('account.change-password');

    Route::livewire(
        '/kasir/reset-password-pelanggan',
        'pages::kasir.reset-password'
    )
        ->middleware('role:kasir')
        ->name('kasir.reset-password');

    Route::middleware('role:kasir')
        ->prefix('kasir')
        ->group(function () {
            Route::livewire('/dashboard', 'pages::kasir.dashboard')->name('kasir-dashboard');
            Route::livewire('/transaksi/buat', 'pages::kasir.transaksi.create')->name('kasir-buat-pesanan');
            Route::livewire('/transaksi/riwayat', 'pages::kasir.transaksi.riwayat')->name('kasir-riwayat');
            Route::livewire('/pesanan/{status}', 'pages::kasir.pesanan.index')
                ->whereIn('status', ['baru', 'diproses', 'selesai'])
                ->name('kasir-pesanan');
            Route::livewire('/reset-password', 'pages::kasir.reset-password')->name('kasir-reset-password');
        });

    // Khusus Manajer
    Route::middleware('role:manager')
        ->prefix('manajer')
        ->group(function () {
            Route::livewire('/laporan', 'pages::admin.laporan.index')
                ->name('laporan');
            Route::livewire('/bahan', 'pages::admin.bahan.index')
                ->name('kelola-bahan');

            Route::livewire('/resep', 'pages::admin.resep.index')
                ->name('kelola-resep');

            Route::livewire('/stok', 'pages::admin.stok.index')
                ->name('kelola-stok');

            Route::livewire('/menu', 'pages::admin.menu.index')
                ->name('kelola-menu');
        });
});
