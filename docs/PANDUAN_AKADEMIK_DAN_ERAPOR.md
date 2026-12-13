# Panduan Lengkap Penggunaan Aplikasi Akademik & E-Rapor

Panduan ini disusun sebagai urutan kerja praktis agar setiap pengguna (**Tata Usaha / Admin**, **Ustadz Pengampu**, **Wali Kelas**, dan **Mudir**) tahu **harus mulai dari mana**, langkah apa yang dikerjakan lebih dulu, hingga raport siap dicetak.

---

## 1. Harus Mulai dari Mana? (Ringkasan Per Peran)

Sebelum mulai mengisi nilai, pahami pembagian tugas sesuai akun Anda saat login:

```mermaid
flowchart TD
    A["Mulai: Login ke Aplikasi"] --> B{"Peran Akun Anda?"}
    B -->|"Admin / Tata Usaha"| C["Siapkan Data Awal (Tahap 1)"]
    C --> C1["1. Cek Periode & Lembaga"]
    C1 --> C2["2. Buat Akun Asatidz"]
    C2 --> C3["3. Buat Kelas Ikhwan/Akhwat & Wali"]
    C3 --> C4["4. Masukkan Santri ke Kelas"]
    C4 --> C5["5. Pilih Mapel Kelas & Guru Pengampu"]
    C5 --> D["Bisa Isi Semua Nilai / Bantu Guru"]

    B -->|"Ustadz / Pengajar"| E["Langsung ke Menu: Leger Nilai Akademik"]
    E --> E1["Isi PTS, UH 1-4, PAS, Minat & Remedial"]
    E1 --> E2["Klik Simpan & Tandai Selesai"]

    B -->|"Wali Kelas"| F["Lengkapi Data Kelas Binaan"]
    F --> F1["1. Minat & Ekskul"]
    F1 --> F2["2. Sikap & Perilaku"]
    F2 --> F3["3. Absensi & Prestasi"]
    F3 --> F4["4. Catatan Asatidz"]
    F4 --> F5["5. Cek Kesiapan & Finalisasi di Cetak E-Rapor"]

    B -->|"Mudir Ma'had"| G["Pantau Progres di Beranda & Cetak E-Rapor"]
```

### Checklist Kesiapan Sebelum Guru Mengisi Nilai
Nilai **tidak bisa diisi** sebelum 4 hal ini siap di sistem:
1. Ada **Semester Aktif** (misalnya *Ganjil · 2025 - 2026*).
2. Ada **Kelas / Rombel** yang sudah memiliki daftar **Santri Aktif**.
3. Kelas tersebut sudah **di-plot Mata Pelajarannya**.
4. Setiap mata pelajaran sudah ditentukan **Guru Pengampunya** (wajib jika pengisian dilakukan oleh akun Ustadz).

---

## 2. Tahap Persiapan (Dilakukan Admin / Tata Usaha di Awal Semester)

Jika data kelas, santri, dan mapel sudah siap, Anda bisa **melewati bagian ini** dan langsung masuk ke **Bagian 3 (Cara Mengisi Nilai)**.

### Langkah 1 — Pastikan Periode Semester & Data Ma'had Benar
1. Di menu sebelah kiri, buka **Master & Kurikulum → Kurikulum & KKM**.
2. Klik tab **Periode & Lembaga**.
3. Periksa dua bagian berikut:
   - **Pengaturan Lembaga**: Pastikan nama Ma'had, **Mudir Aktif**, dan **Bobot Default** (`UH 40%`, `PTS 30%`, `PAS 30%`) sudah tepat.
   - **Tahun Ajaran & Semester**: Pastikan semester yang sedang berjalan bertanda **Aktif** (jika belum, klik tombol aktifkan). Isi **Kota Titimangsa** dan **Tanggal Titimangsa Raport** karena tanggal ini akan tercetak pada bagian tanda tangan raport.

