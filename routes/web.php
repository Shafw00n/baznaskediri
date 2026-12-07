<?php

use App\Http\Controllers\Admin\AmilController;
use App\Http\Controllers\Admin\KasMasukBatchController;
use App\Http\Controllers\Admin\LandingCmsController;
use App\Http\Controllers\Admin\PermohonanController;
use App\Http\Controllers\Admin\VerifikasiRegistrasiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonasiController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MuzakiController;
use App\Http\Controllers\MustahikController;
use App\Http\Controllers\PenyaluranController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// ─── Public Landing Pages ────────────────────────────────────────────────────
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/muzaki', [LandingController::class, 'muzaki'])->name('landing.muzaki');
Route::get('/mustahik', [LandingController::class, 'mustahik'])->name('landing.mustahik');
Route::get('/program/{program:slug}', [LandingController::class, 'showProgram'])->name('landing.program.show');
Route::redirect('/bayar-zis', '/public/bayar-zis')->name('bayar-zis');

// Webhook notifikasi pembayaran Midtrans (tanpa auth, diverifikasi signature)
Route::post('/midtrans/notification', \App\Http\Controllers\MidtransNotificationController::class)
    ->middleware('throttle:120,1')
    ->name('midtrans.notification');

Route::get('/sitemap.xml', function () {
    $pages = [
        [route('landing'), '1.0', 'weekly'],
        [route('landing.muzaki'), '0.9', 'weekly'],
        [route('landing.mustahik'), '0.9', 'weekly'],
        [route('public.registrasi.pilih'), '0.8', 'monthly'],
    ];
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($pages as [$loc, $priority, $freq]) {
        $xml .= "  <url><loc>{$loc}</loc><changefreq>{$freq}</changefreq><priority>{$priority}</priority></url>\n";
    }
    $xml .= '</urlset>';

    return response($xml)->header('Content-Type', 'application/xml');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', \App\Http\Middleware\PreventBackHistory::class])
    ->name('dashboard');

Route::middleware(['auth', \App\Http\Middleware\PreventBackHistory::class])->group(function () {
    Route::bind('user', fn (string $value) => \App\Models\User::withTrashed()->find($value));

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('muzakis/export', [MuzakiController::class, 'export'])->name('muzakis.export');
    Route::get('muzakis/import', [MuzakiController::class, 'importForm'])->name('muzakis.import');
    Route::post('muzakis/import/preview', [MuzakiController::class, 'importPreview'])->name('muzakis.import.preview');
    Route::post('muzakis/import/commit', [MuzakiController::class, 'importCommit'])->name('muzakis.import.commit');
    Route::get('muzakis/migrate', [MuzakiController::class, 'migrateForm'])->name('muzakis.migrate');
    Route::post('muzakis/migrate/preview', [MuzakiController::class, 'migratePreview'])->name('muzakis.migrate.preview');
    Route::post('muzakis/migrate/import', [MuzakiController::class, 'migrateImport'])->name('muzakis.migrate.import');
    Route::resource('muzakis', MuzakiController::class);

    Route::get('mustahiks/export', [MustahikController::class, 'export'])->name('mustahiks.export');
    Route::get('mustahiks/by-kelurahan', [MustahikController::class, 'byKelurahan'])->name('mustahiks.by-kelurahan');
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

    // ─── Verifikasi Batch Kas Masuk (Input Massal Muzaki UPZ) ─────────────────
    Route::get('admin/kas-masuk-batch', [KasMasukBatchController::class, 'index'])
        ->name('admin.kas-masuk-batch.index');
    Route::get('admin/kas-masuk-batch/{batch}', [KasMasukBatchController::class, 'show'])
        ->name('admin.kas-masuk-batch.show');
    Route::post('admin/kas-masuk-batch/{batch}/verify', [KasMasukBatchController::class, 'verify'])
        ->name('admin.kas-masuk-batch.verify');
    Route::post('donasis/{donasi}/verify', [DonasiController::class, 'verify'])
        ->name('donasis.verify');
    Route::get('file/{path}', [FileController::class, 'download'])
        ->where('path', '.*')
        ->middleware('signed')
        ->name('file.download');
    Route::get('penyalurans/export', [PenyaluranController::class, 'export'])->name('penyalurans.export');
    Route::resource('penyalurans', PenyaluranController::class);
    Route::resource('programs', ProgramController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);

    Route::get('laporan', [ReportController::class, 'index'])->name('laporan.index');
    Route::get('laporan/export', [ReportController::class, 'export'])->name('laporan.export');

    Route::get('permohonans', [PermohonanController::class, 'index'])
        ->name('permohonans.index');
    Route::get('permohonans/{permohonan}', [PermohonanController::class, 'show'])
        ->name('permohonans.show');
    Route::post('permohonans/{permohonan}/verify', [PermohonanController::class, 'verify'])
        ->name('permohonans.verify');
    Route::post('permohonans/{permohonan}/convert', [PermohonanController::class, 'convert'])
        ->name('permohonans.convert');

    Route::get('verifikasi/registrasi', [VerifikasiRegistrasiController::class, 'index'])
        ->name('verifikasi.registrasi.index');
    Route::get('verifikasi/registrasi/{registration}', [VerifikasiRegistrasiController::class, 'show'])
        ->name('verifikasi.registrasi.show');
    Route::post('verifikasi/registrasi/{registration}/verify', [VerifikasiRegistrasiController::class, 'verify'])
        ->name('verifikasi.registrasi.verify');

    // ─── Kontrol WhatsApp Admin ────────────────────────────────────────────────
    Route::get('/admin/wa-kontrol', [App\Http\Controllers\Admin\WaKontrolController::class, 'index'])
        ->name('admin.wa-kontrol');
    Route::post('/admin/wa-kontrol/{donasiId}/kirim', [App\Http\Controllers\Admin\WaKontrolController::class, 'kirimWA'])
        ->name('admin.wa-kontrol.kirim');

    Route::resource('amils', AmilController::class)
        ->except(['show', 'destroy'])
        ->parameters(['amils' => 'user']);

    Route::delete('amils/{user?}', [AmilController::class, 'destroy'])
        ->name('amils.destroy')
        ->withTrashed();

    // ─── Landing Page CMS ─────────────────────────────────────────────────────
    Route::get('admin/landing-cms', [LandingCmsController::class, 'index'])->name('landing-cms.index');
    Route::post('admin/landing-cms', [LandingCmsController::class, 'update'])->name('landing-cms.update');
});

require __DIR__.'/auth.php';

require __DIR__.'/transaksi.php';

require __DIR__.'/public.php';

require __DIR__.'/muzaki-upz.php';
