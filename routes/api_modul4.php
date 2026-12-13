<?php

use App\Http\Controllers\Api\Modul4Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('modul4')->name('modul4.')->middleware('auth:sanctum')->group(function () {
    Route::middleware('role:kasir,owner')->prefix('shifts')->name('shifts.')->group(function () {
        Route::get('/', [Modul4Controller::class, 'shifts'])->name('index');
        Route::get('/{shift}', [Modul4Controller::class, 'showShift'])->whereNumber('shift')->name('show');
    });

    Route::middleware('role:kasir')->prefix('shifts')->name('shifts.')->group(function () {
        Route::post('/', [Modul4Controller::class, 'openShift'])->name('store');
        Route::post('/{shift}/close', [Modul4Controller::class, 'closeShift'])->whereNumber('shift')->name('close');
    });

    Route::middleware('role:owner,dapur_barista')->group(function () {
        Route::get('/suppliers', [Modul4Controller::class, 'suppliers'])->name('suppliers.index');
        Route::post('/suppliers', [Modul4Controller::class, 'storeSupplier'])->name('suppliers.store');
        Route::put('/suppliers/{supplier}', [Modul4Controller::class, 'updateSupplier'])->whereNumber('supplier')->name('suppliers.update');
        Route::patch('/suppliers/{supplier}', [Modul4Controller::class, 'updateSupplier'])->whereNumber('supplier')->name('suppliers.patch');

        Route::get('/bahan-baku', [Modul4Controller::class, 'bahanBakus'])->name('bahan-baku.index');
        Route::post('/bahan-baku', [Modul4Controller::class, 'storeBahanBaku'])->name('bahan-baku.store');
        Route::put('/bahan-baku/{bahanBaku}', [Modul4Controller::class, 'updateBahanBaku'])->whereNumber('bahanBaku')->name('bahan-baku.update');
        Route::patch('/bahan-baku/{bahanBaku}', [Modul4Controller::class, 'updateBahanBaku'])->whereNumber('bahanBaku')->name('bahan-baku.patch');

        Route::get('/mutasi-stok', [Modul4Controller::class, 'mutasiStok'])->name('mutasi-stok.index');
        Route::post('/mutasi-stok', [Modul4Controller::class, 'storeMutasiStok'])->name('mutasi-stok.store');
    });

    Route::middleware('role:owner')->group(function () {
        Route::get('/laporan', [Modul4Controller::class, 'laporan'])->name('laporan');
        Route::get('/audit', [Modul4Controller::class, 'audit'])->name('audit');
    });
});
