<?php

use App\Http\Controllers\Kasir\AkunPembayaranController;
use App\Http\Controllers\Kasir\PosKasirController;
use App\Http\Controllers\Pelanggan\OrderQrController;
use Illuminate\Support\Facades\Route;

Route::prefix('order/{kode_qr}')->group(function () {
    Route::get('/', [OrderQrController::class, 'index'])->name('pelanggan.order');
    Route::post('/cart', [OrderQrController::class, 'addToCart'])->name('pelanggan.order.cart.add');
    Route::patch('/cart', [OrderQrController::class, 'updateCart'])->name('pelanggan.order.cart.update');
    Route::delete('/cart/{menuId}', [OrderQrController::class, 'removeFromCart'])->name('pelanggan.order.cart.remove');
    Route::post('/checkout', [OrderQrController::class, 'checkout'])->name('pelanggan.order.checkout');
    Route::get('/status/{no_pesanan}', [OrderQrController::class, 'status'])->name('pelanggan.order.status');
    Route::get('/status/{no_pesanan}/struk', [OrderQrController::class, 'downloadReceipt'])->name('pelanggan.order.struk');
});

Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/dashboard', [PosKasirController::class, 'index'])->name('dashboard');

    Route::post('/pos/cart', [PosKasirController::class, 'addToCart'])->name('pos.cart.add');
    Route::patch('/pos/cart', [PosKasirController::class, 'updateCart'])->name('pos.cart.update');
    Route::delete('/pos/cart/{menuId}', [PosKasirController::class, 'removeFromCart'])->name('pos.cart.remove');
    Route::post('/pos/order', [PosKasirController::class, 'storeOrder'])->name('pos.order.store');

    Route::get('/pesanan/{pesanan}/bayar', [PosKasirController::class, 'showPayment'])->name('pesanan.bayar');
    Route::post('/pesanan/{pesanan}/bayar', [PosKasirController::class, 'confirmPayment'])->name('pesanan.bayar.store');
    Route::post('/pesanan/{pesanan}/batal', [PosKasirController::class, 'cancelOrder'])->name('pesanan.batal');
    Route::get('/pesanan/{pesanan}/struk', [PosKasirController::class, 'receipt'])->name('pesanan.struk');

    Route::resource('akun-pembayaran', AkunPembayaranController::class)->except(['show']);
});
