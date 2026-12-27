# Panduan Lengkap Penggunaan Aplikasi — Peran Ustadz Pengajar

Dokumen ini adalah panduan operasional rinci untuk peran **Ustadz Pengajar (`ustadz`)** pada Sistem Informasi Manajemen & Akademik **Ma'had Mafatih**. Panduan disusun berurutan sesuai alur kerja harian hingga akhir semester: mulai dari masuk ke sistem, pencatatan jurnal & absensi KBM, pengisian nilai akademik, impor/ekspor leger & remedial, pengisian predikat minat mapel, hingga pelaporan kerusakan dan peminjaman sarana & prasarana.

> [!NOTE]
> **Video Demo Penggunaan Peran Ustadz Pengajar (`doc/video/`):**
> - **Video Demo Lengkap (`zaki` — Ustadz Pengajar):** [03-demo-ustadz-pengajar.mp4](video/03-demo-ustadz-pengajar.mp4)

---

## Daftar Isi

1. [Cakupan Hak Akses & Urutan Kerja Ustadz Pengajar](#1-cakupan-hak-akses--urutan-kerja-ustadz-pengajar)
2. [Masuk ke Sistem & Mengenal Beranda Pengampu Mapel](#2-masuk-ke-sistem--mengenal-beranda-pengampu-mapel)
3. [Jurnal Pembelajaran & Absensi KBM (Langkah 1 & 2)](#3-jurnal-pembelajaran--absensi-kbm-langkah-1--2)
4. [Riwayat Jurnal & Rekap Absensi Pengampu (+ Ekspor Excel)](#4-riwayat-jurnal--rekap-absensi-pengampu--ekspor-excel)
5. [Leger Nilai Akademik (+ Template, Impor Excel, & Tandai Selesai)](#5-leger-nilai-akademik--template-impor-excel--tandai-selesai)
6. [Minat & Ekstrakurikuler (Predikat Minat Mapel)](#6-minat--ekstrakurikuler-predikat-minat-mapel)
7. [Daftar Remedial (+ Ekspor Excel)](#7-daftar-remedial--ekspor-excel)
8. [Koordinasi Sarana & Prasarana (Lapor Kerusakan & Pinjam Alat)](#8-koordinasi-sarana--prasarana-lapor-kerusakan--pinjam-alat)
9. [Beranda Akhir & Matriks Fitur Ekspor / Impor Ustadz Pengajar](#9-beranda-akhir--matriks-fitur-ekspor--impor-ustadz-pengajar)

---

## 1. Cakupan Hak Akses & Urutan Kerja Ustadz Pengajar

Peran **Ustadz Pengajar (`ustadz`)** difokuskan pada kelas dan mata pelajaran yang diampu pada **semester aktif** (ditetapkan oleh Admin/TU melalui **Kurikulum & KKM → Plotting Mapel**).

### Menu yang Tersedia di Sidebar:
1. **Ringkasan:** Beranda (`/dashboard`)
2. **Jurnal & Absensi KBM:**
   - Isi Jurnal & Absensi (`/kbm/jurnal`)
   - Riwayat Jurnal (`/kbm/riwayat-jurnal`)
   - Rekap Absensi Pengampu (`/kbm/rekap/pengampu`)
3. **Penilaian & E-Rapor:**
   - Leger Nilai Akademik (`/rapor/nilai`)
   - Minat & Ekskul (`/rapor/minat`)
   - Daftar Remedial (`/rapor/remedial`)
4. **Manajemen Pesantren:**
   - Koordinasi Sarpras (`/sarpras`)

> [!IMPORTANT]
> **Batasan Akses & Cakupan Data:**
> - Mata pelajaran yang muncul di Jurnal KBM, Leger Nilai, dan Minat Mapel **hanya mapel dan kelas yang ditugaskan kepada Anda** oleh Admin/TU.
> - Menu khusus Wali Kelas, Admin, Tahfidz, dan UKS (seperti Progress E-Rapor, Cetak Rapor, Data Santri, atau Manajemen Kelas) dibatasi (*403 Forbidden*) kecuali akun Anda juga diberi amanah rangkap oleh Admin.
> - Jika mata pelajaran atau kelas yang Anda ampu belum muncul, hubungi TU/Admin untuk memeriksa penugasan pada **Kurikulum & KKM → Plotting Mapel**.

---

## 2. Masuk ke Sistem & Mengenal Beranda Pengampu Mapel

### 2.1 Masuk ke Sistem (`/login`)

1. Buka alamat aplikasi yang diberikan TU (contoh lokal: `http://127.0.0.1:8000/login`).
2. Masukkan **Username** (contoh akun pengajar: `zaki`) dan **Kata Sandi**.
3. Klik **Masuk ke Sistem**.

![Halaman Login Akun Ustadz Pengajar](gambar/ustadz-pengajar/01-login-ustadz.png)

### 2.2 Beranda Pengampu Mapel (`/dashboard`)

Setelah masuk, **Beranda** menyajikan ringkasan kerja Anda untuk semester aktif:
- **Header & Identitas:** menampilkan badge peran **`Ustadz Pengajar`**, periode aktif (contoh: `Ganjil · 2025 - 2026`), serta tanggal titimangsa.
- **Perlu Tindak Lanjut Segera:** pengingat otomatis jika masih ada mata pelajaran yang status input nilainya belum selesai.
- **4 Kartu KPI:** **Mapel Diampu**, **Jurnal KBM Bulan Ini**, **Nilai Mapel Selesai**, dan **Remedial Tertunda**.
- **Info Santri Sakit UKS / Izin di Kelas yang Anda Ajar:** menampilkan santri yang sedang dirawat di UKS atau izin aktif pada kelas yang Anda ampu (contoh: `Ahmad Zayd — Sakit UKS`).
- **Daftar Mata Pelajaran yang Saya Ampu:** menampilkan kelas, nama mapel, KKM, status pengisian (`Belum Mulai`, `Dalam Proses`, `Selesai`, `Terkunci`), dan tombol **Isi Nilai →** untuk langsung masuk ke leger mapel terkait.

![Beranda Awal Ustadz Pengajar dengan KPI, Info UKS, dan Daftar Mapel Diampu](gambar/ustadz-pengajar/02-beranda-ustadz.png)

---

## 3. Jurnal Pembelajaran & Absensi KBM (Langkah 1 & 2)

Menu **Jurnal & Absensi KBM → Isi Jurnal & Absensi** (`/kbm/jurnal`) digunakan setiap kali Anda melaksanakan pertemuan tatap muka di kelas. Proses pengisian terdiri atas **2 langkah**:

### 3.1 Langkah 1 — Materi, Jam Pelajaran, & Rencana Pertemuan

1. Pilih **Rombel / Kelas** dan **Mata Pelajaran** yang sedang diajar (contoh: `7A Ikhwan` — `Nahwu`).
2. Periksa **Tanggal**, nomor **Pertemuan Ke-** (otomatis berurutan), **Jam Pelajaran (JP) Mulai–Selesai** (aturan pondok `6 JP/hari`, ambang ketidakhadiran harian `>= 4 JP`), serta **Status Pertemuan** (`Terlaksana`, dll.).
   - *Catatan:* Sistem mencegah bentrok rentang JP dengan mapel lain di kelas dan tanggal yang sama (misal jika `JP 1–2` sudah diisi mapel lain, gunakan `JP 3–4`).
3. Periksa banner **Info UKS** bila ada santri di kelas yang sedang dirawat/sakit di UKS agar Anda mengetahui kondisi santri sebelum memulai kelas.
4. Isi **Materi / Topik Bahasan** (wajib) dan **Rencana Pertemuan Berikutnya** (opsional), serta catatan tambahan bila perlu, lalu klik **Lanjut ke Absensi →**.

![Isi Jurnal KBM Langkah 1: Pemilihan Kelas, Mapel, JP, Info UKS, dan Materi](gambar/ustadz-pengajar/03-kbm-jurnal-langkah1.png)

### 3.2 Langkah 2 — Absensi *Negative Attendance* & Lapor Sakit ke UKS

1. Secara bawaan (*negative attendance*), seluruh santri dianggap **Hadir**.
2. Santri yang sedang tercatat sakit oleh tim UKS (contoh: `Ahmad Zayd`) **otomatis ditandai `Sakit`** beserta keterangan keluhannya.
3. Anda cukup mengubah status santri lain yang berhalangan (**Sakit**, **Izin**, **Alpa**, atau **Terlambat**) dan menambahkan keterangan singkat bila diperlukan.
4. Jika ada santri yang tiba-tiba sakit saat KBM berlangsung, gunakan tombol lapor sakit ke UKS pada daftar absensi agar laporan masuk ke antrean pemeriksaan petugas UKS.
5. Klik **Simpan Jurnal & Absensi**. Sistem menampilkan notifikasi jumlah JP dan ringkasan kehadiran (contoh: `Jurnal pertemuan ke-1 (2 JP) & absensi (1/2 hadir) berhasil disimpan.`).

![Isi Jurnal KBM Langkah 2: Absensi Santri dengan Deteksi Otomatis Status Sakit UKS](gambar/ustadz-pengajar/04-kbm-jurnal-langkah2.png)

---

## 4. Riwayat Jurnal & Rekap Absensi Pengampu (+ Ekspor Excel)

### 4.1 Riwayat Jurnal (`/kbm/riwayat-jurnal`)

Menu ini menampilkan seluruh catatan pertemuan dari mata pelajaran yang Anda ampu:
- Saring data berdasarkan **Bulan**, **Rombel / Kelas**, **Mata Pelajaran**, atau **Cari materi / catatan**.
- Setiap kartu/baris pertemuan menampilkan tanggal, rentang JP, jumlah hadir, materi, serta rincian santri yang tidak hadir.
- Anda dapat membuka kembali jurnal pertemuan milik Anda untuk perbaikan bila diperlukan selama semester belum dikunci.

![Halaman Riwayat Jurnal Pembelajaran untuk Mapel Diampu](gambar/ustadz-pengajar/05-kbm-riwayat-jurnal.png)

### 4.2 Rekap Absensi Pengampu (`/kbm/rekap/pengampu`)

Digunakan untuk memantau akumulasi kehadiran santri pada tiap mata pelajaran yang Anda ampu:
- Pilih mode rekap **Bulanan** atau **Semesteran**, serta filter **Rombel** dan **Mata Pelajaran**.
- Tabel menampilkan **Total Pertemuan** (*bukan JP*) dan rincian jumlah pertemuan **Hadir**, **Sakit (S)**, **Izin (I)**, **Alpa (A)**, serta **Terlambat (T)** untuk setiap santri.
- Klik tombol **Ekspor Excel** (`/kbm/rekap/export`) di kanan atas untuk mengunduh rekap kehadiran dalam format spreadsheet `.xlsx`.

![Halaman Rekap Absensi Pengampu dengan Tombol Ekspor Excel](gambar/ustadz-pengajar/06-kbm-rekap-pengampu.png)

---

## 5. Leger Nilai Akademik (+ Template, Impor Excel, & Tandai Selesai)

Buka **Penilaian & E-Rapor → Leger Nilai Akademik** (`/rapor/nilai`) untuk mengisi nilai mata pelajaran yang Anda ampu.

### 5.1 Pengisian Nilai Manual di Web

1. Pilih **Rombel / Kelas** dan **Mata Pelajaran** (hanya mapel yang Anda ampu yang tampil).
2. Di panel info atas, periksa **KKM** serta **Bobot** (contoh: `KKM: 70`, `Bobot: PTS 30% · UH 40% · PAS 30%`).
3. Isikan nilai rentang `0–100` pada kolom **PTS**, **UH 1–4**, dan **PAS**, serta predikat minat (`A/B/C/D`) bila tersedia.
   - *Catatan:* Komponen UH/PTS/PAS yang kosong dihitung `0` saat kalkulasi nilai murni (sebagai contoh, jika baru UH 1 yang diisi sementara UH 2–4 kosong, rata-rata UH dibagi 4 komponen).
   - Kolom **REM** (remedial) diisi bagi santri yang mengikuti perbaikan; jika nilai remedial $\ge$ KKM, **NA FINAL** otomatis dikunci maksimal di angka KKM (`70`).
   - Jika baris santri berstatus non-editable/terkunci karena raport santri sudah berstatus `Final` atau `Published`, hubungi Wali Kelas/TU terlebih dahulu bila masih perlu revisi.
4. Klik **Simpan Leger Nilai**.

### 5.2 Unduh Template & Impor Excel Per Mapel

Bila ingin mengolah nilai secara offline di Excel:
1. Klik **Unduh Template Contoh (.xlsx)** pada panel *Excel Leger Nilai Mapel Ini* (`/rapor/nilai/{kelasMataPelajaran}/template`) untuk mendapatkan berkas `template-nilai-<kelas>-<mapel>.xlsx` berisi NIS dan nama santri di kelas tersebut.
2. Isi kolom nilai di Excel, lalu pilih berkas `.xlsx` (maksimal `10 MB`) lewat tombol **Pilih File** dan klik **Impor Excel** (`/rapor/nilai/{kelasMataPelajaran}/import`).

### 5.3 Ekspor Remedial & Menandai Mapel Selesai

- Tombol **Ekspor Excel Remedial** di kanan atas halaman leger langsung mengunduh daftar santri kelas/mapel tersebut yang masih di bawah KKM.
- Setelah seluruh nilai santri lengkap dan diperiksa, klik **Tandai Selesai** di kanan atas. Status berubah menjadi **`Selesai`** (tombol menjadi hijau dan kartu progres di Beranda ikut terbarui). Penguncian permanen (*Terkunci*) dilakukan oleh Super Admin / TU.

![Leger Nilai Akademik Ustadz Pengajar: Nilai Tersimpan, Toolbar Template/Impor Excel, dan Status Selesai](gambar/ustadz-pengajar/07-rapor-nilai-ustadz.png)

---

## 6. Minat & Ekskul (Predikat Minat Mapel)

Menu **Penilaian & E-Rapor → Minat & Ekskul** (`/rapor/minat`) dipakai oleh Ustadz Pengajar untuk memberikan predikat minat santri terhadap mata pelajaran yang diampu:

1. Pilih **Rombel / Kelas** dan **Mata Pelajaran** pada dropdown atas (otomatis hanya menampilkan mapel yang Anda ampu).
2. Pada tab **Predikat Minat Mapel**, pilih predikat (`A`, `B`, `C`, `D`, atau `-`) untuk setiap santri.
3. Klik **Simpan Predikat Minat**.

> [!NOTE]
> Tab **Nilai Ekstrakurikuler** hanya aktif apabila akun Anda juga ditunjuk oleh Admin/TU sebagai pembina suatu ekstrakurikuler pada **Kurikulum & KKM → Mapel & Ekskul**.

![Pengisian Predikat Minat Mata Pelajaran pada Menu Minat & Ekskul](gambar/ustadz-pengajar/08-rapor-minat-mapel.png)

---

## 7. Daftar Remedial (+ Ekspor Excel)

Buka **Penilaian & E-Rapor → Daftar Remedial** (`/rapor/remedial`) untuk memantau santri pada mapel Anda yang nilai akhirnya belum mencapai KKM:

1. Gunakan filter **Rombel / Kelas**, **Kategori Mapel**, atau **Cari Santri** untuk menyaring daftar remedial.
2. Periksa selisih nilai terhadap KKM untuk menentukan santri yang perlu mengikuti ujian/tugas remedial, lalu kembali ke **Leger Nilai Akademik** kolom **REM** untuk menginput nilai perbaikannya.
3. Klik **Ekspor Excel (.xlsx)** (`/rapor/remedial/export`) untuk mengunduh rekap daftar remedial yang sedang difilter.

![Daftar Santri Remedial untuk Mapel yang Diampu dan Tombol Ekspor Excel](gambar/ustadz-pengajar/09-rapor-remedial.png)

---

## 8. Koordinasi Sarana & Prasarana (Lapor Kerusakan & Pinjam Alat)

Pada menu **Manajemen Pesantren → Koordinasi Sarpras** (`/sarpras`), **Ustadz Pengajar** memiliki akses pelaporan kerusakan fasilitas, pengajuan peminjaman/kebutuhan barang, serta pemantauan status tiket dan daftar inventaris/lokasi.

### 8.1 Melaporkan Kerusakan Fasilitas (Tab *Tiket Kerusakan*)

1. Buka `/sarpras` pada tab **Tiket Kerusakan**.

![Tampilan Awal Koordinasi Sarpras pada Akun Ustadz Pengajar](gambar/ustadz-pengajar/10-sarpras-tiket.png)

2. Klik **+ Laporkan Kerusakan**.
3. Pilih **Lokasi / Ruangan**, aset terdampak (opsional), **Tingkat Urgensi** (`Rendah`, `Sedang`, `Tinggi`), **Judul Keluhan** (misal: *"Spidol papan tulis kelas 7A habis & penghapus rusak"*), **Uraian**, dan jumlah unit terdampak, lalu kirim laporan.
4. Tiket baru langsung muncul dengan kode tiket (contoh: `SRP-202612-0001`) dan status **`Dilaporkan`**. Anda dapat membatalkan tiket yang belum diproses atau memantau tindak lanjut tim Sarpras pada kolom **Tindakan Sarpras**.

![Daftar Tiket Kerusakan Setelah Laporan Baru Dikirim ke Tim Sarpras](gambar/ustadz-pengajar/11-sarpras-lapor-selesai.png)

### 8.2 Mengajukan Peminjaman Alat / Kebutuhan (Tab *Peminjaman & Kebutuhan*)

1. Pindah ke tab **Peminjaman & Kebutuhan**, lalu klik **+ Pinjam Alat**.
2. Pilih jenis permohonan (*Peminjaman Aset* atau *Permintaan Barang*), lokasi pemakaian, nama kebutuhan (contoh: `"Kabel HDMI & Proyektor"`), jumlah, keperluan (contoh: `"Presentasi materi Nahwu kelas 7A"`), serta **Tanggal Pakai** dan **Est. Tanggal Kembali**, lalu kirim.
3. Ajuan tercatat dengan kode pinjaman (contoh: `PJM-202612-0001`) berstatus **`Menunggu Persetujuan`** hingga disetujui dan diserahkan oleh Koordinator Sarpras.
4. Tersedia juga tombol **Ekspor Excel** (`/sarpras/export`) di kanan atas apabila Anda ingin mengunduh rekap laporan/peminjaman sesuai filter.

![Tab Peminjaman & Kebutuhan Setelah Pengajuan Peminjaman Alat Dikirim](gambar/ustadz-pengajar/12-sarpras-peminjaman.png)

---

## 9. Beranda Akhir & Matriks Fitur Ekspor / Impor Ustadz Pengajar

Setelah menyelesaikan input jurnal KBM, penilaian leger, predikat minat, dan koordinasi sarpras, kembali ke **Beranda** (`/dashboard`):
- **Jurnal KBM Bulan Ini** bertambah (`1`), **Nilai Mapel Selesai** terbarui (`1/2`), **Remedial Tertunda** menampilkan jumlah santri di bawah KKM (`2`), dan status `Nahwu` di tabel berubah menjadi **`Selesai`**.

![Beranda Akhir Ustadz Pengajar Setelah Seluruh Tugas Harian dan Penilaian Selesai](gambar/ustadz-pengajar/13-beranda-ustadz-akhir.png)

### Ringkasan Fitur Ekspor & Impor untuk Ustadz Pengajar

| Menu | Ekspor / Unduh | Impor / Unggah | Keterangan |
|---|---|---|---|
| **Rekap Absensi Pengampu** (`/kbm/rekap/pengampu`) | **Ekspor Excel** (`/kbm/rekap/export`) | — | Mengekspor rekap pertemuan & ketidakhadiran pada mapel yang diampu |
| **Leger Nilai Akademik** (`/rapor/nilai`) | **Unduh Template Contoh (.xlsx)** & **Ekspor Excel Remedial** | **Impor Excel** (`.xlsx`, maks. `10 MB`) | Berlaku khusus untuk mapel yang Anda ampu dan belum terkunci |
| **Daftar Remedial** (`/rapor/remedial`) | **Ekspor Excel (.xlsx)** (`/rapor/remedial/export`) | — | Rekap santri di bawah KKM pada mapel Anda |
| **Koordinasi Sarpras** (`/sarpras`) | **Ekspor Excel** (`/sarpras/export`) | — | Mengunduh daftar tiket, peminjaman, atau inventaris sesuai filter |
