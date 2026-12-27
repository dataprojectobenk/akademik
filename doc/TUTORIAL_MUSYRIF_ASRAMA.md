# Panduan Lengkap Penggunaan Aplikasi — Peran Musyrif Asrama

Dokumen ini adalah panduan operasional rinci untuk peran tunggal **Musyrif Asrama (`musyrif`)** pada Sistem Informasi Manajemen & Akademik **Ma'had Mafatih**. Musyrif Asrama bertugas mengelola operasional kepengasuhan harian santri lintas seluruh rombel/asrama, meliputi pemantauan data induk santri (baca-saja), pencatatan absensi shalat berjamaah & kegiatan asrama (*Negative Attendance*) beserta master sesi kegiatannya, pengelolaan catatan pelanggaran & pembinaan santri, pencatatan perizinan keluar/pulang beserta pasal tata tertibnya, serta pelaporan kerusakan atau peminjaman alat sarpras asrama.

> [!NOTE]
> **Video Demo Penggunaan Peran Musyrif Asrama (`doc/video/`):**
> - **Video Demo Lengkap (`musyrif` — Ustadz Salman Al-Hafizh, S.Pd.I.):** [11-demo-musyrif-asrama.mp4](video/11-demo-musyrif-asrama.mp4)

---

## Daftar Isi

