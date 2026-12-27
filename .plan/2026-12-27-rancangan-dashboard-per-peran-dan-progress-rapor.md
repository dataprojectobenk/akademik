# Rancangan Tampilan Dashboard Berbasis Peran, Menu Progress E-Rapor & Progress Rapot Tahfidz, serta Penanganan Rangkap Peran

> **Status Rencana:** `Selesai Diimplementasikan`  
> **Tanggal:** 2026-12-27  
> **Lingkup Proyek:** Sistem Manajemen Akademik & Pesantren (`D:\Project\mafatih\akademik`)

---

## 1. Tujuan & Ruang Lingkup

1. **Memisahkan beban tampilan `Dashboard` (`Beranda`)**:
   - Memindahkan rekap detail progres pengisian E-Rapor Akademik (yang sebelumnya memenuhi halaman awal `Dashboard.jsx`) ke menu khusus **Progress E-Rapor** (`/rapor/progress`), dapat diakses oleh **Admin/TU, Mudir, dan Wali Kelas**.
   - Menyediakan menu khusus **Progress Rapot Tahfidz** (`/tahfidz/progress`) untuk memantau ketuntasan raport tahfidz/tahsin per mustawa dan halaqah, dapat diakses oleh **Admin/TU, Mudir, dan PJ Tahfidz**.
2. **Merancang ulang tampilan `Dashboard` per peran utama** agar setiap pengguna langsung melihat KPI, tugas mendesak hari ini, dan pintasan kerja sesuai amanahnya:
   - **Admin / TU (`super_admin`)**
   - **Mudir (`mudir`)**
   - **Pengampu Mapel (`ustadz`)**
   - **Wali Kelas (`wali_kelas`)**
   - **Sarpras (`sarpras`)**
   - **PJ Tahfidz (`pj_tahfidz`)**
   - **PJ Kesehatan (`kesehatan`)**
   - *(Tambahan pelengkap ekosistem existing: **Musyrif Asrama (`musyrif`)** dan **Pengampu Tahfidz (`pengampu_tahfidz`)** agar tidak ada peran pada `PermissionCatalog` yang tertinggal).*
3. **Menyusun pola antarmuka & strategi data untuk pengguna Rangkap Peran (*Multi-Role*)** menggunakan fondasi `role_user` (`roles[]` + `primary_role` + gabungan `permissions[]`) yang sudah aktif pada model `User` dan `HandleInertiaRequests`.

---

## 2. Kebutuhan Sistem, Hak Akses & Struktur Menu Baru

### 2.1 Penambahan Permission Baru (`app/Support/PermissionCatalog.php`)

Agar menu progres dapat diatur secara fleksibel oleh Super Admin melalui halaman **Jabatan & Hak Akses (`/jabatan-akses`)** tanpa bentrok dengan izin input nilai maupun izin cetak:

| Group | Key Permission | Label | Peran Default |
| :--- | :--- | :--- | :--- |
| Akademik & E-Rapor | `rapor.progress` | Lihat Progress E-Rapor | `super_admin`, `mudir`, `wali_kelas` |
| Tahfidz, Tahsin & E-Rapor Qur'an | `tahfidz.progress` | Lihat Progress Rapot Tahfidz | `super_admin`, `mudir`, `pj_tahfidz` |

> **Catatan Migrasi Data Role:** Saat implementasi, jalankan sinkronisasi permission default agar role `super_admin`, `mudir`, `wali_kelas`, dan `pj_tahfidz` di tabel `roles` otomatis menerima `rapor.progress` / `tahfidz.progress`.

### 2.2 Penempatan Menu di Sidebar (`resources/js/Components/ZenithShell.jsx`)

1. **Grup `Penilaian & E-Rapor` (`akademik-rapor`)**:
   - Menambahkan item **`Progress E-Rapor`** (`href: '/rapor/progress'`, `permissions: ['rapor.progress']`, `roles: ['super_admin', 'mudir', 'wali_kelas']`) di bagian atas grup (sebelum atau tepat setelah `Leger Nilai Akademik`).
2. **Grup `Tahfidz & Tahsin` (`tahfidz-quran`)**:
   - Menambahkan item **`Progress Rapot Tahfidz`** (`href: '/tahfidz/progress'`, `permissions: ['tahfidz.progress']`, `roles: ['super_admin', 'mudir', 'pj_tahfidz']`).

---

## 3. Rancangan Tampilan Dashboard Per Peran Utama

Semua dashboard menggunakan gaya visual **Zenith UI** (clean typographic cards, `tabular-nums`, batas `border-slate-200`, responsive grid, dark/light mode, dan terkunci otomatis pada **Semester Aktif**).

### 3.1 Dashboard Admin / TU (`super_admin`)
**Fokus:** Kesehatan sistem, kesiapan master data semester aktif, dan rekap operasional lintas divisi.

