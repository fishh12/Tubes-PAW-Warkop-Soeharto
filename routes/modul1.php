<?php

use App\Http\Controllers\Owner\CabangController;
use App\Http\Controllers\Owner\KategoriMenuController;
use App\Http\Controllers\Owner\MejaController;
use App\Http\Controllers\Owner\MenuController;
use App\Http\Controllers\Owner\UserController;
use App\Models\Cabang;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', function () {
        return view('owner.dashboard', [
            'totalCabang' => Cabang::count(),
            'totalStaf' => User::where('role', '!=', 'owner')->count(),
            'totalMeja' => Meja::count(),
            'totalMenu' => Menu::count(),
        ]);
    })->name('dashboard');

    Route::resource('cabang', CabangController::class)->except(['show']);
    Route::resource('kategori-menu', KategoriMenuController::class)->except(['show']);
    Route::resource('menu', MenuController::class)->except(['show']);
    Route::resource('users', UserController::class)->except(['show']);
    Route::resource('meja', MejaController::class)->except(['show']);
    Route::get('meja/{meja}/qr', [MejaController::class, 'qr'])->name('meja.qr');
    Route::get('meja/{meja}/qr/download', [MejaController::class, 'downloadQr'])->name('meja.qr.download');
});