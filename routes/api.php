<?php

use App\Http\Controllers\LayarController;
use Illuminate\Support\Facades\Route;

Route::get('/layar', [LayarController::class, 'data'])->name('layar.data');
Route::get('/layar/versi', [LayarController::class, 'versi'])->name('layar.versi');
Route::get('/layar/perintah', [LayarController::class, 'perintah'])->name('layar.perintah');