```text
+---------------------------------------------------------------------------------+
| Periode Aktif: Ganjil · 2025 - 2026 (Terbuka / Terkunci)  [Kelola Kurikulum ->] |
| Ahlan wa Sahlan, Administrator Akademik (Super Admin / TU)                      |
+---------------------------------------------------------------------------------+
| [Santri Aktif: 142]  [Asatidz/Akun: 24/22]  [Rombel Aktif: 6]  [Halaqah: 8]     |
+---------------------------------------+-----------------------------------------+
| RINGKASAN PROGRES RAPORT              | ANTREAN OPERASIONAL HARI INI            |
| - E-Rapor Akademik: 34/48 Mapel (71%) | - UKS Menunggu Verifikasi   : 2 laporan |
|   Raport Final/Terbit: 45/142         | - Tiket Sarpras Baru/Proses : 3 tiket   |
|   [Buka Progress E-Rapor ->]          | - Peminjaman Alat Menunggu  : 1 ajuan   |
| - E-Rapor Tahfidz : 62/142 Final      | - Pelanggaran Pembinaan     : 4 kasus   |
|   [Buka Progress Rapot Tahfidz ->]    |                                         |
+---------------------------------------+-----------------------------------------+
| PINTASAN ADMINISTRASI & DATA INDUK                                              |
| [Manajemen Kelas] [Pengguna & Asatidz] [Kurikulum & KKM] [Impor/Ekspor/Backup]  |
+---------------------------------------------------------------------------------+
```

- **Komponen Utama:**
  - **KPI Strip (4 Kartu):** Santri Aktif, Total Pengguna & Akun Login Aktif, Jumlah Rombel Semester Aktif, Jumlah Halaqah Aktif.
  - **Kartu Ringkasan Progress Raport:** Angka agregat E-Rapor & Rapot Tahfidz beserta tombol menuju `/rapor/progress` dan `/tahfidz/progress`.
  - **Panel Antrean Lintas Operasional:** Hitungan cepat item yang berstatus pending/aktif dari modul UKS, Sarpras, dan Pengasuhan.
  - **Aksi Cepat TU:** Tombol langsung ke `/manajemen-kelas`, `/asatidz`, `/kurikulum`, `/impor-ekspor`, `/jabatan-akses`.

---

### 3.2 Dashboard Mudir Ma'had (`mudir`)
**Fokus:** Pengawasan eksekutif mutu KBM, ketuntasan raport akademik & tahfidz, kedisiplinan, kesehatan, dan urgensi fasilitas pondok (read-only + verifikasi/pengesahan).

```text
+---------------------------------------------------------------------------------+
| Monitoring Pimpinan · Periode Aktif: Ganjil · 2025 - 2026                       |
| Ahlan wa Sahlan, Abdurrahman Dihya R, S.T. (Mudir Ma'had)                       |
+---------------------------------------------------------------------------------+
| [Santri Aktif: 142] [E-Rapor Siap: 71%] [Tahfidz Siap: 64%] [Sakit/Dirawat: 3]  |
+---------------------------------------+-----------------------------------------+
| KESIAPAN E-RAPOR & TAHFIDZ            | SOROTAN PENGASUHAN & KESEHATAN          |
| - Akademik: 34/48 Mapel tuntas        | - Sedang Sakit / Dirawat UKS : 3 santri |
|   (2 kelas belum lengkap nilai sikap) | - Sedang Izin Keluar / Pulang: 2 santri |
|   [Progress E-Rapor] [Cetak E-Rapor]  | - Izin Terlambat Kembali     : 1 santri |
| - Tahfidz : 5/8 Halaqah final         | - Pelanggaran Pembinaan Aktif: 4 kasus  |
|   [Progress Tahfidz] [Cetak Tahfidz]  |   [Buka Kesehatan] [Buka Pelanggaran]   |
+---------------------------------------+-----------------------------------------+
| RINGKASAN KEHADIRAN KBM & URGENSI SARPRAS                                       |
| - Rekap KBM Bulan Berjalan (Sakit/Izin/Alpha terbanyak) -> [Rekap Absensi Semua]|
| - Tiket Sarpras Mendesak / Tinggi (Mis. Kebocoran Atap Asrama) -> [Lihat Sarpras]|
+---------------------------------------------------------------------------------+
```

- **Komponen Utama:**
  - **KPI Strip Eksekutif:** Total Santri Aktif, Persentase Kesiapan E-Rapor, Persentase Kesiapan Raport Tahfidz, Jumlah Santri Dirawat UKS / Izin Aktif.
  - **Panel Mutu Raport:** Ringkasan ringkas + tautan langsung ke `/rapor/progress`, `/rapor/cetak`, `/tahfidz/progress`, dan `/tahfidz/cetak`.
  - **Panel Sorotan Santri (Asrama & UKS):** Daftar singkat santri yang sedang sakit aktif, izin terlambat, dan kasus pembinaan berat/sedang.
  - **Panel Sarpras Kritis:** Menampilkan tiket sarpras dengan urgensi `tinggi` atau `mendesak` yang masih terbuka.

---

### 3.3 Dashboard Pengampu Mapel (`ustadz`)
**Fokus:** Rutinitas mengajar KBM harian (jurnal & negative attendance), status siswa kelas yang diajar hari ini (sakit/izin), dan ketuntasan input nilai mapel yang diampu.

