# Panduan Lengkap Penggunaan Aplikasi — Peran Wali Kelas

Dokumen ini adalah panduan operasional rinci untuk peran tunggal **Wali Kelas (`wali_kelas`)** pada Sistem Informasi Manajemen & Akademik **Ma'had Mafatih**. Sebagai penanggung jawab rombongan belajar (*rombel*), **Wali Kelas** mengelola kelengkapan non-akademik E-Rapor (Ekskul, 22 Aspek Sikap & Perilaku, Absensi & Prestasi, Catatan Asatidz), memantau progres nilai mapel para pengampu, menyinkronkan rekap absensi KBM, memfinalisasi serta mencetak E-Rapor A4 kelas binaannya, dan memantau/mencatat kepengasuhan harian santri binaannya.

> [!NOTE]
> **Video Demo Penggunaan Peran Wali Kelas (`doc/video/`):**
> - **Bagian 1 (Login, Beranda, Progress E-Rapor, Rekap KBM, Nilai/Ekskul/Sikap/Absensi/Catatan, & Finalisasi Cetak Rapor):** [06-demo-wali-kelas-bagian1-erapor.mp4](video/06-demo-wali-kelas-bagian1-erapor.mp4)
> - **Bagian 2 (Pratinjau Rapor, Data Santri, Absensi Santri Harian, Pelanggaran & Perizinan, Sarpras, & Beranda Akhir):** [07-demo-wali-kelas-bagian2-pesantren.mp4](video/07-demo-wali-kelas-bagian2-pesantren.mp4)

---

## Daftar Isi

