<?php

use App\Http\Controllers\Public\BayarZisController;
use App\Http\Controllers\Public\PermohonanController;
use App\Http\Controllers\Public\RegistrasiController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->name('public.')->group(function () {
    // ─── Bayar ZIS Online ───────────────────────────────────────────
    Route::get('bayar-zis', [BayarZisController::class, 'index'])
        ->name('bayar-zis');
    Route::post('bayar-zis', [BayarZisController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('bayar-zis.store');
    Route::get('bayar-zis/sukses/{donasi}/{token}', [BayarZisController::class, 'success'])
        ->where('token', '[a-f0-9]{40}')
        ->name('bayar-zis.success');

    // ─── Pendaftaran Registrasi Mandiri ─────────────────────────────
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

    // ─── Permohonan Bantuan Mustahik ─────────────────────────────────
    Route::get('permohonan', [PermohonanController::class, 'create'])
        ->name('permohonan.create');
    Route::post('permohonan', [PermohonanController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('permohonan.store');
    Route::get('permohonan/cek-nik/{nik}', [PermohonanController::class, 'cekNik'])
        ->name('permohonan.cek-nik');
    Route::get('permohonan/track/{referenceNumber}', [PermohonanController::class, 'track'])
        ->name('permohonan.track');
});