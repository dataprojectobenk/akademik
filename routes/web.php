<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Kbm\KbmJurnalController;
use App\Http\Controllers\Kbm\KbmRekapAbsensiController;
use App\Http\Controllers\Kesehatan\KesehatanController;
use App\Http\Controllers\Master\AccessControlController;
use App\Http\Controllers\Master\AsatidzController;
use App\Http\Controllers\Master\DataTransferController;
use App\Http\Controllers\Master\KurikulumController;
use App\Http\Controllers\Master\ManajemenKelasController;
use App\Http\Controllers\Master\SantriController;
use App\Http\Controllers\Pesantren\AbsensiHarianController;
use App\Http\Controllers\Pesantren\PelanggaranPerizinanController;
use App\Http\Controllers\Pesantren\SarprasController;
use App\Http\Controllers\Rapor\AbsensiPrestasiController;
use App\Http\Controllers\Rapor\CatatanAsatidzController;
use App\Http\Controllers\Rapor\CetakRaportController;
use App\Http\Controllers\Rapor\LegerNilaiController;
use App\Http\Controllers\Rapor\MinatEkskulController;
use App\Http\Controllers\Rapor\NonAkademikTransferController;
use App\Http\Controllers\Rapor\ProgressRaporController;
use App\Http\Controllers\Rapor\RemedialController;
use App\Http\Controllers\Rapor\SikapPerilakuController;
use App\Http\Controllers\Tahfidz\TahfidzAbsensiController;
use App\Http\Controllers\Tahfidz\TahfidzCetakController;
use App\Http\Controllers\Tahfidz\TahfidzHalaqahController;
use App\Http\Controllers\Tahfidz\TahfidzPengaturanController;
use App\Http\Controllers\Tahfidz\TahfidzPenilaianController;
use App\Http\Controllers\Tahfidz\TahfidzProgressController;
use App\Http\Controllers\Tahfidz\TahfidzSertifikasiController;
use App\Http\Controllers\Tahfidz\TahfidzSetoranController;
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

