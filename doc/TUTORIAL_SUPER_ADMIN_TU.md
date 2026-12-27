# Panduan Lengkap Penggunaan Aplikasi — Peran Super Admin / Tata Usaha (TU)

Dokumen ini adalah panduan operasional rinci **dari penggunaan pertama kali (database awal)** untuk peran **Super Admin / Tata Usaha (`super_admin`)** pada Sistem Informasi Manajemen & Akademik **Ma'had Mafatih**. Seluruh alur mencakup persiapan master data, pengelolaan kurikulum, pencatatan harian KBM, penilaian E-Rapor & Tahfidz, manajemen pesantren, hingga seluruh fitur **Ekspor, Impor, Template Excel, dan Backup/Restore Database**.

> [!NOTE]
> **Video Demo Penggunaan dari Awal (`doc/video/`):**
> - **Bagian 1 (Onboarding, Master, Kurikulum, Impor/Ekspor, KBM, & E-Rapor):** [01-demo-super-admin-setup-master-akademik-erapor.mp4](video/01-demo-super-admin-setup-master-akademik-erapor.mp4)
> - **Bagian 2 (Cetak Rapor, Modul Tahfidz & Tahsin, Manajemen Pesantren, & Beranda Terisi):** [02-demo-super-admin-tahfidz-pesantren-selesai.mp4](video/02-demo-super-admin-tahfidz-pesantren-selesai.mp4)

---

## Daftar Isi