### Langkah 2 — Daftarkan Ustadz / Staf & Beri Akses Login
1. Buka **Master & Kurikulum → Pengguna & Asatidz**.
2. Klik **+ Tambah Asatidz / Staf**.
3. Isi **Nama Lengkap** (beserta gelar untuk keperluan tanda tangan raport), **NIY**, **Jabatan**, dan **Peran Akses**.
4. Centang **Dapat diplot sebagai Pengampu Mapel** agar nama ustadz muncul di daftar pilihan pengajar.
5. Jika ustadz tersebut akan mengisi nilai sendiri, isi **Username** & **Kata Sandi** agar bisa login (atau biarkan kosong dulu jika nilai masih diinput oleh TU).

### Langkah 3 — Buat Kelas (Ikhwan & Akhwat Terpisah) dan Tentukan Wali Kelas
1. Buka **Master & Kurikulum → Rombel & Wali Kelas**.
2. Klik **+ Tambah Rombel**.
3. Isi **Jenjang** (`Wustha` untuk kelas 7–9 atau `Ulya` untuk kelas 10–12), **Tingkat**, **Nama Rombel** (contoh: *7 Wustha Ikhwan* / *7 Wustha Akhwat*), pilih **Kelompok Kelas** (**Ikhwan** atau **Akhwat**), **KKM Default**, dan **Wali Kelas**.
4. Klik **Simpan Rombel**.

### Langkah 4 — Masukkan Santri & Tempatkan ke Kelas
Ada 3 cara memasukkan data santri:
- **Cara Manual (Satu per Satu):** Buka **Master & Kurikulum → Data Santri & Biodata** → klik **+ Tambah Santri** → isi NIS, NISN, Nama, Jenis Kelamin, pilih Kelas (kelas Ikhwan hanya untuk Putra; kelas Akhwat hanya untuk Putri), serta lengkapi Biodata Orang Tua/Wali → klik **Simpan**.
- **Cara Excel / CSV:** Buka **Master & Kurikulum → Impor & Ekspor Data** → unduh template `.xlsx`, isi data santri, lalu unggah pada panel **Impor Santri (Excel / CSV)**.
- **Cara Tarik dari Aplikasi Kantin (`kasa_apps`):** Pada menu **Impor & Ekspor Data**, klik **Muat Pratinjau dari kasa_apps** → periksa daftar santri dan kelas Ikhwan/Akhwat tujuannya → klik **Impor Santri ke Akademik**.

### Langkah 5 — Pilih Mata Pelajaran per Kelas & Tentukan Guru Pengampu
1. Buka **Master & Kurikulum → Kurikulum & KKM** (atau klik tombol **Plot Mapel →** di halaman Rombel).
2. Pastikan berada di tab **Plotting Mapel**, lalu pilih kelas di dropdown **Kelas**.
3. Klik **+ Pilih Mapel Kelas**, centang mata pelajaran yang memang diajarkan di kelas tersebut, lalu klik simpan.
4. Pada tabel daftar mapel kelas:
   - Pilih **Guru Pengampu** untuk setiap mata pelajaran.
   - Sesuaikan **Urut**, **KKM** (jika mapel tertentu punya KKM berbeda dari kelas), dan **Bobot** (`UH% + PTS% + PAS%` wajib berjumlah `100%`).
5. Klik **Simpan Plotting**.

---

## 3. Tahap Pengisian Nilai & Data E-Rapor (Urutan Kerja Utama)

Setelah persiapan di atas beres, ikuti urutan pengisian berikut:

### Langkah 6 — Mengisi Nilai Mata Pelajaran (`Leger Nilai Akademik`)
**Siapa yang mengisi:** Ustadz Pengampu (untuk mapel yang diampunya) atau Admin/TU (untuk semua mapel).

1. Login, lalu buka menu **Akademik & E-Rapor → Leger Nilai Akademik** (atau dari **Beranda**, klik **Mulai Entry Nilai** / **Isi Nilai Kelas**).
2. Pada panel atas, pilih secara berurutan:
   - **Periode Semester** (otomatis terisi semester aktif).
   - **Rombel / Kelas**.
   - **Mata Pelajaran** yang akan diisi nilainya.
