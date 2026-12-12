# Architecture Decision Record (ADR) & Blueprint — Aplikasi Akademik Pesantren Mafatih

> **Status**: Disetujui (Locked)  
> **Tanggal**: 11 Desember 2026  
> **Tujuan Dokumen**: Menjadi acuan tunggal (*single source of context*) agar pengembangan dapat dilanjutkan di direktori/perangkat mana pun tanpa mengulang analisis dari awal.

---

## 1. Profil Proyek & Tech Stack (Sudah Terinisialisasi)

- **Nama Aplikasi**: Sistem Informasi Akademik Pesantren Mafatih (`Akademik Pesantren Mafatih`)
- **Peran Pengembangan**: System Analyst, Software Engineering, Database Analyst, UI/UX Designer
- **Stack Terpasang**:
  - **Backend**: Laravel `13.46.0` (PHP `8.3`), `inertiajs/inertia-laravel` `3.8.0`
  - **Frontend**: React `19.3.1`, `@inertiajs/react` `3.11.0`, Vite `8.4.2`, `@vitejs/plugin-react` `6.3.1`
  - **Styling**: Tailwind CSS `v4` (`@tailwindcss/vite`)
- **Status Inisiasi**:
  - Middleware `HandleInertiaRequests` sudah terdaftar di `bootstrap/app.php` (shared props: `appName`, `auth.user`, `flash`).
  - Root template `resources/views/app.blade.php`, entrypoint `resources/js/app.jsx`, dan halaman awal `resources/js/Pages/Welcome.jsx` sudah aktif.
  - Verifikasi awal lulus: `npm run build` dan `php artisan test` (2/2 passed).

---

## 2. Keputusan Arsitektur Utama (Locked Decisions)

### ADR-001: Integrasi dengan Aplikasi Kantin (`kasa_apps`) — Opsi A (Master-Slave via REST API + Queue)
- **Keputusan**: Menggunakan arsitektur **Master-Slave terpisah (Loosely Coupled)** melalui REST API internal dan Laravel Queue Job.
- **Kepemilikan Data (Single Source of Truth)**:
  - **Sistem Akademik (Master)**: `nis` (kunci bisnis unik), `nisn`, `nama`, `jenis_kelamin`, `ttl`, `jenjang` (Wustha/Ulya), `tingkat_kelas`, `kelas_aktif`, `asrama/kamar`, `status_santri` (Aktif, Cuti, Lulus, Pindah/Boyong), serta data `wali_santri` dan relasinya.
  - **Aplikasi Kantin (`kasa_apps`, Master Dompet/POS)**: `rfid_tag`, `saldo`, `pin`, `limit_trx`, `total_trx`, `transaksis`, `detail_transaksis`, `topup_histories`, `produks`, `pembelians`.
- **Aturan Proteksi Data Finansial**:
  - Sinkronisasi dari Akademik ke Kantin **HANYA** memperbarui `nama`, `tingkat_kelas`, dan status aktif/soft-delete berdasarkan `nis`.
  - Sinkronisasi **DILARANG** menyentuh atau menimpa `saldo`, `rfid_tag`, `pin`, atau `limit_trx` di database kantin.
- **Alur Dua Arah**:
  1. **Akademik → Kantin (Push Sync)**: Event saat create/update/mutasi/kenaikan kelas santri memicu `SyncSantriToKantinJob` (dengan retry, backoff, dan log sinkronisasi), ditambah fitur tombol manual *"Sinkronkan ke Kantin"* untuk Admin.
  2. **Kantin → Akademik (Pull on-demand / BFF)**: Saat Wali Santri membuka tab/ringkasan Kantin di Portal Wali Santri, backend Laravel Akademik memanggil API internal `kasa_apps` (*server-to-server*, token tidak pernah diekspos ke browser React) dengan *graceful fallback* jika layanan kantin sedang tidak tersedia.