1. [Alur Setup Pertama Kali (Checklist Urutan Kerja Admin/TU)](#1-alur-setup-pertama-kali-checklist-urutan-kerja-admintu)
2. [Login & Pengenalan Beranda Awal](#2-login--pengenalan-beranda-awal)
3. [Pengguna, Asatidz, Jabatan & Hak Akses](#3-pengguna-asatidz-jabatan--hak-akses)
4. [Kurikulum, Periode Aktif, Rombel, & Plotting Mapel](#4-kurikulum-periode-aktif-rombel--plotting-mapel)
5. [Data Santri, Manajemen Kelas Massal, & Pusat Impor/Ekspor](#5-data-santri-manajemen-kelas-massal--pusat-imporekspor)
6. [Jurnal & Absensi KBM (+ Ekspor Excel)](#6-jurnal--absensi-kbm--ekspor-excel)
7. [Penilaian & E-Rapor Akademik (+ Template, Impor, Ekspor, & Cetak A4)](#7-penilaian--e-rapor-akademik--template-impor-ekspor--cetak-a4)
8. [Tahfidz & Tahsin (+ Template, Pratinjau Impor, & Cetak Sertifikat/Raport)](#8-tahfidz--tahsin--template-pratinjau-impor--cetak-sertifikatraport)
9. [Manajemen Pesantren (UKS, Absensi Harian, Pelanggaran, & Sarpras)](#9-manajemen-pesantren-uks-absensi-harian-pelanggaran--sarpras)
10. [Beranda Akhir & Matriks Lengkap Fitur Ekspor / Impor / Cetak](#10-beranda-akhir--matriks-lengkap-fitur-ekspor--impor--cetak)

---

## 1. Alur Setup Pertama Kali (Checklist Urutan Kerja Admin/TU)

Saat aplikasi baru dipasang dengan database kosong (hanya tersedia akun bawaan `admin`), ikuti urutan berikut agar seluruh modul langsung terhubung tanpa data menggantung:

1. **Masuk sebagai `admin`** dan periksa kondisi Beranda awal.
2. **Buat akun staf & asatidz** di **Pengguna & Asatidz** (minimal akun Mudir, Wali Kelas, dan Pengajar/Pengampu), serta tinjau matriks izin di **Jabatan & Hak Akses**.
3. **Atur Identitas Lembaga, Tahun Ajaran, & Semester Aktif** di **Kurikulum & KKM → Periode & Lembaga**, lalu cek daftar mapel/ekskul di **Mapel & Ekskul**.
4. **Buat Rombel / Kelas** di **Rombel & Wali Kelas** dan tetapkan Wali Kelas + KKM bawaan.
5. **Plot Mata Pelajaran ke Rombel** di **Kurikulum & KKM → Plotting Mapel** beserta Guru Pengampu dan bobot penilaian (total wajib `100%`).
6. **Input atau Impor Data Santri** melalui **Data Santri & Biodata** atau **Impor & Ekspor Data**, lalu masukkan ke kelas secara massal di **Manajemen Kelas**.
7. **Operasional Semester Berjalan:** pantau/bantu pengisian Jurnal & Absensi KBM, Leger Nilai, Sikap/Ekskul/Absensi/Catatan, Halaqah & Penilaian Tahfidz, serta layanan Pesantren (UKS, Absensi Harian, Pelanggaran/Perizinan, Sarpras).
8. **Akhir Semester:** lakukan **Hitung Peringkat / Hitung Ulang**, finalisasi & publikasi rapor, cetak PDF A4, dan unduh **Backup Database (`.sql` / `.json`)** lewat **Impor & Ekspor Data**.

---

## 2. Login & Pengenalan Beranda Awal

### 2.1 Masuk ke Sistem (`/login`)

1. Buka alamat aplikasi (contoh lokal: `http://127.0.0.1:8000/login`).
2. Masukkan **Username** (`admin`) dan **Kata Sandi** (`password` atau kata sandi aktif).
3. Opsional: centang **Ingat sesi masuk di perangkat ini** (jangan dicentang pada komputer bersama), atau klik **Mode Gelap / Mode Terang** di kanan atas.
4. Klik **Masuk ke Sistem**.

![Halaman Login Aplikasi Akademik Mafatih](gambar/super-admin/01-login.png)

### 2.2 Beranda Kondisi Awal (`/dashboard`)

Pada penggunaan pertama kali sebelum Tahun Ajaran & Semester diaktifkan:
- Header kanan atas menampilkan badge status **Belum Ada Periode** — ini menandakan Admin belum membuat/mengaktifkan Tahun Ajaran dan Semester berjalan.
- Seluruh kartu KPI menampilkan nilai awal (`Santri Aktif: 0`, `Asatidz & Staf: 1`, `Rombel Aktif: 0`, `Halaqah Tahfidz: 0`).
- Panel **Antrean Operasional & Administrasi** menyediakan pintasan cepat menuju **Manajemen Kelas**, **Kurikulum & Periode**, **Asatidz & Staf**, **Impor / Backup**, dan **Hak Akses**.
- Sidebar di sisi kiri menampilkan seluruh 6 grup menu milik Super Admin (`Ringkasan`, `Jurnal & Absensi KBM`, `Penilaian & E-Rapor`, `Tahfidz & Tahsin`, `Master & Kurikulum`, dan `Manajemen Pesantren`). Gunakan tombol panah di kaki sidebar untuk memperkecil (*collapse*) atau memperluas sidebar (status tersimpan otomatis saat refresh).

![Beranda Super Admin Kondisi Awal Sebelum Setup](gambar/super-admin/02-beranda-awal.png)

---

## 3. Pengguna, Asatidz, Jabatan & Hak Akses

### 3.1 Pengguna & Asatidz (`/asatidz`)

Menu ini digunakan untuk mendaftarkan seluruh SDM pesantren (Mudir, Staf TU, Wali Kelas, Pengajar Mapel, Musyrif Asrama, Pengampu & PJ Tahfidz, Petugas UKS, dan Koordinator Sarpras).

1. Buka **Master & Kurikulum → Pengguna & Asatidz**. Pada instalasi baru hanya terlihat 1 baris akun `Administrator Akademik` (`admin`).

![Daftar Pengguna & Asatidz Kondisi Awal](gambar/super-admin/03-asatidz-awal.png)

2. Klik **+ Tambah Akun** untuk membuat pengguna baru:
   - Isi **Nama Lengkap & Gelar**, **NIY** (opsional), dan **No. HP / WhatsApp**.
   - Pada **Amanah / Jabatan & Hak Akses**, centang satu atau lebih peran yang dijalankan (mendukung **rangkap peran**, misalnya `Wali Kelas` sekaligus `Ustadz Pengajar`). Jika memilih lebih dari satu peran, tentukan **Amanah Utama**.
   - Centang **Dapat dipilih sebagai Pengampu Mapel** bila staf tersebut akan mengajar mata pelajaran di kelas, dan pastikan **Status Aktif** tercentang.
   - Pada bagian **Kredensial Login**, isi **Username** dan **Kata Sandi** minimal sesuai ketentuan, lalu klik **Simpan Pengguna**.
3. Gunakan tombol **Edit** pada baris tabel untuk memperbarui peran rangkap, mereset kata sandi, atau menonaktifkan akun staf yang sudah tidak bertugas.

![Daftar Pengguna & Asatidz Setelah Menambah Akun Mudir dan Ustadz](gambar/super-admin/04-asatidz-terisi.png)

### 3.2 Jabatan & Hak Akses (`/jabatan-akses`)

Menu khusus `super_admin` untuk mengatur peran (*role*) dan izin akses (*permission*) tiap modul secara terperinci:

1. Buka **Master & Kurikulum → Jabatan & Hak Akses**.
2. Di daftar 9 amanah bawaan (`super_admin`, `mudir`, `wali_kelas`, `ustadz`, `musyrif`, `pengampu_tahfidz`, `pj_tahfidz`, `kesehatan`, `sarpras`), klik **Atur Hak Akses** pada salah satu peran (atau buat jabatan/peran kustom baru jika diperlukan).
3. Pada modal matriks izin, centang/hapus centang izin per modul (misalnya `dashboard.view`, `kbm.jurnal`, `rapor.progress`, `tahfidz.progress`, `pesantren.sarpras`), lalu klik **Simpan Peran & Akses**.

![Pengaturan Matriks Jabatan & Hak Akses Peran](gambar/super-admin/05-jabatan-akses.png)

---

## 4. Kurikulum, Periode Aktif, Rombel, & Plotting Mapel

> [!IMPORTANT]
> Aplikasi menerapkan kebijakan **satu periode semester aktif tunggal**. Setelah Tahun Ajaran dan Semester diaktifkan di **Kurikulum & KKM**, seluruh menu operasional (KBM, Nilai, Tahfidz, UKS, Absensi Harian, Pelanggaran, dan Sarpras) otomatis mengunci input ke periode aktif tersebut.

### 4.1 Kurikulum & KKM — Tab Periode & Lembaga (`/kurikulum`)

1. Buka **Master & Kurikulum → Kurikulum & KKM** pada tab **Periode & Lembaga**.
2. Pada panel **Identitas Lembaga & Pengaturan Global**, isi **Nama Ma'had** (`Ma'had Mafatih`), **Kota**, pilih **Mudir Aktif** dari daftar akun (`Abdurrahman Dihya R, S.T.`), dan atur bobot nilai bawaan (`UH 40%`, `PTS 30%`, `PAS 30%`), lalu simpan.
3. Pada panel **Tahun Ajaran & Semester**:
   - Tambahkan Tahun Ajaran baru (contoh: Tahun Mulai `2025`, Tahun Selesai `2026`, Nama `2025 - 2026`).
   - Tambahkan Semester di bawah Tahun Ajaran tersebut (contoh: `Ganjil`, kode angka `1`, Kota & Tanggal Titimangsa rapor).
   - Klik tombol **Aktifkan** pada semester yang berjalan. Seketika header aplikasi berubah dari *Belum Ada Periode* menjadi **`Ganjil · 2025 - 2026`**.
   - Tombol **Atur Titimangsa** dipakai kapan saja untuk mengubah kota/tanggal tanda tangan rapor, dan tombol **Kunci / Buka Kunci** dipakai untuk mengunci perubahan nilai setelah rapor terbit.

![Tab Periode & Lembaga pada Kurikulum & KKM Setelah Periode Diaktifkan](gambar/super-admin/06-kurikulum-periode-lembaga.png)

### 4.2 Kurikulum & KKM — Tab Mapel & Ekskul (`/kurikulum`)

1. Klik tab **Mapel & Ekskul** untuk meninjau daftar mata pelajaran bawaan (`Pokok` seperti Tarikh, Nahwu, Hadits, Bahasa Arab, Sharaf, Ilmu Balaghoh, Fikih Kontemporer, Tafsir, Ulumul Qur'an; serta `Tambahan` seperti Bahasa Indonesia, Bahasa Inggris, Matematika, Sains) dan daftar ekstrakurikuler (`Pencak Silat Perisai Diri`).
2. Gunakan formulir di panel ini bila ingin menambah mata pelajaran baru, mengubah kategori, menonaktifkan mapel, atau menambah ekstrakurikuler dan menetapkan pembinanya.

![Tab Master Mata Pelajaran & Ekstrakurikuler](gambar/super-admin/07-kurikulum-mapel-ekskul.png)

### 4.3 Rombel & Wali Kelas (`/rombel`)

Setelah Tahun Ajaran aktif tersedia, buat rombongan belajar (kelas):

1. Buka **Master & Kurikulum → Rombel & Wali Kelas**.
2. Klik **+ Tambah Rombel**, isi:
   - **Jenjang** (`Ula`, `Wustha`, `Ulya`), **Tingkat Kelas** (misal `7`), **Nama Kelas** (misal `7A Ikhwan`).
   - **Kelompok** (`Ikhwan / L` atau `Akhwat / P` — dipakai sistem untuk menjaga agar santri tidak salah masuk kelas lawan jenis).
   - **Wali Kelas** (pilih dari daftar asatidz aktif) dan **KKM Default** (misal `70`).
3. Klik **Simpan**. Kelas tampil pada daftar lengkap dengan ringkasan jumlah santri dan wali kelasnya.

![Halaman Rombel & Wali Kelas dengan Rombel 7A Ikhwan](gambar/super-admin/08-rombel-wali-kelas.png)

### 4.4 Kurikulum & KKM — Tab Plotting Mapel (`/kurikulum`)

1. Kembali ke **Kurikulum & KKM** lalu pilih tab **Plotting Mapel**.
2. Pilih kelas target (misal `7A Ikhwan`).
3. Pilih **Mata Pelajaran** yang diajarkan di kelas tersebut, tetapkan **Guru Pengampu** (akan memunculkan mapel tersebut di Beranda pengampu terkait), atur **Urutan**, **KKM**, dan bobot **UH / PTS / PAS** (pastikan total `= 100%`), lalu klik simpan/tambahkan.
4. Ulangi untuk seluruh mapel kelas tersebut (misalnya `Tarikh`, `Nahwu`, `Bahasa Arab`). Anda juga bisa menyalin plotting dari semester/kelas lain bila struktur mapelnya serupa.

![Tab Plotting Mapel pada Kurikulum & KKM](gambar/super-admin/09-kurikulum-plotting-mapel.png)

---

## 5. Data Santri, Manajemen Kelas Massal, & Pusat Impor/Ekspor

### 5.1 Data Santri & Biodata (`/santri`)

1. Buka **Master & Kurikulum → Data Santri & Biodata**.
2. Untuk menambah santri satuan, klik **+ Tambah Santri**, lalu lengkapi NIS, NISN, Nama Lengkap, Jenis Kelamin (`L`/`P`), tempat/tanggal lahir, jenjang, status aktif, serta data orang tua/wali, kemudian simpan.
3. Gunakan kolom pencarian (nama/NIS), filter kelas, filter status (`Aktif`, `Lulus`, `Mutasi`, `Nonaktif`), tombol **Edit**, atau cetak biodata per santri.

![Halaman Data Santri & Biodata dengan Santri Baru](gambar/super-admin/10-data-santri.png)

### 5.2 Manajemen Kelas Massal (`/manajemen-kelas`)

Menu ini berfungsi memasukkan atau memindahkan banyak santri sekaligus ke dalam rombel pada **Tahun Ajaran Aktif**:

1. Buka **Master & Kurikulum → Manajemen Kelas**.
2. Pastikan kartu **Tahun Ajaran Aktif** menampilkan jumlah kelas yang sesuai (`2025 - 2026 · 1 kelas`), lalu pilih **Kelas Target** (misal `7A Ikhwan`).
3. Pada panel kandidat di sebelah kiri/atas, pilih sumber **Belum Punya Kelas** (atau **Dari Kelas Lain** untuk mutasi antar-rombel). Sistem otomatis memfilter jenis kelamin agar sesuai dengan kelompok kelas target.
4. Centang santri yang ingin ditempatkan (misal `Ahmad Zayd` & `Umar Faruq`), lalu klik tombol masukkan ke kelas. Jika memindahkan santri antar-rombel yang sudah memiliki nilai draft di semester aktif, sistem menampilkan peringatan konfirmasi pemindahan nilai mapel yang cocok.
5. Panel **Anggota Kelas Saat Ini** juga memungkinkan pelepasan santri dari rombel dengan status keluar (`mutasi`, `pengabdian`, dll.).

![Penempatan Massal Santri ke Rombel melalui Manajemen Kelas](gambar/super-admin/11-manajemen-kelas.png)

### 5.3 Impor & Ekspor Data (`/impor-ekspor`)

Pusat transfer data massal khusus `super_admin` terdiri atas **7 panel utama**:

![Halaman Impor & Ekspor Data Bagian Atas: Template Santri, Impor Santri, & Ekspor](gambar/super-admin/12-impor-ekspor-atas.png)

1. **Langkah 1 — Template Excel Data Santri:**
   - Klik **Unduh Template Excel (.xlsx)** (`/impor-ekspor/santri/template`) untuk mendapatkan berkas `template-santri-mafatih.xlsx` berisi baris contoh serta sheet **Panduan Pengisian**.
   - Kolom wajib: `nis`, `nisn`, `nama_lengkap` (tanpa kolom nomor urut; simpan `NISN` & `No. HP` sebagai format *Teks* agar angka `0` di depan tidak hilang).
2. **Langkah 2 — Impor Santri (Excel / CSV):**
   - Opsional: pilih **Tempatkan ke Kelas** agar santri hasil impor langsung masuk ke rombel tujuan.
   - Pilih berkas `.xlsx` atau `.csv` (maksimal `5 MB`) dan klik **Mulai Impor Data Santri**. Santri dengan `NIS` yang sama akan diperbarui otomatis; sistem melaporkan jumlah baris baru, diperbarui, dan baris yang dilewati beserta alasannya.
3. **Ekspor Data Santri & Asatidz:**
   - Pilih filter **Kelas** dan **Status**, pilih format **Excel (`.xlsx`)** atau **CSV**, lalu klik **Unduh Data Santri** (`/impor-ekspor/santri/export`).
   - Klik **Unduh Direktori Asatidz (.xlsx)** (`/impor-ekspor/asatidz/export`) untuk mengekspor seluruh akun staf dan daftar ampuannya.
4. **Integrasi Kantin (`kasa_apps`) — Anti-Duplikasi:**
   - Klik **Muat Pratinjau dari kasa_apps** untuk menarik pratinjau santri aktif tingkat 7–12 dari koneksi database `kantin`.
   - Sistem mendeteksi duplikasi NIS/nama, mendukung mode penanganan duplikat (`skip` atau `update`), penyesuaian gender Ikhwan/Akhwat, serta pemulihan santri terhapus (*restore trashed*), lalu klik jalankan impor.

![Halaman Impor & Ekspor Data Bagian Bawah: Nilai Multi-Sheet, Non-Akademik, & Cadangan Database](gambar/super-admin/13-impor-ekspor-bawah.png)

5. **Impor Rekap Nilai Multi-Sheet (`.xlsx`):**
   - Klik **Unduh Contoh Format (.xlsx)** (`/impor-ekspor/nilai/template`) untuk mengunduh workbook contoh `template-rekap-nilai-akademik-mafatih.xlsx` berisi sheet per kelas (`Kelas 7–12 Ikhwan & Akhwat`).
   - Unggah berkas rekap nilai `.xlsx` (maksimal `10 MB`) dan klik **Impor Nilai Excel** untuk mengisi PTS, UH 1–4, serta PAS pada semester aktif sekaligus menghitung ulang peringkat.
6. **Template & Impor Non-Akademik Kelas (`.xlsx`):**
   - Pilih **Kelas Tujuan**, klik **Unduh Template Contoh (.xlsx)** untuk mengunduh workbook **5 sheet** (*Absensi & Catatan*, *22 Aspek Sikap/Perilaku*, *Ekstrakurikuler*, *Prestasi*, dan *Contoh & Panduan*).
   - Setelah diisi, pilih **Kelas Tujuan** dan unggah berkas `.xlsx` (maksimal `10 MB`), lalu klik **Impor Non-Akademik**.
7. **Khusus Super Admin — Ekspor & Impor Database Lengkap (`.sql` / `.json`):**
   - Klik **Ekspor Database (.sql)** atau **Ekspor Snapshot (.json)** (`/impor-ekspor/database/export?format=sql|json`) untuk mencadangkan seluruh tabel dan data aktif sistem sebelum perubahan besar atau tutup tahun.
   - Untuk memulihkan cadangan, pilih berkas `.sql` atau `.json` (maksimal `20 MB`), ketik persis kata konfirmasi **`PULIHKAN`**, lalu klik **Impor & Pulihkan DB**.

> [!WARNING]
> **Pemulihan Database (`PULIHKAN`)** akan menimpa isi tabel sesuai berkas cadangan yang diunggah. Selalu unduh cadangan `.sql` terbaru terlebih dahulu sebelum melakukan pemulihan.

---

## 6. Jurnal & Absensi KBM (+ Ekspor Excel)

### 6.1 Isi Jurnal & Absensi (`/kbm/jurnal`)

1. Buka **Jurnal & Absensi KBM → Isi Jurnal & Absensi**.
2. **Langkah 1 — Data Pertemuan & Materi:** pilih **Rombel / Kelas**, **Mata Pelajaran**, **Tanggal**, atur nomor pertemuan, rentang jam pelajaran (**6 JP/hari**, ambang tidak masuk `>= 4 JP`), status pertemuan, serta isi **Materi** dan **Rencana Berikutnya**. Jika ada santri yang sedang berstatus sakit/dirawat di UKS, banner **Info UKS** otomatis tampil. Klik **Lanjut ke Absensi →**.
3. **Langkah 2 — Absensi Negative Attendance:** secara bawaan seluruh santri dianggap *Hadir*. Anda cukup menandai pengecualian (**S** Sakit, **I** Izin, **A** Alpa, **T** Terlambat) pada santri yang berhalangan (santri sakit UKS otomatis ditandai `S`), isi catatan bila ada, lalu klik **Simpan Jurnal & Absensi**.

![Pengisian Jurnal Pembelajaran & Absensi Negative Attendance](gambar/super-admin/14-kbm-jurnal.png)

### 6.2 Riwayat Jurnal (`/kbm/riwayat-jurnal`)

Menampilkan daftar seluruh pertemuan yang telah dicatat dengan filter kelas, mata pelajaran, rentang tanggal, atau pencarian topik materi, serta akses untuk mengedit atau meninjau detail ketidakhadiran per pertemuan.

![Riwayat Jurnal Pembelajaran](gambar/super-admin/15-kbm-riwayat.png)

### 6.3 Rekap Absensi Pengampu, Wali, & Semua (`/kbm/rekap/pengampu`, `/kbm/rekap/wali`, `/kbm/rekap/admin`)

Super Admin memiliki akses penuh ke ketiga tingkat tampilan rekap:
- **Rekap Absensi Pengampu:** rekap pertemuan & kehadiran santri per mata pelajaran yang diampu.
- **Rekap Absensi Wali:** rekap harian santri pada rombel binaan wali kelas.
- **Rekap Absensi Semua:** pantauan lintas seluruh kelas & seluruh pengampu dalam mode bulanan atau semesteran.
- Tersedia tombol **Ekspor Excel** (`/kbm/rekap/export`) untuk mengunduh rekap kehadiran KBM (hitungan hari & jumlah pertemuan), serta tombol sinkronisasi rekap absensi ke E-Rapor.

![Rekap Absensi KBM Lintas Kelas dan Tombol Ekspor Excel](gambar/super-admin/16-kbm-rekap-admin.png)

---

## 7. Penilaian & E-Rapor Akademik (+ Template, Impor, Ekspor, & Cetak A4)

### 7.1 Progress E-Rapor (`/rapor/progress`)

Halaman pemantauan khusus Super Admin, Mudir, dan Wali Kelas untuk mengawal kesiapan seluruh rombel menjelang pembagian rapor:
- Kartu KPI merangkum total rombel & santri, progres input nilai mapel, dan jumlah rapor **Final / Terbit**.
- Tabel **Kesiapan Kelengkapan E-Rapor per Rombel** memperlihatkan progres 5 pilar: **Mapel Selesai**, **Sikap**, **Ekskul**, **Catatan**, dan **Final / Terbit**. Klik **Filter** pada baris rombel untuk menyaring daftar mapel di bawahnya, atau klik **Kelola / Cetak** untuk langsung menuju leger/cetak kelas tersebut.

![Halaman Progress E-Rapor Akademik](gambar/super-admin/17-rapor-progress.png)

### 7.2 Leger Nilai Akademik (`/rapor/nilai`)

1. Pilih **Rombel / Kelas** dan **Mata Pelajaran**. Header panel menampilkan KKM, bobot UH/PTS/PAS, dan guru pengampu.
2. **Input Manual:** isikan nilai **PTS**, **UH 1–4**, **PAS**, kolom **Rem** (remedial — nilai remedial $\ge$ KKM otomatis dikunci maksimal di angka KKM), serta predikat minat (`A/B/C/D`), lalu klik **Simpan Leger Nilai**.
3. **Alur Template & Impor Excel Per Mapel:**
   - Klik **Unduh Template (.xlsx)** untuk mendapatkan berkas `template-nilai-<kelas>-<mapel>.xlsx` berisi daftar NIS dan nama santri di kelas tersebut.
   - Isi nilai di Excel, lalu unggah kembali lewat tombol **Impor Excel** (`.xlsx`, maksimal `10 MB`).
4. **Status & Penguncian:** gunakan tombol **Tandai Selesai** setelah seluruh nilai lengkap. Khusus `super_admin` dapat menekan **Kunci Nilai** agar nilai tidak berubah lagi (atau membuka kembali kuncinya jika diperlukan revisi).

![Leger Nilai Akademik dengan Kolom Nilai & Toolbar Template/Impor Excel](gambar/super-admin/18-rapor-nilai.png)

### 7.3 Minat & Ekskul (`/rapor/minat`), Sikap & Perilaku (`/rapor/sikap`), Absensi & Prestasi (`/rapor/absensi`), & Catatan Asatidz (`/rapor/catatan`)

Keempat modul non-akademik ini dilengkapi toolbar **Unduh Template (.xlsx)** dan **Impor Excel** di bagian atas halaman (`template-non-akademik-<kelas>.xlsx` 5 sheet) agar wali kelas atau TU dapat mengisi langsung di web maupun secara massal via Excel:

- **Minat & Ekskul (`/rapor/minat`):** Pilih kegiatan ekstrakurikuler (misal *Pencak Silat Perisai Diri*), isi predikat **Minat**, **Kesungguhan**, dan **Kreativitas/Inovasi** untuk santri peserta, lalu simpan. Tab kedua menampilkan tinjauan minat per mata pelajaran.

![Halaman Penilaian Minat & Ekskul dengan Toolbar Excel](gambar/super-admin/19-rapor-minat.png)

- **Sikap & Perilaku (`/rapor/sikap`):** Pilih santri dari daftar kelas, isi 11 indikator Sikap dan 11 indikator Perilaku (`A`–`D`), atau gunakan tombol aksi cepat **Isi Kosong Kelas = B** (atau predikat massal) sebelum menyesuaikan per santri, lalu simpan.

![Halaman Penilaian 11 Aspek Sikap & 11 Aspek Perilaku](gambar/super-admin/20-rapor-sikap.png)

- **Absensi & Prestasi (`/rapor/absensi`):** Tinjau atau perbarui jumlah **Sakit (S)**, **Izin (I)**, dan **Tanpa Keterangan (A)** (dapat disinkronkan dari rekap KBM), serta tambahkan catatan **Prestasi** santri (jenis kegiatan & keterangan penghargaan).

![Halaman Absensi & Prestasi Santri](gambar/super-admin/21-rapor-absensi.png)

- **Catatan Asatidz (`/rapor/catatan`):** Isi catatan pembinaan dari wali kelas dan (jika sudah ada) tanggapan orang tua/wali per santri, lalu klik **Simpan Catatan Kelas**.

![Halaman Catatan Asatidz & Wali Kelas](gambar/super-admin/22-rapor-catatan.png)

### 7.4 Daftar Remedial (`/rapor/remedial`)

Menampilkan seluruh santri yang nilai akhirnya masih di bawah KKM pada mata pelajaran tertentu, lengkap dengan filter kelas & kategori mapel serta tombol **Ekspor Excel (.xlsx)** (`/rapor/remedial/export`) untuk dibagikan kepada pengampu/wali kelas.

![Daftar Santri Remedial dan Tombol Ekspor Excel](gambar/super-admin/23-rapor-remedial.png)

### 7.5 Cetak, Finalisasi, Publikasi, & Pratinjau E-Rapor (`/rapor/cetak`)

1. Pilih rombel pada `/rapor/cetak` untuk melihat kesiapan seluruh santri, progres mapel, daftar remedial, dan ringkasan peringkat.
2. Klik **Hitung Peringkat** untuk menyegarkan kalkulasi jumlah nilai, rata-rata, dan urutan peringkat kelas.
3. **Finalisasi & Publikasi:**
   - Klik **Finalisasi Kelas** (atau finalisasi santri terpilih / per baris) untuk mengubah status `Draft` menjadi **`Final`**.
   - Klik **Publikasikan** (pilih yang berstatus *Final saja* atau *Semua*) untuk menerbitkan rapor ke status **`Published`** agar tampil di aplikasi **Portal Wali**. Gunakan **Buka Draft** bila ada perbaikan nilai mendadak.
4. **Cetak Dokumen A4:** klik tombol **Raport**, **Sampul**, atau **Biodata** per santri (atau **Cetak Semua Raport** / **Cetak Sampul** untuk satu kelas sekaligus). Pada tab pratinjau, klik **Cetak / Simpan PDF (A4)** dan nonaktifkan header/footer bawaan browser.

![Halaman Cetak, Hitung Peringkat, & Finalisasi E-Rapor](gambar/super-admin/24-rapor-cetak.png)

![Pratinjau Cetak E-Rapor Akademik Ukuran A4](gambar/super-admin/25-rapor-pratinjau.png)

---

## 8. Tahfidz & Tahsin (+ Template, Pratinjau Impor, & Cetak Sertifikat/Raport)

### 8.1 Pengaturan Tahfidz (`/tahfidz/pengaturan`)

1. Buka **Tahfidz & Tahsin → Pengaturan Tahfidz**.
2. Atur **KKM Tahsin & Tahfizh**, mode hitung nilai akhir, bobot penilaian (**Acak/Talaqqi/Lainnya** untuk Mustawa I Tahsin; **Tasmi' / Munaqosyah** untuk Mustawa 2–6 Tahfizh — total harus `100%`), pembulatan, sesi absensi halaqah, ambang predikat kehadiran (`A/B/C/D`), serta opsi kop/penandatangan raport dan daftar **Master Mustawa**.

![Pengaturan Modul Tahfidz & Tahsin](gambar/super-admin/26-tahfidz-pengaturan.png)

### 8.2 Mustawa & Halaqah (`/tahfidz/halaqah`) — Termasuk Impor Excel Halaqah

1. Pada tab **Daftar Halaqah**, klik **+ Tambah Halaqah**, pilih jenjang **Mustawa** (contoh: *Mustawa I Tahsin*), kelompok **Banin / Banat**, isi nama halaqah (contoh: *Halaqah Tahfizh Abu Bakar*), dan pilih **Muhaffizh / Musyrifah**.
2. Klik tab **Anggota Halaqah** untuk menambahkan santri ke dalam halaqah serta memperbarui profil hafalan awalnya.
3. **Impor Data Excel / CSV Halaqah:** klik tab **Impor Data Excel / CSV** untuk mengunduh template resmi (`/tahfidz/impor/template`), mengunggah berkas untuk melihat **Pratinjau & Validasi Baris** (`/tahfidz/impor/preview`), lalu mengeksekusi **Commit Impor** (`/tahfidz/impor/commit`).

![Halaman Mustawa & Kelompok Halaqah Tahfidz](gambar/super-admin/27-tahfidz-halaqah.png)

### 8.3 Setoran & Kehadiran (`/tahfidz/setoran`) — Termasuk Impor Kehadiran

1. Pilih halaqah pada filter atas.
2. Pada tab **Setoran Harian**, klik **+ Catat Setoran** untuk mencatat setoran *Ziyadah*, *Dauriyyah*, atau *Itqoniyyah* lengkap dengan juz, halaman mulai–sampai, jumlah halaman otomatis, predikat, dan catatan kendala.
3. Pada tab **Kehadiran Halaqah**, catat kehadiran per sesi/bulan, unduh template atau **Impor Excel Rekap Kehadiran** (`/tahfidz/absensi/impor/template` → `preview` → `commit`), serta sinkronkan rekap kehadiran ke raport Tahfidz.

![Halaman Setoran & Rekap Kehadiran Tahfidz](gambar/super-admin/28-tahfidz-setoran.png)

### 8.4 Penilaian Mustawa (`/tahfidz/penilaian`) — Mode Monitoring & Impor

Untuk peran `super_admin` dan `pj_tahfidz`, halaman Penilaian Mustawa berjalan dalam **Mode Monitoring & Impor** (input nilai manual langsung dilakukan oleh akun Pengampu Tahfidz masing-masing halaqah, sedangkan Admin/PJ dapat memantau atau melakukan impor massal):
- Klik tombol **Impor Excel** untuk membuka modal **Impor Penilaian Mustawa (Excel / CSV)**.
- Pilih **Format Penilaian** (`Mustawa 1 (Tahsin)` atau `Mustawa 2–6 (Tahfizh)`) dan cakupan halaqah, klik **Unduh Template (.xlsx)** (`/tahfidz/penilaian/impor/template`), unggah berkas terisi, lalu klik **Pratinjau & Validasi** sebelum commit.

![Modal Impor Penilaian Mustawa Excel/CSV pada Penilaian Mustawa](gambar/super-admin/29-tahfidz-penilaian.png)

### 8.5 PTM, PAM & Sertifikat (`/tahfidz/sertifikasi`)

Digunakan untuk mencatat hasil ujian **PTM (Penilaian Tahfidz Munaqosyah)** dan **PAM (Penilaian Akhir Mustawa)** per paket juz santri, menetapkan nomor dan tanggal sertifikat, serta menerbitkan sertifikat resmi.

![Halaman Ujian PTM, PAM & Sertifikat Tahfidz](gambar/super-admin/30-tahfidz-sertifikasi.png)

### 8.6 Progress Rapot Tahfidz (`/tahfidz/progress`) & Cetak Raport Tahfidz (`/tahfidz/cetak`)

1. **Progress Rapot Tahfidz (`/tahfidz/progress`):** pantau kesiapan seluruh halaqah aktif lewat kartu ringkasan per **Mustawa**, filter Banin/Banat, filter status (`Belum Mulai`, `Berjalan`, `Siap Final`, `Final / Terbit`), jumlah setoran, keterisian nilai akhir, serta tombol langsung ke Nilai atau Cetak.
2. **Cetak Raport Tahfidz (`/tahfidz/cetak`):** pilih halaqah, klik **Hitung Ulang** untuk menyinkronkan nilai & kehadiran terbaru, lalu lakukan **Finalisasi**, **Publikasikan** (atau buka kembali draft), serta **Cetak Raport Santri / Satu Halaqah** dan **Cetak Sertifikat Juz**.

![Halaman Progress Rapot Tahfidz & Tahsin](gambar/super-admin/31-tahfidz-progress.png)

![Halaman Finalisasi & Cetak Raport Tahfidz](gambar/super-admin/32-tahfidz-cetak.png)

---

## 9. Manajemen Pesantren (UKS, Absensi Harian, Pelanggaran, & Sarpras)

### 9.1 Unit Kesehatan Santri / UKS (`/kesehatan`)

1. Pantau 3 tab utama: **Antrean Laporan Kelas** (laporan sakit mendadak yang dikirim pengajar dari jurnal KBM), **Sedang Sakit / Dirawat**, dan **Riwayat**.
2. Klik **+ Catat Santri Sakit / Dirawat** untuk mencatat langsung kasus baru (pilih santri dengan pencarian nama/NIS, tanggal mulai, status perawatan *Dirawat di UKS / Istirahat Asrama / Pulang Sakit*, keluhan, dan tindakan medis).
3. Kasus berstatus *Disetujui / Sedang Dirawat* otomatis muncul sebagai pengingat UKS saat guru membuka Jurnal KBM dan Absensi Santri Harian. Ketika santri sudah sehat, klik **Tandai Sembuh** pada baris perawatan aktif.

![Halaman Unit Kesehatan Santri UKS](gambar/super-admin/33-kesehatan-uks.png)

### 9.2 Absensi Santri Harian (`/absensi-harian`)

1. Pilih **Rombel / Kelas**, **Sesi Kegiatan** (seperti *Shalat Shubuh*, *Shalat Maghrib*, *KBM Pagi*, *Halaqah Sore*, *Mudzakarah Malam*, dsb.), dan **Tanggal**.
2. Santri yang sedang tercatat sakit di UKS atau sedang memiliki izin keluar aktif otomatis ditandai dengan status awal yang sesuai. Tandai pengecualian lain jika ada dan klik **Simpan Absensi Harian**.
3. Gunakan tab **Rekap Kehadiran** untuk memantau ringkasan kehadiran harian dan tombol **Ekspor Excel** (`/absensi-harian/export`) untuk mengunduh laporan, serta tab **Sesi Kegiatan** untuk mengelola daftar sesi pondok.

![Halaman Absensi Santri Harian & Tombol Ekspor Excel](gambar/super-admin/34-absensi-harian.png)

### 9.3 Pelanggaran & Perizinan (`/pelanggaran`)

1. Gunakan tab **Catatan Pelanggaran**, **Akumulasi Poin**, **Perizinan Keluar & Pulang**, dan **Tata Tertib & Poin**.
2. Klik **+ Catat Pelanggaran** atau **+ Catat Perizinan**: kolom **Santri** mendukung pencarian cepat dengan mengetik nama/NIS dan memilih memakai tombol panah keyboard (`↑`/`↓`) + `Enter`.
3. Pantau kasus yang masih dalam tahap pembinaan serta santri yang sedang izin keluar/terlambat kembali, dan gunakan tombol **Ekspor Excel** (`/pelanggaran/export`) untuk mengunduh laporan kedisiplinan.

![Halaman Pelanggaran & Perizinan Asrama dengan Tombol Ekspor Excel](gambar/super-admin/35-pelanggaran-perizinan.png)

### 9.4 Koordinasi Sarana & Prasarana (`/sarpras`)

1. Terdiri atas 4 tab operasional: **Tiket Kerusakan**, **Peminjaman & Kebutuhan**, **Inventaris Aset**, dan **Lokasi & Ruangan** (bawaan mencakup `ASR-PI`, `ASR-PA`, `KTR-01`, `UKS-01`, `MSJ-01`, `UMM-01`).
2. Gunakan tombol **+ Laporkan Kerusakan** untuk mencatat tiket baru, **+ Pinjam Alat** untuk pengajuan peminjaman aset/permintaan barang habis pakai, serta **+ Lokasi** / **+ Tambah Aset** untuk mendaftarkan inventaris pondok beserta kondisinya (*Baik*, *Rusak Ringan*, *Rusak Berat*, *Hilang*).
3. Gunakan filter lokasi, kondisi aset, kolom pencarian tiket/barang, serta tombol **Ekspor Excel** (`/sarpras/export`) untuk mengunduh laporan sarpras.

![Halaman Koordinasi Sarana & Prasarana](gambar/super-admin/36-sarpras.png)

---

## 10. Beranda Akhir & Matriks Lengkap Fitur Ekspor / Impor / Cetak

Setelah seluruh langkah setup dan pengisian awal dijalankan, kembali ke **Beranda** (`/dashboard`):
- Header menampilkan periode aktif **`Ganjil · 2025 - 2026`**.
- KPI menampilkan statistik langsung (`Santri Aktif: 2`, `Asatidz & Staf: 3`, `Rombel Aktif: 1`, `Halaqah Tahfidz: 1`) beserta progres E-Rapor Akademik dan E-Rapor Tahfidz & Tahsin.

![Beranda Super Admin Setelah Setup dan Pengisian Awal Selesai](gambar/super-admin/37-beranda-terisi.png)

### Ringkasan Seluruh Fitur Ekspor, Impor, Template, & Cetak pada Super Admin / TU

| Modul / Menu | Fitur Unduh / Ekspor | Fitur Impor / Unggah | Format & Keterangan |
|---|---|---|---|
| **Impor & Ekspor Data** (`/impor-ekspor`) | Template Santri, Ekspor Santri (XLSX/CSV), Ekspor Asatidz (XLSX), Contoh Nilai Multi-Sheet, Template Non-Akademik 5 Sheet, Ekspor DB (`.sql` / `.json`) | Impor Santri, Tarik Data Kantin (`kasa_apps`), Impor Nilai Multi-Sheet, Impor Non-Akademik, Restore DB (`PULIHKAN`) | Maks. 5 MB (Santri), 10 MB (Nilai/Non-Akademik), 20 MB (Backup DB `.sql`/`.json`) |
| **Rekap Absensi KBM** (`/kbm/rekap/*`) | Ekspor Excel Rekap Absensi KBM (`/kbm/rekap/export`) | — | Mendukung tampilan per pengampu, wali, & semua kelas |
| **Leger Nilai Akademik** (`/rapor/nilai`) | Unduh Template Excel Per Mapel | Impor Excel Leger Nilai Per Mapel | `.xlsx`, maks. 10 MB; terkunci bila mapel/semester dikunci |
| **Minat, Sikap, Absensi, Catatan** (`/rapor/minat`, `sikap`, `absensi`, `catatan`) | Unduh Template Non-Akademik Kelas (`5 sheet`) | Impor Excel Non-Akademik Kelas | `.xlsx`, maks. 10 MB per kelas |
| **Daftar Remedial** (`/rapor/remedial`) | Ekspor Excel Daftar Remedial (`/rapor/remedial/export`) | — | Filter per kelas & kategori mapel |
| **Cetak E-Rapor** (`/rapor/cetak`) | Pratinjau & Cetak PDF A4 (Raport, Sampul, Biodata — satuan & per kelas) | — | Pastikan ukuran kertas A4 & header/footer browser nonaktif |
| **Mustawa & Halaqah** (`/tahfidz/halaqah`) | Unduh Template Impor Halaqah & Anggota | Pratinjau & Commit Impor Excel Halaqah | Validasi baris sebelum data masuk |
| **Setoran & Kehadiran** (`/tahfidz/setoran`) | Unduh Template Rekap Kehadiran Tahfidz | Pratinjau & Commit Impor Kehadiran Halaqah | Mendukung sinkronisasi ke rekap raport Tahfidz |
| **Penilaian Mustawa** (`/tahfidz/penilaian`) | Unduh Template Penilaian (`Mustawa 1` / `Mustawa 2–6`) | Pratinjau & Commit Impor Nilai Mustawa | `.xlsx` / `.csv` |
| **Cetak Raport Tahfidz** (`/tahfidz/cetak`) | Pratinjau & Cetak PDF A4 Raport Santri, Satu Halaqah, & Sertifikat Juz | — | Status dapat difinalisasi & dipublikasikan ke Portal Wali |
| **Absensi Santri Harian** (`/absensi-harian`) | Ekspor Excel Absensi Harian (`/absensi-harian/export`) | — | Mengikuti filter kelas, sesi, dan rentang tanggal |
| **Pelanggaran & Perizinan** (`/pelanggaran`) | Ekspor Excel Pelanggaran & Perizinan (`/pelanggaran/export`) | — | Rekap kasus kedisiplinan, poin, dan perizinan |
| **Koordinasi Sarpras** (`/sarpras`) | Ekspor Excel Laporan, Peminjaman, & Inventaris (`/sarpras/export`) | — | Mengikuti filter lokasi & kondisi aset |

---

> [!NOTE]
> **Mengulang Demo dari Kondisi Database Bersih:**
> Apabila ingin mengulangi demo dari kondisi database awal seperti saat pertama kali aplikasi dibuka, jalankan `php artisan migrate:fresh --force` disertai seeder master (`JabatanRoleSeeder`, `AspekSikapPerilakuSeeder`, `MataPelajaranSeeder`, `TahfidzMustawaSeeder`, `TahfidzPengaturanSeeder`) dan pembuatan 1 akun `admin`.