3. Di bawah pilihan filter akan muncul informasi **Pengampu**, **KKM**, dan **Bobot Nilai**.
4. Isi angka nilai (`0` sampai `100`) pada baris setiap santri:
   - **PTS**: Nilai Penilaian Tengah Semester.
   - **UH 1, UH 2, UH 3, UH 4**: Nilai Ulangan Harian 1 sampai 4.
   - **PAS**: Nilai Penilaian Akhir Semester.
   - **Minat**: Pilih predikat minat santri terhadap mapel (`A`, `B`, `C`, `D`, atau biarkan `-`).
   - **Kolom Rem (Remedial)**: **Kosongkan saja** saat pengisian nilai awal.
5. Perhatikan kolom **Murni**, **NA Final**, dan **Ket.** yang otomatis menghitung saat Anda mengetik:
   - Komponen yang tidak diisi (kosong) otomatis dianggap `0`.
   - Jika **NA Final ≥ KKM**, statusnya **Tuntas**.
   - Jika **NA Final < KKM**, statusnya **Perlu Rem**.
6. Klik tombol **Simpan Leger Nilai** di pojok kanan bawah.

#### Cara Mengisi Nilai Remedial (Jika Ada Santri di Bawah KKM)
1. Buka kembali mata pelajaran terkait di **Leger Nilai Akademik**.
2. Pada santri yang berstatus **Perlu Rem**, masukkan nilai ujian remedialnya ke kolom **Rem** (kotak berwarna kuning lembut).
3. Aturan sistem:
   - Jika **Nilai Remedial ≥ KKM**, nilai akhir (**NA Final**) otomatis **dikunci menjadi tepat sebesar KKM** (tidak melebihi KKM).
   - Jika **Nilai Remedial < KKM**, sistem mengambil nilai tertinggi antara Nilai Murni dan Nilai Remedial.
4. Klik **Simpan Leger Nilai**.

#### Menandai Mapel Selesai
- Jika seluruh nilai PTS, UH, PAS, dan Remedial pada mapel tersebut sudah lengkap dan final, klik tombol **Tandai Selesai** di kanan atas halaman.
- *(Khusus Admin/TU)* Klik **Kunci Mapel** jika nilai mapel tersebut tidak boleh diubah lagi oleh pengajar.

> **Alternatif Impor Nilai & E-Rapor via Template Excel:**  
> 1. **Per Mata Pelajaran (langsung di Leger Nilai Akademik):** Klik **Unduh Template Contoh (.xlsx)** pada panel di atas tabel nilai untuk memperoleh file berisi daftar santri kelas + sheet **Contoh & Panduan**, isi nilai di Excel, lalu unggah kembali via tombol **Impor Excel**.
> 2. **Non-Akademik Wali Kelas (Absensi, 22 Sikap/Perilaku, Ekstrakurikuler, Prestasi, Catatan):** Pada halaman **Sikap & Perilaku**, **Absensi & Prestasi**, **Catatan Asatidz**, **Minat & Ekskul**, atau **Impor & Ekspor Data**, klik **Unduh Template Contoh (.xlsx)** untuk mengunduh workbook 5 sheet yang sudah memuat contoh pengisian, lalu unggah kembali untuk memperbarui keempat modul sekaligus.
> 3. **Rekap Nilai Multi-Sheet:** Pada menu **Impor & Ekspor Data**, tersedia **Unduh Contoh Format (.xlsx)** dan formulir **Impor Rekap Nilai Multi-Sheet (.xlsx)**.
> 4. **Cadangan & Pemulihan Database (Khusus Super Admin):** Pada menu **Impor & Ekspor Data**, Super Admin dapat mengunduh cadangan penuh database (`.sql` atau `.json`) serta memulihkannya kembali dengan mengetik kata konfirmasi `PULIHKAN`.

---

### Langkah 7 — Mengisi Ekstrakurikuler & Minat (`Minat & Ekskul`)
**Siapa yang mengisi:** Wali Kelas, Pembina Ekskul, atau Admin/TU.

1. Buka **Akademik & E-Rapor → Minat & Ekskul**.
2. Pilih **Periode Semester** dan **Rombel / Kelas**.
3. Pada tab **Nilai Ekstrakurikuler**:
   - Pilih kegiatan di dropdown **Ekstrakurikuler** (misal: *Pencak Silat Perisai Diri*).
   - Untuk santri yang **mengikuti** kegiatan tersebut, pilih predikat `A`, `B`, `C`, atau `D` pada kolom **Minat**, **Kesungguhan**, dan **Kreativitas / Inovasi**.
   - Untuk santri yang **tidak mengikuti**, biarkan ketiganya `-` agar tidak tercetak di raport santri tersebut.
   - Klik **Simpan Nilai Ekskul**.
