<?php

use App\Http\Controllers\Public\PermohonanController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->name('public.')->group(function () {
    Route::get('permohonan', [PermohonanController::class, 'create'])
        ->name('permohonan.create');

    Route::get('permohonan/cek-nik/{nik}', [PermohonanController::class, 'cekNik'])
        ->middleware('throttle:10,1')
        ->name('permohonan.cek-nik');

    Route::get('permohonan/track/{reference_number}', [PermohonanController::class, 'track'])
        ->middleware('throttle:20,1')
        ->name('permohonan.track');

    Route::post('permohonan', [PermohonanController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('permohonan.store');
});