```text
+---------------------------------------------------------------------------------+
| Ahlan wa Sahlan, Ustadz Ahmad Fauzi, Lc. (Pengampu Mapel)    [+ Isi Jurnal KBM] |
+---------------------------------------------------------------------------------+
| [Mapel Diampu: 4] [Jurnal Bulan Ini: 18] [Nilai Selesai: 2/4] [Remedial: 5]    |
+---------------------------------------------------------------------------------+
| INFO SANTRI BERHALANGAN (SAKIT UKS / IZIN KELUAR) DI KELAS DIAMPU               |
| - Ahmad Zaki (7A Ikhwan) · Sedang Dirawat UKS sejak 26 Des (Demam)              |
| - Fathi Abdurrahman (8A Ikhwan) · Izin Keluar Pondok s/d 17:00                  |
+---------------------------------------------------------------------------------+
| TUGAS PENILAIAN MATA PELAJARAN SAYA (Semester Ganjil 2025 - 2026)               |
| +--------+-----------------+--------+--------+--------------+-----------------+ |
| | Kelas  | Mata Pelajaran  | Santri | KKM    | Status Input | Aksi            | |
| | 7A     | Fiqih Ibadah    | 24     | 75     | Proses       | [Isi Nilai ->]  | |
| | 8A     | Fiqih Ibadah    | 22     | 75     | Selesai      | [Lihat Nilai ->]| |
| | 7B     | Bahasa Arab     | 25     | 75     | Belum Mulai  | [Isi Nilai ->]  | |
| +--------+-----------------+--------+--------+--------------+-----------------+ |
+---------------------------------------------------------------------------------+
| [Riwayat Jurnal KBM]   [Rekap Absensi Pengampu]   [Daftar Remedial]  [Sarpras]  |
+---------------------------------------------------------------------------------+
```

- **Komponen Utama:**
  - **CTA Utama Header:** `Isi Jurnal & Absensi KBM` (`/kbm/jurnal`).
  - **Info Lintas Modul Otomatis:** Santri di kelas binaan/ajarnya yang sedang berstatus `dirawat` di UKS atau `izin` keluar agar pengampu tahu saat mengabsen di kelas.
  - **Tabel Mapel Diampu:** Hanya menampilkan `KelasMataPelajaran` milik `guru_pengampu_id = user.id` beserta tombol langsung membuka Leger Nilai kelas+mapel terkait.
  - **Catatan:** Pengampu Mapel **tidak** melihat menu Progress E-Rapor global maupun kelas/mapel guru lain.

---

### 3.4 Dashboard Wali Kelas (`wali_kelas`)
**Fokus:** Memastikan seluruh komponen rapor rombel binaannya tuntas (termasuk memantau guru mapel di kelasnya), memantau absensi KBM kelas, serta kondisi kedisiplinan & kesehatan anak asuh kelasnya.

```text
+---------------------------------------------------------------------------------+
| Rombel Binaan: Kelas 7A Ikhwan (24 Santri · KKM 75)   [Buka Progress E-Rapor ->]|
+---------------------------------------------------------------------------------+
| [Santri Kelas: 24] [Nilai Mapel: 8/12] [Komponen Non-Akademik: 3/4] [Final: 0]  |
+---------------------------------------+-----------------------------------------+
| CHECKLIST KELENGKAPAN RAPOR KELAS 7A  | KONDISI SANTRI KELAS 7A HARI INI        |
| [v] Minat & Ekskul     (24/24) [Buka] | - Sakit / UKS : 1 santri (Ahmad Zaki)   |
| [v] Sikap & Perilaku   (24/24) [Buka] | - Izin Keluar : 0 santri                |
| [!] Absensi & Prestasi (Belum) [Isi]  | - Pelanggaran Pembinaan: 2 santri       |
| [ ] Catatan Asatidz    (10/24) [Isi]  | - Absensi KBM Perlu Sinkron -> [Rekap]  |
+---------------------------------------+-----------------------------------------+
| MAPEL KELAS 7A YANG BELUM SELESAI INPUT NILAI (Koordinasi dengan Pengampu)      |
| - Bahasa Arab (Ust. Zaki Mubarak) · Status: Belum Mulai                         |
| - Akidah Akhlak (Ust. Ahmad Fauzi) · Status: Proses                             |
+---------------------------------------------------------------------------------+
```

- **Komponen Utama:**
  - **Checklist 5 Pilar E-Rapor Kelas Binaan:** Nilai Mapel, Minat & Ekskul, Sikap & Perilaku, Absensi & Prestasi (plus tombol sinkron dari KBM), Catatan Asatidz -> masing-masing punya link langsung ke halaman input.
  - **Pantauan Mapel Kelas Binaan:** Menampilkan mapel di kelas wali tersebut yang belum `selesai`/`terkunci` agar wali kelas dapat mengingatkan pengampu mapel terkait (detail lengkapnya tersedia di menu **Progress E-Rapor**).
  - **Kondisi Santri Kelas Binaan:** Ringkasan sakit UKS, izin, dan pelanggaran khusus santri di rombel yang diwalikannya.

---

### 3.5 Dashboard Sarpras (`sarpras`)
**Fokus:** Antrean tindak lanjut tiket kerusakan fasilitas, kontrol peminjaman/pengembalian barang, dan kesehatan kondisi inventaris aset pondok.

```text
+---------------------------------------------------------------------------------+
| Ahlan wa Sahlan, Ustadz Ridwan (Divisi / Koordinator Sarpras)   [Buka Sarpras ->]|
+---------------------------------------------------------------------------------+
| [Tiket Baru: 3] [Tiket Diproses: 2] [Peminjaman Menunggu: 2] [Aset Rusak: 4]    |
+---------------------------------------+-----------------------------------------+
| ANTREAN TIKET KERUSAKAN PRIORITAS     | PEMINJAMAN & JATUH TEMPO PENGEMBALIAN   |
| - [Mendesak] Kipas Kelas 8A Mati      | - [Menunggu] Proyektor LCD (Ust. Fauzi) |
|   Pelapor: Ust. Alvy · Lokasi: KLS-8A | - [Dipinjam] Sound Portable (Musyrif)   |
| - [Tinggi] Kran Wudhu Masjid Bocor    |   Estimasi Kembali: Hari ini 17:00      |
|   Pelapor: Ust. Salman · Lokasi: MSJ  |   [Kelola Peminjaman ->]                |
+---------------------------------------+-----------------------------------------+
| RINGKASAN KONDISI INVENTARIS PER LOKASI                                         |
| Komplek Banin (12 aset · 1 rusak ringan) | Komplek Banat (10 aset · 10 baik)    |
| Masjid Utama (8 aset · 1 rusak ringan)   | Ruang Kelas & Lab (24 aset)          |
+---------------------------------------------------------------------------------+
```

