<?php

use App\Http\Controllers\Api\Modul3\TiketDapurApiController;
use Illuminate\Support\Facades\Route;

Route::get('/tiket-dapur', [TiketDapurApiController::class, 'index'])->name('tiket-dapur.index');
Route::get('/tiket-dapur/{id}', [TiketDapurApiController::class, 'show'])->name('tiket-dapur.show');
Route::get('/layar-antrean', [TiketDapurApiController::class, 'layarPelanggan'])->name('layar-antrean.index');
