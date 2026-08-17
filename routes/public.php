<?php

use App\Http\Controllers\Public\PermohonanController;
use App\Http\Controllers\Public\RegistrasiController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->name('public.')->group(function () {
    Route::get('registrasi', [RegistrasiController::class, 'pilih'])
        ->name('registrasi.pilih');

    Route::get('registrasi/track/{kode}', [RegistrasiController::class, 'track'])
        ->middleware('throttle:30,1')
        ->name('registrasi.track');

    Route::get('registrasi/{tipe}/{kategori}', [RegistrasiController::class, 'form'])
        ->name('registrasi.form');

    Route::post('registrasi', [RegistrasiController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('registrasi.store');

    Route::get('permohonan', [PermohonanController::class, 'create'])
        ->name('permohonan.create');

    Route::get('permohonan/cek-nik/{nik}', [PermohonanController::class, 'cekNik'])
        ->middleware('throttle:30,1')
        ->name('permohonan.cek-nik');

    Route::get('permohonan/track/{reference_number}', [PermohonanController::class, 'track'])
        ->middleware('throttle:30,1')
        ->name('permohonan.track');

    Route::post('permohonan', [PermohonanController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('permohonan.store');
});