1. [Cakupan Hak Akses & Kewenangan Khusus Musyrif Asrama](#1-cakupan-hak-akses--kewenangan-khusus-musyrif-asrama)
2. [Masuk ke Sistem & Mengenal Beranda Musyrif Asrama](#2-masuk-ke-sistem--mengenal-beranda-musyrif-asrama)
3. [Memantau Data Santri & Biodata (Mode Baca-Saja)](#3-memantau-data-santri--biodata-mode-baca-saja)
4. [Absensi Santri Harian (Master Sesi, Input Sesi, Rekap & Ekspor Excel)](#4-absensi-santri-harian-master-sesi-input-sesi-rekap--ekspor-excel)
5. [Pelanggaran, Pembinaan, Tata Tertib & Perizinan Keluar Pondok (+ Ekspor Excel)](#5-pelanggaran-pembinaan-tata-tertib--perizinan-keluar-pondok--ekspor-excel)
6. [Koordinasi Sarpras Asrama (Lapor Kerusakan & Peminjaman Alat)](#6-koordinasi-sarpras-asrama-lapor-kerusakan--peminjaman-alat)
7. [Beranda Akhir & Pembaruan KPI Kepengasuhan](#7-beranda-akhir--pembaruan-kpi-kepengasuhan)

---

## 1. Cakupan Hak Akses & Kewenangan Khusus Musyrif Asrama

Akun **Musyrif Asrama (`musyrif`)** memiliki izin `dashboard.view`, `santri.view`, `pesantren.absensi`, `pesantren.pelanggaran`, dan `pesantren.sarpras`.

### Menu yang Tersedia di Sidebar (`5` menu di `3` grup):
1. **Ringkasan:** Beranda (`/dashboard`)
2. **Master & Kurikulum:** Data Santri & Biodata (`/santri`) — mode baca-saja (`santri.view`)
3. **Manajemen Pesantren:**
   - Absensi Santri Harian (`/absensi-harian`)
   - Pelanggaran & Perizinan (`/pelanggaran`)
   - Koordinasi Sarpras (`/sarpras`) — mode pelapor/pemohon (`pesantren.sarpras`)

> [!IMPORTANT]
> **Perbedaan Kewenangan Musyrif Asrama vs Wali Kelas & Mudir:**
> - **Cakupan Lintas Rombel (Seluruh Pondok):** Berbeda dengan Wali Kelas yang hanya dapat mencatat absensi harian/pelanggaran untuk rombel binaannya saja, **Musyrif Asrama** berwenang mencatat untuk **seluruh santri lintas kelas/asrama**.
> - **Pengelolaan Master Kepengasuhan:** Hanya **Musyrif Asrama** dan **Super Admin** yang memiliki tab **Sesi Kegiatan** (menambah/mengubah jadwal kegiatan pondok di `/absensi-harian`) serta tab **Tata Tertib & Poin** (menambah/mengubah pasal dan bobot poin di `/pelanggaran`).
> - **Sarpras:** Musyrif bertindak sebagai pelapor kerusakan fasilitas asrama dan peminjam alat (tanpa akses mengubah master lokasi/aset atau menyetujui tiket).

---

## 2. Masuk ke Sistem & Mengenal Beranda Musyrif Asrama

### 2.1 Masuk ke Sistem (`/login`)

1. Buka halaman login aplikasi (`http://127.0.0.1:8000/login`).
2. Masukkan **Username** (`musyrif`) dan **Kata Sandi**, lalu klik **Masuk ke Sistem**.

![Halaman Login Akun Musyrif Asrama](gambar/musyrif/01-login-musyrif.png)

### 2.2 Beranda Musyrif Asrama (`/dashboard`)

Setelah berhasil masuk, **Beranda** menampilkan dasbor tunggal **Musyrif Asrama** tanpa bar rangkap peran:
- **Header:** badge **`Musyrif Asrama`**, periode aktif (`Ganjil · 2025 - 2026`), tanggal titimangsa (`23 Desember 2026`), dan tombol cepat **Pelanggaran & Perizinan →**.
- **4 Kartu KPI:** **SEDANG IZIN KELUAR**, **IZIN TERLAMBAT**, **PELANGGARAN PEMBINAAN**, dan **ABSENSI HARIAN HARI INI**.
- **Pintasan Aksi:** tombol **Catat Pelanggaran & Izin →**, **Absensi Santri Harian**, dan **Lapor Kerusakan Sarpras**.

![Beranda Awal Musyrif Asrama Tanpa Rangkap Peran](gambar/musyrif/02-beranda-musyrif.png)

---

## 3. Memantau Data Santri & Biodata (Mode Baca-Saja)

Menu **Data Santri & Biodata** (`/santri`) menyediakan akses pencarian biodata santri dan orang tua/wali untuk kebutuhan koordinasi asrama:

1. Gunakan kolom **Cari NIS, NISN, atau nama...**, filter **Semua Kelas**, dan filter **Semua Status**, lalu klik **Cari**.
2. Karena peran `musyrif` hanya membawa izin `santri.view` (bukan `santri.manage`), tombol tambah/ubah/hapus data induk santri tidak ditampilkan.

![Halaman Data Santri dan Biodata Mode Baca-Saja](gambar/musyrif/03-data-santri-readonly.png)

---

## 4. Absensi Santri Harian (Master Sesi, Input Sesi, Rekap & Ekspor Excel)

Menu **Absensi Santri Harian** (`/absensi-harian`) dipakai untuk memantau kehadiran shalat berjamaah serta kegiatan asrama dengan metode *Negative Attendance* (semua santri bawaannya `Hadir`, cukup tandai yang berhalangan).

### 4.1 Mengelola Master Sesi Kegiatan (Tab `Sesi Kegiatan`)

Secara bawaan tersedia `7` sesi (`SUBUH`, `APEL_PAGI`, `DZUHUR`, `ASHAR`, `MAGHRIB`, `ISYA`, `MALAM`). Musyrif dapat menambah sesi baru sesuai program asrama:

1. Buka tab **Sesi Kegiatan**, lalu klik **+ Tambah Sesi**.
2. Isi **Kode** (contoh: `TAHAJUD`), **Nama Sesi** (`Shalat Tahajud & Murojaah Subuh`), **Kategori** (`Shalat Wajib`), **Jam Target** (`03:45`), dan status **Aktif**, lalu simpan.
3. Gunakan tombol **Ubah** pada masing-masing baris bila ingin menyesuaikan jam target atau menonaktifkan sesi sementara.

![Tab Sesi Kegiatan Menampilkan Penambahan Sesi TAHAJUD](gambar/musyrif/04-absensi-master-kegiatan.png)

### 4.2 Input Absensi Harian & Deteksi Otomatis UKS/Izin (Tab `Input Absensi Kegiatan`)

1. Pilih **Kelas / Rombel** (contoh: `7A Ikhwan`), **Sesi Kegiatan** (contoh: `Apel & Kegiatan Pagi (06:45)`), dan **Tanggal** (`2026-12-27`).
2. Sistem otomatis memunculkan banner **Deteksi Otomatis Kesehatan (UKS) & Perizinan Aktif** apabila ada santri yang sedang dirawat di UKS atau sedang izin keluar (contoh: `Ahmad Zayd: Dirawat di UKS`), sekaligus menandai status awalnya (`S` — Sakit dengan keterangan otomatis `Demam ringan & pusing`).
3. Biarkan santri lain pada status `Hadir` (atau ubah ke `S`/`I`/`A`/`T` bila perlu), isi **Catatan Pengawas / Musyrif (Opsional)** (contoh: `"Apel pagi asrama berjalan tertib dan lengkap."`), lalu klik **Simpan Absensi**.

![Tab Input Absensi Kegiatan dengan Deteksi Otomatis UKS](gambar/musyrif/05-absensi-input-sesi.png)

### 4.3 Rekapitulasi Kehadiran, Riwayat Sesi & Ekspor Excel (Tab `Rekap Kehadiran`)

1. Pindah ke tab **Rekap Kehadiran**. Pilih **Periode Rekap** (`Per Bulan` atau `Satu Semester`), **Bulan** (`Desember 2026`), dan **Filter Sesi Kegiatan**.
2. Halaman menampilkan ringkasan (`Total Sesi Tercatat: 2`, `Rata-Rata Hadir: 50%`), rincian kehadiran tiap santri (`HADIR`, `S`, `I`, `A`, `T`, `% HADIR`), serta tabel **Riwayat Pencatatan Sesi** beserta pencatat dan tombol **Buka** untuk meninjau ulang sesi tersebut.
3. Klik tombol **Ekspor Excel** (`/absensi-harian/export`) di kanan atas untuk mengunduh rekap absensi `.xlsx` sesuai kelas, bulan, dan filter sesi yang dipilih.

![Tab Rekap Kehadiran Riwayat Sesi dan Tombol Ekspor Excel](gambar/musyrif/06-absensi-rekap-ekspor.png)

---

## 5. Pelanggaran, Pembinaan, Tata Tertib & Perizinan Keluar Pondok (+ Ekspor Excel)

Menu **Pelanggaran & Perizinan** (`/pelanggaran`) memiliki `4` kartu ringkasan atas dan `4` tab utama:

### 5.1 Tindak Lanjut Pembinaan Pelanggaran (Tab `Catatan Pelanggaran`)

1. Pada tab **Catatan Pelanggaran**, klik **+ Pelanggaran** untuk mencatat pelanggaran baru (mendukung pencarian cepat nama/NIS santri dan pengisian poin otomatis dari pasal tata tertib).
2. Untuk menindaklanjuti kasus yang masih berstatus `Tercatat`, klik tombol **Pembinaan** pada baris santri (contoh: `Ahmad Zayd` — *"Terlambat menghadiri apel pagi."*).
3. Ubah status menjadi **`Dalam Pembinaan`** (atau `Selesai` jika sudah tuntas), isi uraian pembinaan (contoh: `"Teguran lisan dan tugas piket kebersihan masjid ba'da Ashar"`), lalu simpan hingga status berubah menjadi `Dalam Pembinaan`.

![Daftar Catatan Pelanggaran Setelah Status Ahmad Zayd Menjadi Dalam Pembinaan](gambar/musyrif/07-pelanggaran-pembinaan.png)

### 5.2 Akumulasi Poin & Master Pasal Tata Tertib (Tab `Akumulasi Poin` & `Tata Tertib & Poin`)

- Tab **Akumulasi Poin** merangkum total poin pelanggaran tiap santri selama semester aktif agar musyrif mudah memantau santri yang mendekati ambang pembinaan khusus.
- Tab **Tata Tertib & Poin** (khusus `musyrif` & `super_admin`) memuat daftar pasal pelanggaran (`TT-01` s.d. `TT-09`) beserta tombol **+ Tambah Pasal** dan **Ubah**. Contoh: menambahkan pasal `TT-10` (*"Tidak merapikan lemari & tempat tidur"*, tingkat `Ringan`, bobot `5` poin, status `Aktif`).

![Tab Tata Tertib dan Poin Menampilkan Daftar Pasal Termasuk TT-10](gambar/musyrif/08-pelanggaran-poin-kategori.png)

### 5.3 Mencatat Perizinan Keluar / Pulang Pondok & Catat Kembali (Tab `Perizinan Keluar & Pulang`)

1. Klik tombol **+ Izin** di kanan atas (atau pindah ke tab **Perizinan Keluar & Pulang**).
2. Pada modal **Catat Perizinan Keluar / Pulang**:
   - Pilih **Santri** melalui pencarian ketik nama/NIS (contoh: `Umar Faruq (2507002 · 7A Ikhwan)`).
   - Pilih **Jenis Izin** (`Izin Keluar Pondok` atau `Izin Pulang`), **Status Awal** (`Langsung Keluar / Diizinkan` atau `Menunggu Persetujuan`), **Keperluan** (`"Kontrol kesehatan gigi di klinik bersama wali"`), **Penjemput** (`"Bapak H. Faruq"`), **No. HP Penjemput** (`"081234567890"`), serta tanggal/jam keluar dan estimasi kembali.

![Modal Catat Perizinan Keluar dan Pulang Pondok](gambar/musyrif/09-perizinan-modal-catat.png)

3. Klik **Simpan Perizinan**. Baris `Umar Faruq` masuk ke tab **Perizinan Keluar & Pulang (1)** dengan status `Sedang Keluar / Pulang` dan tombol aksi **Catat Kembali** untuk merekam waktu kepulangan aktual saat santri tiba kembali di pondok (otomatis mendeteksi status `Kembali` atau `Terlambat` jika melewati estimasi).
4. Klik **Ekspor Excel** (`/pelanggaran/export`) di kanan atas untuk mengunduh rekap kasus pelanggaran, akumulasi poin, dan daftar perizinan dalam satu berkas `.xlsx`.

![Tab Perizinan Keluar dan Pulang Beserta Tombol Catat Kembali dan Ekspor Excel](gambar/musyrif/10-perizinan-daftar-ekspor.png)

---

## 6. Koordinasi Sarpras Asrama (Lapor Kerusakan & Peminjaman Alat)

Menu **Koordinasi Sarpras** (`/sarpras`) memungkinkan Musyrif Asrama melaporkan kerusakan fasilitas kamar/kamar mandi asrama maupun meminjam perlengkapan kegiatan:

1. Di `/sarpras`, musyrif memiliki akses pelapor/pemohon (**+ Laporkan Kerusakan**, **+ Pinjam Alat**, serta **Ekspor Excel**) tanpa tombol administrasi master (`+ Lokasi` / `+ Tambah Aset`).
2. Klik **+ Laporkan Kerusakan**, pilih **Lokasi / Ruangan** (`Komplek Asrama Banin (Ikhwan)` — `ASR-PA`), tentukan **Urgensi** (`Tinggi / Mendesak`), isi judul (`"Kran air kamar mandi asrama Banin lantai 1 bocor"`) dan deskripsi, lalu kirim.
3. Sistem menerbitkan nomor tiket **`SRP-202612-0002`** berstatus `Dilaporkan` lengkap dengan tombol **Batalkan** selama laporan belum diproses oleh Divisi Sarpras.

![Daftar Tiket Kerusakan Sarpras Menampilkan Tiket Baru SRP-202612-0002 dari Musyrif](gambar/musyrif/11-sarpras-lapor-asrama.png)

---

## 7. Beranda Akhir & Pembaruan KPI Kepengasuhan

Kembali ke **Beranda** (`/dashboard`): seluruh indikator langsung memperlihatkan hasil pencatatan terbaru — **SEDANG IZIN KELUAR: 1**, **IZIN TERLAMBAT: 0**, **PELANGGARAN PEMBINAAN: 2**, dan **ABSENSI HARIAN HARI INI: 2**.

![Beranda Akhir Musyrif Asrama Setelah Operasional Harian](gambar/musyrif/12-beranda-musyrif-akhir.png)
