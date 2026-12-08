<?php

use Illuminate\Support\Facades\Route;

Route::get('/layar-antrean', function () {
    return 'Layar Antrean Pelanggan';
})->name('antrean.layar');

Route::middleware(['auth', 'role:dapur_barista'])->prefix('dapur')->name('dapur.')->group(function () {
    Route::get('/dashboard', function () {
        return 'Dashboard Dapur & Barista';
    })->name('dashboard');
});