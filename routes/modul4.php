<?php

use App\Http\Controllers\Modul4\AuditAktivitasController;
use App\Http\Controllers\Modul4\BahanBakuController;
use App\Http\Controllers\Modul4\LaporanController;
use App\Http\Controllers\Modul4\MutasiStokController;
use App\Http\Controllers\Modul4\ResepMenuController;
use App\Http\Controllers\Modul4\ShiftKasirController;
use App\Http\Controllers\Modul4\SupplierController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kasir,owner'])->prefix('shift')->name('shift.')->group(function () {
    Route::get('/', [ShiftKasirController::class, 'index'])->name('index');
    Route::get('/create', [ShiftKasirController::class, 'create'])->name('create');
    Route::post('/', [ShiftKasirController::class, 'store'])->name('store');
    Route::get('/{shift}', [ShiftKasirController::class, 'show'])->name('show');
    Route::post('/{shift}/close', [ShiftKasirController::class, 'close'])->name('close');
});

Route::middleware(['auth', 'role:owner,dapur_barista'])->prefix('stok')->name('stok.')->group(function () {
    Route::get('/supplier', [SupplierController::class, 'index'])->name('supplier.index');
    Route::get('/supplier/create', [SupplierController::class, 'create'])->name('supplier.create');
    Route::post('/supplier', [SupplierController::class, 'store'])->name('supplier.store');
    Route::get('/supplier/{supplier}/edit', [SupplierController::class, 'edit'])->name('supplier.edit');
    Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->name('supplier.update');

    Route::get('/bahan-baku', [BahanBakuController::class, 'index'])->name('bahan-baku.index');
    Route::get('/bahan-baku/create', [BahanBakuController::class, 'create'])->name('bahan-baku.create');
    Route::post('/bahan-baku', [BahanBakuController::class, 'store'])->name('bahan-baku.store');
    Route::get('/bahan-baku/{bahan_baku}/edit', [BahanBakuController::class, 'edit'])->name('bahan-baku.edit');
    Route::put('/bahan-baku/{bahan_baku}', [BahanBakuController::class, 'update'])->name('bahan-baku.update');
    Route::get('/bahan-baku/monitoring', [BahanBakuController::class, 'monitoring'])->name('bahan-baku.monitoring');

    Route::get('/mutasi', [MutasiStokController::class, 'index'])->name('mutasi.index');
    Route::get('/mutasi/create', [MutasiStokController::class, 'create'])->name('mutasi.create');
    Route::post('/mutasi', [MutasiStokController::class, 'store'])->name('mutasi.store');

    Route::get('/resep-menu', [ResepMenuController::class, 'index'])->name('resep.index');
    Route::post('/resep-menu/{menu}', [ResepMenuController::class, 'store'])->name('resep.store');
    Route::delete('/resep-menu/{menu}/{resep}', [ResepMenuController::class, 'destroy'])->name('resep.destroy');
});

Route::middleware(['auth', 'role:owner'])->prefix('laporan')->name('laporan.')->group(function () {
    Route::get('/', [LaporanController::class, 'index'])->name('index');
    Route::get('/export-pdf', [LaporanController::class, 'exportPdf'])->name('export.pdf');
    Route::get('/export-xlsx', [LaporanController::class, 'exportXlsx'])->name('export.xlsx');
    Route::get('/audit', [AuditAktivitasController::class, 'index'])->name('audit.index');
});