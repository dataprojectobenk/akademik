# Panduan Pengguna Modul Akademik & E-Rapor — Pesantren Mafatih

Dokumen ini menjelaskan fungsi seluruh fitur, matriks hak akses peran, rumus perhitungan, dan tata cara penggunaan langkah demi langkah untuk menu **Master & Kurikulum** (prasyarat) serta menu **Akademik & E-Rapor**.

---

## 1. Alur Kerja Menyeluruh (End-to-End)

```mermaid
flowchart LR
    A["1. Pengaturan Lembaga & Periode"] --> B["2. Rombel Ikhwan/Akhwat & Wali Kelas"]
    B --> C["3. Data Santri & Penempatan Kelas"]
    C --> D["4. Plot Mapel, Pengampu, KKM & Bobot"]
    D --> E["5. Entry Nilai, Minat, Ekskul, Sikap, Absensi, Catatan"]
    E --> F["6. Hitung Peringkat & Finalisasi Raport"]
    F --> G["7. Publikasi & Cetak E-Rapor / Biodata A4"]
```

---

## 2. Matriks Hak Akses Pengguna (Default RBAC)

Hak akses dapat disesuaikan secara fleksibel oleh **Super Admin** melalui menu **Master & Kurikulum → Jabatan & Hak Akses** (`/jabatan-akses`). Pengaturan bawaan per peran adalah sebagai berikut:

| Modul / Menu | Route | Super Admin / TU | Mudir Ma'had | Wali Kelas | Ustadz Pengajar |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Beranda & Progress** | `/dashboard` | Semua kelas | Semua kelas (baca) | Kelas binaan | Mapel yang diampu |
| **Data Santri & Biodata** | `/santri` | CRUD, Arsip, Pulihkan, Hapus Permanen | Lihat semua | Lihat santri kelas binaan | — |
| **Pengguna & Asatidz** | `/asatidz` | CRUD & aktif/nonaktif akun | — | — | — |
| **Jabatan & Hak Akses** | `/jabatan-akses` | CRUD Jabatan, Peran & Matrix Izin | — | — | — |
| **Rombel & Wali Kelas** | `/rombel` | Buat/edit rombel Ikhwan/Akhwat & wali | — | — | — |
| **Kurikulum & KKM** | `/kurikulum` | Periode, mapel selektif, KKM, bobot | — | — | — |
| **Impor & Ekspor Data** | `/impor-ekspor` | Excel santri, tarik `kasa_apps`, impor nilai | — | — | — |
| **Leger Nilai Akademik** | `/rapor/nilai` | Semua mapel + Kunci/Buka Kunci mapel | — | Hanya mapel yang diampu | Hanya mapel yang diampu |
| **Minat & Ekskul** | `/rapor/minat` | Semua kelas & ekskul | — | Kelas binaan | Ekskul binaan / minat mapel |
| **Sikap & Perilaku** | `/rapor/sikap` | Semua kelas | — | Kelas binaan | — |
| **Absensi & Prestasi** | `/rapor/absensi` | Semua kelas | — | Kelas binaan | — |
| **Catatan Asatidz** | `/rapor/catatan` | Semua kelas | — | Kelas binaan | — |
| **Cetak E-Rapor** | `/rapor/cetak` | Hitung, Finalisasi, Publikasi, Buka Draft, Cetak | Lihat & Cetak | Hitung, Finalisasi (`final`), Cetak kelas | — |

---

## 3. Persiapan Prasyarat (Super Admin / Tata Usaha)

Sebelum asatidz dan wali kelas mulai mengisi E-Rapor, pastikan 4 langkah prasyarat berikut sudah lengkap:

### 3.1. Periode Semester, Lembaga & Titimangsa (`/kurikulum`)
1. Buka **Master & Kurikulum → Kurikulum & KKM**.
2. Pilih tab **Periode & Lembaga**:
   - Pastikan **Identitas Ma'had**, **Mudir Aktif**, dan **Bobot Default** (`UH 40%`, `PTS 30%`, `PAS 30%` — total harus tepat `100%`) sudah benar.
   - Pada **Tahun Ajaran & Semester**, pastikan periode yang berjalan berstatus **Aktif**.
   - Atur **Tanggal Titimangsa Raport** dan **Kota Titimangsa** karena akan dicetak otomatis di bagian tanda tangan E-Rapor dan Biodata.