4. *(Opsional)* Gunakan tab **Predikat Minat Mapel** jika ingin mengisi predikat minat mata pelajaran tanpa membuka halaman Leger Nilai.

---

### Langkah 8 — Mengisi 11 Aspek Sikap & 11 Aspek Perilaku (`Sikap & Perilaku`)
**Siapa yang mengisi:** Wali Kelas (untuk kelas binaannya) atau Admin/TU.

1. Buka **Akademik & E-Rapor → Sikap & Perilaku**.
2. Pilih **Periode Semester** dan **Rombel / Kelas**.
3. **Tips Cepat agar Tidak Mengklik Satu per Satu:**
   - Di kanan atas halaman, klik **Isi Kosong Kelas = B** (atau **Isi Kosong Kelas = A**).
   - Sistem akan langsung mengisi semua aspek yang masih kosong (`-`) untuk seluruh santri di kelas tersebut dengan predikat pilihan Anda.
4. Selanjutnya, pilih santri di dropdown **Pilih Santri** untuk menyesuaikan nilai khusus pada aspek tertentu di **Bagian A (11 Aspek Sikap)** dan **Bagian B (11 Aspek Perilaku)**.
5. Klik **Simpan Sikap & Perilaku**.

---

### Langkah 9 — Mengisi Ketidakhadiran & Prestasi (`Absensi & Prestasi`)
**Siapa yang mengisi:** Wali Kelas atau Admin/TU.

1. Buka **Akademik & E-Rapor → Absensi & Prestasi**.
2. Pilih **Periode Semester** dan **Rombel / Kelas**.
3. Isi angka jumlah hari **Sakit**, **Izin**, dan **Alpha** pada masing-masing santri (isi `0` jika tidak pernah absen).
4. Klik **Simpan Absensi**.
5. Jika ada santri yang memiliki prestasi lomba/tahfidz/akademik selama semester tersebut:
   - Klik tombol **+ Prestasi** di baris nama santri.
   - Isi **Jenis Kegiatan / Lomba** dan **Keterangan / Peringkat / Nilai**, lalu klik **Simpan Prestasi**.
   - Untuk menghapus prestasi yang salah entri, klik tanda `×` di samping label prestasinya.

---

### Langkah 10 — Menulis Catatan Wali Kelas (`Catatan Asatidz`)
**Siapa yang mengisi:** Wali Kelas atau Admin/TU.

1. Buka **Akademik & E-Rapor → Catatan Asatidz**.
2. Pilih **Periode Semester** dan **Rombel / Kelas**.
3. Tuliskan **Catatan Asatidz / Wali Kelas** berupa pesan pembinaan, evaluasi akhlak, ibadah, atau motivasi belajar pada masing-masing santri.
4. Kolom **Tanggapan Orang Tua** boleh dikosongkan (otomatis menyediakan kotak kosong di lembaran raport untuk ditulis orang tua saat pembagian raport).
5. Klik **Simpan Catatan Asatidz**.

---

## 4. Tahap Verifikasi, Finalisasi & Cetak E-Rapor

### Langkah 11 — Cek Kesiapan Kelas & Hitung Peringkat (`Cetak E-Rapor`)
1. Buka **Akademik & E-Rapor → Cetak E-Rapor**.
2. Pilih **Periode Semester** dan **Rombel / Kelas**.
3. Periksa 3 indikator kesiapan sebelum mencetak:
   - **Kesiapan Cetak Kelas (%)** serta ringkasan jumlah santri yang **Sikap/Perilaku** dan **Catatan** sudah terisi.
   - **Tabel Progress Input Mata Pelajaran**: Pastikan semua mapel sudah terisi PTS/UH/PAS dan kolom **Perlu Rem** bernilai `0` (atau remedial sudah diinput).
   - **Tabel Rekap Peringkat**: Klik tombol **Hitung Peringkat** di atas halaman untuk memperbarui **Jumlah Nilai**, **Rata-rata**, dan **Peringkat** seluruh santri di kelas.

