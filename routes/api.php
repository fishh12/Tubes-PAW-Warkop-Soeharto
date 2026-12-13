<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/ping', function () {
        return response()->json([
            'success' => true,
            'message' => 'Warkop Soeharto API v1 aktif.',
        ]);
    })->name('ping');

    require __DIR__ . '/api_modul4.php';
});