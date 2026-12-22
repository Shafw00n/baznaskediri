<?php

use App\Http\Controllers\Admin\AmilController;
use App\Http\Controllers\Admin\AmilOperasionalController;
use App\Http\Controllers\Admin\ArsipSuratController;
use App\Http\Controllers\Admin\AsetController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\HibahOperasionalController;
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
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Seluruh area admin/backoffice: wajib login DAN role Amil (superadmin/admin/staff).
Route::middleware(['auth', 'amil', \App\Http\Middleware\PreventBackHistory::class])->group(function () {
    Route::bind('user', fn (string $value) => \App\Models\User::withTrashed()->find($value));

    Route::get('muzakis/export', [MuzakiController::class, 'export'])->name('muzakis.export');
    Route::get('muzakis/import/template', [MuzakiController::class, 'importTemplate'])->name('muzakis.import.template');
    Route::get('muzakis/import', [MuzakiController::class, 'importForm'])->name('muzakis.import');
    Route::post('muzakis/import/preview', [MuzakiController::class, 'importPreview'])->name('muzakis.import.preview');
    Route::post('muzakis/import/commit', [MuzakiController::class, 'importCommit'])->name('muzakis.import.commit');
    Route::get('muzakis/migrate/template', [MuzakiController::class, 'migrateTemplate'])->name('muzakis.migrate.template');
    Route::get('muzakis/migrate', [MuzakiController::class, 'migrateForm'])->name('muzakis.migrate');
    Route::post('muzakis/migrate/preview', [MuzakiController::class, 'migratePreview'])->name('muzakis.migrate.preview');
    Route::post('muzakis/migrate/import', [MuzakiController::class, 'migrateImport'])->name('muzakis.migrate.import');
    Route::resource('muzakis', MuzakiController::class);

    Route::get('mustahiks/export', [MustahikController::class, 'export'])->name('mustahiks.export');
    Route::get('mustahiks/by-kelurahan', [MustahikController::class, 'byKelurahan'])->name('mustahiks.by-kelurahan');
    Route::get('mustahiks/migrate/template', [MustahikController::class, 'migrateTemplate'])->name('mustahiks.migrate.template');
    Route::get('mustahiks/migrate', [MustahikController::class, 'migrateForm'])->name('mustahiks.migrate');
    Route::post('mustahiks/migrate/convert', [MustahikController::class, 'migrateConvert'])->name('mustahiks.migrate.convert');
    Route::post('mustahiks/migrate/preview', [MustahikController::class, 'migratePreview'])->name('mustahiks.migrate.preview');
    Route::post('mustahiks/migrate/import', [MustahikController::class, 'migrateImport'])->name('mustahiks.migrate.import');
    Route::get('mustahiks/{mustahik}/assessment', [MustahikController::class, 'assessmentForm'])
        ->name('mustahiks.assessment');
    Route::post('mustahiks/{mustahik}/assessment', [MustahikController::class, 'assessmentStore'])
        ->name('mustahiks.assessment.store');
    Route::resource('mustahiks', MustahikController::class);

    Route::get('donasis/export', [DonasiController::class, 'export'])->name('donasis.export');
    Route::get('donasis/import/template', [DonasiController::class, 'importTemplate'])->name('donasis.import.template');
    Route::get('donasis/import', [DonasiController::class, 'importForm'])->name('donasis.import');
    Route::post('donasis/import/preview', [DonasiController::class, 'importPreview'])->name('donasis.import.preview');
    Route::post('donasis/import/commit', [DonasiController::class, 'importCommit'])->name('donasis.import.commit');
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
    Route::get('penyalurans/migrate/template', [PenyaluranController::class, 'migrateTemplate'])->name('penyalurans.migrate.template');
    Route::get('penyalurans/migrate', [PenyaluranController::class, 'migrateForm'])->name('penyalurans.migrate');
    Route::post('penyalurans/migrate/convert', [PenyaluranController::class, 'migrateConvert'])->name('penyalurans.migrate.convert');
    Route::post('penyalurans/migrate/preview', [PenyaluranController::class, 'migratePreview'])->name('penyalurans.migrate.preview');
    Route::post('penyalurans/migrate/import', [PenyaluranController::class, 'migrateImport'])->name('penyalurans.migrate.import');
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
    Route::post('/admin/wa-kontrol/{donasiId}/tandai-terkirim', [App\Http\Controllers\Admin\WaKontrolController::class, 'tandaiTerkirim'])
        ->name('admin.wa-kontrol.tandai');

    Route::resource('amils', AmilController::class)
        ->except(['show', 'destroy'])
        ->parameters(['amils' => 'user']);

    Route::delete('amils/{user?}', [AmilController::class, 'destroy'])
        ->name('amils.destroy')
        ->withTrashed();

    // ─── Landing Page CMS ─────────────────────────────────────────────────────
    Route::get('admin/landing-cms', [LandingCmsController::class, 'index'])->name('landing-cms.index');
    Route::post('admin/landing-cms', [LandingCmsController::class, 'update'])->name('landing-cms.update');

    // ─── Audit Log (Khusus Superadmin) ────────────────────────────────────────
    Route::get('admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
    Route::get('admin/audit-logs/export', [AuditLogController::class, 'export'])->name('admin.audit-logs.export');

    // ─── Amil Operasional & Hibah/APBD Operasional (Diatur via RBAC) ──────────
    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::prefix('amil-operasional')->name('amil-operasional.')->group(function (): void {
            Route::get('/', [AmilOperasionalController::class, 'index'])->name('index');
            Route::get('/create', [AmilOperasionalController::class, 'create'])->name('create');
            Route::post('/', [AmilOperasionalController::class, 'store'])->name('store');
            Route::get('/export', [AmilOperasionalController::class, 'export'])->name('export');
            Route::get('/template', [AmilOperasionalController::class, 'template'])->name('template');
            Route::get('/import', [AmilOperasionalController::class, 'importForm'])->name('import');
            Route::post('/import/preview', [AmilOperasionalController::class, 'importPreview'])->name('import.preview');
            Route::post('/import/commit', [AmilOperasionalController::class, 'importCommit'])->name('import.commit');
            Route::get('/{amilOperasional}/edit', [AmilOperasionalController::class, 'edit'])->name('edit');
            Route::put('/{amilOperasional}', [AmilOperasionalController::class, 'update'])->name('update');
            Route::delete('/{amilOperasional}', [AmilOperasionalController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('hibah-operasional')->name('hibah-operasional.')->group(function (): void {
            Route::get('/', [HibahOperasionalController::class, 'index'])->name('index');
            Route::get('/create', [HibahOperasionalController::class, 'create'])->name('create');
            Route::post('/', [HibahOperasionalController::class, 'store'])->name('store');
            Route::get('/export', [HibahOperasionalController::class, 'export'])->name('export');
            Route::get('/template', [HibahOperasionalController::class, 'template'])->name('template');
            Route::get('/import', [HibahOperasionalController::class, 'importForm'])->name('import');
            Route::post('/import/preview', [HibahOperasionalController::class, 'importPreview'])->name('import.preview');
            Route::post('/import/commit', [HibahOperasionalController::class, 'importCommit'])->name('import.commit');
            Route::get('/{hibahOperasional}/edit', [HibahOperasionalController::class, 'edit'])->name('edit');
            Route::put('/{hibahOperasional}', [HibahOperasionalController::class, 'update'])->name('update');
            Route::delete('/{hibahOperasional}', [HibahOperasionalController::class, 'destroy'])->name('destroy');
        });

        // ─── Administrasi Surat dan Umum (Arsip Surat & Penomoran Aset) ──────
        Route::prefix('administrasi')->name('administrasi.')->group(function (): void {
            Route::prefix('arsip-surat')->name('arsip-surat.')->group(function (): void {
                Route::get('/', [ArsipSuratController::class, 'index'])->name('index');
                Route::get('/template', [ArsipSuratController::class, 'template'])->name('template');
                Route::get('/import', [ArsipSuratController::class, 'importForm'])->name('import');
                Route::post('/import/commit', [ArsipSuratController::class, 'importCommit'])->name('import.commit');
                Route::get('/export', [ArsipSuratController::class, 'export'])->name('export');

                Route::get('/masuk/create', [ArsipSuratController::class, 'createSuratMasuk'])->name('masuk.create');
                Route::post('/masuk', [ArsipSuratController::class, 'storeSuratMasuk'])->name('masuk.store');
                Route::get('/masuk/{suratMasuk}/edit', [ArsipSuratController::class, 'editSuratMasuk'])->name('masuk.edit');
                Route::put('/masuk/{suratMasuk}', [ArsipSuratController::class, 'updateSuratMasuk'])->name('masuk.update');
                Route::delete('/masuk/{suratMasuk}', [ArsipSuratController::class, 'destroySuratMasuk'])->name('masuk.destroy');

                Route::get('/keluar/create', [ArsipSuratController::class, 'createSuratKeluar'])->name('keluar.create');
                Route::post('/keluar', [ArsipSuratController::class, 'storeSuratKeluar'])->name('keluar.store');
                Route::get('/keluar/{suratKeluar}/edit', [ArsipSuratController::class, 'editSuratKeluar'])->name('keluar.edit');
                Route::put('/keluar/{suratKeluar}', [ArsipSuratController::class, 'updateSuratKeluar'])->name('keluar.update');
                Route::delete('/keluar/{suratKeluar}', [ArsipSuratController::class, 'destroySuratKeluar'])->name('keluar.destroy');

                Route::get('/permohonan/create', [ArsipSuratController::class, 'createPermohonan'])->name('permohonan.create');
                Route::post('/permohonan', [ArsipSuratController::class, 'storePermohonan'])->name('permohonan.store');
                Route::post('/permohonan/pull-online', [ArsipSuratController::class, 'pullOnlinePermohonan'])->name('permohonan.pull-online');
                Route::get('/permohonan/{suratPermohonan}/edit', [ArsipSuratController::class, 'editPermohonan'])->name('permohonan.edit');
                Route::put('/permohonan/{suratPermohonan}', [ArsipSuratController::class, 'updatePermohonan'])->name('permohonan.update');
                Route::delete('/permohonan/{suratPermohonan}', [ArsipSuratController::class, 'destroyPermohonan'])->name('permohonan.destroy');
            });

            Route::prefix('aset')->name('aset.')->group(function (): void {
                Route::get('/', [AsetController::class, 'index'])->name('index');
                Route::get('/create', [AsetController::class, 'create'])->name('create');
                Route::post('/', [AsetController::class, 'store'])->name('store');
                Route::get('/labels', [AsetController::class, 'labels'])->name('labels');
                Route::get('/template', [AsetController::class, 'template'])->name('template');
                Route::get('/import', [AsetController::class, 'importForm'])->name('import');
                Route::post('/import/commit', [AsetController::class, 'importCommit'])->name('import.commit');
                Route::get('/export', [AsetController::class, 'export'])->name('export');
                Route::get('/{aset}/edit', [AsetController::class, 'edit'])->name('edit');
                Route::put('/{aset}', [AsetController::class, 'update'])->name('update');
                Route::delete('/{aset}', [AsetController::class, 'destroy'])->name('destroy');
            });
        });
    });
});

require __DIR__.'/auth.php';

require __DIR__.'/transaksi.php';

require __DIR__.'/public.php';

require __DIR__.'/muzaki-upz.php';

require __DIR__.'/portal-mustahik.php';
