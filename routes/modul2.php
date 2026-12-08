<?php

use App\Http\Controllers\Kasir\AkunPembayaranController;
use Illuminate\Support\Facades\Route;

Route::get('/order/{kode_qr}', function (string $kode_qr) {
    return 'Halaman Order QR Meja: ' . $kode_qr;
})->name('pelanggan.order');

Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/dashboard', function () {
        return view('layouts.kasir');
    })->name('dashboard');

    Route::resource('akun-pembayaran', AkunPembayaranController::class)->except(['show']);
});