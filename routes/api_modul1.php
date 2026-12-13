<?php

use App\Http\Controllers\Api\Modul1\AuthApiController;
use App\Http\Controllers\Api\Modul1\CabangApiController;
use App\Http\Controllers\Api\Modul1\KategoriMenuApiController;
use App\Http\Controllers\Api\Modul1\MejaApiController;
use App\Http\Controllers\Api\Modul1\MenuApiController;
use App\Http\Controllers\Api\Modul1\UserApiController;
use Illuminate\Support\Facades\Route;

// Public endpoints
Route::post('login', [AuthApiController::class, 'login'])->name('auth.login');

Route::get('kategori-menu', [KategoriMenuApiController::class, 'index'])->name('kategori-menu.index');
Route::get('kategori-menu/{kategoriMenu}', [KategoriMenuApiController::class, 'show'])->name('kategori-menu.show');

Route::get('menu', [MenuApiController::class, 'index'])->name('menu.index');
Route::get('menu/{menu}', [MenuApiController::class, 'show'])->name('menu.show');

// Protected endpoints (Bearer Token Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthApiController::class, 'me'])->name('auth.me');
    Route::post('logout', [AuthApiController::class, 'logout'])->name('auth.logout');

    Route::apiResource('cabang', CabangApiController::class);

    Route::patch('users/{user}/toggle-aktif', [UserApiController::class, 'toggleAktif'])->name('users.toggle-aktif');
    Route::apiResource('users', UserApiController::class);

    Route::apiResource('kategori-menu', KategoriMenuApiController::class)
        ->except(['index', 'show'])
        ->parameters(['kategori-menu' => 'kategoriMenu']);

    Route::get('meja/{meja}/qr', [MejaApiController::class, 'qr'])->name('meja.qr');
    Route::apiResource('meja', MejaApiController::class);

    Route::patch('menu/{menu}/toggle-tersedia', [MenuApiController::class, 'toggleTersedia'])->name('menu.toggle-tersedia');
    Route::apiResource('menu', MenuApiController::class)->except(['index', 'show']);
});
