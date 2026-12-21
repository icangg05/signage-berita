<?php

use App\Http\Controllers\Admin\KeluarController;
use App\Http\Controllers\LayarController;
use App\Livewire\Admin;
use Illuminate\Support\Facades\Route;

Route::get('/', [LayarController::class, 'tampil'])->name('layar');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::livewire('/masuk', Admin\Masuk::class)->middleware('guest')->name('masuk');

    Route::middleware('auth')->group(function (): void {
        Route::livewire('/', Admin\Beranda::class)->name('beranda');
        Route::livewire('/berita', Admin\DaftarBerita::class)->name('berita');
        Route::livewire('/pengaturan', Admin\Pengaturan::class)->name('pengaturan');
        Route::livewire('/kata-sandi', Admin\GantiSandi::class)->name('sandi');
        Route::post('/keluar', KeluarController::class)->name('keluar');
    });
});