### 3.2. Pembuatan Rombel Ikhwan/Akhwat & Penetapan Wali Kelas (`/rombel`)
1. Buka **Master & Kurikulum → Rombel & Wali Kelas**.
2. Klik **+ Tambah Rombel** (atau **Edit / Wali Kelas** pada rombel yang ada).
3. Isi:
   - **Jenjang**: `Wustha (Kelas 7–9)` atau `Ulya (Kelas 10–12)`.
   - **Tingkat**: `7`–`12`.
   - **Nama Rombel**: misalnya `7 Wustha Ikhwan` atau `7 Wustha Akhwat`.
   - **Kelompok Kelas**: wajib pilih **Ikhwan (Putra)** atau **Akhwat (Putri)** agar kelas putra dan putri terpisah.
   - **KKM Default**: nilai batas ketuntasan bawaan (contoh `60` atau `65`).
   - **Wali Kelas**: pilih ustadz/ustadzah penanggung jawab rombel tersebut.
4. Klik **Simpan Rombel**. Gunakan tombol **Plot Mapel →** untuk langsung masuk ke pengaturan mata pelajaran kelas tersebut.

### 3.3. Penempatan Data Santri (`/santri` dan `/impor-ekspor`)
- **Input / Edit Manual (`/santri`)**:
  - Klik **+ Tambah Santri**, isi **NIS**, **NISN**, **Nama Lengkap**, **Jenis Kelamin** (`L` Ikhwan / `P` Akhwat), dan pilih **Kelas (7–12)**. Dropdown kelas otomatis tersaring sesuai jenis kelamin santri (santri Putra hanya bisa masuk kelas Ikhwan; santri Putri hanya ke kelas Akhwat).
  - Lengkapi **Biodata Orang Tua & Wali** (Ayah, Ibu, Wali, No. HP) agar tampil di lembar cetak **Biodata Raport**.
  - Jika santri dihapus sementara, data masuk ke tab **Arsip Terhapus** (dapat dipulihkan via **Pulihkan**, atau **Hapus Permanen** apabila belum memiliki data raport).
- **Impor Massal Excel / CSV (`/impor-ekspor`)**:
  - Unduh template resmi dari **Unduh Template Excel (.xlsx)**, isi sesuai kolom panduan, lalu unggah di panel **Impor Santri (Excel / CSV)**.
- **Impor dari Aplikasi Kantin (`kasa_apps`) (`/impor-ekspor`)**:
  - Klik **Muat Pratinjau dari kasa_apps** untuk mengecek daftar santri aktif tingkat 7–12 dari kantin.
  - Sistem otomatis mendeteksi duplikasi berdasarkan **NIS** dan **Nama Lengkap** (termasuk arsip) serta memisahkan kelas tujuan **Ikhwan** dan **Akhwat** (bisa dikoreksi langsung per baris melalui dropdown gender di tabel pratinjau).
  - Pilih kebijakan duplikasi (**Lewati Data Duplikat** atau **Perbarui Data Jika NIS Cocok**), lalu klik **Impor Santri ke Akademik**.

### 3.4. Plotting Mapel Selektif, Guru Pengampu & Ekskul (`/kurikulum`)
1. Pada tab **Plotting Mapel**, pilih rombel dari dropdown **Kelas**.
2. Klik **+ Pilih Mapel Kelas** untuk mencentang **hanya** mata pelajaran yang diajarkan di kelas tersebut (tidak semua master mapel dimasukkan otomatis).
3. Atur untuk setiap baris mapel:
   - **Guru Pengampu** (menentukan ustadz mana yang berhak mengisi nilai mapel ini).
   - **Urutan** tampil pada raport dan leger.
   - **KKM** (dapat di-override khusus per mapel).
   - **Bobot UH% + PTS% + PAS%** (harus berjumlah tepat `100%`).
