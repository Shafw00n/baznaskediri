<?php

use App\Http\Controllers\Auth\WhatsAppPasswordResetController;
use App\Http\Controllers\MuzakiUpz\AuthController;
use App\Http\Controllers\MuzakiUpz\DashboardController;
use App\Http\Controllers\MuzakiUpz\KasMasukMassalController;
use App\Http\Controllers\MuzakiUpz\RegisterController;
use App\Http\Middleware\PreventBackHistory;
use App\Services\WhatsAppPasswordResetService;
use Illuminate\Support\Facades\Route;

// ─── Guest Routes (Muzaki UPZ Portal) ───────────────────────────────────────
Route::prefix('muzaki-upz')->name('muzaki-upz.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('login.store');

        Route::get('/forgot-password', [WhatsAppPasswordResetController::class, 'showRequestForm'])
            ->defaults('portal', WhatsAppPasswordResetService::PORTAL_MUZAKI_UPZ)
            ->name('password.request');
        Route::post('/forgot-password', [WhatsAppPasswordResetController::class, 'sendResetLink'])
            ->middleware('throttle:5,1,wa-reset-request')
            ->defaults('portal', WhatsAppPasswordResetService::PORTAL_MUZAKI_UPZ)
            ->name('password.wa');
        Route::get('/reset-password/{token}', [WhatsAppPasswordResetController::class, 'showResetForm'])
            ->defaults('portal', WhatsAppPasswordResetService::PORTAL_MUZAKI_UPZ)
            ->name('password.reset');
        Route::post('/reset-password', [WhatsAppPasswordResetController::class, 'resetPassword'])
            ->middleware('throttle:10,1,wa-reset-submit')
            ->defaults('portal', WhatsAppPasswordResetService::PORTAL_MUZAKI_UPZ)
            ->name('password.update');

        Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
        Route::post('/register', [RegisterController::class, 'store'])
            ->middleware('throttle:3,1')
            ->name('register.store');
    });

    Route::get('/register/success', [RegisterController::class, 'success'])->name('register.success');
});

// ─── Authenticated Routes (Role: muzaki_upz) ────────────────────────────────
Route::prefix('muzaki-upz')
    ->name('muzaki-upz.')
    ->middleware(['auth', 'muzaki_upz', PreventBackHistory::class])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/riwayat', [DashboardController::class, 'riwayat'])->name('riwayat');
        Route::get('/bayar', [DashboardController::class, 'bayar'])->name('bayar');
        Route::post('/bayar', [DashboardController::class, 'prosesBayar'])->name('bayar.store');
        Route::get('/kas-masuk-massal', [KasMasukMassalController::class, 'index'])->name('massal.index');
        Route::get('/kas-masuk-massal/template', [KasMasukMassalController::class, 'template'])->name('massal.template');
        Route::post('/kas-masuk-massal/preview', [KasMasukMassalController::class, 'preview'])->name('massal.preview');
        Route::post('/kas-masuk-massal/commit', [KasMasukMassalController::class, 'commit'])->name('massal.commit');
        Route::get('/kas-masuk-massal/{batch}', [KasMasukMassalController::class, 'show'])
            ->whereNumber('batch')
            ->name('massal.show');
        Route::get('/profil', [DashboardController::class, 'profil'])->name('profil');
        Route::put('/profil', [DashboardController::class, 'updateProfil'])->name('profil.update');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
