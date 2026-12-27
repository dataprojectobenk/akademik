# Master Plan Pengembangan Aplikasi Akademik — Metode Waterfall

- **Proyek**: Sistem Informasi Akademik Pesantren Mafatih (`D:\Project\mafatih\akademik`)
- **Tanggal Pembaruan**: 26 Desember 2026
- **Basis Snapshot Kode**: 47 file migrasi, **86/86 test lulus** (`1.622 assertions`), `npm run build` sukses
- **Tujuan Dokumen**: Peta jalan pengembangan terstruktur berbasis metode **Waterfall** (*Requirements → System & DB Design → Implementation → Integration → Testing/Verification → Deployment*) lengkap dengan status progres `[x]` (selesai) dan `[ ]` (belum dikerjakan) untuk pemantauan fitur.

---

## Ringkasan Progres Keseluruhan

| Fase Waterfall | Fokus Utama | Status |
| :--- | :--- | :---: |
| **Fase 1: Requirements & Architecture** | ADR, stack teknologi, RBAC, desain integrasi & aturan bisnis | Selesai (Diperbarui berkala) |
| **Fase 2: System & Database Design** | Skema MySQL/SQLite, ERD, 48 migrasi, seeder & kontrak API | Selesai untuk seluruh modul akademik & manajemen pesantren |
| **Fase 3: Implementation (Core & Modul)** | Master Data, Manajemen Kelas, E-Rapor, Tahfidz, KBM, UKS, Pelanggaran, Absensi Harian & Sarpras | Selesai (seluruh modul internal aktif) |
| **Fase 4: Integration & API** | API Portal Wali & impor DB kantin selesai; push job kantin & BWA tertunda | Parsial (API & Impor Selesai; Push Sync Belum) |
| **Fase 5: Testing & Verification** | Feature test per modul, build produksi Vite, Pint code formatting | Lulus untuk modul selesai (`86/86`); modul baru menyusul |
| **Fase 6: Deployment & Maintenance** | Konfigurasi Apache subfolder, `.env.production`, panduan operasional | Siap Deploy untuk rilis inti; update bertahap saat modul baru rilis |

---

## Fase 1 — Analisis Kebutuhan & Arsitektur (*Requirements & Architecture*)

