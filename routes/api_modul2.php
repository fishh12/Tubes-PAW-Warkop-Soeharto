<?php

use App\Http\Controllers\Api\Modul2\AkunPembayaranApiController;
use App\Http\Controllers\Api\Modul2\OrderQrApiController;
use App\Http\Controllers\Api\Modul2\PosKasirApiController;
use App\Http\Controllers\Api\Modul2\PromoApiController;
use App\Http\Controllers\Api\Modul2\ResepMenuApiController;
use Illuminate\Support\Facades\Route;

// 1. Endpoint Publik Pelanggan (Scan QR Meja)
Route::prefix('order/{kode_qr}')->name('pelanggan.order.')->group(function () {
    Route::get('/', [OrderQrApiController::class, 'index'])->name('index');
    Route::post('/checkout', [OrderQrApiController::class, 'checkout'])->name('checkout');
    Route::get('/status/{no_pesanan}', [OrderQrApiController::class, 'status'])->name('status');
    Route::get('/status/{no_pesanan}/struk', [OrderQrApiController::class, 'receipt'])->name('struk');
});

// 2. Endpoint Terproteksi Kasir (POS, Denah Meja, Pembayaran & Akun QRIS)
Route::middleware(['auth:sanctum', 'role:kasir'])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/dashboard', [PosKasirApiController::class, 'dashboard'])->name('dashboard');
        Route::get('/denah-meja', [PosKasirApiController::class, 'denahMeja'])->name('denah-meja');

        Route::post('/pesanan', [PosKasirApiController::class, 'storeOrder'])->name('pesanan.store');
        Route::get('/pesanan/{pesanan}', [PosKasirApiController::class, 'showOrder'])->name('pesanan.show');
        Route::post('/pesanan/{pesanan}/bayar', [PosKasirApiController::class, 'confirmPayment'])->name('pesanan.bayar');
        Route::post('/pesanan/{pesanan}/batal', [PosKasirApiController::class, 'cancelOrder'])->name('pesanan.batal');
        Route::get('/pesanan/{pesanan}/struk', [PosKasirApiController::class, 'receipt'])->name('pesanan.struk');

        Route::apiResource('akun-pembayaran', AkunPembayaranApiController::class)
            ->parameters(['akun-pembayaran' => 'akunPembayaran']);
    });

// 3. Fitur Tambahan - Manajemen Promo & Diskon (Owner)
Route::middleware(['auth:sanctum', 'role:owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::apiResource('promo', PromoApiController::class);
        Route::patch('/promo/{promo}/toggle', [PromoApiController::class, 'toggle'])->name('promo.toggle');
    });

// 4. Fitur Tambahan - Resep & Komposisi Bahan Menu (Owner & Dapur/Barista)
Route::middleware(['auth:sanctum', 'role:owner,dapur_barista'])
    ->prefix('stok')
    ->name('stok.')
    ->group(function () {
        Route::get('/resep-menu', [ResepMenuApiController::class, 'index'])->name('resep.index');
        Route::post('/resep-menu/{menu}', [ResepMenuApiController::class, 'store'])->name('resep.store');
        Route::delete('/resep-menu/{menu}/{resep}', [ResepMenuApiController::class, 'destroy'])->name('resep.destroy');
    });
