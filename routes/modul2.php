<?php

use App\Http\Controllers\Kasir\AkunPembayaranController;
use App\Http\Controllers\Pelanggan\OrderQrController;
use Illuminate\Support\Facades\Route;

Route::prefix('order/{kode_qr}')->group(function () {
    Route::get('/', [OrderQrController::class, 'index'])->name('pelanggan.order');
    Route::post('/cart', [OrderQrController::class, 'addToCart'])->name('pelanggan.order.cart.add');
    Route::patch('/cart', [OrderQrController::class, 'updateCart'])->name('pelanggan.order.cart.update');
    Route::delete('/cart/{menuId}', [OrderQrController::class, 'removeFromCart'])->name('pelanggan.order.cart.remove');
    Route::post('/checkout', [OrderQrController::class, 'checkout'])->name('pelanggan.order.checkout');
    Route::get('/status/{no_pesanan}', [OrderQrController::class, 'status'])->name('pelanggan.order.status');
});

Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/dashboard', function () {
        return view('layouts.kasir');
    })->name('dashboard');

    Route::resource('akun-pembayaran', AkunPembayaranController::class)->except(['show']);
});