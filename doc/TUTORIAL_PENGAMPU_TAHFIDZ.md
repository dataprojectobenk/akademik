# Panduan Lengkap Penggunaan Aplikasi — Peran Pengampu / Musyrif Tahfidz

Dokumen ini adalah panduan operasional rinci untuk peran **Pengampu / Musyrif Tahfidz (`pengampu_tahfidz`)** pada Sistem Informasi Manajemen & Akademik **Ma'had Mafatih**. Panduan disusun mengikuti alur kerja harian hingga akhir semester: mulai dari masuk ke sistem, pencatatan setoran hafalan/tahsin, absensi halaqah (*negative attendance*) & sinkronisasi ke rekap bulanan, pengisian penilaian Mustawa, pencatatan ujian PTM/PAM & sertifikat, hingga finalisasi dan pencetakan E-Rapor & Sertifikat Tahfidz ukuran A4.

> [!NOTE]
> **Video Demo Penggunaan Peran Pengampu Tahfidz (`doc/video/`):**
> - **Video Demo Lengkap (`putra` — Ust. Putra):** [04-demo-pengampu-tahfidz.mp4](video/04-demo-pengampu-tahfidz.mp4)

---

## Daftar Isi

1. [Cakupan Hak Akses & Alur Kerja Pengampu Tahfidz](#1-cakupan-hak-akses--alur-kerja-pengampu-tahfidz)
2. [Masuk ke Sistem & Mengenal Beranda Musyrif Tahfidz](#2-masuk-ke-sistem--mengenal-beranda-musyrif-tahfidz)
3. [Setoran Harian & Rekap Kehadiran Raport](#3-setoran-harian--rekap-kehadiran-raport)
4. [Absensi Halaqah (*Negative Attendance*) & Sinkronisasi Bulanan](#4-absensi-halaqah-negative-attendance--sinkronisasi-bulanan)
5. [Penilaian Raport Mustawa (Tahsin M1 & Tahfizh M2–6)](#5-penilaian-raport-mustawa-tahsin-m1--tahfizh-m26)
6. [Ujian PTM, PAM & Sertifikat Kelulusan Juz](#6-ujian-ptm-pam--sertifikat-kelulusan-juz)
7. [Finalisasi & Cetak Raport Tahfidz / Sertifikat A4](#7-finalisasi--cetak-raport-tahfidz--sertifikat-a4)
8. [Data Santri & Biodata (Akses Baca Halaqah Binaan)](#8-data-santri--biodata-akses-baca-halaqah-binaan)
9. [Ringkasan Fitur & Perbedaan Akses dengan PJ Tahfidz / Admin](#9-ringkasan-fitur--perbedaan-akses-dengan-pj-tahfidz--admin)

---

## 1. Cakupan Hak Akses & Alur Kerja Pengampu Tahfidz

Peran **Pengampu / Musyrif Tahfidz (`pengampu_tahfidz`)** ter-scope secara ketat hanya ke **kelompok halaqah dan santri binaan** yang ditetapkan oleh PJ Tahfidz atau Super Admin pada **Tahun Ajaran Aktif**.

### Menu yang Tersedia di Sidebar:
1. **Ringkasan:** Beranda (`/dashboard`)
2. **Tahfidz & Tahsin:**
   - Setoran & Kehadiran (`/tahfidz/setoran`)
   - Absensi Halaqah (`/tahfidz/absensi`) — *menu khusus Pengampu Tahfidz*
   - Penilaian Mustawa (`/tahfidz/penilaian`)
   - PTM, PAM & Sertifikat (`/tahfidz/sertifikasi`)
   - Cetak Raport Tahfidz (`/tahfidz/cetak`)
3. **Master & Kurikulum:**
   - Data Santri & Biodata (`/santri`) — *mode lihat (read-only) khusus santri halaqah binaan*

> [!IMPORTANT]
> **Batasan Akses:**
> - Anda **hanya** melihat dan mengedit halaqah yang ditugaskan kepada akun Anda sebagai Muhaffizh/Musyrifah.
> - Pengaturan bobot/KKM global, pembuatan/penghapusan kelompok halaqah, penempatan anggota halaqah, serta **Impor Excel massal** dan **Publikasi Portal Wali** dikelola oleh **PJ Tahfidz** atau **Super Admin / TU**.
> - Jika halaqah binaan belum tampil di Beranda, minta PJ Tahfidz atau TU memeriksa penugasan Muhaffizh pada menu **Mustawa & Halaqah**.

---

## 2. Masuk ke Sistem & Mengenal Beranda Musyrif Tahfidz

### 2.1 Masuk ke Sistem (`/login`)

1. Buka alamat aplikasi (contoh lokal: `http://127.0.0.1:8000/login`).
2. Masukkan **Username** (contoh akun pengampu tahfidz: `putra`) dan **Kata Sandi**.
3. Klik **Masuk ke Sistem**.

![Halaman Login Akun Pengampu Tahfidz](gambar/pengampu-tahfidz/01-login-tahfidz.png)

### 2.2 Beranda Musyrif Tahfidz (`/dashboard`)

Setelah masuk, **Beranda** menampilkan panel kerja khusus Tahfidz pada semester aktif:
- **Header:** badge peran **`Musyrif Tahfidz`**, periode aktif (`Ganjil · 2025 - 2026`), dan tanggal titimangsa.
- **4 Kartu KPI:** **Halaqah Binaan**, **Santri Halaqah**, **Setoran Hari Ini**, dan **Nilai Akhir Terisi**.
- **Kartu Halaqah Binaan Saya:** menampilkan nama halaqah, jenjang Mustawa, kelompok Banin/Banat, jumlah santri & setoran hari ini, serta 4 tombol pintasan langsung: **Setoran**, **Absensi**, **Penilaian**, dan **Cetak Raport**.

![Beranda Awal Pengampu Tahfidz dengan KPI dan Kartu Halaqah Binaan](gambar/pengampu-tahfidz/02-beranda-tahfidz.png)

---

## 3. Setoran Harian & Rekap Kehadiran Raport

Buka **Tahfidz & Tahsin → Setoran & Kehadiran** (`/tahfidz/setoran`) untuk mencatat setoran santri dan mengelola rekap kehadiran bulanan raport.

### 3.1 Mencatat Setoran Harian (Tab *Setoran Harian*)

1. Pastikan halaqah binaan sudah terpilih di dropdown atas (`Halaqah Tahfizh Abu Bakar`).
2. Klik **+ Setoran** (atau **Catat Setoran Harian**).
3. Lengkapi formulir modal:
   - **Santri:** pilih anggota halaqah (contoh: `Umar Faruq (2507002)`).
   - **Tanggal Setoran** dan **Jenis Setoran:** pilih **Ziyadah** (hafalan baru), **Dauriyyah** (muraja'ah rutin), atau **Itqoniyyah** (penguatan).
   - **Juz Mulai – Juz Sampai** serta **Halaman Mulai – Halaman Sampai** (jumlah halaman dihitung otomatis).
   - **Predikat:** `Mumtaz`, `Jayyid Jiddan`, `Jayyid`, `Maqbul`, atau `Rosib`.
   - **Catatan / Kendala Setoran:** contoh *"Makhraj huruf tebal perlu latihan"*.
4. Klik **Simpan Setoran**. Catatan tampil di tabel riwayat dengan badge jenis setoran serta tombol **Edit** dan **Hapus** bila ada koreksi.

![Halaman Setoran Harian Tahfidz Setelah Menambah Catatan Setoran](gambar/pengampu-tahfidz/03-tahfidz-setoran.png)

### 3.2 Tab *Kehadiran Halaqah* (Rekap Bulanan Raport)

1. Pindah ke tab **Kehadiran Halaqah** pada `/tahfidz/setoran`.
2. Di tab ini Anda dapat melihat dan memperbarui predikat kehadiran bulanan raport santri (`A` Baik Tanpa Catatan, `B` Cukup, `C` Kurang, `D` Sangat Perlu Perbaikan), lalu klik simpan.
3. Rekap bulanan ini juga dapat diisi secara otomatis dari catatan harian di menu **Absensi Halaqah** (lihat Bab 4).

![Tab Kehadiran Halaqah pada Menu Setoran & Kehadiran](gambar/pengampu-tahfidz/04-tahfidz-setoran-kehadiran.png)

---

## 4. Absensi Halaqah (*Negative Attendance*) & Sinkronisasi Bulanan

Menu **Tahfidz & Tahsin → Absensi Halaqah** (`/tahfidz/absensi`) tampil khusus bagi **Pengampu Tahfidz** untuk presensi setiap sesi halaqah:

1. Pilih **Halaqah Binaan**, **Tanggal**, dan **Waktu Sesi** (contoh: `Ba'da Subuh`, `Dhuha`, `Ba'da Ashar`, `Ba'da Maghrib`, atau `Ba'da Isya` sesuai pengaturan lembaga).
2. Dengan pola *negative attendance*, seluruh santri dianggap **Hadir**. Cukup ubah status santri yang tidak hadir/terlambat (**S** Sakit, **I** Izin, **A** Alpa, **T** Terlambat — misal menandai `Umar Faruq` sebagai *Terlambat* dengan keterangan *"Terlambat 5 menit dari asrama"*), dan tambahkan **Catatan Sesi** bila perlu.
3. Klik **Simpan Absensi Sesi**.
4. Pada panel rekap bulanan di bagian bawah/tab rekap, klik **Sinkronkan ke Rekap Bulanan** agar jumlah ketidakhadiran & status terlambat otomatis dihitung sesuai aturan lembaga dan disinkronkan ke **Kehadiran Halaqah Raport**.

![Halaman Absensi Halaqah Negative Attendance dan Sinkronisasi ke Rekap Bulanan](gambar/pengampu-tahfidz/05-tahfidz-absensi.png)

---

## 5. Penilaian Raport Mustawa (Tahsin M1 & Tahfizh M2–6)

Berbeda dengan Admin/PJ Tahfidz yang hanya melihat dalam *Mode Monitoring*, akun **Pengampu Tahfidz** memiliki akses pengisian nilai langsung di menu **Tahfidz & Tahsin → Penilaian Mustawa** (`/tahfidz/penilaian`). Tampilan formulir menyesuaikan jenjang Mustawa halaqah secara adaptif:

### 5.1 Mode Mustawa 1 (Tahsin)

1. Pada halaqah **Mustawa 1 (Tahsin)** (seperti *Halaqah Tahfizh Abu Bakar*), tabel menampilkan 3 komponen nilai (`0–100`):
   - **Bacaan Hal. Acak**
   - **Hal. Talaqqi**
   - **Nilai Lainnya**
2. Isikan ketiga nilai untuk masing-masing santri (contoh: `Ahmad Zayd` = `86 / 88 / 85` → NA `86` / `Jayyid Jiddan`; `Umar Faruq` = `76 / 78 / 75` → NA `76` / `Jayyid`). Sistem menghitung **NA / Predikat** otomatis berdasarkan bobot & pembulatan di Pengaturan Tahfidz.
3. Tambahkan **Catatan Tahsin** dan atur rekomendasi **Naik M2** (`Otomatis`, dll.), lalu klik **Simpan Nilai** di kanan atas.

![Penilaian Raport Mustawa 1 Tahsin Langsung oleh Pengampu Tahfidz](gambar/pengampu-tahfidz/06-tahfidz-penilaian.png)

### 5.2 Mode Mustawa 2–6 (Tahfizh)

- Apabila Anda membina halaqah **Mustawa 2 sampai Mustawa 6**, halaman `/tahfidz/penilaian` otomatis menyesuaikan ke mode Tahfizh: menampilkan isian **Juz ke-**, nilai **Tasmi'**, dan nilai **Munaqosyah** per juz untuk setiap santri binaan, lengkap dengan kalkulasi rata-rata menuju nilai akhir raport Tahfizh.

---

## 6. Ujian PTM, PAM & Sertifikat Kelulusan Juz

Buka **Tahfidz & Tahsin → PTM, PAM & Sertifikat** (`/tahfidz/sertifikasi`) untuk mencatat kelulusan ujian juz santri binaan:

1. Klik tombol tambah ujian/sertifikat, lalu pilih **Santri** (contoh: `Ahmad Zayd`), **Jenis Ujian** (`PTM` 3 Juz atau `PAM` Akhir Mustawa), serta daftar **Paket Juz** yang diujikan (contoh: `Juz 30, 29, 28`).
2. Masukkan nilai **Tasmi'** dan **Munaqosyah** per juz (atau rata-rata dan Nilai Akhir, contoh: `88` / `86` → `87`).
3. Isikan **No. Sertifikat** (contoh: `012/PTM/2026`), **Bulan Keluar** (`XII / 2026`), **Tanggal Sertifikat**, catatan kelulusan, dan atur status (misal `Terbit`), lalu simpan.

![Halaman Pencatatan Ujian PTM, PAM & Sertifikat Tahfidz](gambar/pengampu-tahfidz/07-tahfidz-sertifikasi.png)

- Sertifikat yang sudah berstatus siap cetak dapat langsung dibuka lewat tombol **Cetak Sertifikat** (di halaman ini maupun pada bagian bawah halaman **Cetak Raport Tahfidz**). Pada tab pratinjau ukuran A4, klik **Cetak / Simpan PDF Sertifikat (A4)**.

![Pratinjau Cetak Sertifikat Kelulusan Hafalan Al-Qur'an Ukuran A4](gambar/pengampu-tahfidz/08-tahfidz-sertifikat-pratinjau.png)

---

## 7. Finalisasi & Cetak Raport Tahfidz / Sertifikat A4

Buka **Tahfidz & Tahsin → Cetak Raport Tahfidz** (`/tahfidz/cetak`) untuk memeriksa kesiapan akhir dan mencetak raport santri halaqah binaan:

1. Pilih halaqah binaan (`Halaqah Tahfizh Abu Bakar`).
2. Klik **Hitung Ulang** di kanan atas untuk menyinkronkan nilai akhir, predikat, jumlah halaman setoran Ziyadah/Dauriyyah (`Z/D`), dan rekap kehadiran bulanan terbaru. Indikator **Kesiapan Nilai Halaqah** akan terbarui (contoh: `100%`).
3. Klik **Finalisasi** pada satu halaqah (atau **Final** pada baris santri tertentu) setelah seluruh isian dipastikan benar. *(Catatan: penerbitan status **Published** ke Portal Wali atau membuka kembali status final biasanya dikoordinasikan dengan PJ Tahfidz / Admin TU).*
4. Klik **Cetak Raport** pada baris santri (atau **Cetak Semua Raport** untuk satu halaqah sekaligus) dan klik **Cetak Sertifikat** pada panel *Cetak Sertifikat Kelulusan Juz (PTM / PAM)* di bagian bawah.

![Halaman Finalisasi & Cetak Raport Tahfidz beserta Panel Cetak Sertifikat](gambar/pengampu-tahfidz/09-tahfidz-cetak.png)

5. Pada halaman pratinjau raport A4, tinjau kelengkapan **Nilai Kehadiran**, **Capaian Semester**, **Tanggal & Kota Titimangsa**, serta nama penandatangan, lalu klik **Cetak / Simpan PDF (A4)** dengan opsi browser header/footer dimatikan.

![Pratinjau Cetak Laporan Capaian Tahsin Ukuran A4](gambar/pengampu-tahfidz/10-tahfidz-raport-pratinjau.png)

---

## 8. Data Santri & Biodata (Akses Baca Halaqah Binaan)

Menu **Master & Kurikulum → Data Santri & Biodata** (`/santri`) bagi akun **Pengampu Tahfidz** berfungsi sebagai direktori **lihat saja (*read-only*)**:
- Daftar santri **otomatis ter-scope** hanya menampilkan santri yang terdaftar aktif di halaqah binaan Anda (`Ahmad Zayd` & `Umar Faruq`).
- Tombol tambah, impor, ubah biodata, dan hapus disembunyikan karena pengelolaan master santri menjadi kewenangan Super Admin / TU.

![Halaman Data Santri & Biodata Read-Only Ter-Scope ke Halaqah Binaan](gambar/pengampu-tahfidz/11-santri-tahfidz-readonly.png)

---

## 9. Ringkasan Fitur & Perbedaan Akses dengan PJ Tahfidz / Admin

Setelah seluruh setoran, absensi, penilaian, dan cetak selesai, kembali ke **Beranda** (`/dashboard`): KPI otomatis memperlihatkan progres terbaru (`SETORAN HARI INI: 2`, `NILAI AKHIR TERISI: 2/2`).

![Beranda Akhir Pengampu Tahfidz dengan KPI Setoran dan Nilai Terisi Lengkap](gambar/pengampu-tahfidz/12-beranda-tahfidz-akhir.png)

### Perbandingan Singkat Kewenangan Tahfidz

| Aktivitas / Modul | Pengampu Tahfidz (`pengampu_tahfidz`) | PJ Tahfidz / Super Admin |
|---|---|---|
| **Setoran Harian** (`/tahfidz/setoran`) | Input, edit, hapus untuk halaqah binaan | Monitoring / semua halaqah |
| **Absensi Halaqah** (`/tahfidz/absensi`) | Input sesi *negative attendance* & sinkron ke raport | Rekap & Impor Excel kehadiran |
| **Penilaian Mustawa** (`/tahfidz/penilaian`) | **Input langsung** nilai Tahsin / Tahfizh di web | Mode Monitoring & **Impor Excel** |
| **PTM, PAM & Sertifikat** (`/tahfidz/sertifikasi`) | Catat ujian & sertifikat santri halaqah binaan | Semua halaqah |
| **Finalisasi & Cetak Raport** (`/tahfidz/cetak`) | Hitung ulang, finalisasi halaqah binaan, cetak A4 | Finalisasi, **Publikasikan / Buka Draft**, cetak semua |
| **Pengaturan, Mustawa & Halaqah, Progress** | Tidak tersedia (kelola oleh PJ/TU) | Kelola penuh & monitoring lintas halaqah |