4. Klik **Simpan Plotting**. Mapel yang salah tambah dapat dilepas dengan tombol **Lepas** selama belum memiliki data nilai raport.
5. Tambah master mapel baru atau ekstrakurikuler (beserta pembinanya) di tab **Mapel & Ekskul**.

---

## 4. Tata Cara Penggunaan Menu Akademik & E-Rapor

Seluruh modul E-Rapor memiliki filter **Periode Semester** dan **Rombel / Kelas** di bagian atas. Saat kelas dan semester dibuka, sistem otomatis menyiapkan dokumen draf raport untuk setiap santri aktif di kelas tersebut.

### 4.1. Leger Nilai Akademik (`/rapor/nilai`)

Digunakan untuk mengisi nilai pengetahuan dan keterampilan per mata pelajaran.

1. Pilih **Periode Semester**, **Rombel / Kelas**, dan **Mata Pelajaran** yang diampu.
   - *Catatan*: Pada bagian info bar tampil nama pengampu, nilai **KKM**, bobot (`PTS · UH · PAS`), serta ringkasan **Terisi**, **Tuntas**, dan **Di Bawah KKM**.
2. Isi komponen nilai (`0`–`100`) untuk masing-masing santri:
   - **PTS** (bobot default `30%`)
   - **UH 1, UH 2, UH 3, UH 4** (total bobot default `40%`, masing-masing `10%`)
   - **PAS** (bobot default `30%`)
   - **Rem (Nilai Remedial)** — isi hanya jika santri mengikuti remedial setelah PAS.
   - **Minat** — pilih predikat minat mapel (`A`, `B`, `C`, `D`, atau `-`).
3. **Aturan Perhitungan Otomatis**:
   - Komponen yang dikosongkan dihitung `0` saat menghitung **Nilai Murni**:
     $$\text{Nilai Murni} = \frac{(\text{PTS} \times \text{Bobot PTS}) + (\sum \text{UH}_{1..4} \times \frac{\text{Bobot UH}}{4}) + (\text{PAS} \times \text{Bobot PAS})}{100}$$
   - Jika **Nilai Remedial** diisi:
     - Bila $\text{Nilai Remedial} \ge \text{KKM}$, maka **NA Final** otomatis **dikunci tepat pada KKM** (aturan *cap KKM*).
     - Bila $\text{Nilai Remedial} < \text{KKM}$, maka diambil nilai terbesar antara $\text{Nilai Murni}$ dan $\text{Nilai Remedial}$.
     - Pada tampilan cetak raport, nilai hasil remedial ditandai label `(Remedial)`.
4. Klik **Simpan Leger Nilai**. Sistem akan menghitung **NA Final**, menyimpan ke database, memperbarui jumlah nilai & rata-rata raport santri, serta memperbarui peringkat kelas secara otomatis.
5. Apabila seluruh nilai mapel sudah selesai diinput, klik **Tandai Selesai**. Super Admin juga dapat menekan **Kunci Mapel** (atau **Buka Kunci Mapel**) untuk mencegah perubahan nilai lebih lanjut.

> **Tips Cepat:** Untuk migrasi leger nilai massal dari Excel multi-sheet (`Kelas 7`–`12` & `Akhwat`), Super Admin dapat langsung menggunakan panel **Impor Leger Nilai Akademik (.xlsx)** di **Impor & Ekspor Data** (`/impor-ekspor`) atau perintah `php artisan rapor:import-nilai "<path_file.xlsx>"`.

---

### 4.2. Minat & Ekskul (`/rapor/minat`)

Terdiri atas dua tab untuk penilaian non-akademik minat dan kegiatan ekstrakurikuler:

