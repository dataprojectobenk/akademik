# Rencana Implementasi: Kontrol Status & Buka Draft E-Rapor Akademik Per Siswa (Penahanan Akses Infaq)

- **Tanggal**: 2026-12-25
- **Proyek**: `D:\Project\mafatih\akademik`
- **Status**: Selesai Diimplementasikan

---

## 1. Tujuan & Ruang Lingkup

Menambahkan fitur pengelolaan status raport akademik **per siswa** (khususnya **Buka Draft / Tahan** dan **Publikasikan**) pada halaman **Finalisasi & Cetak E-Rapor** (`/rapor/cetak`), sehingga siswa yang belum menunaikan infaq dapat ditahan pada status `draft` dan otomatis **tidak dapat melihat E-Rapornya di Portal Wali**, sementara siswa lain di kelas yang sama tetap dapat mengakses raportnya (`published`).

### Cakupan Fitur
1. **Aksi Status Per Siswa (Single Row)**:
   - Setiap baris santri pada halaman `/rapor/cetak` memiliki kontrol status langsung:
     - **Final** (mengubah `draft` → `final`).
     - **Publish** (mengubah `draft` / `final` → `published`, langsung membuka akses Portal Wali untuk santri tersebut).
     - **Buka Draft** (mengubah `published` / `final` → `draft`, langsung menahan/menutup akses Portal Wali untuk santri tersebut tanpa menghapus nilai maupun peringkat kelas).
2. **Aksi Massal Santri Terpilih (Checkbox Multi-Select)**:
   - Memungkinkan admin/petugas mencentang beberapa santri sekaligus lalu menjalankan **Buka Draft Terpilih**, **Finalisasi Terpilih**, atau **Publikasikan Terpilih** dalam satu klik.
3. **Perlindungan Aksi Batch Kelas (`Publikasikan Kelas` / `Buka Draft Kelas`)**:
   - Menambahkan modal konfirmasi untuk aksi batch kelas agar tidak tidak sengaja menimpa status santri yang sengaja ditahan.
   - Pada aksi **Publikasikan Kelas**, menyediakan opsi:
     - *Publikasikan hanya yang berstatus `Final`* (rekomendasi, menjaga santri yang ditahan di `draft` tetap tertahan).
     - *Publikasikan seluruh santri kelas ini*.
4. **Filter Cepat, Pencarian, & Ringkasan Status**:
   - Strip ringkasan status kelas (`Total Santri`, `Draft / Ditahan`, `Final`, `Published`).
   - Filter cepat berdasarkan status (`Semua`, `Draft`, `Final`, `Published`) serta input pencarian nama/NIS santri agar petugas mudah menemukan santri yang sedang ditahan lalu membukanya saat infaq sudah lunas.
5. **Hak Akses Fleksibel (Opsional / Rekomendasi)**:
   - Menambahkan izin granular `rapor.publish` (*Publikasi & Buka Draft E-Rapor*) di `PermissionCatalog` (default aktif untuk `super_admin`, dapat dicentang ke peran lain seperti Staf TU/Keuangan/Wali Kelas melalui menu **Jabatan & Hak Akses** bila diperlukan).
6. **Jaminan Keamanan Portal Wali**:
   - Memastikan `PortalWaliRaportController` tetap hanya mengembalikan raport berstatus `published`, sehingga santri yang dikembalikan ke `draft` langsung terblokir dari endpoint `/api/v1/portal-wali/santri/{nis}/semesters` dan `/api/v1/portal-wali/santri/{nis}/raport` (tanpa perlu perubahan di `kasa_apps` maupun `portal_wali`).

---

## 2. Kebutuhan Sistem & Dependensi

- **Stack**: Laravel 13 (PHP 8.3), Inertia v3 + React, Tailwind CSS, PHPUnit.
- **Database**: Tidak memerlukan migrasi tabel baru karena kolom `raports.status` (`draft | final | published`), `finalized_at`, `wali_kelas_nama_snapshot`, dan `updated_by` sudah tersedia di tabel `raports`.
- **Komponen Existing yang Dimanfaatkan**:
  - `App\Http\Controllers\Rapor\CetakRaportController` (sudah memiliki route `PATCH /rapor/cetak/santri/{raport}/status`).
  - `App\Http\Controllers\Api\PortalWaliRaportController` (sudah memfilter `where('status', 'published')`).
  - `resources/js/Components/ModalDialog.jsx` (konfirmasi aksi batch kelas).
  - Pola UI responsif & badge status dari `resources/js/Pages/Tahfidz/Cetak/Index.jsx`.