- **Komponen Utama:**
  - **KPI Strip Sarpras:** Tiket Masuk (`dilaporkan`/`baru`), Tiket Sedang Dikerjakan (`diproses`), Peminjaman Menunggu/Aktif Dipinjam, Jumlah Aset Kondisi Bermasalah (`rusak_ringan`/`rusak_berat`/`hilang`).
  - **Antrean Prioritas Tiket Kerusakan:** Diurutkan berdasarkan urgensi (`mendesak` -> `tinggi` -> `sedang` -> `rendah`) dengan tautan langsung ke `/sarpras?tab=laporan`.
  - **Daftar Peminjaman Alat & Kebutuhan:** Menampilkan permohonan menunggu persetujuan dan alat yang sedang dipinjam / melewati batas estimasi kembali (`/sarpras?tab=peminjaman`).
  - **Ringkasan Lokasi & Aset:** Ringkasan jumlah aset per `SarprasLokasi` (`/sarpras?tab=inventaris`).

---

### 3.6 Dashboard PJ Tahfidz (`pj_tahfidz`)
**Fokus:** Koordinasi lintas seluruh halaqah & mustawa, pemantauan keaktifan setoran harian muhaffizh/musyrifah, kesiapan sertifikasi PTM/PAM, dan akses cepat ke Progress Rapot Tahfidz.

```text
+---------------------------------------------------------------------------------+
| Koordinator Program Al-Qur'an · Semester Aktif        [Progress Rapot Tahfidz ->]|
+---------------------------------------------------------------------------------+
| [Halaqah Aktif: 8] [Santri Tahfidz: 142] [Setoran Hari Ini: 54] [Final: 40/142] |
+---------------------------------------+-----------------------------------------+
| MONITORING AKTIVITAS HALAQAH HARI INI | KANDIDAT & AGENDA SERTIFIKASI (PTM/PAM) |
| - Halaqah Abu Bakar (Ust. Putra) : 14 | - Belum Terbit Sertifikat Juz: 6 santri |
| - Halaqah Khadijah (Ustdz. Rifda): 16 | - Siap Cetak E-Rapor Tahfidz : 40     |
| - Halaqah Umar (Belum input hari ini) |   [Buka PTM/PAM]  [Cetak Raport ->]     |
+---------------------------------------+-----------------------------------------+
| RINGKASAN CAPAIAN PER MUSTAWA (Mustawa 1 Tahsin - Mustawa 6 Tahfizh)            |
| Mustawa 1 (Tahsin): 30 santri · 80% nilai terisi                                |
| Mustawa 2-6       : 112 santri · Rata-rata setoran minggu ini 4.2 hal/santri    |
+---------------------------------------------------------------------------------+
```

- **Komponen Utama:**
  - **KPI Strip Tahfidz:** Total Halaqah Aktif, Total Santri Tergabung Halaqah, Setoran Tercatat Hari Ini / Minggu Ini, dan Status Raport Tahfidz Final/Published.
  - **Monitor Keaktifan Halaqah:** Menandai halaqah mana yang aktif mencatat setoran hari ini/minggu ini vs yang belum ada aktivitas (membantu PJ Tahfidz melakukan pembinaan muhaffizh).
  - **Pintasan Utama:** Menuju `/tahfidz/progress` (**Progress Rapot Tahfidz**), `/tahfidz/halaqah`, `/tahfidz/sertifikasi`, dan `/tahfidz/cetak`.

---

### 3.7 Dashboard PJ Kesehatan / UKS (`kesehatan`)
**Fokus:** Triase cepat laporan santri sakit mendadak dari kelas KBM dan pemantauan santri yang sedang dalam perawatan UKS.

```text
+---------------------------------------------------------------------------------+
| Unit Kesehatan Santri (UKS)                           [+ Catat Santri Sakit]    |
+---------------------------------------------------------------------------------+
| [Menunggu Verifikasi: 2] [Sedang Sakit/Dirawat: 3] [Sembuh: 14] [Ditolak: 1]    |
+---------------------------------------------------------------------------------+
| ANTREAN LAPORAN SAKIT DARI KELAS KBM (BUTUH PEMERIKSAAN UKS)                    |
| - Muhammad Hanif (7A Ikhwan) · Dilaporkan Ust. Fauzi · Keluhan: Pusing saat KBM |
|   [Verifikasi & Tangani di Modul Kesehatan ->]                                  |
+---------------------------------------------------------------------------------+
| SANTRI SEDANG DIRAWAT / IZIN SAKIT AKTIF                                        |
| +---------------------+----------+------------+----------------------+--------+ |
| | Nama Santri         | Kelas    | Sejak Tgl  | Gejala / Keterangan  | Status | |
| | Ahmad Zaki          | 7A       | 26 Des     | Demam ringan, istirah| Dirawat| |
| | Aisyah Humaira      | 8A Akhwat| 25 Des     | Radang tenggorokan   | Dirawat| |
| +---------------------+----------+------------+----------------------+--------+ |
+---------------------------------------------------------------------------------+
```