### ADR-002: Database Terpisah
- **Keputusan**: Sistem Akademik menggunakan **database MySQL terpisah** (rekomendasi nama: `db_akademik_mafatih`) dan tidak berbagi skema langsung dengan database `kasa_apps`.
- **Catatan Migrasi Awal**: Saat inisiasi awal masih memakai SQLite (`database/database.sqlite`). Pada tahap pembuatan ERD & migrasi inti, `.env` akan dialihkan ke MySQL (`DB_CONNECTION=mysql`, `DB_DATABASE=db_akademik_mafatih`).

### ADR-003: Struktur Jenjang Pendidikan — Wustha & Ulya
- **Keputusan**: Cakupan jenjang akademik Pesantren Mafatih terdiri dari 2 marhalah/jenjang:
  1. **Wustha** (setingkat SMP/MTs): Tingkat `7`, `8`, `9` (atau Tingkat 1–3 Wustha, dipetakan konsisten dengan `tingkat_kelas` integer untuk kompatibilitas `kasa_apps`).
  2. **Ulya** (setingkat SMA/MA): Tingkat `10`, `11`, `12` (atau Tingkat 1–3 Ulya, dipetakan konsisten dengan `tingkat_kelas` integer).
- **Pemetaan ke `kasa_apps`**: Kolom `santris.tingkat_kelas` di `kasa_apps` bertipe `tinyInteger`, sehingga angka tingkat (`7, 8, 9, 10, 11, 12`) dapat langsung disinkronkan tanpa mengubah tipe data eksisting di kantin.

### ADR-004: Model Autentikasi Internal (`username`) & Pemisahan Proyek `portal-wali`
- **Keputusan Internal (Staf/Asatidz)**: Pengguna internal (`super_admin`, `mudir`, `wali_kelas`, `ustadz`, `musyrif`) disimpan dalam 1 tabel `users` gabungan profil Asatidz menggunakan **`username` (tanpa `email`)** dan `password`. Pada tahap awal, `username` & `password` boleh `NULL` untuk asatidz yang belum diberi akses login.
- **Keputusan Portal Wali Santri (Proyek Terpisah `../portal-wali`)**: Portal Wali Santri sudah dibangun pada proyek React terpisah di folder sibling (`../portal-wali`) yang terhubung langsung ke `kasa_apps` (`/santri/login`). Aplikasi `akademik` **tidak** membuat ulang UI/login Portal Wali Santri, melainkan nanti hanya menyediakan **API read-only hasil e-rapor online** (Tahap 5) agar bisa ditampilkan di `portal-wali`.

---

## 3. Kontrak Integrasi Teknis (`akademik` ↔ `kasa_apps`)

### Prasyarat di `kasa_apps` (Perubahan Minimal & Aman)
1. Tambahkan migrasi untuk memastikan `santris.nis` memiliki index **`UNIQUE`** (sebelumnya `nullable()` tanpa unique constraint).
2. Tambahkan grup endpoint internal dengan middleware `CheckApiKey` + verifikasi HMAC signature (`X-API-KEY`, `X-SIGNATURE`, `X-TIMESTAMP`):
   - `POST /api/v1/internal/santri/sync` — single/bulk upsert (`nis`, `nama`, `tingkat_kelas`, `is_active`).
   - `POST /api/v1/internal/santri/verify-login` — verifikasi `nis` + `password` Portal Wali Santri terhadap tabel `santris` milik `kasa_apps`.
   - `GET /api/v1/internal/santri/{nis}/summary` — ringkasan `saldo`, `limit_trx`, `belanja_hari_ini`, `sisa_limit_hari_ini`.
   - `GET /api/v1/internal/santri/{nis}/mutasi` — riwayat transaksi belanja & top-up (mendukung filter `bulan`, `tahun`, `limit`).
   - `PATCH /api/v1/internal/santri/{nis}/limit` — pembaruan `limit_trx` harian oleh Wali Santri.

### Variabel Lingkungan yang Disiapkan di `.env` Akademik (Placeholder)
```env
KANTIN_API_BASE_URL=http://localhost:8001/api/v1/internal
KANTIN_API_KEY=your-shared-api-key
KANTIN_API_SECRET=your-hmac-secret
KANTIN_API_TIMEOUT=5
```