1. [Cakupan Hak Akses & Urutan Kerja Wali Kelas](#1-cakupan-hak-akses--urutan-kerja-wali-kelas)
2. [Masuk ke Sistem & Mengenal Beranda Wali Kelas](#2-masuk-ke-sistem--mengenal-beranda-wali-kelas)
3. [Memantau Progress E-Rapor Rombel Binaan](#3-memantau-progress-e-rapor-rombel-binaan)
4. [Rekap Absensi Wali (+ Sinkron ke Raport & Ekspor Excel) & Pantauan KBM/Nilai](#4-rekap-absensi-wali--sinkron-ke-raport--ekspor-excel--pantauan-kbmnilai)
5. [Pengisian Data Non-Akademik Rapor (+ Template & Impor Excel 5 Sheet)](#5-pengisian-data-non-akademik-rapor--template--impor-excel-5-sheet)
6. [Daftar Remedial, Finalisasi, & Cetak E-Rapor A4](#6-daftar-remedial-finalisasi--cetak-e-rapor-a4)
7. [Data Santri & Manajemen Pesantren Kelas Binaan](#7-data-santri--manajemen-pesantren-kelas-binaan)
8. [Beranda Akhir & Matriks Fitur Ekspor / Impor Wali Kelas](#8-beranda-akhir--matriks-fitur-ekspor--impor-wali-kelas)

---

## 1. Cakupan Hak Akses & Urutan Kerja Wali Kelas

Akun **Wali Kelas (`wali_kelas`)** ter-scope secara ketat hanya kepada **rombel dan santri binaan** yang ditugaskan kepada Anda pada Tahun Ajaran aktif (melalui **Rombel & Wali Kelas**).

### Menu yang Tersedia di Sidebar:
1. **Ringkasan:** Beranda (`/dashboard`)
2. **Jurnal & Absensi KBM:**
   - Isi Jurnal & Absensi (`/kbm/jurnal`) — *pantau jurnal kelas binaan (atau input jika merangkap pengampu)*
   - Riwayat Jurnal (`/kbm/riwayat-jurnal`)
   - Rekap Absensi Wali (`/kbm/rekap/wali`)
3. **Penilaian & E-Rapor** *(seluruh 8 menu)*:
   - Progress E-Rapor (`/rapor/progress`)
   - Leger Nilai Akademik (`/rapor/nilai`) — *pantau leger kelas binaan*
   - Minat & Ekskul (`/rapor/minat`)
   - Sikap & Perilaku (`/rapor/sikap`)
   - Absensi & Prestasi (`/rapor/absensi`)
   - Catatan Asatidz (`/rapor/catatan`)
   - Daftar Remedial (`/rapor/remedial`)
   - Cetak E-Rapor (`/rapor/cetak`)
4. **Master & Kurikulum:**
   - Data Santri & Biodata (`/santri`) — *lihat saja (read-only) khusus santri rombel binaan*
5. **Manajemen Pesantren:**
   - Absensi Santri Harian (`/absensi-harian`)
   - Pelanggaran & Perizinan (`/pelanggaran`)
   - Koordinasi Sarpras (`/sarpras`)

> [!IMPORTANT]
> **Pemisahan Tugas dengan Pengampu Mapel & Admin TU:**
> - Bila akun Anda murni **Wali Kelas** (tidak merangkap sebagai guru pengampu suatu mapel), Anda dapat memantau **Leger Nilai** & **Jurnal KBM** seluruh mata pelajaran di rombel binaan secara *read-only*, sementara pengisian nilai/jurnal mapel dilakukan oleh masing-masing Ustadz Pengampu.
> - Wali Kelas berhak **Finalisasi Kelas** dan **Cetak E-Rapor / Sampul / Biodata A4**, sedangkan **Publikasikan** ke Portal Wali dan **Buka Draft** dilakukan oleh Admin TU / petugas berizin `rapor.publish`.

---

## 2. Masuk ke Sistem & Mengenal Beranda Wali Kelas

### 2.1 Masuk ke Sistem (`/login`)

1. Buka halaman login (`http://127.0.0.1:8000/login`).
2. Masukkan **Username** (contoh akun wali kelas tunggal: `fauzi`) dan **Kata Sandi**, lalu klik **Masuk ke Sistem**.

![Halaman Login Akun Wali Kelas](gambar/wali-kelas/01-login-walas.png)

### 2.2 Beranda Wali Kelas (`/dashboard`)

Setelah masuk, **Beranda** menampilkan dasbor murni **Wali Kelas** tanpa bar rangkap peran:
- **Header:** badge **`Wali Kelas`**, periode aktif (`Ganjil · 2025 - 2026`), tanggal titimangsa, serta tombol utama **Progress E-Rapor →**.
- **Perlu Tindak Lanjut Segera:** pengingat jika masih ada mata pelajaran di kelas binaan yang belum tuntas diinput nilainya oleh pengampu.
- **Kartu Rombel Binaan** (contoh: **`Rombel 7A Ikhwan`** · `WUSTHA · KKM 70`): menampilkan persentase **Kesiapan Rapor**, jumlah santri aktif & raport final, serta progres 4 komponen (*Nilai Mapel*, *Sikap & Perilaku*, *Minat & Ekskul*, *Catatan Asatidz*) disertai tombol **Absensi & Prestasi**, **Rekap Absensi KBM**, dan **Cetak E-Rapor →**.
- **Mapel Kelas Binaan Belum Selesai:** daftar mata pelajaran kelas Anda beserta nama pengampu dan status pengisiannya.
- **Kondisi Santri Rombel Hari Ini:** ringkasan santri kelas Anda yang sedang sakit/dirawat di UKS, izin keluar/terlambat, dan kasus pembinaan pelanggaran.

![Beranda Murni Wali Kelas dengan Kartu Rombel Binaan dan Kondisi Santri](gambar/wali-kelas/02-beranda-walas.png)

---

## 3. Memantau Progress E-Rapor Rombel Binaan

Buka **Penilaian & E-Rapor → Progress E-Rapor** (`/rapor/progress`):
- Tampilan otomatis ter-scope hanya pada rombel binaan Anda (`7A Ikhwan`).
- Periksa kelengkapan 5 pilar (*Mapel Selesai*, *Sikap*, *Ekskul*, *Catatan*, *Final / Terbit*) pada tabel atas dan status input tiap mata pelajaran (`Tarikh`, `Nahwu`, `Bahasa Arab`) beserta pengampunya pada tabel bawah.

![Halaman Progress E-Rapor Ter-Scope ke Rombel Binaan Wali Kelas](gambar/wali-kelas/03-walas-rapor-progress.png)

---

## 4. Rekap Absensi Wali (+ Sinkron ke Raport & Ekspor Excel) & Pantauan KBM/Nilai

### 4.1 Rekap Absensi Wali (`/kbm/rekap/wali`)

1. Buka **Jurnal & Absensi KBM → Rekap Absensi Wali**.
2. Pilih mode **Bulanan** atau **Semesteran** dan rombel binaan (`7A Ikhwan`) untuk meninjau rekap kehadiran KBM harian seluruh santri kelas Anda (hitungan hari & jumlah pertemuan).
3. Klik **Sinkron ke Raport** untuk menyinkronkan jumlah ketidakhadiran (`Sakit`, `Izin`, `Alpa` sesuai aturan ambang $\ge 4$ JP/hari) langsung ke modul **Absensi & Prestasi** rapor draft.
4. Klik **Ekspor Excel** (`/kbm/rekap/export`) untuk mengunduh laporan rekap kehadiran KBM rombel Anda dalam format `.xlsx`.

![Rekap Absensi Wali dengan Tombol Sinkron ke Raport dan Ekspor Excel](gambar/wali-kelas/04-walas-rekap-kbm.png)

### 4.2 Memantau Jurnal KBM (`/kbm/jurnal`) & Leger Nilai (`/rapor/nilai`)

- **Isi Jurnal & Absensi (`/kbm/jurnal`) & Riwayat Jurnal (`/kbm/riwayat-jurnal`):** Wali Kelas dapat memeriksa seluruh mata pelajaran di kelas binaannya (`Tarikh`, `Nahwu`, `Bahasa Arab`) dengan status **`Baca`** bila pengampunya adalah ustadz lain, untuk memastikan materi dan absensi KBM berjalan tertib.

![Tampilan Jurnal KBM Mode Pantau oleh Wali Kelas](gambar/wali-kelas/05-walas-kbm-jurnal.png)

- **Leger Nilai Akademik (`/rapor/nilai`):** Wali Kelas dapat berpindah antar-mata pelajaran pada kelas binaannya untuk memeriksa nilai PTS, UH, PAS, remedial, dan predikat minat yang sudah diinput oleh masing-masing guru pengampu.

![Tampilan Leger Nilai Akademik Mode Pantau oleh Wali Kelas](gambar/wali-kelas/06-walas-rapor-nilai.png)

---

## 5. Pengisian Data Non-Akademik Rapor (+ Template & Impor Excel 5 Sheet)

Keempat menu non-akademik berikut menjadi tanggung jawab utama **Wali Kelas**. Setiap halaman juga dilengkapi **Toolbar Excel Non-Akademik (`RaporExcelToolbar`)** untuk **Unduh Template (`.xlsx`)** 5 sheet (`template-non-akademik-<kelas>.xlsx`) dan **Impor Excel** secara massal untuk satu rombel sekaligus!

### 5.1 Minat & Ekskul (`/rapor/minat`)

- Berbeda dengan Pengampu Mapel biasa, **Wali Kelas** memiliki akses penuh pada tab **Nilai Ekstrakurikuler** untuk seluruh kegiatan ekskul di rombel binaannya (mengisi predikat **Minat**, **Kesungguhan**, dan **Kreativitas/Inovasi** untuk santri peserta; kosongkan bagi yang tidak mengikuti). Tab **Predikat Minat Mapel** tetap tersedia untuk memantau predikat minat tiap mapel.

![Halaman Minat & Ekstrakurikuler dengan Toolbar Template dan Impor Excel](gambar/wali-kelas/07-walas-rapor-minat.png)

### 5.2 Sikap & Perilaku (`/rapor/sikap`)

1. Pilih santri dari daftar kelas binaan (`7A Ikhwan`).
2. Isi predikat (`A`, `B`, `C`, `D`) untuk **11 indikator Sikap** dan **11 indikator Perilaku**, lalu simpan.
3. Gunakan aksi cepat **Isi Kosong Kelas = B** (atau predikat lain) untuk mengisi massal terlebih dahulu lalu sesuaikan per santri.

![Halaman Penilaian 11 Aspek Sikap dan 11 Aspek Perilaku Santri](gambar/wali-kelas/08-walas-rapor-sikap.png)

### 5.3 Absensi & Prestasi (`/rapor/absensi`)

1. Periksa angka **Sakit (S)**, **Izin (I)**, dan **Tanpa Keterangan (A)** hasil sinkronisasi dari **Rekap Absensi Wali** (atau ubah secara manual lalu simpan).
2. Di bagian **Prestasi Santri**, klik tambah prestasi pada baris santri (contoh: `Ahmad Zayd` — Jenis Kegiatan `"Musabaqah Nahwu"`, Keterangan `"Juara 1 Tingkat Wustha"`), lalu simpan agar tercetak di lembar rapor.

![Halaman Absensi dan Penambahan Prestasi Santri](gambar/wali-kelas/09-walas-rapor-absensi.png)

### 5.4 Catatan Asatidz (`/rapor/catatan`)

1. Ketikkan narasi pembinaan ibadah, akhlak, dan belajar pada kolom **Catatan Asatidz / Wali Kelas** untuk tiap santri (contoh: `"Pertahankan semangat belajar dan ketekunan murajaah."`).
2. Kolom **Tanggapan Orang Tua/Wali** dapat dibiarkan kosong terlebih dahulu sebelum pembagian rapor.
3. Klik **Simpan Catatan Kelas**.

![Halaman Pengisian Catatan Asatidz dan Wali Kelas](gambar/wali-kelas/10-walas-rapor-catatan.png)

---

## 6. Daftar Remedial, Finalisasi, & Cetak E-Rapor A4

### 6.1 Daftar Remedial (`/rapor/remedial`)

Menampilkan seluruh santri di kelas binaan (`7A Ikhwan`) yang masih memiliki nilai akhir di bawah KKM lintas semua mata pelajaran, disertai tombol **Ekspor Excel (.xlsx)** (`/rapor/remedial/export`) untuk koordinasi tindak lanjut dengan guru pengampu sebelum finalisasi.

![Daftar Remedial Rombel Binaan dan Tombol Ekspor Excel](gambar/wali-kelas/11-walas-rapor-remedial.png)

### 6.2 Finalisasi & Cetak E-Rapor (`/rapor/cetak`)

1. Pilih kelas binaan (`7A Ikhwan`).
2. Klik **Hitung Peringkat** untuk memperbarui jumlah nilai, rata-rata, dan urutan peringkat kelas.
3. Setelah seluruh komponen lengkap, klik **Finalisasi Kelas** (atau centang santri tertentu) dan konfirmasi dialog. Seluruh status raport berubah dari `DRAFT` menjadi **`FINAL`**. *(Catatan: penerbitan status **Published** ke Portal Wali atau membuka kembali status final dilakukan oleh Admin TU).*
4. Klik **Raport**, **Sampul**, atau **Biodata** pada baris santri (atau **Cetak Semua Raport** / **Cetak Sampul** untuk satu rombel sekaligus).

![Halaman Finalisasi dan Cetak E-Rapor oleh Wali Kelas](gambar/wali-kelas/12-walas-rapor-cetak.png)

5. Pada pratinjau A4, periksa tabel nilai mata pelajaran, kegiatan ekstrakurikuler, 11+11 sikap & perilaku, absensi, prestasi (`Musabaqah Nahwu`), catatan asatidz (`Pertahankan semangat belajar dan ketekunan murajaah.`), serta titimangsa & tanda tangan, lalu klik **Cetak / Simpan PDF (A4)**.

![Pratinjau Cetak E-Rapor A4 Milik Ahmad Zayd](gambar/wali-kelas/13-walas-pratinjau-raport.png)

---

## 7. Data Santri & Manajemen Pesantren Kelas Binaan

### 7.1 Data Santri & Biodata (`/santri`)

Wali Kelas memiliki akses **lihat saja (*read-only*)** untuk biodata dan kontak orang tua/wali santri khusus di rombel binaannya (`7A Ikhwan`).

![Direktori Data Santri Read-Only Ter-Scope Rombel Binaan](gambar/wali-kelas/14-walas-data-santri.png)

### 7.2 Absensi Santri Harian (`/absensi-harian`)

1. Pilih rombel binaan (`7A Ikhwan`), **Sesi Kegiatan** (misal *Shalat Subuh Berjamaah*, *Mudzakarah Malam*, dll.), dan **Tanggal**.
2. Santri yang sedang dirawat di UKS (`Ahmad Zayd`) atau berizin keluar otomatis diberi tanda status awal. Tandai pengecualian lain bila perlu dan klik **Simpan Absensi**.
3. Gunakan tab **Rekap Kehadiran** dan tombol **Ekspor Excel** (`/absensi-harian/export`) untuk mengunduh rekap kehadiran harian rombel Anda.

![Halaman Absensi Santri Harian Ter-Scope Kelas Binaan dan Tombol Ekspor Excel](gambar/wali-kelas/15-walas-absensi-harian.png)

### 7.3 Pelanggaran & Perizinan (`/pelanggaran`)

1. Wali Kelas memantau kasus pelanggaran, akumulasi poin tata tertib, dan perizinan keluar/pulang khusus santri rombel binaannya.
2. Klik **+ Pelanggaran** atau **+ Izin**, ketik nama/NIS santri pada dropdown searchable (mendukung navigasi tombol panah keyboard + `Enter`), pilih kategori tata tertib (`TT-01`, dll.), isi uraian, lalu simpan.
3. Klik **Ekspor Excel** (`/pelanggaran/export`) untuk mengunduh laporan pelanggaran & perizinan rombel Anda.

![Halaman Pelanggaran & Perizinan Asrama dengan Tombol Ekspor Excel](gambar/wali-kelas/16-walas-pelanggaran-izin.png)

### 7.4 Koordinasi Sarpras (`/sarpras`)

Gunakan **+ Laporkan Kerusakan** untuk melaporkan kerusakan fasilitas kelas binaan, **+ Pinjam Alat** untuk mengajukan kebutuhan peralatan kelas, pantau inventaris/lokasi, atau klik **Ekspor Excel** (`/sarpras/export`).

![Halaman Koordinasi Sarpras pada Akun Wali Kelas](gambar/wali-kelas/17-walas-sarpras.png)

---

## 8. Beranda Akhir & Matriks Fitur Ekspor / Impor Wali Kelas

Setelah seluruh tahapan selesai, kembali ke **Beranda** (`/dashboard`): persentase kesiapan rapor kelas `7A Ikhwan` terbarui (`2/2 Raport final`, `Catatan Asatidz 2/2`, `Kesiapan Rapor 80%`, serta ringkasan pembinaan pelanggaran terkini).

![Beranda Akhir Wali Kelas Setelah Finalisasi Rapor dan Pencatatan Kepengasuhan](gambar/wali-kelas/18-beranda-walas-akhir.png)

### Ringkasan Fitur Ekspor, Impor, & Cetak untuk Wali Kelas

| Menu | Ekspor / Unduh / Cetak | Impor / Sinkron | Keterangan |
|---|---|---|---|
| **Rekap Absensi Wali** (`/kbm/rekap/wali`) | **Ekspor Excel** (`/kbm/rekap/export`) | **Sinkron ke Raport** | Sinkron S/I/A ke draft raport & ekspor `.xlsx` rombel binaan |
| **Minat, Sikap, Absensi, Catatan** (`/rapor/minat`, `sikap`, `absensi`, `catatan`) | **Unduh Template (.xlsx)** 5 sheet | **Impor Excel** Non-Akademik (`.xlsx`, maks. `10 MB`) | Ter-scope rombel binaan dan raport berstatus `draft` |
| **Daftar Remedial** (`/rapor/remedial`) | **Ekspor Excel (.xlsx)** (`/rapor/remedial/export`) | — | Daftar santri di bawah KKM di kelas binaan |
| **Cetak E-Rapor** (`/rapor/cetak`) | **Cetak Raport, Sampul, & Biodata** PDF A4 (satuan / per kelas) | — | Wali Kelas dapat **Finalisasi Kelas**; publikasi oleh TU |
| **Absensi Santri Harian** (`/absensi-harian`) | **Ekspor Excel** (`/absensi-harian/export`) | — | Ter-scope kelas binaan |
| **Pelanggaran & Perizinan** (`/pelanggaran`) | **Ekspor Excel** (`/pelanggaran/export`) | — | Ter-scope santri kelas binaan |
| **Koordinasi Sarpras** (`/sarpras`) | **Ekspor Excel** (`/sarpras/export`) | — | Pelaporan & peminjaman fasilitas kelas |