- **Komponen Utama:**
  - **KPI Strip Kesehatan:** Menunggu Verifikasi (`menunggu_verifikasi`), Sedang Dirawat (`dirawat`), Sembuh Semester Aktif (`sembuh`), Ditolak (`ditolak`).
  - **Panel Triase Menunggu Verifikasi:** Menampilkan laporan mendadak yang masuk dari jurnal KBM asatidz sehingga petugas UKS langsung melihat antrean pemeriksaan tanpa perlu membuka tabel riwayat dulu.
  - **Tabel Pasien Aktif UKS:** Santri dengan status `dirawat` pada semester aktif, lengkap dengan tombol aksi menuju `/kesehatan` untuk update kondisi atau tandai sembuh.

---

### 3.8 Catatan Peran Pelengkap (`musyrif` & `pengampu_tahfidz`)
Agar seluruh 9 peran pada sistem tetap memiliki pengalaman dashboard yang utuh saat login tunggal:
- **Musyrif Asrama (`musyrif`):** KPI santri aktif, izin keluar pondok aktif, izin terlambat kembali, pelanggaran pembinaan aktif, ringkasan absensi shalat/asrama hari ini, serta aksi cepat **Catat Izin/Pelanggaran** dan **Absensi Harian**.
- **Pengampu Tahfidz (`pengampu_tahfidz`):** KPI jumlah santri di halaqah binaan sendiri, progress setoran hari ini, kelengkapan penilaian mustawa/kehadiran bulanan halaqahnya, serta aksi cepat **Input Setoran Harian** dan **Penilaian Mustawa**.

---

## 4. Rancangan Dua Menu Progress Baru

### 4.1 Menu `Progress E-Rapor` (`/rapor/progress`)
- **Hak Akses:** `super_admin` (Admin/TU), `mudir`, `wali_kelas` (permission: `rapor.progress`).
- **Controller:** `App\Http\Controllers\Rapor\ProgressRaporController@index` (atau method khusus di `CetakRaportController` / service tersendiri `RaporProgressService`).
- **Cakupan Data:**
  - **Admin & Mudir:** Seluruh rombel aktif dan seluruh mata pelajaran pada semester aktif.
  - **Wali Kelas:** Hanya rombel yang `wali_kelas_id = user.id` beserta seluruh mata pelajaran di rombel tersebut (sehingga Wali Kelas bisa mengawasi seluruh mapel di kelas binaannya, termasuk mapel yang diampu oleh ustadz lain).
- **Isi Halaman (`resources/js/Pages/Rapor/Progress/Index.jsx`):**
  1. **KPI Ringkasan E-Rapor** (Santri Aktif, Rombel, Mapel Selesai Input + progress bar %, Raport Final/Published).
  2. **Kartu / Tabel Kesiapan Lengkap per Rombel:**
     - Progress Nilai Mapel (`X / Y Mapel`)
     - Progress Non-Akademik: **Minat & Ekskul**, **Sikap & Perilaku**, **Absensi & Prestasi**, **Catatan Asatidz** (`X / Total Santri`)
     - Status Raport Akhir (`Draft`, `Final`, `Published`)
     - Pintasan ke halaman **Leger Nilai** / **Cetak E-Rapor** sesuai hak akses user.
  3. **Tabel Detail Progres Input Nilai Mapel** dengan filter `Kelas`, `Status Input` (`Semua`, `Belum`, `Proses`, `Selesai`, `Terkunci`), dan pencarian nama mapel/pengampu.

### 4.2 Menu `Progress Rapot Tahfidz` (`/tahfidz/progress`)
- **Hak Akses:** `super_admin` (Admin/TU), `mudir`, `pj_tahfidz` (permission: `tahfidz.progress`).
- **Controller:** `App\Http\Controllers\Tahfidz\TahfidzProgressController@index` (memanfaatkan `TahfidzWorkspaceService`).
- **Cakupan Data:** Seluruh Mustawa (`TahfidzMustawa`) dan Halaqah (`TahfidzHalaqah`) aktif pada tahun ajaran/semester aktif.
- **Isi Halaman (`resources/js/Pages/Tahfidz/Progress/Index.jsx`):**
  1. **KPI Ringkasan Raport Tahfidz:** Total Halaqah Aktif, Total Santri Halaqah, Nilai Mustawa/Juz Terisi (`X / Total Santri`), Raport Tahfidz `Final` & `Published`.
  2. **Kartu Ringkasan per Mustawa** (Mustawa 1 Tahsin hingga Mustawa 6 Tahfizh): jumlah halaqah, jumlah santri, dan persentase ketuntasan penilaian + finalisasi.
  3. **Tabel Detail Progres per Halaqah:**
     - Kolom: Mustawa, Nama Halaqah (`Banin`/`Banat`), Muhaffizh/Musyrifah, Jumlah Santri, Aktivitas Setoran Semester Ini, Nilai Akhir Terisi (`X/Y`), Kehadiran Bulanan Terisi (`X/Y`), Status Raport (`Draft` / `Final` / `Published`), serta tombol pintasan `Lihat Penilaian` (jika punya `tahfidz.nilai`) atau `Cetak & Verifikasi` (jika punya `tahfidz.cetak`).
  4. **Filter:** Mustawa, Gender (`Semua`, `Banin`, `Banat`), Status Kesiapan (`Semua`, `Belum Lengkap`, `Siap Final`, `Sudah Final/Published`).