---

## 3. Rancangan Teknis / Arsitektur & Struktur Berkas

### A. Backend (Routes, Controller, & Permissions)
1. **`app/Support/PermissionCatalog.php`**:
   - Menambahkan permission `rapor.publish` (*Publikasi & Buka Draft E-Rapor*) pada grup `Akademik & E-Rapor`, dan menyertakannya secara default untuk role `super_admin`.
2. **`routes/web.php`**:
   - Mempertahankan route `PATCH /rapor/cetak/santri/{raport}/status` (`rapor.cetak.santri.status`).
   - Menambahkan route batch selektif `PATCH /rapor/cetak/{kelas}/status-selected` (`rapor.cetak.status-selected`) untuk memperbarui status daftar `raport_ids` yang dicentang.
3. **`app/Http/Controllers/Rapor/CetakRaportController.php`**:
   - Menyediakan prop `canPublishOrReopen` (`$user->isSuperAdmin() || $user->hasPermission('rapor.publish')`) dan `statusSummary` (`total`, `draft`, `final`, `published`) ke `Rapor/Cetak/Index`.
   - Memperbarui otorisasi `updateKelasStatus()`, `updateSingleStatus()`, dan `updateSelectedStatus()`:
     - Status `final`: dapat dilakukan oleh Wali Kelas pengampu atau admin/pemilik izin.
     - Status `published` dan `draft` (*Buka Draft*): memerlukan `canPublishOrReopen` (`super_admin` atau permission `rapor.publish`).
   - Memperbarui `updateKelasStatus()` agar menerima parameter opsional `only_final` (boolean): jika `status === 'published'` dan `only_final === true`, hanya raport berstatus `final` yang dipublikasikan sehingga raport yang sengaja ditahan di `draft` tidak ikut terbuka.
   - Memperbarui `updateSingleStatus()`:
     - Tidak menghapus nilai/peringkat saat diubah ke `draft`.
     - Mengembalikan flash message informatif yang memuat nama santri dan efek ke Portal Wali (mis. *"Raport Ahmad berhasil dikembalikan ke draft (ditahan dari Portal Wali)."*).
   - Menambahkan `updateSelectedStatus(Request $request, Kelas $kelas)`:
     - Validasi `semester_id`, `status` (`draft|final|published`), dan `raport_ids` (array integer yang wajib milik `$kelas->id` dan `$semester->id`).
     - Memperbarui hanya raport terpilih secara atomik, menjaga status santri lainnya tidak berubah.

### B. Frontend (`resources/js/Pages/Rapor/Cetak/Index.jsx`)
- **Ringkasan Status Kelas (KPI Strip 4 kolom)**: `Total Santri`, `Draft (Ditahan)`, `Final`, `Published`.
- **Toolbar Filter & Pencarian Per Santri**:
  - Tab/pill filter status: `Semua`, `Draft`, `Final`, `Published`.
  - Input pencarian cepat berdasarkan Nama / NIS.
- **Bar Aksi Multi-Pilih (muncul saat ada santri dicentang)**:
  - Menampilkan jumlah santri terpilih + tombol `Finalisasi Terpilih`, `Publikasikan Terpilih`, `Buka Draft Terpilih`, dan `Batal Pilih`.
- **Tabel Desktop (`>= md`) & Kartu Mobile (`< md`)**:
  - Checkbox pilih per baris + checkbox *Pilih Semua* (berlaku pada baris yang sedang tampil sesuai filter).
  - Kolom/aksi status per santri (konsisten dengan `Tahfidz/Cetak/Index.jsx`):
    - Jika `status === 'draft'` & `canManageKelas`: tombol `Final`.
    - Jika `status !== 'published'` & `canPublishOrReopen`: tombol `Publish`.
    - Jika `status !== 'draft'` & `canPublishOrReopen`: tombol `Buka Draft` (dengan highlight visual jelas bahwa raport akan ditahan dari Portal Wali).
  - Tetap mempertahankan tombol `Sampul`, `Cetak Raport`, dan `Biodata`.
