# Panduan Lengkap Penggunaan Aplikasi — Peran Mudir Ma'had

Dokumen ini adalah panduan operasional rinci untuk peran tunggal **Mudir Ma'had (`mudir`)** pada Sistem Informasi Manajemen & Akademik **Ma'had Mafatih**. Sebagai pimpinan lembaga, **Mudir Ma'had** memperoleh tampilan pengawasan eksekutif lintas seluruh rombel, seluruh halaqah Tahfidz, kehadiran KBM & asrama, UKS, kedisiplinan, sarana & prasarana, serta mencetak E-Rapor Akademik dan Tahfidz ukuran A4 maupun mengekspor rekap Excel.

> [!NOTE]
> **Video Demo Penggunaan Peran Mudir Ma'had (`doc/video/`):**
> - **Video Demo Lengkap (`mudir` — Abdurrahman Dihya R, S.T.):** [08-demo-mudir.mp4](video/08-demo-mudir.mp4)

---

## Daftar Isi

1. [Cakupan Hak Akses & Peran Pengawasan Mudir Ma'had](#1-cakupan-hak-akses--peran-pengawasan-mudir-mahad)
2. [Masuk ke Sistem & Mengenal Beranda Pimpinan Ma'had](#2-masuk-ke-sistem--mengenal-beranda-pimpinan-mahad)
3. [Pemantauan KBM (Riwayat Jurnal & Rekap Absensi Semua + Ekspor Excel)](#3-pemantauan-kbm-riwayat-jurnal--rekap-absensi-semua--ekspor-excel)
4. [Pemantauan E-Rapor Akademik (Progress, Remedial, & Cetak A4)](#4-pemantauan-e-rapor-akademik-progress-remedial--cetak-a4)
5. [Pemantauan Tahfidz & Tahsin (Progress & Cetak Raport/Sertifikat A4)](#5-pemantauan-tahfidz--tahsin-progress--cetak-raportsertifikat-a4)
6. [Data Santri & Manajemen Pesantren (UKS, Absensi Harian, Pelanggaran, & Sarpras)](#6-data-santri--manajemen-pesantren-uks-absensi-harian-pelanggaran--sarpras)
7. [Beranda Akhir & Ringkasan Fitur Ekspor / Cetak Mudir Ma'had](#7-beranda-akhir--ringkasan-fitur-ekspor--cetak-mudir-mahad)

---

## 1. Cakupan Hak Akses & Peran Pengawasan Mudir Ma'had

Akun **Mudir Ma'had (`mudir`)** tanpa rangkap peran difokuskan pada **pengawasan lintas unit (*read-only monitoring*), pencetakan rapor, dan ekspor laporan** agar pimpinan dapat memeriksa ketercapaian program akademik dan kepengasuhan secara menyeluruh tanpa terbebani tugas administrasi teknis harian.

### Menu yang Tersedia di Sidebar (`12` menu aktif di `6` grup):
1. **Ringkasan:** Beranda (`/dashboard`)
2. **Jurnal & Absensi KBM:**
   - Riwayat Jurnal (`/kbm/riwayat-jurnal`)
   - Rekap Absensi Semua (`/kbm/rekap/admin`)
3. **Penilaian & E-Rapor:**
   - Progress E-Rapor (`/rapor/progress`)
   - Daftar Remedial (`/rapor/remedial`)
   - Cetak E-Rapor (`/rapor/cetak`)
4. **Tahfidz & Tahsin:**
   - Progress Rapot Tahfidz (`/tahfidz/progress`)
   - Cetak Raport Tahfidz (`/tahfidz/cetak`)
5. **Master & Kurikulum:**
   - Data Santri & Biodata (`/santri`) — *lihat saja (read-only)*
6. **Manajemen Pesantren:**
   - Unit Kesehatan (UKS) (`/kesehatan`) — *pantau saja (`kesehatan.view`)*
   - Absensi Santri Harian (`/absensi-harian`)
   - Pelanggaran & Perizinan (`/pelanggaran`)
   - Koordinasi Sarpras (`/sarpras`)

> [!NOTE]
> Apabila dalam kondisi pondok tertentu seorang Mudir juga ditugaskan mengajar mata pelajaran oleh TU (melalui *Plotting Mapel* atau peran tambahan `ustadz`), bar **Mode Tampilan Rangkap Peran** akan otomatis muncul di Beranda untuk memisahkan panel *Mudir Ma'had* dengan panel *Pengampu Mapel*.

---

## 2. Masuk ke Sistem & Mengenal Beranda Pimpinan Ma'had

### 2.1 Masuk ke Sistem (`/login`)

1. Buka alamat login aplikasi (`http://127.0.0.1:8000/login`).
2. Masukkan **Username** (`mudir`) dan **Kata Sandi**, lalu klik **Masuk ke Sistem**.

![Halaman Login Akun Mudir Ma'had](gambar/mudir/01-login-mudir.png)

### 2.2 Beranda Pimpinan Ma'had (`/dashboard`)

Setelah masuk, **Beranda** menampilkan dasbor eksekutif tunggal **Mudir Ma'had**:
- **Header:** badge **`Mudir Ma'had`**, periode aktif (`Ganjil · 2025 - 2026`), tanggal titimangsa, serta tombol utama **Progress E-Rapor →**.
- **4 Kartu KPI Utama:** **Santri Aktif**, **Kesiapan E-Rapor** (persentase mapel selesai & jumlah raport final), **Kesiapan Rapot Tahfidz** (persentase final/terbit), dan **Sedang Sakit / UKS**.
- **Panel Kesiapan & Pengesahan E-Rapor:** akses langsung ke **Progress E-Rapor** / **Cetak** (Akademik) dan **Progress Tahfidz** / **Cetak** (Tahfidz & Tahsin), serta pintasan **Rekap Absensi KBM Semua →** dan **Absensi Harian Asrama →**.
- **Panel Sorotan Santri & Fasilitas Pondok:** rangkuman jumlah santri **Izin Keluar**, **Terlambat**, **Kasus Pembinaan**, serta daftar **Santri Dirawat Aktif** dan tiket sarpras prioritas tinggi (jika ada).

![Beranda Eksekutif Mudir Ma'had Tanpa Mode Rangkap Peran](gambar/mudir/02-beranda-mudir.png)

---

## 3. Pemantauan KBM (Riwayat Jurnal & Rekap Absensi Semua + Ekspor Excel)

### 3.1 Riwayat Jurnal (`/kbm/riwayat-jurnal`)

Mudir dapat meninjau pelaksanaan pembelajaran tatap muka lintas seluruh kelas dan seluruh pengampu:
- Gunakan filter **Bulan**, **Rombel / Kelas**, **Mata Pelajaran**, atau pencarian materi untuk memeriksa keterlaksanaan KBM dan ketidakhadiran per pertemuan (`Tarikh`, `Nahwu`, dll.).

![Riwayat Jurnal Pembelajaran Lintas Kelas pada Akun Mudir](gambar/mudir/03-mudir-kbm-riwayat.png)

### 3.2 Rekap Absensi Semua (`/kbm/rekap/admin`)

1. Buka **Jurnal & Absensi KBM → Rekap Absensi Semua**.
2. Pilih **Kelas / Rombel** (`Semua Kelas` atau kelas tertentu) dan mode periode (**Per Bulan** atau **Semesteran**).
3. Tabel menampilkan jumlah pertemuan terlaksana, jumlah santri yang melewati ambang batas, serta total hari **Sakit (S)**, **Izin (I)**, dan **Alpa (A)** per santri.
4. Klik tombol **Ekspor Excel** (`/kbm/rekap/export`) untuk mengunduh rekap kehadiran seluruh santri dalam format `.xlsx`.

![Rekap Absensi Semua Santri dengan Tombol Ekspor Excel](gambar/mudir/04-mudir-kbm-rekap-semua.png)

---

## 4. Pemantauan E-Rapor Akademik (Progress, Remedial, & Cetak A4)

### 4.1 Progress E-Rapor (`/rapor/progress`)

Menu ini memberi gambaran kesiapan seluruh rombel dan guru pengampu sebelum rapor dicetak:
- Kartu KPI menampilkan total rombel/santri, jumlah mapel selesai, dan raport Final/Terbit.
- Tabel atas memantau kelengkapan 5 pilar per rombel (*Mapel Selesai*, *Sikap*, *Ekskul*, *Catatan*, *Final / Terbit*).
- Tabel bawah memperlihatkan progres input tiap mata pelajaran beserta nama pengampunya (*Belum Mulai*, *Dalam Proses*, *Selesai*, atau *Terkunci*).

![Halaman Progress E-Rapor Lintas Rombel oleh Mudir](gambar/mudir/05-mudir-rapor-progress.png)

### 4.2 Daftar Remedial (`/rapor/remedial`)

Memantau seluruh santri lintas kelas yang masih memiliki nilai di bawah KKM:
- Gunakan filter kelas, kategori mapel (`Pokok` / `Tambahan`), atau cari santri.
- Klik **Ekspor Excel (.xlsx)** (`/rapor/remedial/export`) untuk mengunduh daftar remedial sebagai bahan evaluasi rapat dewan asatidz.

![Daftar Santri Remedial Lintas Kelas dengan Tombol Ekspor Excel](gambar/mudir/06-mudir-rapor-remedial.png)

### 4.3 Cetak E-Rapor (`/rapor/cetak`)

- Mudir meninjau kesiapan akhir kelas, peringkat santri, status raport (`DRAFT`, `FINAL`, `PUBLISHED`), serta dapat langsung membuka dan mencetak **Sampul**, **Raport**, **Biodata**, maupun **Cetak Semua Raport** ukuran A4. *(Perubahan status finalisasi/publikasi tetap ditangani oleh Wali Kelas/Admin TU).*

![Halaman Cetak dan Pantau Status E-Rapor oleh Mudir](gambar/mudir/07-mudir-rapor-cetak.png)

---

## 5. Pemantauan Tahfidz & Tahsin (Progress & Cetak Raport/Sertifikat A4)

### 5.1 Progress Rapot Tahfidz (`/tahfidz/progress`)

1. Buka **Tahfidz & Tahsin → Progress Rapot Tahfidz**.
2. Tinjau kartu ringkasan per jenjang **Mustawa** (*Mustawa I Tahsin* s/d *Mustawa VI* & *Khatam*), filter Banin/Banat, dan filter status kesiapan halaqah.
3. Pada tabel bawah, pantau jumlah santri, catatan setoran, keterisian nilai akhir, kehadiran bulanan, dan status raport masing-masing halaqah (*Halaqah Tahfizh Abu Bakar*, *Halaqah Tahfizh Utsman*, dll.).

![Progress Rapot Tahfidz & Tahsin Lintas Halaqah oleh Mudir](gambar/mudir/08-mudir-tahfidz-progress.png)

### 5.2 Cetak Raport Tahfidz (`/tahfidz/cetak`)

- Pilih halaqah pada dropdown atas untuk melihat ringkasan nilai akhir, rekap setoran (`Z/D`), kehadiran bulanan, status raport (`FINAL` / `PUBLISHED`), serta daftar sertifikat PTM/PAM (`012/PTM/2026`) lengkap dengan tombol **Cetak Raport**, **Cetak Semua Raport**, dan **Cetak Sertifikat** ukuran A4.

![Halaman Pantau & Cetak Raport serta Sertifikat Tahfidz oleh Mudir](gambar/mudir/09-mudir-tahfidz-cetak.png)

---

## 6. Data Santri & Manajemen Pesantren (UKS, Absensi Harian, Pelanggaran, & Sarpras)

### 6.1 Data Santri & Biodata (`/santri`)

Direktori lengkap seluruh santri lintas kelas (`read-only`) dilengkapi pencarian nama/NIS, filter rombel, filter status, dan kontak orang tua/wali.

![Direktori Data Santri & Biodata Mode Baca oleh Mudir](gambar/mudir/10-mudir-data-santri.png)

### 6.2 Unit Kesehatan Santri / UKS (`/kesehatan`)

Dengan izin `kesehatan.view`, Mudir memantau 3 tab UKS (**Antrean Laporan Kelas**, **Sedang Sakit / Dirawat**, dan **Riwayat**) secara *read-only* tanpa tombol tambah/verifikasi (yang menjadi tugas petugas UKS).

![Pemantauan Unit Kesehatan Santri UKS Mode Baca oleh Mudir](gambar/mudir/11-mudir-kesehatan-uks.png)

### 6.3 Absensi Santri Harian (`/absensi-harian`)

Mudir dapat meninjau tab **Rekap Kehadiran** kegiatan asrama/pondok lintas rombel dan sesi kegiatan, serta mengunduh laporan melalui tombol **Ekspor Excel** (`/absensi-harian/export`).

![Pemantauan Rekap Absensi Santri Harian dan Tombol Ekspor Excel](gambar/mudir/12-mudir-absensi-harian.png)

### 6.4 Pelanggaran & Perizinan (`/pelanggaran`)

Mudir memantau kasus kedisiplinan santri pada tab **Catatan Pelanggaran**, **Akumulasi Poin**, **Perizinan Keluar & Pulang**, serta **Tata Tertib & Poin** lintas seluruh kelas, dilengkapi tombol **Ekspor Excel** (`/pelanggaran/export`).

![Pemantauan Pelanggaran & Perizinan Asrama oleh Mudir](gambar/mudir/13-mudir-pelanggaran-sarpras.png)

### 6.5 Koordinasi Sarpras (`/sarpras`)

Mudir memantau tiket kerusakan fasilitas pondok (*Dilaporkan*, *Diproses*, *Menunggu Komponen*, *Selesai*), ajuan peminjaman alat/kebutuhan, serta kondisi inventaris di setiap lokasi/ruangan (termasuk **Ekspor Excel** `/sarpras/export`), dan juga dapat melaporkan kerusakan atau mengajukan pinjaman bila diperlukan.

![Pemantauan Koordinasi Sarana & Prasarana oleh Mudir](gambar/mudir/14-mudir-sarpras.png)

---

## 7. Beranda Akhir & Ringkasan Fitur Ekspor / Cetak Mudir Ma'had

![Beranda Eksekutif Mudir Ma'had](gambar/mudir/15-beranda-mudir-akhir.png)

### Ringkasan Fitur Ekspor & Cetak untuk Mudir Ma'had

| Menu | Ekspor / Cetak | Keterangan |
|---|---|---|
| **Rekap Absensi Semua** (`/kbm/rekap/admin`) | **Ekspor Excel** (`/kbm/rekap/export`) | Rekap kehadiran KBM seluruh kelas & pengampu dalam satuan hari |
| **Daftar Remedial** (`/rapor/remedial`) | **Ekspor Excel (.xlsx)** (`/rapor/remedial/export`) | Daftar santri di bawah KKM lintas semua kelas & mapel |
| **Cetak E-Rapor** (`/rapor/cetak`) | **Cetak Raport**, **Sampul**, & **Biodata** PDF A4 | Satuan per santri maupun seluruh kelas |
| **Cetak Raport Tahfidz** (`/tahfidz/cetak`) | **Cetak Raport** & **Cetak Sertifikat** PDF A4 | Satuan per santri maupun seluruh halaqah |
| **Absensi Santri Harian** (`/absensi-harian`) | **Ekspor Excel** (`/absensi-harian/export`) | Rekap presensi kegiatan harian santri |
| **Pelanggaran & Perizinan** (`/pelanggaran`) | **Ekspor Excel** (`/pelanggaran/export`) | Rekap kasus pelanggaran, akumulasi poin, dan perizinan |
| **Koordinasi Sarpras** (`/sarpras`) | **Ekspor Excel** (`/sarpras/export`) | Rekap tiket kerusakan, peminjaman alat, dan kondisi inventaris |