---

## 5. Rekomendasi Arsitektur & Contoh Skenario Nyata Rangkap Peran

Sistem saat ini (`User::roleCodes()`, tabel `role_user`, dan `HandleInertiaRequests`) **sudah mendukung 1 akun memiliki banyak peran sekaligus** (contoh pada seeder: `Ustadzah Rifda` memegang `pengampu_tahfidz` + `wali_kelas`). Namun bila tidak dirancang khusus di level Dashboard dan Query Scope, rangkap peran sering memicu masalah:
1. Dashboard menumpuk panjang ke bawah (*information overload*),
2. Data pribadi (misal: mapel yang saya ajar) bercampur dengan data monitoring global (misal: saat menjadi Mudir),
3. Query kelas/santri terkunci ke 1 peran saja (bug klasik: hanya cek `user.role === 'wali_kelas'` alih-alih `user.roles`).

### 5.1 Lima Rekomendasi Teknis & UX untuk Rangkap Peran

1. **Composable Role-Section Architecture (Bukan `if / else if` Tunggal)**
   - Backend (`DashboardController` + `DashboardSummaryService`) membangun payload per blok domain (`adminOverview`, `mudirOverview`, `waliKelasWorkspace`, `pengampuMapelWorkspace`, `pjTahfidzWorkspace`, `pengampuTahfidzWorkspace`, `kesehatanWorkspace`, `sarprasWorkspace`, `musyrifWorkspace`) berdasarkan **`$user->roleCodes()`** dan **`$user->hasPermission(...)`**, **bukan** berdasarkan `$user->role` tunggal.
   - Jika user punya 2 atau 3 peran, backend mengembalikan data masing-masing blok yang relevan saja (null untuk blok yang bukan perannya).
2. **Unified "Tugas Mendesak Hari Ini" (*Action Strip* di Bagian Atas)**
   - Khusus pengguna rangkap peran, tampilkan 1 strip ringkas berisi hal yang butuh tindakan segera lintas amanah (maksimal 4 badge clickable), misalnya:
     `[1 Mapel Belum Input Nilai] · [2 Nilai Sikap Kelas 7A Belum Lengkap] · [1 Halaqah Belum Setoran Hari Ini]`.
3. **Mode Fokus Peran (*Role View Switcher*) di Header Dashboard**
   - Tampilkan *pill/tab* ringan di bagian atas dashboard bila `user.roles.length > 1`:
     - **`Semua Amanah` (Default):** Menampilkan strip tugas gabungan + seluruh seksi milik peran user secara tersusun rapi (diurutkan dari tugas harian personal -> amanah pembinaan/koordinasi -> monitoring eksekutif).
     - **`Fokus: <Nama Peran>`:** Memfilter tampilan dashboard hanya untuk 1 topi kerja tertentu (mis. sedang jam KBM klik *Fokus: Pengampu Mapel*; sedang rapat evaluasi klik *Fokus: Wali Kelas*), dengan preferensi tersimpan di `localStorage` bila diinginkan.
4. **Pemisahan Scope Query yang Ketat ("Milik Saya" vs "Kelolaan/Lembaga")**
   - Jika seseorang merangkap **Mudir + Pengampu Mapel** atau **Admin + Wali Kelas**, jangan menggabungkan data *pengajaran pribadi* dengan data *pengawasan lembaga* dalam 1 tabel:
     - Blok **Mapel yang Saya Ampu** tetap memfilter `guru_pengampu_id = user.id` (hanya mapel dia saja agar tidak tertukar saat hendak input nilai).
     - Blok **Progress E-Rapor** (di menu `/rapor/progress`) tetap menampilkan keseluruhan lembaga sesuai hak akses `Mudir`/`Admin`.
5. **Deduplikasi Data Lintas Blok**
   - Kartu **Santri Sakit / Izin di Kelas** tidak perlu ditampilkan dua kali jika user merangkap `Wali Kelas` dan `Pengampu Mapel` pada kelas yang sama; cukup gabungkan dengan label sumber konteks (mis. `Kelas 7A (Wali Kelas & Mapel Fiqih)`).
   - Menu **Sidebar** sudah otomatis menggabungkan seluruh menu yang diizinkan (`union` permissions), sedangkan pemisahan menu **Progress E-Rapor** dan **Progress Rapot Tahfidz** membuat Beranda tetap ringkas walau user memegang 3 peran sekaligus.

### 5.2 Contoh Skenario Nyata Rangkap Peran di Pesantren

