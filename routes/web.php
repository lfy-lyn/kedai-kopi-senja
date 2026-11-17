<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::livewire('/register', 'pages::auth.register')->name('register');
    Route::livewire('/login', 'pages::auth.login')->name('login');
});


Route::middleware('auth')->group(function () {
    Route::livewire('/dashboard', 'pages::dashboard')->name('dashboard');
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    // Manajer Routes
    Route::livewire('/manajer/bahan', 'pages::admin.bahan.index')->name('kelola-bahan');
    Route::livewire('/manajer/resep', 'pages::admin.resep.index')->name('kelola-resep');
    Route::livewire('/manajer/stok', 'pages::admin.stok.index')->name('kelola-stok');
    Route::livewire('/manajer/resep', 'pages::admin.resep.index')->name('kelola-resep');
    Route::livewire('/manajer/menu', 'pages::admin.menu.index')->name('kelola-menu');
});

