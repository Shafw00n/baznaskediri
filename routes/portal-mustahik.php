<?php

use App\Http\Controllers\Auth\WhatsAppPasswordResetController;
use App\Http\Controllers\MustahikPortal\AuthController;
use App\Http\Controllers\MustahikPortal\DashboardController;
use App\Http\Controllers\MustahikPortal\RegisterController;
use App\Http\Middleware\PreventBackHistory;
use App\Services\WhatsAppPasswordResetService;
use Illuminate\Support\Facades\Route;

// ─── Guest Routes (Portal Mustahik) ─────────────────────────────────────────
Route::prefix('portal-mustahik')->name('portal-mustahik.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('login.store');

        Route::get('/forgot-password', [WhatsAppPasswordResetController::class, 'showRequestForm'])
            ->defaults('portal', WhatsAppPasswordResetService::PORTAL_MUSTAHIK)
            ->name('password.request');
        Route::post('/forgot-password', [WhatsAppPasswordResetController::class, 'sendResetLink'])
            ->middleware('throttle:5,1,wa-reset-request')
            ->defaults('portal', WhatsAppPasswordResetService::PORTAL_MUSTAHIK)
            ->name('password.wa');
        Route::get('/reset-password/{token}', [WhatsAppPasswordResetController::class, 'showResetForm'])
            ->defaults('portal', WhatsAppPasswordResetService::PORTAL_MUSTAHIK)
            ->name('password.reset');
        Route::post('/reset-password', [WhatsAppPasswordResetController::class, 'resetPassword'])
            ->middleware('throttle:10,1,wa-reset-submit')
            ->defaults('portal', WhatsAppPasswordResetService::PORTAL_MUSTAHIK)
            ->name('password.update');

        Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
        Route::post('/register', [RegisterController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('register.store');
    });
});

// ─── Authenticated Routes (Role: mustahik) ──────────────────────────────────
Route::prefix('portal-mustahik')
    ->name('portal-mustahik.')
    ->middleware(['auth', 'mustahik', PreventBackHistory::class])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/permohonan/{permohonan}', [DashboardController::class, 'showPermohonan'])->name('permohonan.show');
        Route::get('/ajukan', [DashboardController::class, 'ajukanForm'])->name('ajukan');
        Route::post('/ajukan', [DashboardController::class, 'ajukanStore'])->name('ajukan.store');
        Route::get('/profil', [DashboardController::class, 'profil'])->name('profil');
        Route::put('/profil', [DashboardController::class, 'updateProfil'])->name('profil.update');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