### 1.1 Arsitektur Dasar & Kebijakan Sistem
- [x] Penetapan arsitektur terpisah antara `akademik`, `kasa_apps`, dan `portal-wali` (`00-architecture-decisions.md`).
- [x] Penetapan jenjang pendidikan pesantren: **Wustha** (tingkat `7–9`), **Ulya** (tingkat `10–12`), dan **Pengabdian** (tingkat `13`).
- [x] Penetapan sistem autentikasi staf internal menggunakan `username` (tanpa kewajiban email) serta multi-role / jabatan fleksibel.
- [x] Penetapan desain UI menggunakan **Zenith UI** ([`ZenithShell.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Components/ZenithShell.jsx)) dengan Laravel 13 + Inertia v3 + React 19 + Tailwind CSS v4.

### 1.2 Kebijakan Integrasi Lanjutan (Menunggu Keputusan Final Eksternal)
- [ ] Konfirmasi jadwal implementasi Push Sinkronisasi Santri dari `akademik` → `kasa_apps` / BWA-Digibi (tergantung kesiapan Fase 0 BWA pada `kasa_apps`).
- [x] Analisis kebutuhan & aturan bisnis modul Manajemen Pesantren (`Koordinasi Sarpras`).

---

## Fase 2 — Perancangan Sistem & Database (*System & Database Design*)

### 2.1 Skema Database Selesai (47 Migrasi)
- [x] Skema Inti Auth & RBAC: `users`, `personal_access_tokens`, `jabatans`, `roles`, `role_user`, `cache`, `jobs` (`0001_01_01_*`, `2026_12_11_143925_*`, `2026_12_12_100001_*`, `2026_12_21_100003_*`).
- [x] Skema Master Akademik & Kurikulum: `pengaturan_lembagas`, `tahun_ajarans`, `semesters`, `kelas` (termasuk `jenis_kelamin`), `santris`, `santri_orang_tuas`, `kelas_santris`, `mata_pelajarans`, `kelas_mata_pelajarans`, `ekstrakurikulers`, `aspek_sikap_perilakus` (`2026_12_11_100001` s.d. `100011`, `2026_12_12_100002`).
- [x] Skema E-Rapor Akademik: `raports`, `raport_nilais`, `raport_ekstrakurikulers`, `raport_sikap_perilakus`, `raport_prestasis` (`2026_12_11_100012` s.d. `100016`).
- [x] Skema Tahfidz & Tahsin (Mustawa 1–6): `tahfidz_mustawas`, `tahfidz_halaqahs`, `tahfidz_halaqah_santris`, `tahfidz_profils`, `tahfidz_setorans`, `tahfidz_sertifikats`, `tahfidz_sertifikat_juzs`, `tahfidz_raports`, `tahfidz_raport_tahsins`, `tahfidz_raport_juzs`, `tahfidz_raport_kehadirans`, `tahfidz_pengaturans`, `tahfidz_absensi_sesis`, `tahfidz_absensi_ketidakhadirans` (`2026_12_16_100001` s.d. `2026_12_20_100001`).
- [x] Skema Jurnal KBM & Divisi Kesehatan: `kbm_jurnal_pertemuans`, `kbm_absensi_ketidakhadirans`, `kesehatan_perawatans`, serta pemisahan izin `kbm.rekap.pengampu` / `wali` / `admin` (`2026_12_21_100001` s.d. `100004`).
- [x] Skema Catatan Pelanggaran & Perizinan Asrama: `pesantren_pelanggaran_kategoris`, `pesantren_pelanggarans`, `pesantren_perizinans` (`2026_12_26_100001`).
- [x] Skema Absensi Santri Harian: `pesantren_absensi_kegiatans`, `pesantren_absensi_sesis`, `pesantren_absensi_ketidakhadirans` (`2026_12_26_100002`).

### 2.2 Skema Database Belum Dibuat
- [x] Skema tabel **Koordinasi Sarpras**: `sarpras_lokasis`, `sarpras_inventaris`, `sarpras_laporans`, `sarpras_peminjamans` (`2026_12_26_100003`).
- [ ] *(Opsional bila push job diaktifkan)* Tabel log antrean sinkronisasi (`integration_sync_logs`) untuk memantau status push `akademik` → `kasa_apps`.

---

## Fase 3 — Implementasi Fitur (*Implementation*)

### 3.1 Fondasi, Autentikasi & RBAC
- [x] Halaman Login, Logout & Dashboard statistik berbasis peran ([`AuthenticatedSessionController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Auth/AuthenticatedSessionController.php), [`DashboardController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/DashboardController.php)).
- [x] Pengaturan Jabatan, Peran & Hak Akses dinamis + dukungan multi-role `role_user` ([`AccessControlController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/AccessControlController.php), [`PermissionCatalog.php`](file:///D:/Project/mafatih/akademik/app/Support/PermissionCatalog.php)).
- [x] Middleware `EnsureUserHasRole`, `EnsureUserHasPermission`, `NormalizeSubpathRequest`, serta rate limiting berlapis (`login`, `web`, `api`, `api-sensitive`).

### 3.2 Master Data, Kurikulum & Transfer Data
- [x] Manajemen Data Santri, Biodata, Soft-Delete & Restore ([`SantriController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/SantriController.php)).
- [x] Manajemen Pengguna, Asatidz & Toggle Aktif ([`AsatidzController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/AsatidzController.php)).
- [x] Manajemen Lembaga, Tahun Ajaran, Semester, Rombel, Mapel, KKM & Ekskul ([`KurikulumController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/KurikulumController.php)).
- [x] Transisi Semester Genap otomatis/manual & Kloning Rombel antar Tahun Ajaran ([`AcademicTransitionService.php`](file:///D:/Project/mafatih/akademik/app/Services/Master/AcademicTransitionService.php)).
- [x] Fitur **Manajemen Kelas Massal (Tertaut Tahun Aktif)** — menambahkan/memindahkan banyak santri sekaligus ke kelas berjalan beserta peringatan & migrasi nilai draft mapel yang cocok ([`ManajemenKelasController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/ManajemenKelasController.php), [`ManajemenKelas/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/ManajemenKelas/Index.jsx)).
- [x] Halaman Impor/Ekspor Excel, Template Nilai & Non-Akademik, serta Backup/Restore Database Super Admin ([`DataTransferController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/DataTransferController.php), [`DatabaseBackupService.php`](file:///D:/Project/mafatih/akademik/app/Services/Database/DatabaseBackupService.php)).

### 3.3 Modul Penilaian & E-Rapor Akademik
- [x] Leger Nilai Akademik (UH, PTS, PAS, Remedial, KKM, Bobot, Impor/Ekspor Excel, akses Mudir rangkap pengampu) ([`LegerNilaiController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/LegerNilaiController.php)).
- [x] Minat Mapel & Ekstrakurikuler dengan isolasi nilai per `pembina_id` & `guru_pengampu_id` ([`MinatEkskulController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/MinatEkskulController.php)).
- [x] Penilaian Sikap & Perilaku Santri + batch default ([`SikapPerilakuController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/SikapPerilakuController.php)).
- [x] Rekap Absensi Raport & Prestasi ([`AbsensiPrestasiController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/AbsensiPrestasiController.php)).
- [x] Catatan Asatidz & Tanggapan Orang Tua ([`CatatanAsatidzController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/CatatanAsatidzController.php)).
- [x] Rekap Daftar Remedial & Export Excel ([`RemedialController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/RemedialController.php)).
- [x] Finalisasi, Kalkulasi Peringkat, Cetak Sampul, Biodata & E-Rapor A4 2 halaman ([`CetakRaportController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/CetakRaportController.php)).
- [x] **Kontrol Status & Buka Draft E-Rapor Per Siswa** (`draft`/`final`/`published` single row, multi-select `status-selected`, dan opsi `only_final` kelas untuk penahanan infaq) (`6a40b8c`).

### 3.4 Modul Tahfidz & Tahsin (Mustawa 1–6)
- [x] Pengaturan Fleksibel Tahfidz & Master Mustawa 1–6 ([`TahfidzPengaturanController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Tahfidz/TahfidzPengaturanController.php)).
- [x] Manajemen Halaqah Banin/Banat, Penempatan Santri, Profil Hafalan & Impor Sheet ([`TahfidzHalaqahController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Tahfidz/TahfidzHalaqahController.php)).
- [x] Mutaba'ah Setoran Harian (Ziyadah, Dauriyyah, Itqoniyyah) ([`TahfidzSetoranController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Tahfidz/TahfidzSetoranController.php)).
- [x] Absensi Halaqah metode *Negative Attendance*, Impor Template & Sinkron ke Raport Tahfidz ([`TahfidzAbsensiController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Tahfidz/TahfidzAbsensiController.php)).
- [x] Penilaian Mustawa 1 (Tahsin), Mustawa 2–6 (Tasmi' & Munaqosyah Juz) & Impor Penilaian ([`TahfidzPenilaianController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Tahfidz/TahfidzPenilaianController.php)).
- [x] Ujian & Sertifikasi PTM (3 Juz) / PAM (6 Juz) ([`TahfidzSertifikasiController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Tahfidz/TahfidzSertifikasiController.php)).
- [x] Cetak E-Rapor Tahfidz & Sertifikat Juz + kontrol `draft`/`final`/`published` per santri ([`TahfidzCetakController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Tahfidz/TahfidzCetakController.php)).

### 3.5 Modul Jurnal KBM & Divisi Kesehatan (UKS)
- [x] Jurnal Pembelajaran (materi diajarkan, rencana pertemuan berikutnya, validasi bentrok slot JP) & Absensi KBM metode *Negative Attendance* ([`KbmJurnalController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Kbm/KbmJurnalController.php)).
- [x] Rekap Absensi Pengampu (per pertemuan `ptm`), Wali Kelas, & Admin (satuan hari) + sinkronisasi ke E-Rapor ([`KbmRekapAbsensiController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Kbm/KbmRekapAbsensiController.php), [`KbmAbsensiService.php`](file:///D:/Project/mafatih/akademik/app/Services/Kbm/KbmAbsensiService.php)).
- [x] Unit Kesehatan Santri (UKS) & alur verifikasi 2 arah laporan sakit kelas (`pending`/`approved`/`rejected`) ([`KesehatanController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Kesehatan/KesehatanController.php), [`KesehatanService.php`](file:///D:/Project/mafatih/akademik/app/Services/Kesehatan/KesehatanService.php)).
- [x] **Modul Catatan Pelanggaran & Perizinan Asrama** (`pesantren.pelanggaran`): master tata tertib & poin, pencatatan kasus, progres pembinaan, perizinan keluar/pulang dengan deteksi terlambat otomatis, dan ekspor Excel ([`PelanggaranPerizinanController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Pesantren/PelanggaranPerizinanController.php), [`Pelanggaran/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Pesantren/Pelanggaran/Index.jsx)).
- [x] **Modul Absensi Santri Harian** (`pesantren.absensi`): *Negative Attendance* shalat wajib & kegiatan asrama, deteksi otomatis sakit UKS & izin keluar/pulang, rekap bulanan/semester, dan ekspor Excel ([`AbsensiHarianController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Pesantren/AbsensiHarianController.php), [`AbsensiHarian/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Pesantren/AbsensiHarian/Index.jsx)).

- [x] **Modul Koordinasi Sarpras** (`pesantren.sarpras` & `pesantren.sarpras.manage`, role khusus `sarpras`): master lokasi & inventaris aset, tiket laporan kerusakan beserta tindak lanjut perbaikan, peminjaman alat/permintaan kebutuhan dengan deteksi keterlambatan, dan ekspor Excel ([`SarprasController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Pesantren/SarprasController.php), [`Sarpras/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Pesantren/Sarpras/Index.jsx)).

---

## Fase 4 — Integrasi Antar Sistem & API (*Integration*)

### 4.1 Integrasi yang Sudah Berjalan
- [x] API Read-Only E-Rapor Akademik & Tahfidz untuk BFF `kasa_apps` / Portal Wali (`/api/v1/portal-wali/...`) dengan validasi `X-API-KEY` + HMAC-SHA256 atau Sanctum ([`routes/api.php`](file:///D:/Project/mafatih/akademik/routes/api.php), [`EnsurePortalWaliApiAuthorized.php`](file:///D:/Project/mafatih/akademik/app/Http/Middleware/EnsurePortalWaliApiAuthorized.php)).
- [x] Impor data santri dari koneksi database `kantin` (`kasa_apps`) via UI maupun CLI `php artisan santri:import-kantin` ([`KasaAppsImportService.php`](file:///D:/Project/mafatih/akademik/app/Services/Kantin/KasaAppsImportService.php), [`ImportSantriFromKantinCommand.php`](file:///D:/Project/mafatih/akademik/app/Console/Commands/ImportSantriFromKantinCommand.php)).

### 4.2 Integrasi yang Belum Dikerjakan
- [ ] **Push Sync Otomatis Santri (`akademik` → `kasa_apps`)**: pembuatan `SyncSantriToKantinJob` + event/tombol sinkronisasi manual untuk mendorong penambahan/perubahan/kenaikan kelas santri ke endpoint internal `kasa_apps` (sesuai ADR-001).
- [ ] *(Opsional / Sesuai Kebutuhan Portal Wali)* Endpoint API Portal Wali untuk ringkasan Absensi/Izin/Pelanggaran/Kesehatan santri apabila modul Manajemen Pesantren sudah selesai dan ingin ditampilkan ke orang tua.

---

## Fase 5 — Pengujian & Verifikasi (*Testing & Verification*)

### 5.1 Test Suite yang Sudah Ada & Lulus (86 Tests / 1.622 Assertions)
- [x] [`AuthAndRbacTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/AuthAndRbacTest.php) & [`SubfolderDeploymentAndApiSecurityTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/SubfolderDeploymentAndApiSecurityTest.php)
- [x] [`RaportSchemaAndSeederTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/RaportSchemaAndSeederTest.php) & [`MasterDataStage3ATest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/MasterDataStage3ATest.php)
- [x] [`KurikulumTransitionAndKenaikanKelasTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/KurikulumTransitionAndKenaikanKelasTest.php)
- [x] [`RaporModuleStage5Test.php`](file:///D:/Project/mafatih/akademik/tests/Feature/RaporModuleStage5Test.php) & [`PortalWaliRaportApiTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/PortalWaliRaportApiTest.php)
- [x] [`TahfidzSchemaAndSeederTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/TahfidzSchemaAndSeederTest.php), [`TahfidzStage2Test.php`](file:///D:/Project/mafatih/akademik/tests/Feature/TahfidzStage2Test.php), [`TahfidzStage3Test.php`](file:///D:/Project/mafatih/akademik/tests/Feature/TahfidzStage3Test.php), [`TahfidzStage3BTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/TahfidzStage3BTest.php), [`TahfidzStage4Test.php`](file:///D:/Project/mafatih/akademik/tests/Feature/TahfidzStage4Test.php), [`TahfidzStage5Test.php`](file:///D:/Project/mafatih/akademik/tests/Feature/TahfidzStage5Test.php), [`TahfidzRegressionAndRateLimitTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/TahfidzRegressionAndRateLimitTest.php)
- [x] [`KbmJurnalAndKesehatanTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/KbmJurnalAndKesehatanTest.php)
- [x] [`PelanggaranAndPerizinanTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/PelanggaranAndPerizinanTest.php)
- [x] [`AbsensiHarianPesantrenTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/AbsensiHarianPesantrenTest.php)

### 5.2 Pengujian yang Belum Ada (Menunggu Fitur Terkait)
- [x] [`SarprasTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/SarprasTest.php) & [`ActivePeriodLockTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/ActivePeriodLockTest.php)
- [ ] Feature test untuk **Push Sync Santri** (`SyncSantriToKantinJob` dengan `Http::fake()`).
- [ ] Uji UAT (*User Acceptance Test*) end-to-end dengan data riil MySQL sebelum pergantian semester / pelaporan resmi.

---

## Fase 6 — Deployment & Pemeliharaan (*Deployment & Maintenance*)

### 6.1 Kesiapan Deploy Inti
- [x] Konfigurasi environment & subfolder Apache (`.env.example`, `.env.apache.example`, `.htaccess`, script `npm run build:akademik`).
- [x] Dokumentasi pengguna & operator ([`PANDUAN_AKADEMIK_DAN_ERAPOR.md`](file:///D:/Project/mafatih/akademik/docs/PANDUAN_AKADEMIK_DAN_ERAPOR.md), [`INSTRUKSI_RESMI_PENGISIAN_ERAPOR.md`](file:///D:/Project/mafatih/akademik/docs/INSTRUKSI_RESMI_PENGISIAN_ERAPOR.md), [`PANDUAN_DEPLOY_APACHE.md`](file:///D:/Project/mafatih/akademik/docs/PANDUAN_DEPLOY_APACHE.md)).

### 6.2 Aktivitas Rilis Berikutnya
- [ ] Pembaruan panduan operasional untuk modul Tahfidz, Jurnal KBM, Kesehatan, Kenaikan Kelas Massal, dan Kontrol Draft E-Rapor.
- [ ] Eksekusi migrasi & `npm run build` / `build:akademik` pada server produksi setiap kali modul Manajemen Pesantren atau Push Sync diselesaikan.

---

## Prioritas Eksekusi Sisa Pekerjaan (Rekomendasi Urutan)

1. **Prioritas Berikutnya (Fasilitas)**: Implementasi **Koordinasi Sarpras** (`pesantren.sarpras`).
2. **Prioritas Lintas Sistem**: Implementasi **Push Sync Santri (`SyncSantriToKantinJob`)** ke `kasa_apps` setelah Fase 0 integrasi BWA/kantin disepakati.
