<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonasiController;
use App\Http\Controllers\MuzakiController;
use App\Http\Controllers\MustahikController;
use App\Http\Controllers\PenyaluranController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('muzakis', MuzakiController::class);
    Route::resource('mustahiks', MustahikController::class);
    Route::resource('donasis', DonasiController::class);
    Route::resource('penyalurans', PenyaluranController::class);
});

require __DIR__.'/auth.php';
