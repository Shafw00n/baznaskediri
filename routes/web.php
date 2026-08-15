<?php

use App\Http\Controllers\Admin\AmilController;
use App\Http\Controllers\Admin\PermohonanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonasiController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\MuzakiController;
use App\Http\Controllers\MustahikController;
use App\Http\Controllers\PenyaluranController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::bind('user', fn (string $value) => \App\Models\User::withTrashed()->find($value));

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('muzakis/export', [MuzakiController::class, 'export'])->name('muzakis.export');
    Route::get('muzakis/migrate', [MuzakiController::class, 'migrateForm'])->name('muzakis.migrate');
    Route::post('muzakis/migrate/preview', [MuzakiController::class, 'migratePreview'])->name('muzakis.migrate.preview');
    Route::post('muzakis/migrate/import', [MuzakiController::class, 'migrateImport'])->name('muzakis.migrate.import');
    Route::resource('muzakis', MuzakiController::class);

    Route::get('mustahiks/export', [MustahikController::class, 'export'])->name('mustahiks.export');
    Route::get('mustahiks/migrate', [MustahikController::class, 'migrateForm'])->name('mustahiks.migrate');
    Route::post('mustahiks/migrate/preview', [MustahikController::class, 'migratePreview'])->name('mustahiks.migrate.preview');
    Route::post('mustahiks/migrate/import', [MustahikController::class, 'migrateImport'])->name('mustahiks.migrate.import');
    Route::get('mustahiks/{mustahik}/assessment', [MustahikController::class, 'assessmentForm'])
        ->name('mustahiks.assessment');
    Route::post('mustahiks/{mustahik}/assessment', [MustahikController::class, 'assessmentStore'])
        ->name('mustahiks.assessment.store');
    Route::resource('mustahiks', MustahikController::class);

    Route::get('donasis/export', [DonasiController::class, 'export'])->name('donasis.export');
    Route::resource('donasis', DonasiController::class);
    Route::post('donasis/{donasi}/verify', [DonasiController::class, 'verify'])
        ->name('donasis.verify');
    Route::get('file/{path}', [FileController::class, 'download'])
        ->where('path', '.*')
        ->middleware('signed')
        ->name('file.download');
    Route::get('penyalurans/export', [PenyaluranController::class, 'export'])->name('penyalurans.export');
    Route::resource('penyalurans', PenyaluranController::class);
    Route::resource('programs', ProgramController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('laporan', [ReportController::class, 'index'])->name('laporan.index');
    Route::get('laporan/export', [ReportController::class, 'export'])->name('laporan.export');

    Route::get('permohonans', [PermohonanController::class, 'index'])
        ->name('permohonans.index');
    Route::get('permohonans/{permohonan}', [PermohonanController::class, 'show'])
        ->name('permohonans.show');
    Route::post('permohonans/{permohonan}/verify', [PermohonanController::class, 'verify'])
        ->name('permohonans.verify');

    Route::resource('amils', AmilController::class)
        ->except(['show', 'destroy'])
        ->parameters(['amils' => 'user']);

    Route::delete('amils/{user?}', [AmilController::class, 'destroy'])
        ->name('amils.destroy')
        ->withTrashed();
});

require __DIR__.'/auth.php';

require __DIR__.'/transaksi.php';

require __DIR__.'/public.php';