- **Modal Konfirmasi Batch Kelas (`ModalDialog`)**:
  - Konfirmasi sebelum `Publikasikan Kelas` (dengan pilihan *Hanya yang berstatus Final* jika terdeteksi ada santri berstatus `draft`, atau *Semua Santri Kelas Ini*) dan sebelum `Buka Draft Kelas`.

### C. Pengujian (`tests/Feature/RaporModuleStage5Test.php`)
- Pengujian perubahan status per siswa (`published` → `draft` dan `draft` → `published`) oleh Super Admin & pengguna berizin `rapor.publish`.
- Pengujian penolakan (`403`) bila Wali Kelas tanpa `rapor.publish` mencoba `draft` / `published` per siswa atau batch.
- Pengujian `updateSelectedStatus` (hanya `raport_ids` milik kelas & semester terpilih yang berubah; siswa lain tetap).
- Pengujian `updateKelasStatus` dengan `only_final = true` memastikan siswa yang ditahan di `draft` tetap `draft` saat kelas dipublikasikan.
- Pengujian integrasi API Portal Wali (`PortalWaliRaportController`): siswa berstatus `published` tetap bisa mengakses raportnya, sedangkan siswa yang dikembalikan ke `draft` di kelas yang sama langsung tertahan (`404` di `/raport` dan semester tidak muncul di `/semesters`), lalu kembali dapat diakses setelah diubah kembali ke `published`.

---

## 4. Tahapan Eksekusi Bertahap

- [x] **Fase 1 — Hak Akses & Endpoint Backend**
  - Tambah permission `rapor.publish` di `app/Support/PermissionCatalog.php` (default untuk `super_admin`).
  - Tambah route `PATCH /rapor/cetak/{kelas}/status-selected` di `routes/web.php`.
  - Perbarui `CetakRaportController` (`index`, `updateKelasStatus`, `updateSingleStatus`, `updateSelectedStatus`).
- [x] **Fase 2 — Antarmuka Cetak E-Rapor Per Siswa**
  - Perbarui `resources/js/Pages/Rapor/Cetak/Index.jsx` dengan KPI status, filter status + pencarian santri, checkbox multi-pilih, tombol status per siswa (`Final`, `Publish`, `Buka Draft`), tampilan kartu mobile + tabel desktop, serta modal konfirmasi batch kelas (dengan opsi *Hanya Final*).
- [x] **Fase 3 — Pengujian Otomatis & Validasi End-to-End**
  - Tambahkan feature test lengkap di `tests/Feature/RaporModuleStage5Test.php` termasuk verifikasi isolasi akses Portal Wali untuk santri yang ditahan di `draft` vs santri `published`.
- [x] **Fase 4 — Kualitas Kode & Build Produksi**
  - Jalankan `php vendor/bin/pint --dirty --format agent`.
  - Jalankan `npm run build`.
  - Jalankan `php artisan test --compact` dan pastikan seluruh suite lulus tanpa regresi.

---

## 5. Analisis Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Admin mengklik `Publikasikan` tingkat kelas dan tidak sengaja membuka raport santri yang sedang ditahan di `draft` | Santri yang belum melunasi infaq dapat melihat raport di Portal Wali | Tambahkan modal konfirmasi + opsi default *Publikasikan hanya yang berstatus Final* ketika masih ada santri berstatus `draft` di kelas tersebut |
| Wali kelas tanpa wewenang keuangan membuka/menutup publikasi raport secara sepihak | Pelanggaran SOP penahanan raport berbasis infaq | Batasi aksi `draft` (Buka Draft) dan `published` hanya untuk `super_admin` atau peran yang secara eksplisit diberi izin `rapor.publish` di menu Jabatan & Hak Akses |
| ID raport lintas kelas/semester disisipkan pada aksi batch terpilih | Perubahan status santri kelas lain yang tidak berwenang | Validasi ketat `where('kelas_id', $kelas->id)->where('semester_id', $semester->id)` pada query `updateSelectedStatus` |
| Semester sudah dikunci (`is_locked = true`) | Status raport tidak seharusnya berubah pada arsip periode lama | Pertahankan guard `$semester->is_locked` pada seluruh endpoint mutasi status (single, selected, dan batch kelas) |
