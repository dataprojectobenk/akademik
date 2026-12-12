<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\AccessControlController;
use App\Http\Controllers\Master\AsatidzController;
use App\Http\Controllers\Master\DataTransferController;
use App\Http\Controllers\Master\KurikulumController;
use App\Http\Controllers\Master\SantriController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    if (Auth::guard('web')->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
})->name('home');

Route::get('/theme-preview', function () {
    return Inertia::render('Welcome', [
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('theme.preview');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth:web')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // Tahap 3A — Master Data Santri
    Route::get('/santri', [SantriController::class, 'index'])
        ->middleware('permission:santri.view,santri.manage')
        ->name('santri.index');

    Route::middleware('permission:santri.manage')->group(function () {
        Route::post('/santri', [SantriController::class, 'store'])->name('santri.store');
        Route::put('/santri/{santri}', [SantriController::class, 'update'])->name('santri.update');
        Route::delete('/santri/{santri}', [SantriController::class, 'destroy'])->name('santri.destroy');
        Route::patch('/santri/{santri}/restore', [SantriController::class, 'restore'])->name('santri.restore');
        Route::delete('/santri/{santri}/force', [SantriController::class, 'forceDestroy'])->name('santri.force-destroy');
    });

    // Tahap 3A — Halaman Khusus Impor, Ekspor & Template Excel
    Route::middleware('permission:data_transfer.manage')->group(function () {
        Route::get('/impor-ekspor', [DataTransferController::class, 'index'])->name('data-transfer.index');
        Route::get('/impor-ekspor/santri/template', [DataTransferController::class, 'downloadSantriTemplate'])->name('data-transfer.santri.template');
        Route::post('/impor-ekspor/santri/import', [DataTransferController::class, 'importSantri'])->name('data-transfer.santri.import');
        Route::get('/impor-ekspor/santri/export', [DataTransferController::class, 'exportSantri'])->name('data-transfer.santri.export');
        Route::get('/impor-ekspor/asatidz/export', [DataTransferController::class, 'exportAsatidz'])->name('data-transfer.asatidz.export');
        Route::get('/impor-ekspor/kantin/preview', [DataTransferController::class, 'previewKantin'])->name('data-transfer.kantin.preview');
        Route::post('/impor-ekspor/kantin/import', [DataTransferController::class, 'importKantin'])->name('data-transfer.kantin.import');
    });

    // Tahap 3A — Master Pengguna & Asatidz
    Route::get('/asatidz', [AsatidzController::class, 'index'])
        ->middleware('permission:asatidz.view,asatidz.manage')
        ->name('asatidz.index');

    Route::middleware('permission:asatidz.manage')->group(function () {
        Route::post('/asatidz', [AsatidzController::class, 'store'])->name('asatidz.store');
        Route::put('/asatidz/{asatidz}', [AsatidzController::class, 'update'])->name('asatidz.update');
        Route::patch('/asatidz/{asatidz}/toggle-active', [AsatidzController::class, 'toggleActive'])->name('asatidz.toggle');
    });

    // Pengaturan Jabatan, Peran & Hak Akses Fleksibel (Khusus Super Admin)
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/jabatan-akses', [AccessControlController::class, 'index'])->name('access-control.index');
        Route::post('/jabatan-akses/jabatan', [AccessControlController::class, 'storeJabatan'])->name('access-control.jabatan.store');
        Route::put('/jabatan-akses/jabatan/{jabatan}', [AccessControlController::class, 'updateJabatan'])->name('access-control.jabatan.update');
        Route::delete('/jabatan-akses/jabatan/{jabatan}', [AccessControlController::class, 'destroyJabatan'])->name('access-control.jabatan.destroy');
        Route::post('/jabatan-akses/role', [AccessControlController::class, 'storeRole'])->name('access-control.role.store');
        Route::put('/jabatan-akses/role/{role}', [AccessControlController::class, 'updateRole'])->name('access-control.role.update');
        Route::delete('/jabatan-akses/role/{role}', [AccessControlController::class, 'destroyRole'])->name('access-control.role.destroy');
    });

    // Tahap 3A — Master Kurikulum, Periode, Rombel & Plotting Mapel
    Route::middleware('permission:kurikulum.manage')->group(function () {
        Route::get('/rombel', [KurikulumController::class, 'rombel'])->name('rombel.index');
        Route::get('/kurikulum', [KurikulumController::class, 'index'])->name('kurikulum.index');
        Route::put('/kurikulum/lembaga', [KurikulumController::class, 'updateLembaga'])->name('kurikulum.lembaga.update');
        Route::post('/kurikulum/periode', [KurikulumController::class, 'storePeriode'])->name('kurikulum.periode.store');
        Route::patch('/kurikulum/semester/{semester}/activate', [KurikulumController::class, 'activateSemester'])->name('kurikulum.semester.activate');
        Route::put('/kurikulum/semester/{semester}', [KurikulumController::class, 'updateSemester'])->name('kurikulum.semester.update');

        Route::post('/kurikulum/kelas', [KurikulumController::class, 'storeKelas'])->name('kurikulum.kelas.store');
        Route::put('/kurikulum/kelas/{kelas}', [KurikulumController::class, 'updateKelas'])->name('kurikulum.kelas.update');
        Route::post('/kurikulum/kelas/{kelas}/sync-mapel', [KurikulumController::class, 'syncKelasMapel'])->name('kurikulum.kelas.sync-mapel');
        Route::put('/kurikulum/kelas/{kelas}/mapel', [KurikulumController::class, 'bulkUpdateKelasMapel'])->name('kurikulum.kelas.mapel.bulk');
        Route::delete('/kurikulum/kelas/{kelas}/mapel/{kelasMataPelajaran}', [KurikulumController::class, 'detachKelasMapel'])->name('kurikulum.kelas.mapel.detach');

        Route::post('/kurikulum/mapel', [KurikulumController::class, 'storeMapel'])->name('kurikulum.mapel.store');
        Route::put('/kurikulum/mapel/{mataPelajaran}', [KurikulumController::class, 'updateMapel'])->name('kurikulum.mapel.update');

        Route::post('/kurikulum/ekskul', [KurikulumController::class, 'storeEkskul'])->name('kurikulum.ekskul.store');
        Route::put('/kurikulum/ekskul/{ekstrakurikuler}', [KurikulumController::class, 'updateEkskul'])->name('kurikulum.ekskul.update');
    });
});
