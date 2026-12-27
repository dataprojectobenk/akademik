# Panduan Lengkap Penggunaan Aplikasi — Peran PJ Tahfidz (Koordinator Tahfidz)

Dokumen ini adalah panduan operasional rinci untuk peran **PJ Tahfidz (`pj_tahfidz`)** pada Sistem Informasi Manajemen & Akademik **Ma'had Mafatih**. Sebagai koordinator program Al-Qur'an, **PJ Tahfidz** bertugas mengatur kebijakan penilaian & sesi halaqah, mengelola kelompok Mustawa & Halaqah (termasuk impor massal Excel), memantau progres seluruh halaqah, mengimpor rekap kehadiran & penilaian Mustawa bila diperlukan, meninjau sertifikasi PTM/PAM, serta memfinalisasi, menerbitkan (*publish*) ke Portal Wali, dan mencetak E-Rapor serta Sertifikat Tahfidz.

> [!NOTE]
> **Video Demo Penggunaan Peran PJ Tahfidz (`doc/video/`):**
> - **Video Demo Lengkap (`pj_tahfidz` — Ust. Koordinator Tahfidz):** [05-demo-pj-tahfidz.mp4](video/05-demo-pj-tahfidz.mp4)

---

## Daftar Isi

1. [Cakupan Hak Akses & Tugas Utama PJ Tahfidz](#1-cakupan-hak-akses--tugas-utama-pj-tahfidz)
2. [Masuk ke Sistem & Mengenal Beranda PJ Tahfidz](#2-masuk-ke-sistem--mengenal-beranda-pj-tahfidz)
3. [Memantau Progress Rapot Tahfidz & Tahsin Lintas Halaqah](#3-memantau-progress-rapot-tahfidz--tahsin-lintas-halaqah)
4. [Mustawa & Halaqah (+ Penempatan Anggota & Impor Excel Halaqah)](#4-mustawa--halaqah--penempatan-anggota--impor-excel-halaqah)
5. [Pengaturan Modul Tahfidz & Tahsin](#5-pengaturan-modul-tahfidz--tahsin)
6. [Setoran & Kehadiran Lintas Halaqah (+ Template & Impor Kehadiran)](#6-setoran--kehadiran-lintas-halaqah--template--impor-kehadiran)
7. [Penilaian Mustawa — Mode Monitoring & Impor Excel](#7-penilaian-mustawa--mode-monitoring--impor-excel)
8. [Monitoring Ujian PTM, PAM & Sertifikat](#8-monitoring-ujian-ptm-pam--sertifikat)
9. [Finalisasi, Publikasi Portal Wali, Buka Draft, & Cetak Raport Tahfidz](#9-finalisasi-publikasi-portal-wali-buka-draft--cetak-raport-tahfidz)
10. [Data Santri & Ringkasan Fitur Ekspor / Impor PJ Tahfidz](#10-data-santri--ringkasan-fitur-ekspor--impor-pj-tahfidz)

---

## 1. Cakupan Hak Akses & Tugas Utama PJ Tahfidz

Akun **PJ Tahfidz (`pj_tahfidz`)** memiliki visibilitas **lintas seluruh halaqah aktif** pada semester berjalan (`tahfidz.progress`, `tahfidz.halaqah.manage`, `tahfidz.setoran`, `tahfidz.nilai`, `tahfidz.cetak`, dan akses baca `santri.view`).

### Menu yang Tersedia di Sidebar:
1. **Ringkasan:** Beranda (`/dashboard`)
2. **Tahfidz & Tahsin:**
   - Progress Rapot Tahfidz (`/tahfidz/progress`)
   - Mustawa & Halaqah (`/tahfidz/halaqah`)
   - Pengaturan Tahfidz (`/tahfidz/pengaturan`)
   - Setoran & Kehadiran (`/tahfidz/setoran`)
   - Penilaian Mustawa (`/tahfidz/penilaian`)
   - PTM, PAM & Sertifikat (`/tahfidz/sertifikasi`)
   - Cetak Raport Tahfidz (`/tahfidz/cetak`)
3. **Master & Kurikulum:**
   - Data Santri & Biodata (`/santri`) — *lihat saja (read-only)*

> [!IMPORTANT]
> **Perbedaan Pengisian Nilai:** Di halaman **Penilaian Mustawa** (`/tahfidz/penilaian`), **PJ Tahfidz** berada pada **Mode Monitoring & Impor** (input nilai manual di web khusus oleh masing-masing Muhaffizh/Pengampu Tahfidz; PJ memantau atau mengunggah nilai secara massal lewat **Impor Excel**).

---

## 2. Masuk ke Sistem & Mengenal Beranda PJ Tahfidz

### 2.1 Masuk ke Sistem (`/login`)

1. Buka halaman masuk aplikasi (`http://127.0.0.1:8000/login`).
2. Masukkan **Username** (`pj_tahfidz`) dan **Kata Sandi**, lalu klik **Masuk ke Sistem**.

![Halaman Login Akun PJ Tahfidz](gambar/pj-tahfidz/01-login-pj-tahfidz.png)

### 2.2 Beranda PJ Tahfidz (`/dashboard`)

Beranda menyajikan ringkasan eksekutif program Tahfidz pada semester aktif:
- **Header:** badge **`PJ Tahfidz`**, periode aktif (`Ganjil · 2025 - 2026`), dan tombol utama **Progress Rapot Tahfidz →**.
- **4 Kartu KPI:** **Halaqah Aktif**, **Santri Tahfidz**, **Setoran Hari Ini**, dan **Raport Final / Terbit** (beserta jumlah sertifikat menunggu terbit).
- **Aktivitas Setoran Halaqah Hari Ini:** menampilkan seluruh kelompok halaqah aktif, nama Muhaffizh/Musyrifah, jumlah santri, dan jumlah setoran hari ini untuk mendeteksi halaqah yang belum input setoran harian.
- **Capaian Penilaian per Mustawa:** progress bar persentase pengisian nilai akhir per jenjang (*Mustawa I Tahsin* hingga *Mustawa VI* & *Khatam*).

![Beranda Awal PJ Tahfidz dengan Ringkasan Setoran Harian dan Capaian per Mustawa](gambar/pj-tahfidz/02-beranda-pj-tahfidz.png)

---

## 3. Memantau Progress Rapot Tahfidz & Tahsin Lintas Halaqah

Menu **Tahfidz & Tahsin → Progress Rapot Tahfidz** (`/tahfidz/progress`) menjadi pusat kontrol koordinator menjelang pembagian raport:

1. **4 Kartu KPI:** total halaqah & santri, persentase keterisian nilai akhir, jumlah raport Final/Terbit vs sisa Draft, serta status sertifikat juz PTM/PAM.
2. **Ringkasan Capaian per Mustawa (Kartu Filter Interaktif):** klik salah satu kartu (misal **Mustawa 1 (Tahsin)**) untuk memfokuskan tabel di bawah hanya pada halaqah Mustawa tersebut; klik **Tampilkan Semua Mustawa** untuk mereset filter.
3. **Tabel Progres Penilaian & Raport per Halaqah:** gunakan pencarian nama halaqah/muhaffizh, filter kelompok (**Banin & Banat**), serta filter status (**Semua Status**, **Belum Mulai**, **Berjalan**, **Siap Final**, **Final / Terbit**). Pada kolom **Aksi**, tersedia tautan cepat menuju **Nilai** dan **Cetak** per halaqah.

![Halaman Progress Rapot Tahfidz dengan Filter Kartu Mustawa dan Status Halaqah](gambar/pj-tahfidz/03-tahfidz-progress.png)

---

## 4. Mustawa & Halaqah (+ Penempatan Anggota & Impor Excel Halaqah)

Menu **Tahfidz & Tahsin → Mustawa & Halaqah** (`/tahfidz/halaqah`) dipakai untuk menyusun kelompok bimbingan pada **Tahun Ajaran Aktif** (`2025 - 2026`). Halaman ini memiliki 3 tab utama:

### 4.1 Tab *Daftar Halaqah* & Tab *Anggota Halaqah*

1. Klik **+ Tambah Halaqah** untuk membuka modal pembuatan kelompok baru.
2. Pilih **Jenjang Mustawa** (contoh: `Mustawa 2 (Tahfizh 1–6 Juz)`), pilih **Kelompok Banin / Banat** (`Banin (Putra)`), isi **Nama Halaqah** (`Halaqah Tahfizh Utsman`), dan pilih **Muhaffizh / Musyrifah Pembimbing** (`Ust. Putra`), lalu klik **Simpan Halaqah**.
3. Gunakan tab **Anggota Halaqah** untuk memasukkan/memindahkan santri ke dalam halaqah serta memperbarui profil hafalan awal santri.

![Daftar Kelompok Halaqah Setelah Menambah Halaqah Tahfizh Utsman](gambar/pj-tahfidz/04-tahfidz-halaqah-daftar.png)

### 4.2 Tab *Impor Data Excel / CSV* (Migrasi Halaqah & Anggota)

Untuk membuat banyak halaqah dan menempatkan puluhan santri sekaligus di awal tahun ajaran:
1. Buka tab **Impor Data Excel / CSV** di `/tahfidz/halaqah`.
2. Klik **Unduh Template (.xlsx)** (`/tahfidz/impor/template`) dan lengkapi kolom data halaqah, NIS santri, serta profil awal sesuai panduan di template.
3. Unggah berkas untuk menjalankan **Pratinjau & Validasi** (`/tahfidz/impor/preview`) guna mengecek baris yang valid maupun bermasalah.
4. Setelah seluruh baris valid, klik **Commit Impor** (`/tahfidz/impor/commit`) untuk menyimpan ke database secara transaksi penuh.

![Tab Impor Data Excel atau CSV pada Menu Mustawa & Halaqah](gambar/pj-tahfidz/05-tahfidz-halaqah-impor.png)

---

## 5. Pengaturan Modul Tahfidz & Tahsin

Buka **Tahfidz & Tahsin → Pengaturan Tahfidz** (`/tahfidz/pengaturan`) untuk mengatur standar penilaian program Al-Qur'an lembaga pada 4 tab konfigurasi:

1. **Penilaian & KKM:** atur KKM default Tahsin & Tahfizh, mode hitung nilai akhir (`Rata-rata Seimbang` atau bobot khusus), bobot **Tasmi' & Munaqosyah** (total wajib `100%`), pembulatan nilai, dan aturan santri kelas 13/khatam.
2. **Absensi & Kehadiran:** atur daftar sesi absensi halaqah (*Ba'da Subuh*, *Dhuha*, *Ba'da Ashar*, *Ba'da Maghrib*, *Ba'da Isya*), apakah status *Terlambat* dihitung hadir, ambang predikat kehadiran (`A/B/C/D`), serta mode periode kehadiran raport (`Semester` atau per bulan).
3. **Cetak & Penandatangan:** atur judul raport Tahsin & Tahfizh, opsi menampilkan rekap setoran, riwayat sertifikat, kehadiran halaqah, dan tanda tangan Mudir / Koordinator Tahfidz.
4. **Master Mustawa:** kelola nama, rentang juz target, dan KKM spesifik tiap Mustawa (M1–M6 & Khatam). Klik **Simpan Pengaturan Tahfidz** setiap selesai mengubah konfigurasi.

![Halaman Pengaturan Modul Tahfidz & Tahsin](gambar/pj-tahfidz/06-tahfidz-pengaturan.png)

---

## 6. Setoran & Kehadiran Lintas Halaqah (+ Template & Impor Kehadiran)

Pada **Tahfidz & Tahsin → Setoran & Kehadiran** (`/tahfidz/setoran`), **PJ Tahfidz** dapat memilih halaqah mana pun pada dropdown atas untuk memantau mutaba'ah setoran harian dan rekap kehadiran bulanan:

1. Pada tab **Setoran Harian**, tinjau riwayat setoran *Ziyadah*, *Dauriyyah*, dan *Itqoniyyah* di seluruh halaqah.
2. Pada tab **Kehadiran Halaqah**, selain meninjau atau menyimpan perubahan rekap bulanan secara langsung, PJ Tahfidz dan Admin memiliki tombol **Impor Excel** untuk mengunggah rekap kehadiran massal:
   - Klik **Impor Excel** untuk membuka modal impor kehadiran (`/tahfidz/absensi/impor/template`, `preview`, `commit`).
   - Klik **Unduh Template (.xlsx)**, isi rekap bulanan santri sesuai template, lalu unggah untuk divalidasi (*Pratinjau*) sebelum disimpan ke raport.

![Tab Kehadiran Halaqah dan Modal Impor Excel Rekap Kehadiran untuk PJ Tahfidz](gambar/pj-tahfidz/07-tahfidz-setoran-kehadiran-impor.png)

---

## 7. Penilaian Mustawa — Mode Monitoring & Impor Excel

Buka **Tahfidz & Tahsin → Penilaian Mustawa** (`/tahfidz/penilaian`):

1. Untuk akun **PJ Tahfidz**, halaman menampilkan banner **`Mode Monitoring & Impor`** (*Nilai diisi langsung oleh Pengampu Tahfidz. Admin/PJ hanya dapat melihat atau impor Excel*), sehingga input angka di web tampil *read-only* guna menjaga pemisahan tugas dengan Muhaffizh.
2. Bila koordinator perlu menginputkan nilai massal dari berkas spreadsheet penguji:
   - Klik tombol **Impor Excel** di kanan atas untuk membuka modal **Impor Penilaian Mustawa (Excel / CSV)**.
   - Pilih **Format Penilaian** (`Mustawa 1 (Tahsin)` atau `Mustawa 2–6 (Tahfizh)`) dan **Cakupan Halaqah** (satu halaqah atau seluruh halaqah).
   - Klik **Unduh Template (.xlsx)** (`/tahfidz/penilaian/impor/template`), isi nilai di Excel, pilih file `.xlsx`/`.csv`, lalu klik **Pratinjau & Validasi** (`/tahfidz/penilaian/impor/preview`) dan konfirmasi commit (`/tahfidz/penilaian/impor/commit`).

![Mode Monitoring & Modal Impor Penilaian Mustawa Excel/CSV pada PJ Tahfidz](gambar/pj-tahfidz/08-tahfidz-penilaian-monitoring-impor.png)

---

## 8. Monitoring Ujian PTM, PAM & Sertifikat

Menu **Tahfidz & Tahsin → PTM, PAM & Sertifikat** (`/tahfidz/sertifikasi`) menampilkan seluruh catatan ujian juz (*PTM* dan *PAM*) dan nomor sertifikat lintas seluruh halaqah (contoh: sertifikat `012/PTM/2026` milik `Ahmad Zayd` berstatus `Terbit`). PJ Tahfidz dapat memverifikasi data paket juz, nilai penguji, nomor sertifikat, maupun menambahkan/memperbarui catatan sertifikasi bila diperlukan.

![Halaman Monitoring Ujian PTM, PAM & Sertifikat Lintas Halaqah](gambar/pj-tahfidz/09-tahfidz-sertifikasi.png)

---

## 9. Finalisasi, Publikasi Portal Wali, Buka Draft, & Cetak Raport Tahfidz

Berbeda dari Pengampu Tahfidz, **PJ Tahfidz** memiliki wewenang penuh pengelolaan status raport (`canPublishOrReopen`) pada **Tahfidz & Tahsin → Cetak Raport Tahfidz** (`/tahfidz/cetak`):

1. Pilih kelompok halaqah pada dropdown atas.
2. Klik **Hitung Ulang** untuk menyinkronkan nilai akhir, jumlah halaman setoran, dan kehadiran bulanan terbaru.
3. **Finalisasi:** klik **Finalisasi** di panel atas (atau tombol **Final** per santri) untuk mengubah status raport dari `DRAFT` menjadi **`FINAL`**.
4. **Publikasikan ke Portal Wali:** klik **Publikasikan** (atau tombol **Publish** per santri) agar raport berstatus **`PUBLISHED`** dan dapat dilihat oleh wali santri di Portal Wali.
5. **Buka Draft (Penarikan/Revisi):** bila ada nilai atau kehadiran yang perlu dikoreksi oleh Muhaffizh, klik **Buka Draft** (atau **Draft** per baris santri) untuk mengembalikan status agar dapat diedit kembali.
6. **Cetak Dokumen A4:** klik **Cetak Raport** per santri, **Cetak Semua Raport** untuk satu halaqah sekaligus, atau **Cetak Sertifikat** pada bagian *Cetak Sertifikat Kelulusan Juz (PTM / PAM)*.

![Halaman Finalisasi, Publikasi, dan Cetak Raport Tahfidz oleh PJ Tahfidz](gambar/pj-tahfidz/10-tahfidz-cetak-pj.png)

---

## 10. Data Santri & Ringkasan Fitur Ekspor / Impor PJ Tahfidz

### 10.1 Data Santri & Biodata (`/santri`)

Menu **Master & Kurikulum → Data Santri & Biodata** tampil dalam mode **lihat saja (*read-only*)** untuk seluruh santri aktif sebagai referensi pencarian NIS, kelas akademik, dan identitas saat koordinator menyusun penempatan halaqah atau memverifikasi sertifikat.

![Halaman Data Santri & Biodata Mode Read-Only pada Akun PJ Tahfidz](gambar/pj-tahfidz/11-santri-pj-tahfidz.png)

### 10.2 Beranda Akhir & Matriks Fitur Ekspor / Impor PJ Tahfidz

Setelah membuat halaqah baru dan memfinalisasi raport, kembali ke **Beranda** (`/dashboard`): KPI otomatis mencerminkan perubahan (`HALAQAH AKTIF: 2`, `RAPORT FINAL / TERBIT: 2`, dan kedua halaqah terpantau di *Aktivitas Setoran Halaqah Hari Ini*).

![Beranda Akhir PJ Tahfidz Setelah Menambah Halaqah dan Memfinalisasi Raport](gambar/pj-tahfidz/12-beranda-pj-tahfidz-akhir.png)

| Menu | Unduh / Cetak | Impor / Validasi | Keterangan |
|---|---|---|---|
| **Mustawa & Halaqah** (`/tahfidz/halaqah`) | **Unduh Template (.xlsx)** (`/tahfidz/impor/template`) | **Pratinjau & Commit Impor Halaqah** (`preview` → `commit`) | Pembuatan halaqah & penempatan anggota massal |
| **Setoran & Kehadiran** (`/tahfidz/setoran`) | **Unduh Template (.xlsx)** (`/tahfidz/absensi/impor/template`) | **Pratinjau & Commit Impor Kehadiran** (`preview` → `commit`) | Unggah rekap kehadiran bulanan per halaqah |
| **Penilaian Mustawa** (`/tahfidz/penilaian`) | **Unduh Template (.xlsx)** (`/tahfidz/penilaian/impor/template`) | **Pratinjau & Commit Impor Penilaian** (`preview` → `commit`) | Mendukung format `Mustawa 1 (Tahsin)` & `Mustawa 2–6 (Tahfizh)` |
| **Cetak Raport Tahfidz** (`/tahfidz/cetak`) | **Cetak Raport**, **Cetak Semua Raport**, & **Cetak Sertifikat** (PDF A4) | — | Dilengkapi **Finalisasi**, **Publikasikan**, dan **Buka Draft** |