| No | Skenario Nyata di Ma'had | Kombinasi Peran (`roles[]`) | Alur Penggunaan Dashboard & Menu Saat Login |
| :--- | :--- | :--- | :--- |
| **1** | **Ustadzah Pembina Utama** (membina Halaqah Tahfidz Banat, sekaligus Wali Kelas 8A Akhwat, dan mengajar mapel di kelas tersebut) | `pengampu_tahfidz` + `wali_kelas` + `ustadz` | **Di Dashboard:** Terlihat *Role Switcher* (`Semua Amanah` \| `Wali Kelas` \| `Pengampu Mapel` \| `Musyrif Tahfidz`). Strip atas langsung memberi tahu *"Kelas 8A: 2 mapel belum selesai · Halaqah Khadijah: 3 santri belum setoran minggu ini"*. Di bawahnya muncul checklist rapor Kelas 8A, daftar mapel yang diampu, dan ringkasan halaqah. **Di Sidebar:** Memiliki menu **Progress E-Rapor** (terfilter hanya Kelas 8A Akhwat miliknya), KBM, Rapor, dan Tahfidz Halaqah Binaan. |
| **2** | **Mudir yang Tetap Mengajar Kitab Ulya** (Pimpinan pondok yang mengampu mapel Tafsir/Aqidah di Kelas 11–12) | `mudir` + `ustadz` | **Di Dashboard:** Seksi atas menampilkan *Monitoring Eksekutif Ma'had* (ringkasan rapor, UKS, pelanggaran, sarpras kritis). Seksi khusus di bawahnya menampilkan *Jadwal/Mapel yang Saya Ampu* (`Tafsir Kelas 11B`) lengkap dengan tombol `Isi Jurnal KBM` & `Isi Nilai Tafsir`. Jadi Mudir bisa langsung input nilai mapelnya tanpa harus mencari di tengah 48 mapel seluruh ma'had. **Di Sidebar:** Tetap bisa buka **Progress E-Rapor** & **Progress Rapot Tahfidz** skala seluruh pondok. |
| **3** | **Koordinator Tahfidz Merangkap Pengampu Halaqah Khusus / Tahfidz Kelas** | `pj_tahfidz` + `pengampu_tahfidz` | **Di Dashboard:** Seksi 1 menampilkan *Radar Seluruh Halaqah* (mana muhaffizh yang belum input setoran, total kandidat PTM/PAM, progress raport tahfidz global); Seksi 2 menampilkan daftar santri di *Halaqah Binaan Sendiri* untuk input setoran cepat. **Di Sidebar:** Mendapat menu **Progress Rapot Tahfidz** untuk pantau semua mustawa & halaqah. |
| **4** | **Musyrif Asrama Merangkap PJ Kesehatan (UKS) atau Tim Sarpras Asrama** | `musyrif` + `kesehatan` *(atau `musyrif` + `sarpras`)* | **Di Dashboard:** Di pagi hari saat cek kamar asrama, 1 layar langsung menampilkan *Antrean Verifikasi Sakit dari Kelas* (UKS), *Santri Sedang Izin Keluar/Terlambat* (Musyrif), dan/atau *Tiket Kerusakan Fasilitas Asrama* (Sarpras). Tidak perlu login dengan 2 akun berbeda. |
| **5** | **Staf Tata Usaha Merangkap Wali Kelas** | `super_admin` + `wali_kelas` | **Di Dashboard:** Panel TU menampilkan statistik sistem & antrean operasional; ditambah blok khusus *Rombel Binaan Saya* agar saat musim rapor ia tetap fokus melihat checklist santri kelasnya sendiri di luar tugas administrasi umum. |

---

## 6. Rancangan Arsitektur Kode & Daftar Berkas Terdampak

