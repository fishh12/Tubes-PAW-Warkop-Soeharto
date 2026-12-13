<?php

use App\Http\Controllers\Dapur\AntreanPublikController;
use App\Http\Controllers\Dapur\DapurController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Modul 3 — Dapur, Antrean & Self-Service (Nur Ayu Safitri)
|--------------------------------------------------------------------------
| File ini sudah otomatis dipanggil dari routes/web.php:
|     require __DIR__.'/modul3.php';
| Kamu TIDAK perlu mengubah routes/web.php.
*/

// =========================================================================
// 1. HALAMAN PUBLIK (TANPA LOGIN — Layar TV & HP Pelanggan)
// =========================================================================

// Layar TV Antrean Pelanggan (Indoor & Outdoor)
Route::get('/layar-antrean/{cabangId?}', [AntreanPublikController::class, 'layarTv'])
    ->name('antrean.tv');
Route::get('/api/layar-antrean/{cabangId?}', [AntreanPublikController::class, 'apiLayarTv'])
    ->name('antrean.tv.api');

// Halaman Status Pesanan di HP Pelanggan (Notifikasi + Getaran + Pengingat Self-Service)
Route::get('/status-pesanan/{noPesanan}', [AntreanPublikController::class, 'statusPelanggan'])
    ->name('status.pelanggan');
Route::get('/api/status-pesanan/{noPesanan}', [AntreanPublikController::class, 'apiStatusPelanggan'])
    ->name('status.pelanggan.api');

// =========================================================================
// 2. HALAMAN INTERNAL DAPUR / BARISTA (WAJIB LOGIN)
// =========================================================================
Route::prefix('dapur')->middleware(['auth'])->group(function () {
    // Route tujuan redirect AuthController setelah login sebagai dapur_barista
    Route::get('/dashboard', [DapurController::class, 'index'])
        ->name('dapur.dashboard');

    // Layar Antrean Dapur / Barista
    Route::get('/antrean', [DapurController::class, 'index'])
        ->name('dapur.antrean.index');
    Route::get('/antrean/data', [DapurController::class, 'apiAntrean'])
        ->name('dapur.antrean.api');

    // Update Status Tiket (baru -> diproses -> siap -> diserahkan)
    Route::post('/tiket/{id}/mulai', [DapurController::class, 'mulaiProses'])
        ->name('dapur.tiket.mulai');
    Route::post('/tiket/{id}/siap', [DapurController::class, 'tandaiSiap'])
        ->name('dapur.tiket.siap');
    Route::post('/tiket/{id}/panggil', [DapurController::class, 'panggilPelanggan'])
        ->name('dapur.tiket.panggil');
    Route::post('/tiket/{id}/diserahkan', [DapurController::class, 'tandaiDiserahkan'])
        ->name('dapur.tiket.diserahkan');
});