### Langkah 12 — Finalisasi & Publikasikan Raport
1. Jika seluruh data kelas sudah lengkap dan diperiksa Wali Kelas, klik **Finalisasi Kelas**.
   - Status seluruh raport santri pada kelas tersebut berubah dari `draft` menjadi `final`.
   - Saat status `final`, nilai, sikap, absensi, prestasi, dan catatan **terkunci** agar tidak berubah secara tidak sengaja.
2. Selanjutnya **Admin / TU** mengklik **Publikasikan** (`published`) saat raport resmi siap diterbitkan.
3. Jika ternyata masih ada nilai atau biodata yang perlu direvisi, **Admin / TU** dapat mengklik **Buka Draft** untuk membuka kunci kelas tersebut sementara.

### Langkah 13 — Cetak Sampul, E-Rapor & Biodata ke PDF / Kertas A4
1. Untuk mencetak **sampul depan raport (cover)**:
   - **Satu santri**: klik tombol **Sampul** pada baris nama santri.
   - **Satu kelas sekaligus**: klik **Cetak Semua Sampul** di pojok kanan atas.
2. Untuk mencetak **isi raport satu santri**: klik **Cetak Raport** pada baris nama santri di tabel Rekap Peringkat.
3. Untuk mencetak **isi raport satu kelas sekaligus**: klik **Cetak Semua Raport** di pojok kanan atas (setiap santri otomatis terpisah di halaman masing-masing).
4. Untuk mencetak **lembar depan Biodata santri**: klik tombol **Biodata** di baris nama santri.
5. Untuk melihat dan mengekspor **Daftar Santri Remedial (`.xlsx`)**: buka menu **Akademik & E-Rapor → Daftar Remedial**, pilih filter Semester / Rombel Kelas serta kategori (`Perlu Remedial` atau `Sudah Input Remedial`) untuk melihat matriks **Nilai Akhir** dan **Keterangan** per mata pelajaran (judul mapel *merge* 2 kolom), lalu klik **Ekspor Excel (.xlsx)**.
6. Pada tampilan pratinjau cetak raport/sampul, klik tombol **Cetak / Simpan PDF (A4)** (atau tekan `Ctrl + P`), pastikan:
   - Ukuran kertas (*Paper size*): **A4**
   - Orientasi (*Layout*): **Portrait**
   - Untuk hasil paling bersih, matikan opsi *Headers and footers* di dialog print browser.

---

## 5. Tanya Jawab Jika Menemui Kendala

- **Saya login sebagai Ustadz, kenapa kelas atau mata pelajaran saya tidak muncul di Leger Nilai?**  
  Karena Admin/TU belum menetapkan nama Anda sebagai **Guru Pengampu** pada mata pelajaran tersebut di menu **Kurikulum & KKM → Plotting Mapel**. Hubungi TU agar nama Anda dipilih pada kolom Pengampu.

- **Kenapa kotak input nilai tidak bisa diketik / tombol Simpan hilang?**  
  Ada tiga kemungkinan:
  1. Mapel tersebut sudah dikunci oleh TU (**Buka Kunci Mapel** oleh Super Admin).
  2. Status raport santri/kelas sudah difinalisasi (`final`/`published`) → minta TU klik **Buka Draft** di halaman **Cetak E-Rapor**.
  3. Periode semester sudah dikunci di pengaturan **Kurikulum & KKM**.

- **Saat menambah santri, kenapa kelas yang diinginkan tidak muncul di dropdown?**  
  Kelas putra (**Ikhwan**) dan putri (**Akhwat**) dipisah. Pastikan pilihan **Jenis Kelamin** santri sesuai dengan jenis kelasnya (Putra untuk kelas Ikhwan, Putri untuk kelas Akhwat).

- **Kenapa nilai akhir santri yang remedial nilainya 85 tetap tertulis 60?**  
  Sesuai aturan penilaian Pesantren Mafatih, nilai remedial yang mencapai atau melampaui KKM otomatis disesuaikan (**cap KKM**) agar adil bagi santri yang tuntas sejak ujian pertama.