---

## 4. Peta Peran (RBAC) & Modul Inti

### Peran Pengguna
1. **Super Admin / Tata Usaha (TU)**: Pengelolaan master data, tahun ajaran, rombel/kelas, santri, wali, asatidz, sinkronisasi kantin, dan pengaturan sistem.
2. **Mudir / Pimpinan Pesantren**: Dashboard eksekutif, monitoring presensi, tahfidz, kedisiplinan, dan rekap akademik Wustha & Ulya.
3. **Ustadz / Pengajar & Wali Kelas**: Input presensi KBM, nilai ujian/tugas, catatan sikap, dan validasi e-rapor.
4. **Musyrif Asrama / Muhaffizh**: Input setoran tahfidz/muraja'ah, presensi halaqah/ibadah, dan perizinan/kedisiplinan asrama.
5. **Wali Santri**: Portal *mobile-first* untuk memantau seluruh anak (Akademik, Tahfidz, Presensi/Izin, serta Saldo/Mutasi/Limit Kantin).

### Roadmap Tahapan Pengembangan
- [x] **Tahap 0 — Inisiasi Proyek**: Laravel 13 + React 19 + Inertia + Tailwind CSS v4.
- [x] **Tahap 1 — ERD, Migrasi MySQL & Seeder**: Pengaturan Lembaga, Tahun Ajaran, Semester, Users/Asatidz (berbasis `username`), Kelas/Rombel (Wustha/Ulya), Mata Pelajaran, Santri & Biodata Orang Tua, Ekskul, Indikator Sikap/Perilaku, dan Transaksi E-Rapor (`17` tabel termasuk `users` di [01-database-schema-raport.md](file:///D:/Project/mafatih/akademik/.plan/01-database-schema-raport.md)).
- [x] **Tahap 2 — Autentikasi, RBAC, Deteksi Subfolder Apache & Keamanan API**: Login internal (`username` tanpa `email`), RBAC middleware (`role`), layout **Zenith UI** (`Login.jsx`, `Dashboard.jsx`, `ZenithShell.jsx`), auto-deteksi subfolder `/akademik` (`EnvironmentPathResolver`, `vite.config.js`, `.htaccess`, `.env.apache.example`), rate limiting berlapis (`login`, `api`, `api-sensitive`), serta Sanctum token kadaluarsa 1 hari + auto-prune.
- [ ] **Tahap 3 — Modul Master Data & Integrasi Kantin (`kasa_apps`)**: CRUD Santri/Wali/Kelas/Asatidz, kenaikan kelas, endpoint internal `kasa_apps`, `SyncSantriToKantinJob`, dan tab Kantin di Portal Wali.
- [ ] **Tahap 4 — Modul Operasional Harian**: Presensi KBM/Halaqah, Perizinan Pulang/Sakit, dan Tahfidz/Mutaba'ah.
- [ ] **Tahap 5 — Modul Penilaian & E-Rapor**: Bobot penilaian Wustha & Ulya, input nilai, rekap peringkat, dan cetak e-rapor PDF.

---

## 5. Checklist Setelah Memindahkan Folder Proyek

Saat folder proyek dipindahkan ke lokasi baru, lakukan pengecekan singkat berikut:
1. Pastikan `composer.json`, `package.json`, `.env`, dan folder `.plan/` ikut terbawa.
2. Jalankan `php artisan config:clear` jika path absolut berubah.
3. Sesuaikan koneksi MySQL di `.env` (`DB_CONNECTION=mysql`, `DB_DATABASE=db_akademik_mafatih`, `DB_USERNAME`, `DB_PASSWORD`).
4. Sesuaikan `KANTIN_API_BASE_URL` di `.env` bila lokasi/port `kasa_apps` berubah.
5. Di sesi berikutnya, cukup instruksikan: *"Baca `.plan/00-architecture-decisions.md` lalu lanjutkan ke Tahap 1 (ERD & Migrasi MySQL)"*.
