<?php

use App\Http\Controllers\Transaksi\KasKeluarController;
use App\Http\Controllers\Transaksi\KasMasukController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'amil'])
    ->prefix('transaksi')
    ->name('transaksi.')
    ->group(function () {
        Route::post('kas-masuk', [KasMasukController::class, 'store'])
            ->name('kas-masuk.store');

        Route::post('kas-masuk/{donasi}/verify', [KasMasukController::class, 'verify'])
            ->name('kas-masuk.verify');

        Route::post('kas-keluar', [KasKeluarController::class, 'store'])
            ->name('kas-keluar.store');

        Route::post('kas-keluar/{penyaluran}/verify', [KasKeluarController::class, 'verify'])
            ->name('kas-keluar.verify');

        Route::post('kas-keluar/closing', [KasKeluarController::class, 'closing'])
            ->name('kas-keluar.closing');

        Route::get('kas-keluar/{penyaluran}/spj', [KasKeluarController::class, 'spj'])
            ->name('kas-keluar.spj');

        Route::get('kas-keluar/{penyaluran}/kwitansi', [KasKeluarController::class, 'kwitansi'])
            ->name('kas-keluar.kwitansi');
    });