Route::middleware(['auth:web', 'throttle:web'])->group(function () {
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
        Route::get('/impor-ekspor/nilai/template', [DataTransferController::class, 'downloadNilaiMultiTemplate'])->name('data-transfer.nilai.template');
        Route::post('/impor-ekspor/nilai/import', [DataTransferController::class, 'importNilai'])->name('data-transfer.nilai.import');
        Route::get('/impor-ekspor/non-akademik/template', [DataTransferController::class, 'downloadNonAkademikTemplate'])->name('data-transfer.non-akademik.template');
        Route::post('/impor-ekspor/non-akademik/import', [DataTransferController::class, 'importNonAkademik'])->name('data-transfer.non-akademik.import');
    });

    // Cadangan & Pemulihan Database (Khusus Super Admin)
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/impor-ekspor/database/export', [DataTransferController::class, 'exportDatabase'])->name('data-transfer.database.export');
        Route::post('/impor-ekspor/database/import', [DataTransferController::class, 'importDatabase'])->name('data-transfer.database.import');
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
        Route::post('/kurikulum/semester/{semester}/clone-mapel', [KurikulumController::class, 'cloneSemesterMapel'])->name('kurikulum.semester.clone-mapel');
        Route::put('/kurikulum/semester/{semester}', [KurikulumController::class, 'updateSemester'])->name('kurikulum.semester.update');

        Route::post('/kurikulum/rombel/clone', [KurikulumController::class, 'cloneRombelFromTahunAjaran'])->name('kurikulum.rombel.clone');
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

    Route::middleware('permission:kurikulum.manage')->group(function () {
        Route::get('/manajemen-kelas', [ManajemenKelasController::class, 'index'])->name('manajemen-kelas.index');
        Route::post('/manajemen-kelas/assign', [ManajemenKelasController::class, 'assign'])->name('manajemen-kelas.assign');
        Route::post('/manajemen-kelas/remove', [ManajemenKelasController::class, 'remove'])->name('manajemen-kelas.remove');

        Route::get('/kenaikan-kelas', fn () => redirect()->route('manajemen-kelas.index'))->name('kenaikan-kelas.index');
    });

    // Tahap 5 — Modul Penilaian & E-Rapor
    Route::get('/rapor/progress', [ProgressRaporController::class, 'index'])
        ->middleware('permission:rapor.progress')
        ->name('rapor.progress.index');

    Route::middleware('permission:rapor.nilai')->group(function () {
        Route::get('/rapor/nilai', [LegerNilaiController::class, 'index'])->name('rapor.nilai.index');
        Route::put('/rapor/nilai/{kelasMataPelajaran}', [LegerNilaiController::class, 'bulkSave'])->name('rapor.nilai.save');
        Route::patch('/rapor/nilai/{kelasMataPelajaran}/status', [LegerNilaiController::class, 'updateStatus'])->name('rapor.nilai.status');
        Route::get('/rapor/nilai/{kelasMataPelajaran}/template', [LegerNilaiController::class, 'downloadTemplate'])->name('rapor.nilai.template');
        Route::post('/rapor/nilai/{kelasMataPelajaran}/import', [LegerNilaiController::class, 'importExcel'])->name('rapor.nilai.import');
    });

    Route::middleware('permission:rapor.sikap,rapor.absensi,rapor.catatan,rapor.minat,rapor.cetak')->group(function () {
        Route::get('/rapor/kelas/{kelas}/non-akademik/template', [NonAkademikTransferController::class, 'downloadTemplate'])->name('rapor.non-akademik.template');
        Route::post('/rapor/kelas/{kelas}/non-akademik/import', [NonAkademikTransferController::class, 'importExcel'])->name('rapor.non-akademik.import');
    });

    Route::middleware('permission:rapor.minat')->group(function () {
        Route::get('/rapor/minat', [MinatEkskulController::class, 'index'])->name('rapor.minat.index');
        Route::put('/rapor/minat/{kelas}/ekskul', [MinatEkskulController::class, 'saveEkskul'])->name('rapor.minat.ekskul.save');
        Route::put('/rapor/minat/{kelas}/mapel', [MinatEkskulController::class, 'saveMinatMapel'])->name('rapor.minat.mapel.save');
    });

    Route::middleware('permission:rapor.sikap')->group(function () {
        Route::get('/rapor/sikap', [SikapPerilakuController::class, 'index'])->name('rapor.sikap.index');
        Route::put('/rapor/sikap/{kelas}/{santri}', [SikapPerilakuController::class, 'save'])->name('rapor.sikap.save');
        Route::post('/rapor/sikap/{kelas}/batch-default', [SikapPerilakuController::class, 'fillDefault'])->name('rapor.sikap.batch-default');
    });

    Route::middleware('permission:rapor.absensi')->group(function () {
        Route::get('/rapor/absensi', [AbsensiPrestasiController::class, 'index'])->name('rapor.absensi.index');
        Route::put('/rapor/absensi/{kelas}', [AbsensiPrestasiController::class, 'saveAbsensi'])->name('rapor.absensi.save');
        Route::post('/rapor/absensi/{kelas}/sync-kbm', [AbsensiPrestasiController::class, 'syncFromKbm'])->name('rapor.absensi.sync-kbm');
        Route::post('/rapor/absensi/{raport}/prestasi', [AbsensiPrestasiController::class, 'storePrestasi'])->name('rapor.prestasi.store');
        Route::delete('/rapor/absensi/{raport}/prestasi/{prestasi}', [AbsensiPrestasiController::class, 'destroyPrestasi'])->name('rapor.prestasi.destroy');
    });

    Route::middleware('permission:rapor.catatan')->group(function () {
        Route::get('/rapor/catatan', [CatatanAsatidzController::class, 'index'])->name('rapor.catatan.index');
        Route::put('/rapor/catatan/{kelas}', [CatatanAsatidzController::class, 'save'])->name('rapor.catatan.save');
    });

    Route::middleware('permission:rapor.cetak,rapor.publish')->group(function () {
        Route::get('/rapor/cetak', [CetakRaportController::class, 'index'])->name('rapor.cetak.index');
        Route::post('/rapor/cetak/{kelas}/recalculate', [CetakRaportController::class, 'recalculate'])->name('rapor.cetak.recalculate');
        Route::patch('/rapor/cetak/{kelas}/status', [CetakRaportController::class, 'updateKelasStatus'])->name('rapor.cetak.status');
        Route::patch('/rapor/cetak/{kelas}/status-selected', [CetakRaportController::class, 'updateSelectedStatus'])->name('rapor.cetak.status-selected');
        Route::patch('/rapor/cetak/santri/{raport}/status', [CetakRaportController::class, 'updateSingleStatus'])->name('rapor.cetak.santri.status');
        Route::get('/rapor/cetak/santri/{raport}', [CetakRaportController::class, 'printRaport'])->name('rapor.cetak.santri');
        Route::get('/rapor/cetak/kelas/{kelas}', [CetakRaportController::class, 'printKelasRaport'])->name('rapor.cetak.kelas');
        Route::get('/rapor/cetak/sampul/santri/{santri}', [CetakRaportController::class, 'printSampul'])->name('rapor.cetak.sampul.santri');
        Route::get('/rapor/cetak/sampul/kelas/{kelas}', [CetakRaportController::class, 'printKelasSampul'])->name('rapor.cetak.sampul.kelas');
        Route::get('/rapor/cetak/biodata/{santri}', [CetakRaportController::class, 'printBiodata'])->name('rapor.cetak.biodata');
    });

    Route::middleware('permission:rapor.nilai,rapor.cetak')->group(function () {
        Route::get('/rapor/remedial', [RemedialController::class, 'index'])->name('rapor.remedial.index');
        Route::get('/rapor/remedial/export', [RemedialController::class, 'exportExcel'])->name('rapor.remedial.export');
    });

    // Modul Jurnal Pembelajaran & Absensi KBM (Negative Attendance)
    Route::middleware('permission:kbm.jurnal')->group(function () {
        Route::get('/kbm/jurnal', [KbmJurnalController::class, 'index'])->name('kbm.jurnal.index');
        Route::post('/kbm/jurnal', [KbmJurnalController::class, 'store'])->name('kbm.jurnal.store');
        Route::put('/kbm/jurnal/{jurnal}', [KbmJurnalController::class, 'update'])->name('kbm.jurnal.update');
        Route::delete('/kbm/jurnal/{jurnal}', [KbmJurnalController::class, 'destroy'])->name('kbm.jurnal.destroy');
    });

    Route::get('/kbm/riwayat-jurnal', [KbmJurnalController::class, 'riwayat'])
        ->middleware('permission:kbm.jurnal,kbm.rekap.pengampu,kbm.rekap.wali,kbm.rekap.admin,kbm.rekap')
        ->name('kbm.riwayat-jurnal.index');

    Route::get('/kbm/rekap', [KbmRekapAbsensiController::class, 'index'])
        ->middleware('permission:kbm.rekap.pengampu,kbm.rekap.wali,kbm.rekap.admin,kbm.rekap')
        ->name('kbm.rekap.index');

    Route::get('/kbm/rekap/pengampu', [KbmRekapAbsensiController::class, 'pengampu'])
        ->middleware('permission:kbm.rekap.pengampu')
        ->name('kbm.rekap.pengampu');

    Route::get('/kbm/rekap/wali', [KbmRekapAbsensiController::class, 'wali'])
        ->middleware('permission:kbm.rekap.wali')
        ->name('kbm.rekap.wali');

    Route::get('/kbm/rekap/admin', [KbmRekapAbsensiController::class, 'admin'])
        ->middleware('permission:kbm.rekap.admin')
        ->name('kbm.rekap.admin');

    Route::get('/kbm/rekap/export', [KbmRekapAbsensiController::class, 'exportExcel'])
        ->middleware('permission:kbm.rekap.pengampu,kbm.rekap.wali,kbm.rekap.admin,kbm.rekap')
        ->name('kbm.rekap.export');

    Route::post('/kbm/rekap/{kelas}/sync-raport', [KbmRekapAbsensiController::class, 'syncRaport'])
        ->middleware('permission:kbm.rekap.wali,kbm.rekap.admin,kbm.rekap')
        ->name('kbm.rekap.sync-raport');

    // Modul Divisi Kesehatan / UKS
    Route::middleware('permission:kesehatan.view,kesehatan.manage')->group(function () {
        Route::get('/kesehatan', [KesehatanController::class, 'index'])->name('kesehatan.index');
    });

    Route::middleware('permission:kesehatan.manage')->group(function () {
        Route::post('/kesehatan', [KesehatanController::class, 'store'])->name('kesehatan.store');
        Route::patch('/kesehatan/{perawatan}/verify', [KesehatanController::class, 'verify'])->name('kesehatan.verify');
        Route::patch('/kesehatan/{perawatan}/sembuh', [KesehatanController::class, 'markRecovered'])->name('kesehatan.sembuh');
    });

    // Modul Catatan Pelanggaran & Perizinan Asrama
    Route::middleware('permission:pesantren.pelanggaran')->group(function () {
        Route::get('/pelanggaran', [PelanggaranPerizinanController::class, 'index'])->name('pelanggaran.index');
        Route::post('/pelanggaran/kasus', [PelanggaranPerizinanController::class, 'storePelanggaran'])->name('pelanggaran.kasus.store');
        Route::patch('/pelanggaran/kasus/{pelanggaran}/status', [PelanggaranPerizinanController::class, 'updatePelanggaranStatus'])->name('pelanggaran.kasus.status');
        Route::delete('/pelanggaran/kasus/{pelanggaran}', [PelanggaranPerizinanController::class, 'destroyPelanggaran'])->name('pelanggaran.kasus.destroy');

        Route::post('/pelanggaran/izin', [PelanggaranPerizinanController::class, 'storePerizinan'])->name('pelanggaran.izin.store');
        Route::patch('/pelanggaran/izin/{perizinan}/verify', [PelanggaranPerizinanController::class, 'verifyPerizinan'])->name('pelanggaran.izin.verify');
        Route::patch('/pelanggaran/izin/{perizinan}/kembali', [PelanggaranPerizinanController::class, 'returnPerizinan'])->name('pelanggaran.izin.kembali');

        Route::post('/pelanggaran/kategori', [PelanggaranPerizinanController::class, 'storeKategori'])->name('pelanggaran.kategori.store');
        Route::put('/pelanggaran/kategori/{kategori}', [PelanggaranPerizinanController::class, 'updateKategori'])->name('pelanggaran.kategori.update');
        Route::get('/pelanggaran/export', [PelanggaranPerizinanController::class, 'exportExcel'])->name('pelanggaran.export');
    });

    // Modul Absensi Santri Harian (Shalat & Asrama)
    Route::middleware('permission:pesantren.absensi')->group(function () {
        Route::get('/absensi-harian', [AbsensiHarianController::class, 'index'])->name('absensi-harian.index');
        Route::post('/absensi-harian', [AbsensiHarianController::class, 'store'])->name('absensi-harian.store');
        Route::delete('/absensi-harian/sesi/{sesi}', [AbsensiHarianController::class, 'destroy'])->name('absensi-harian.destroy');
        Route::post('/absensi-harian/kegiatan', [AbsensiHarianController::class, 'storeKegiatan'])->name('absensi-harian.kegiatan.store');
        Route::put('/absensi-harian/kegiatan/{kegiatan}', [AbsensiHarianController::class, 'updateKegiatan'])->name('absensi-harian.kegiatan.update');
        Route::get('/absensi-harian/export', [AbsensiHarianController::class, 'exportExcel'])->name('absensi-harian.export');
    });

    // Modul Koordinasi Sarpras (Inventaris, Tiket Kerusakan & Peminjaman Alat)
    Route::middleware('permission:pesantren.sarpras,pesantren.sarpras.manage')->group(function () {
        Route::get('/sarpras', [SarprasController::class, 'index'])->name('sarpras.index');
        Route::get('/sarpras/export', [SarprasController::class, 'exportExcel'])->name('sarpras.export');

        Route::post('/sarpras/laporan', [SarprasController::class, 'storeLaporan'])->name('sarpras.laporan.store');
        Route::delete('/sarpras/laporan/{laporan}', [SarprasController::class, 'destroyLaporan'])->name('sarpras.laporan.destroy');

        Route::post('/sarpras/peminjaman', [SarprasController::class, 'storePeminjaman'])->name('sarpras.peminjaman.store');
        Route::delete('/sarpras/peminjaman/{peminjaman}', [SarprasController::class, 'destroyPeminjaman'])->name('sarpras.peminjaman.destroy');
    });

    Route::middleware('permission:pesantren.sarpras.manage')->group(function () {
        Route::patch('/sarpras/laporan/{laporan}/handle', [SarprasController::class, 'handleLaporan'])->name('sarpras.laporan.handle');
        Route::patch('/sarpras/peminjaman/{peminjaman}/handle', [SarprasController::class, 'handlePeminjaman'])->name('sarpras.peminjaman.handle');

        Route::post('/sarpras/lokasi', [SarprasController::class, 'storeLokasi'])->name('sarpras.lokasi.store');
        Route::put('/sarpras/lokasi/{lokasi}', [SarprasController::class, 'updateLokasi'])->name('sarpras.lokasi.update');

        Route::post('/sarpras/inventaris', [SarprasController::class, 'storeInventaris'])->name('sarpras.inventaris.store');
        Route::put('/sarpras/inventaris/{inventaris}', [SarprasController::class, 'updateInventaris'])->name('sarpras.inventaris.update');
        Route::delete('/sarpras/inventaris/{inventaris}', [SarprasController::class, 'destroyInventaris'])->name('sarpras.inventaris.destroy');
    });

    // Modul Tahfidz & Tahsin — Fase 2 (Pengaturan Fleksibel, Mustawa, Halaqah & Impor Sheet)
    Route::middleware('permission:tahfidz.halaqah.manage')->group(function () {
        Route::get('/tahfidz/pengaturan', [TahfidzPengaturanController::class, 'index'])->name('tahfidz.pengaturan.index');
        Route::get('/tahfidz/halaqah', [TahfidzHalaqahController::class, 'index'])->name('tahfidz.halaqah.index');

        Route::middleware('throttle:tahfidz-write')->group(function () {
            Route::put('/tahfidz/pengaturan', [TahfidzPengaturanController::class, 'update'])->name('tahfidz.pengaturan.update');
            Route::put('/tahfidz/pengaturan/mustawa', [TahfidzPengaturanController::class, 'updateMustawas'])->name('tahfidz.pengaturan.mustawa');

            Route::post('/tahfidz/halaqah', [TahfidzHalaqahController::class, 'store'])->name('tahfidz.halaqah.store');
            Route::put('/tahfidz/halaqah/{halaqah}', [TahfidzHalaqahController::class, 'update'])->name('tahfidz.halaqah.update');
            Route::delete('/tahfidz/halaqah/{halaqah}', [TahfidzHalaqahController::class, 'destroy'])->name('tahfidz.halaqah.destroy');
            Route::post('/tahfidz/halaqah/{halaqah}/santri', [TahfidzHalaqahController::class, 'assignSantris'])->name('tahfidz.halaqah.santri.assign');
            Route::delete('/tahfidz/halaqah/{halaqah}/santri/{santri}', [TahfidzHalaqahController::class, 'removeSantri'])->name('tahfidz.halaqah.santri.remove');
            Route::put('/tahfidz/profil/{santri}', [TahfidzHalaqahController::class, 'updateProfil'])->name('tahfidz.profil.update');
        });

        Route::middleware('throttle:tahfidz-heavy')->group(function () {
            Route::get('/tahfidz/impor/template', [TahfidzHalaqahController::class, 'downloadTemplate'])->name('tahfidz.impor.template');
            Route::post('/tahfidz/impor/preview', [TahfidzHalaqahController::class, 'previewImport'])->name('tahfidz.impor.preview');
            Route::post('/tahfidz/impor/commit', [TahfidzHalaqahController::class, 'commitImport'])->name('tahfidz.impor.commit');
        });
    });

    // Modul Tahfidz & Tahsin — Fase 3 & 3B (Mutaba'ah Setoran Harian & Absensi Halaqah)
    Route::middleware('permission:tahfidz.setoran')->group(function () {
        Route::get('/tahfidz/setoran', [TahfidzSetoranController::class, 'index'])->name('tahfidz.setoran.index');
        Route::get('/tahfidz/absensi', [TahfidzAbsensiController::class, 'index'])->name('tahfidz.absensi.index');

        Route::middleware('throttle:tahfidz-write')->group(function () {
            Route::post('/tahfidz/setoran', [TahfidzSetoranController::class, 'store'])->name('tahfidz.setoran.store');
            Route::put('/tahfidz/setoran/{setoran}', [TahfidzSetoranController::class, 'update'])->name('tahfidz.setoran.update');
            Route::delete('/tahfidz/setoran/{setoran}', [TahfidzSetoranController::class, 'destroy'])->name('tahfidz.setoran.destroy');
            Route::put('/tahfidz/setoran/{halaqah}/kehadiran', [TahfidzSetoranController::class, 'saveKehadiran'])->name('tahfidz.kehadiran.save');

            Route::post('/tahfidz/absensi/sesi', [TahfidzAbsensiController::class, 'storeSesi'])->name('tahfidz.absensi.sesi.store');
            Route::post('/tahfidz/absensi/sync-raport', [TahfidzAbsensiController::class, 'syncRaport'])->name('tahfidz.absensi.sync-raport');
        });

        Route::middleware('throttle:tahfidz-heavy')->group(function () {
            Route::get('/tahfidz/absensi/impor/template', [TahfidzAbsensiController::class, 'downloadTemplate'])->name('tahfidz.absensi.impor.template');
            Route::post('/tahfidz/absensi/impor/preview', [TahfidzAbsensiController::class, 'previewImport'])->name('tahfidz.absensi.impor.preview');
            Route::post('/tahfidz/absensi/impor/commit', [TahfidzAbsensiController::class, 'commitImport'])->name('tahfidz.absensi.impor.commit');
        });
    });

    // Modul Tahfidz & Tahsin — Fase 4 (Penilaian Mustawa 1 Tahsin, Mustawa 2-6 Tahfizh & Sertifikasi PTM/PAM)
    Route::middleware('permission:tahfidz.nilai')->group(function () {
        Route::get('/tahfidz/penilaian', [TahfidzPenilaianController::class, 'index'])->name('tahfidz.penilaian.index');
        Route::get('/tahfidz/sertifikasi', [TahfidzSertifikasiController::class, 'index'])->name('tahfidz.sertifikasi.index');

        Route::middleware('throttle:tahfidz-heavy')->group(function () {
            Route::get('/tahfidz/penilaian/impor/template', [TahfidzPenilaianController::class, 'downloadTemplate'])->name('tahfidz.penilaian.impor.template');
            Route::post('/tahfidz/penilaian/impor/preview', [TahfidzPenilaianController::class, 'previewImport'])->name('tahfidz.penilaian.impor.preview');
            Route::post('/tahfidz/penilaian/impor/commit', [TahfidzPenilaianController::class, 'commitImport'])->name('tahfidz.penilaian.impor.commit');
        });

        Route::middleware('throttle:tahfidz-write')->group(function () {
            Route::put('/tahfidz/penilaian/{halaqah}/tahsin', [TahfidzPenilaianController::class, 'saveTahsin'])->name('tahfidz.penilaian.tahsin.save');
            Route::put('/tahfidz/penilaian/{halaqah}/tahfizh', [TahfidzPenilaianController::class, 'saveTahfizh'])->name('tahfidz.penilaian.tahfizh.save');
            Route::post('/tahfidz/penilaian/{halaqah}/juz', [TahfidzPenilaianController::class, 'storeJuz'])->name('tahfidz.penilaian.juz.store');
            Route::put('/tahfidz/penilaian/juz/{raportJuz}', [TahfidzPenilaianController::class, 'updateJuz'])->name('tahfidz.penilaian.juz.update');
            Route::delete('/tahfidz/penilaian/juz/{raportJuz}', [TahfidzPenilaianController::class, 'destroyJuz'])->name('tahfidz.penilaian.juz.destroy');

            Route::post('/tahfidz/sertifikasi', [TahfidzSertifikasiController::class, 'store'])->name('tahfidz.sertifikasi.store');
            Route::put('/tahfidz/sertifikasi/{sertifikat}', [TahfidzSertifikasiController::class, 'update'])->name('tahfidz.sertifikasi.update');
            Route::delete('/tahfidz/sertifikasi/{sertifikat}', [TahfidzSertifikasiController::class, 'destroy'])->name('tahfidz.sertifikasi.destroy');
        });
    });

    // Modul Tahfidz & Tahsin — Progress & Cetak E-Rapor Tahfidz A4
    Route::get('/tahfidz/progress', [TahfidzProgressController::class, 'index'])
        ->middleware('permission:tahfidz.progress')
        ->name('tahfidz.progress.index');

    // Modul Tahfidz & Tahsin — Fase 5 (Cetak E-Rapor Tahfidz A4 & Sertifikat Juz)
    Route::middleware('permission:tahfidz.cetak')->group(function () {
        Route::get('/tahfidz/cetak', [TahfidzCetakController::class, 'index'])->name('tahfidz.cetak.index');

        Route::middleware('throttle:tahfidz-write')->group(function () {
            Route::patch('/tahfidz/cetak/santri/{raport}/status', [TahfidzCetakController::class, 'updateSingleStatus'])->name('tahfidz.cetak.santri.status');
        });

        Route::middleware('throttle:tahfidz-heavy')->group(function () {
            Route::post('/tahfidz/cetak/{halaqah}/recalculate', [TahfidzCetakController::class, 'recalculate'])->name('tahfidz.cetak.recalculate');
            Route::patch('/tahfidz/cetak/{halaqah}/status', [TahfidzCetakController::class, 'updateHalaqahStatus'])->name('tahfidz.cetak.status');
            Route::get('/tahfidz/cetak/santri/{raport}', [TahfidzCetakController::class, 'printRaport'])->name('tahfidz.cetak.santri');
            Route::get('/tahfidz/cetak/halaqah/{halaqah}', [TahfidzCetakController::class, 'printHalaqahRaport'])->name('tahfidz.cetak.halaqah');
            Route::get('/tahfidz/cetak/sertifikat/{sertifikat}', [TahfidzCetakController::class, 'printSertifikat'])->name('tahfidz.cetak.sertifikat');
        });
    });
});
