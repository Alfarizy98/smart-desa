<?php

use App\Http\Controllers\PendudukController;
use Illuminate\Support\Facades\Route;

// Auth menyusul saat modul login/pengguna dibangun; sementara terbuka utk dev.
Route::redirect('/', '/penduduk');

Route::resource('penduduk', PendudukController::class)
    ->parameters(['penduduk' => 'penduduk'])
    ->except(['show']);
