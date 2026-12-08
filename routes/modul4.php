<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kasir,owner'])->prefix('shift')->name('shift.')->group(function () {
});

Route::middleware(['auth', 'role:owner,dapur_barista'])->prefix('stok')->name('stok.')->group(function () {
});

Route::middleware(['auth', 'role:owner'])->prefix('laporan')->name('laporan.')->group(function () {
});