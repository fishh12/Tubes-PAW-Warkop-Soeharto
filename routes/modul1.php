<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', function () {
        return 'Dashboard Owner Warkop Soeharto';
    })->name('dashboard');
});