### 6.1 Backend (PHP / Laravel 13)
1. [app/Support/PermissionCatalog.php](file:///D:/Project/mafatih/akademik/app/Support/PermissionCatalog.php)
   - Tambah permission `rapor.progress` (default: `super_admin`, `mudir`, `wali_kelas`) dan `tahfidz.progress` (default: `super_admin`, `mudir`, `pj_tahfidz`).
2. `app/Services/Dashboard/RoleDashboardService.php` *(baru)*
   - Menyediakan builder terpisah per domain peran (`buildAdminSection`, `buildMudirSection`, `buildWaliKelasSection`, `buildPengampuMapelSection`, `buildPjTahfidzSection`, `buildPengampuTahfidzSection`, `buildKesehatanSection`, `buildSarprasSection`, `buildMusyrifSection`, serta `buildUrgentTasks`).
   - Mematuhi kaidah single active period lock (`Semester::where('is_active', true)`).
3. [app/Http/Controllers/DashboardController.php](file:///D:/Project/mafatih/akademik/app/Http/Controllers/DashboardController.php)
   - Memanggil `RoleDashboardService` berdasarkan `$user->roleCodes()` & `$user->resolvedPermissions()`, mengirim props modular ke `Dashboard.jsx`.
4. `app/Http/Controllers/Rapor/ProgressRaporController.php` *(baru)*
   - Menyajikan data lengkap Progress E-Rapor (KPI, kesiapan 5 komponen per rombel, progres nilai per kelas-mapel) untuk `super_admin`, `mudir` (global), dan `wali_kelas` (rombel binaan).
5. `app/Http/Controllers/Tahfidz/TahfidzProgressController.php` *(baru)*
   - Menyajikan data lengkap Progress Rapot Tahfidz (KPI, ringkasan per mustawa, progres per halaqah mencakup setoran, penilaian, kehadiran, finalisasi/publikasi) untuk `super_admin`, `mudir`, dan `pj_tahfidz`.
6. [routes/web.php](file:///D:/Project/mafatih/akademik/routes/web.php)
   - Tambah `GET /rapor/progress` (`middleware('permission:rapor.progress')`, name: `rapor.progress.index`).
   - Tambah `GET /tahfidz/progress` (`middleware('permission:tahfidz.progress')`, name: `tahfidz.progress.index`).
7. Migrasi sinkronisasi permission `database/migrations/2026_12_27_xxxxxx_add_progress_rapor_permissions_to_roles.php` *(atau seeder sync aman)* agar database yang sudah berjalan otomatis memiliki `rapor.progress` dan `tahfidz.progress` pada role terkait.

### 6.2 Frontend (React / Inertia / Tailwind)
1. [resources/js/Components/ZenithShell.jsx](file:///D:/Project/mafatih/akademik/resources/js/Components/ZenithShell.jsx)
   - Tambahkan entri `Progress E-Rapor` (`/rapor/progress`) pada `NAV_GROUPS` grup `akademik-rapor`.
   - Tambahkan entri `Progress Rapot Tahfidz` (`/tahfidz/progress`) pada `NAV_GROUPS` grup `tahfidz-quran`.
2. [resources/js/Pages/Dashboard.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Dashboard.jsx) + komponen modular di `resources/js/Components/Dashboard/`:
   - `RoleFocusBar.jsx` (strip *Tugas Mendesak* + pemilih mode *Semua Amanah* / per peran untuk pengguna rangkap peran)
   - `AdminSection.jsx`, `MudirSection.jsx`, `WaliKelasSection.jsx`, `PengampuMapelSection.jsx`, `SarprasSection.jsx`, `PjTahfidzSection.jsx`, `PengampuTahfidzSection.jsx`, `KesehatanSection.jsx`, `MusyrifSection.jsx`.
3. `resources/js/Pages/Rapor/Progress/Index.jsx` *(baru)*
   - Halaman khusus **Progress E-Rapor** (memindahkan & memperkaya panel kesiapan rombel + tabel mapel yang sebelumnya di `Dashboard.jsx` ditambah progress komponen non-akademik).
4. `resources/js/Pages/Tahfidz/Progress/Index.jsx` *(baru)*
   - Halaman khusus **Progress Rapot Tahfidz** (KPI, ringkasan per mustawa, tabel progres per halaqah dengan filter & tautan aksi).

---

## 7. Tahapan Eksekusi Bertahap

### Fase 1: Perencanaan & Persetujuan Desain *(Selesai)*
- [x] Audit `DashboardController.php`, `Dashboard.jsx`, `PermissionCatalog.php`, `ZenithShell.jsx`, `routes/web.php`, dan dukungan multi-role `User.php`.
- [x] Susun rancangan dashboard 7 peran utama (+ peran pelengkap), desain 2 menu Progress baru, serta pola & skenario rangkap peran.
- [x] Review dan persetujuan rancangan oleh pengguna.

### Fase 2: Backend Permissions, Routing & Services
- [x] Tambahkan `rapor.progress` & `tahfidz.progress` di `PermissionCatalog.php` serta migrasi sinkronisasi role di DB.
- [x] Implementasi `RoleDashboardService` + pembaruan `DashboardController`.
- [x] Implementasi `ProgressRaporController` (`/rapor/progress`) dan `TahfidzProgressController` (`/tahfidz/progress`) beserta route di `routes/web.php`.

### Fase 3: Frontend Sidebar, Dashboard Modular & 2 Halaman Progress
- [x] Perbarui `ZenithShell.jsx` untuk menu `Progress E-Rapor` dan `Progress Rapot Tahfidz`.
- [x] Bangun `resources/js/Pages/Rapor/Progress/Index.jsx` dan `resources/js/Pages/Tahfidz/Progress/Index.jsx`.
- [x] Refaktor `Dashboard.jsx` menjadi komponen adaptif per peran dengan dukungan *Role Switcher* & *Tugas Mendesak* untuk skenario rangkap peran.

### Fase 4: Verifikasi Build, Pengujian Otomatis & Code Quality
- [x] Buat/perbarui Feature Test PHPUnit untuk menguji akses `dashboard`, `/rapor/progress`, `/tahfidz/progress` pada semua peran termasuk skenario rangkap peran (menggunakan akun tunggal & multi-role).
- [x] Jalankan `vendor/bin/pint --dirty --format agent`, `npm run build`, dan seluruh test suite terkait.

---

## 8. Analisis Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| **Role existing di DB belum punya key `rapor.progress` / `tahfidz.progress`** | Admin, Mudir, Walas, atau PJ Tahfidz mendapat `403` saat membuka menu Progress baru | Buat migration yang menyinkronkan 2 permission baru tersebut ke `roles` (`super_admin`, `mudir`, `wali_kelas`, `pj_tahfidz`) secara idempoten (hanya menambah jika belum ada, tanpa menimpa kustomisasi lain). |
| **Query Dashboard menjadi lambat karena menghitung data dari banyak modul sekaligus** | Waktu muat `/dashboard` meningkat pada pengguna multi-role atau Admin/Mudir | Jalankan query hanya untuk seksi yang benar-benar dimiliki user (`hasAnyRole` / `hasAnyPermission`), gunakan query agregat (`COUNT` / `withCount` / `groupBy`), dan pindahkan tabel berat E-Rapor & Tahfidz ke halaman Progress terpisah. |
| **Pengguna rangkap peran bingung membedakan konteks "Kelas Saya" vs "Semua Kelas"** | Salah melihat atau menyangka data lembaga adalah tugas pribadinya | Gunakan label judul blok yang eksplisit (*"Mapel yang Saya Ampu"* vs *"Rombel Binaan Saya (Wali Kelas)"* vs *"Monitoring Seluruh Ma'had"*), serta sediakan *Mode Fokus Peran* di bagian atas dashboard. |
| **Super Admin membuat peran kustom di `/jabatan-akses`** | Dashboard bergantung hardcoded pada kode peran | Evaluasi akses selalu berbasis kombinasi `roleCodes()` **dan** `permissions` (`PermissionCatalog`), sehingga peran kustom yang diberi izin tertentu tetap mendapatkan blok dashboard & menu progress yang sesuai. |