1. **Tab Nilai Ekstrakurikuler**:
   - Pilih **Periode Semester**, **Rombel / Kelas**, dan **Ekstrakurikuler**.
   - Untuk santri yang mengikuti ekskul tersebut, pilih predikat `A`, `B`, `C`, atau `D` pada kolom **Minat**, **Kesungguhan**, dan **Kreativitas / Inovasi**.
   - Untuk santri yang **tidak mengikuti** ekstrakurikuler tersebut, biarkan ketiganya bernilai `-` (kosong); sistem otomatis menghapus barisnya sehingga tidak muncul di lembar cetak raport santri tersebut.
   - Klik **Simpan Nilai Ekskul**.
2. **Tab Predikat Minat Mapel**:
   - Memungkinkan Wali Kelas / Pengampu mengisi atau meninjau predikat minat (`A/B/C/D/-`) per mata pelajaran tanpa mengubah nilai angka.
   - Klik **Simpan Predikat Minat**.

---

### 4.3. Sikap & Perilaku (`/rapor/sikap`)

Digunakan oleh **Wali Kelas** (atau Super Admin) untuk menilai **11 Aspek Sikap** dan **11 Aspek Perilaku** (total 22 indikator) dengan skala `A`, `B`, `C`, `D`, atau `-`.

1. Pilih **Periode Semester** dan **Rombel / Kelas** binaan.
2. *(Opsional — Pengisian Cepat)* Klik **Isi Kosong Kelas = B** (atau **= A**) di kanan atas untuk mengisi seluruh indikator yang masih kosong pada seluruh santri di kelas tersebut sekaligus, tanpa menimpa indikator yang sudah dinilai.
3. Pilih santri pada dropdown **Pilih Santri** (angka di dalam kurung menunjukkan kelengkapan, misalnya `(22/22)`).
4. Sesuaikan predikat untuk masing-masing aspek di **Bagian A (Sikap)** dan **Bagian B (Perilaku)**, lalu klik **Simpan Sikap & Perilaku**.

---

### 4.4. Absensi & Prestasi (`/rapor/absensi`)

Digunakan oleh **Wali Kelas** (atau Super Admin) untuk mencatat ketidakhadiran dan prestasi semesteran:

1. **Rekap Ketidakhadiran**:
   - Isi angka hari **Sakit**, **Izin**, dan **Alpha (Tanpa Keterangan)** pada baris tiap santri.
   - Klik **Simpan Absensi**.
2. **Daftar Prestasi**:
   - Klik **+ Prestasi** pada baris santri.
   - Isi **Jenis Kegiatan / Lomba** (misal: *MHQ 5 Juz*) dan **Keterangan / Peringkat / Nilai** (misal: *Juara 1 Tingkat Kabupaten*), lalu klik **Simpan Prestasi**.
   - Untuk menghapus prestasi yang salah entri, klik ikon `×` pada badge prestasi terkait (selama status raport masih `draft`).

---

### 4.5. Catatan Asatidz (`/rapor/catatan`)

Digunakan oleh **Wali Kelas** (atau Super Admin) untuk menulis catatan pembinaan personal pada lembar raport:

1. Pilih **Periode Semester** dan **Rombel / Kelas**.
2. Isi kolom **Catatan Asatidz / Wali Kelas** pada masing-masing santri (motivasi belajar, ibadah, atau akhlak).
3. Kolom **Tanggapan Orang Tua (Opsional)** dapat diisi apabila ada tanggapan resmi yang ingin dicetak langsung ke lembar raport; jika dikosongkan, kotak tanggapan orang tua tetap tersedia kosong untuk ditulis tangan setelah cetak.
4. Klik **Simpan Catatan Asatidz**.

---

### 4.6. Finalisasi, Peringkat & Cetak E-Rapor (`/rapor/cetak`)

Pusat verifikasi kelengkapan kelas, penetapan peringkat, penguncian raport, dan pencetakan A4 PDF.

