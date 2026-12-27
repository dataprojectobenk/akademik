# Panduan Lengkap Penggunaan Aplikasi — Peran Divisi Kesehatan / UKS

Dokumen ini adalah panduan operasional rinci untuk peran tunggal **Divisi Kesehatan / UKS (`kesehatan`)** pada Sistem Informasi Manajemen & Akademik **Ma'had Mafatih**. Petugas Kesehatan UKS bertugas memverifikasi laporan sakit mendadak yang dikirim pengajar dari jurnal KBM, mencatat kasus santri sakit atau dirawat secara langsung, memperbarui status kesembuhan santri, serta mengakses kontak darurat orang tua/wali santri.

> [!NOTE]
> **Video Demo Penggunaan Peran Divisi Kesehatan / UKS (`doc/video/`):**
> - **Video Demo Lengkap (`uks` — Ustadz Hakim):** [09-demo-kesehatan-uks.mp4](video/09-demo-kesehatan-uks.mp4)

---

## Daftar Isi

1. [Cakupan Hak Akses & Integrasi Modul Kesehatan / UKS](#1-cakupan-hak-akses--integrasi-modul-kesehatan--uks)
2. [Masuk ke Sistem & Mengenal Beranda Divisi Kesehatan / UKS](#2-masuk-ke-sistem--mengenal-beranda-divisi-kesehatan--uks)
3. [Verifikasi Antrean Laporan Sakit dari Kelas KBM](#3-verifikasi-antrean-laporan-sakit-dari-kelas-kbm)
4. [Mengelola Santri Dirawat, Tandai Sembuh, & Catat Kasus Langsung](#4-mengelola-santri-dirawat-tandai-sembuh--catat-kasus-langsung)
5. [Meninjau Riwayat Kesehatan Santri](#5-meninjau-riwayat-kesehatan-santri)
6. [Data Santri & Biodata (Akses Kontak Orang Tua / Wali)](#6-data-santri--biodata-akses-kontak-orang-tua--wali)
7. [Beranda Akhir & Ringkasan Alur Status UKS](#7-beranda-akhir--ringkasan-alur-status-uks)

---

## 1. Cakupan Hak Akses & Integrasi Modul Kesehatan / UKS

Akun **Divisi Kesehatan / UKS (`kesehatan`)** terfokus pada layanan kesehatan santri dan informasi darurat wali santri (`dashboard.view`, `santri.view`, `kesehatan.view`, `kesehatan.manage`).

### Menu yang Tersedia di Sidebar (`3` menu di `3` grup):
1. **Ringkasan:** Beranda (`/dashboard`)
2. **Master & Kurikulum:** Data Santri & Biodata (`/santri`) — *lihat saja (read-only)*
3. **Manajemen Pesantren:** Unit Kesehatan (UKS) (`/kesehatan`)

> [!IMPORTANT]
> **Integrasi Otomatis Lintas Modul:**
> - Setiap santri yang tercatat **Disetujui / Sedang Sakit (`dirawat_uks`, `istirahat_asrama`, `pulang_sakit`)** pada tanggal berjalan otomatis menampilkan banner **Info UKS** dan menandai status awal **`Sakit`** di **Jurnal & Absensi KBM** pengampu serta **Absensi Santri Harian** musyrif/wali kelas.
> - Sebaliknya, jika seorang pengajar melaporkan santri sakit mendadak saat KBM, entri tersebut otomatis masuk ke **Antrean Laporan Kelas** di UKS untuk diperiksa dan diverifikasi petugas UKS.

---

## 2. Masuk ke Sistem & Mengenal Beranda Divisi Kesehatan / UKS

### 2.1 Masuk ke Sistem (`/login`)

1. Buka alamat login aplikasi (`http://127.0.0.1:8000/login`).
2. Masukkan **Username** (`uks`) dan **Kata Sandi**, lalu klik **Masuk ke Sistem**.

![Halaman Login Akun Divisi Kesehatan UKS](gambar/kesehatan/01-login-uks.png)

### 2.2 Beranda Divisi Kesehatan / UKS (`/dashboard`)

Setelah masuk, **Beranda** menampilkan dasbor murni **Divisi Kesehatan / UKS** tanpa bar rangkap peran:
- **Header:** badge **`Divisi Kesehatan / UKS`**, periode aktif (`Ganjil · 2025 - 2026`), tanggal titimangsa, serta tombol utama **Buka Unit Kesehatan (UKS) →**.
- **Perlu Tindak Lanjut Segera:** notifikasi kuning apabila terdapat laporan sakit dari kelas KBM yang menunggu pemeriksaan petugas UKS.
- **4 Kartu KPI:** **Menunggu Pemeriksaan**, **Sedang Sakit / Dirawat**, **Riwayat Sembuh**, dan **Laporan Ditolak**.
- **2 Panel Operasional:**
  - **Antrean Pemeriksaan dari Kelas:** daftar laporan terbaru dari pengajar KBM (contoh: `Umar Faruq` dilaporkan oleh `Ustadz Zaki Mubarak, S.Pd.I.` dengan keluhan *"Pusing dan mual saat pelajaran Nahwu"*), beserta pintasan **Verifikasi di UKS →**.
  - **Santri Sedang Dirawat / Istirahat Sakit:** daftar santri yang sedang dalam perawatan aktif (contoh: `Ahmad Zayd` — `Dirawat di UKS`), beserta pintasan **Kelola Rawat →**.

![Beranda Divisi Kesehatan UKS dengan Antrean Pemeriksaan dan Daftar Dirawat](gambar/kesehatan/02-beranda-uks.png)

---

## 3. Verifikasi Antrean Laporan Sakit dari Kelas KBM

Buka **Manajemen Pesantren → Unit Kesehatan (UKS)** (`/kesehatan`). Pada tab pertama **Antrean Laporan Kelas**, terlihat laporan sakit mendadak yang dikirim dari jurnal KBM beserta asal kelas, mata pelajaran, jam pelajaran, pelapor, dan keluhannya:

![Tab Antrean Laporan Kelas pada Halaman Unit Kesehatan Santri](gambar/kesehatan/03-uks-antrean-kelas.png)

1. Klik tombol **Setujui Sakit** (atau **Tolak** jika setelah diperiksa santri tidak terindikasi sakit dan wajib kembali ke kelas / dicatat ulang sebagai hadir/izin/alpa di absensi KBM).
2. Pada modal **Setujui Sakit**:
   - Pilih **Status Perawatan**: *Dirawat di UKS*, *Istirahat di Asrama*, atau *Pulang Sakit*.
   - Kosongkan **Tanggal Selesai** bila masih dalam observasi/perawatan.
   - Isi **Hasil Pemeriksaan & Tindakan** (contoh: `"Istirahat cukup dan minum air hangat + vitamin"`) dan **Catatan Verifikasi** (`"Terverifikasi petugas UKS"`).
3. Klik **Konfirmasi Setujui Sakit**. Kasus langsung berpindah ke tab **Sedang Sakit / Dirawat** dan jurnal KBM terkait otomatis tersinkron status verifikasi kesehatannya.

![Modal Verifikasi Persetujuan Laporan Sakit Santri dari Kelas KBM](gambar/kesehatan/04-uks-modal-verifikasi.png)

---

## 4. Mengelola Santri Dirawat, Tandai Sembuh, & Catat Kasus Langsung

### 4.1 Tab *Sedang Sakit / Dirawat* & Aksi *Tandai Sembuh*

1. Pindah ke tab **Sedang Sakit / Dirawat** untuk memantau seluruh santri dengan perawatan aktif (contoh: `Umar Faruq` berstatus *Istirahat di Asrama* dan `Ahmad Zayd` berstatus *Dirawat di UKS*).
2. Bila santri telah pulih dan siap kembali beraktivitas di kelas/halaqah, klik **Tandai Sembuh** pada baris santri tersebut, tentukan tanggal selesai serta catatan pemulihan (contoh: `"Kondisi membaik, siap kembali mengikuti KBM"`), lalu simpan. Santri otomatis keluar dari daftar aktif dan tercatat di tab **Riwayat**.

![Tab Sedang Sakit atau Dirawat Aktif di UKS](gambar/kesehatan/05-uks-dirawat-aktif.png)

### 4.2 Mencatat Santri Sakit Secara Langsung (`+ Catat Santri Sakit / Dirawat`)

Apabila santri datang langsung ke ruang UKS di luar jam KBM atau berdasarkan laporan asrama:
1. Klik tombol **+ Catat Santri Sakit / Dirawat** di kanan atas halaman `/kesehatan`.
2. Pada kolom **Santri**, ketik nama atau NIS santri (mendukung pencarian cepat dan navigasi keyboard, contoh: ketik `"Ahmad"` lalu pilih `Ahmad Zayd 2507001 · 7A Ikhwan`).
3. Pilih **Tanggal Mulai**, **Status Perawatan** (*Dirawat di UKS*, *Istirahat di Asrama*, atau *Pulang Sakit*), serta isi **Keluhan Awal** dan **Tindakan Medis**, lalu simpan. Pencatatan langsung oleh UKS otomatis berstatus *Disetujui* dan langsung terhubung ke jurnal KBM serta absensi harian.

![Modal Pencatatan Langsung Santri Sakit atau Dirawat oleh UKS](gambar/kesehatan/06-uks-modal-catat.png)

---

## 5. Meninjau Riwayat Kesehatan Santri

Klik tab **Riwayat** pada `/kesehatan` untuk melihat seluruh rekap kasus yang telah selesai (**`Sembuh`**) maupun laporan yang **`Ditolak`**. Setiap kartu riwayat mencatat tanggal perawatan, hasil pemeriksaan & tindakan UKS, catatan verifikasi, serta pelapor awal.

![Tab Riwayat Kesehatan Santri yang Telah Sembuh atau Ditolak](gambar/kesehatan/07-uks-riwayat.png)

---

## 6. Data Santri & Biodata (Akses Kontak Orang Tua / Wali)

Menu **Master & Kurikulum → Data Santri & Biodata** (`/santri`) tampil dalam mode **lihat saja (*read-only*)** bagi Divisi Kesehatan / UKS. Petugas UKS dapat mencari santri berdasarkan nama/NIS atau kelas untuk melihat nama dan nomor kontak orang tua/wali apabila santri perlu dijemput pulang karena sakit.

![Direktori Data Santri Mode Baca untuk Mencari Kontak Wali oleh Petugas UKS](gambar/kesehatan/08-uks-data-santri.png)

---

## 7. Beranda Akhir & Ringkasan Alur Status UKS

Setelah laporan kelas diverifikasi dan salah satu santri ditandai sembuh, kembali ke **Beranda** (`/dashboard`): KPI otomatis mencerminkan kondisi terbaru (`MENUNGGU PEMERIKSAAN: 0`, `SEDANG SAKIT / DIRAWAT: 1`, `RIWAYAT SEMBUH: 1`).

![Beranda Akhir Divisi Kesehatan UKS Setelah Verifikasi dan Pemulihan Santri](gambar/kesehatan/09-beranda-uks-akhir.png)

### Ringkasan Alur Status pada Unit Kesehatan (UKS)

| Sumber Kasus | Status Awal | Aksi Petugas UKS | Efek ke KBM & Absensi Harian |
|---|---|---|---|
| **Laporan Sakit dari Kelas KBM** | `Pending` (di *Antrean Laporan Kelas*) | **Setujui Sakit** (*Dirawat UKS / Istirahat Asrama / Pulang Sakit*) atau **Tolak** (`Hadir / Izin / Alpa`) | Jika disetujui: otomatis muncul info UKS aktif di kelas & asrama; jika ditolak: status absensi KBM disesuaikan tindak lanjut |
| **Catat Langsung di UKS** (`+ Catat Santri Sakit / Dirawat`) | `Approved` (langsung aktif di *Sedang Sakit / Dirawat*) | Perbarui tindakan medis atau klik **Tandai Sembuh** saat pulih | Selama aktif (belum sembuh / masih dalam rentang tanggal), santri otomatis bertanda `Sakit` di Jurnal KBM & Absensi Harian |
| **Setelah Pulih** | `Sembuh` (pindah ke *Riwayat*) | Arsip pantauan kesehatan | Tidak lagi muncul sebagai pasien aktif di KBM maupun Beranda UKS |
