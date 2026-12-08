<?php

use Illuminate\Support\Facades\Route;

Route::get('/order/{kode_qr}', function (string $kode_qr) {
    return 'Halaman Order QR Meja: ' . $kode_qr;
})->name('pelanggan.order');

Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/dashboard', function () {
        return 'Dashboard Kasir Warkop Soeharto';
    })->name('dashboard');
});