1. **Monitoring Kesiapan Cetak**:
   - Panel **Kesiapan Cetak Kelas** menampilkan persentase total kesiapan pengisian kelas serta jumlah santri yang Sikap/Perilaku dan Catatannya sudah lengkap.
   - Tabel **Progress Input Mata Pelajaran** memperlihatkan status setiap mapel (`belum mulai`, `proses`, `selesai`, `terkunci`), jumlah santri yang sudah punya nilai PTS/UH/PAS, dan jumlah santri **Perlu Rem** (masih di bawah KKM dan belum memiliki nilai remedial).
2. **Hitung Peringkat**:
   - Klik **Hitung Peringkat** untuk memastikan seluruh `Jumlah Nilai`, `Rata-rata`, dan `Peringkat` kelas terbaru sudah terkalkulasi dari seluruh mapel yang masuk.
3. **Finalisasi & Publikasi**:
   - **Finalisasi Kelas** (Wali Kelas / Super Admin): mengubah status seluruh raport kelas dari `draft` menjadi `final`, menyimpan *snapshot* nama wali kelas, dan mengunci entri nilai/sikap/absensi/catatan agar data tidak berubah lagi.
   - **Publikasikan** (khusus Super Admin): menandai raport berstatus `published` (siap diterbitkan/diakses resmi).
   - **Buka Draft** (khusus Super Admin): mengembalikan status kelas ke `draft` apabila masih diperlukan revisi sebelum pembagian raport (selama semester belum dikunci lewat `is_locked`).
4. **Cetak E-Rapor & Biodata (PDF A4)**:
   - **Cetak Raport** (per santri): membuka pratinjau cetak A4 resmi berisi Kop Ma'had, Identitas Santri, **Bagian A (Sikap)**, **Bagian B (Perilaku)**, **Bagian C (Nilai Akademik Pokok & Tambahan lengkap dengan KKM, NA, Minat, status TUNTAS / TIDAK TUNTAS, Jumlah, Rata-rata, dan Peringkat)**, **Bagian D (Ekstrakurikuler)**, **Bagian E (Prestasi)**, **Bagian F (Ketidakhadiran)**, **Bagian G (Catatan Asatidz)**, **Tanggapan Orang Tua**, serta blok **Tanda Tangan Orang Tua, Mudir Ma'had, dan Wali Kelas**.
   - **Cetak Semua Raport** (per kelas): merender seluruh raport santri dalam satu kelas sekaligus dengan pemisah halaman otomatis (`page-break`) per santri.
   - **Biodata** (per santri): mencetak lembar **Keterangan Tentang Diri Santri (Biodata Raport)** berisi 18 rincian identitas santri, orang tua/wali, dan tanda tangan Mudir Ma'had.
   - Pada halaman pratinjau cetak, klik tombol **Cetak / Simpan PDF (A4)** (atau `Ctrl+P` / `Cmd+P`) dengan ukuran kertas **A4**.

---

## 5. Penanganan Kendala Umum (FAQ Operasional)

- **Tombol simpan nonaktif / muncul peringatan mode baca saja:**
  1. Periksa apakah semester di **Kurikulum & KKM → Periode & Lembaga** sedang berstatus **Terkunci (`is_locked`)**.
  2. Pada Leger Nilai, periksa apakah mapel berstatus **Terkunci** (`status_input = terkunci`), atau apakah akun Anda benar di-plot sebagai **Guru Pengampu** mapel tersebut.
  3. Pada Sikap/Absensi/Catatan, periksa apakah raport santri sudah berstatus **final** atau **published** (minta Super Admin menekan **Buka Draft** bila perlu revisi).
- **Kelas tidak muncul di dropdown Rapor:**
  Pastikan santri sudah ditempatkan ke kelas pada Tahun Ajaran aktif, dan akun Anda sudah ditetapkan sebagai **Wali Kelas** (di `/rombel`) atau **Guru Pengampu** mapel (di `/kurikulum`).
- **Santri tidak bisa dimasukkan ke kelas di Data Santri:**
  Periksa kecocokan **Jenis Kelamin** santri (`L` / `P`) dengan kelompok kelas (**Ikhwan** / **Akhwat**). Kelas Ikhwan hanya menerima santri Putra dan kelas Akhwat hanya menerima santri Putri.
