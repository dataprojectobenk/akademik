# Panduan Lengkap Penggunaan Aplikasi Akademik & E-Rapor

Panduan ini disusun sebagai urutan kerja praktis agar setiap pengguna (**Tata Usaha / Admin**, **Ustadz Pengampu**, **Wali Kelas**, **Mudir**, **Tahfidz**, **Musyrif**, **Kesehatan**, dan **Sarpras**) tahu **harus mulai dari mana**, langkah apa yang dikerjakan lebih dulu, hingga operasional harian & raport siap dicetak.

Untuk tangkapan layar Beranda setiap peran dan cara memilih fokus amanah, buka [Panduan Penggunaan Akademik Mafatih](PANDUAN_PENGGUNAAN_APLIKASI.md#pembagian-tugas-menurut-peran). Bagian [Progress E-Rapor](PANDUAN_PENGGUNAAN_APLIKASI.md#memantau-progress-e-rapor) dan [Progress Rapot Tahfidz](PANDUAN_PENGGUNAAN_APLIKASI.md#memantau-progress-rapot-tahfidz) menjelaskan cara meninjau kesiapan sebelum finalisasi.

---

## 0. Daftar Akun Demo Aplikasi (Semua Peran)

Daftar berikut digunakan untuk simulasi di lingkungan demo. Siapkan kata sandi melalui `SEED_DEFAULT_PASSWORD` di lingkungan demo sebelum menjalankan [PesantrenDemoSeeder.php](../database/seeders/PesantrenDemoSeeder.php). Untuk penggunaan sehari-hari, masuk dengan akun yang diberikan TU.

| Peran | Username demo | Alur yang bisa dicoba |
| --- | --- | --- |
| **Super Admin / TU** | `admin` | Atur periode, data induk, akun, dan izin. Verifikasi serta terbitkan E-Rapor. |
| **Mudir Ma'had** | `mudir` | Pantau KBM lintas kelas, lihat biodata dan operasional pesantren, serta tinjau keluaran rapor. Coba jurnal dan nilai pada mapel yang ditugaskan. |
| **Wali Kelas** | `alvy`, `hamzah_dummy`, `hana_dummy` | Kelola data rapor dan rekap KBM kelas binaan, finalisasi rapor, serta catat presensi dan kedisiplinan rombel. |
| **Ustadz Pengajar** | `fauzi`, `zaki` | Isi jurnal, absensi, nilai, dan remedial mapel yang diampu. Lihat rekap pengampu. |
| **Musyrif Asrama** | `musyrif` | Lihat biodata santri lintas kelas, kelola sesi absensi, catat pelanggaran dan perizinan, serta ajukan kebutuhan sarpras. |
| **Musyrif Tahfidz / Pengampu Tahfidz** | `putra`, `hadad`, `syukron` | Catat setoran, absensi, dan nilai halaqah binaan hingga finalisasi dan cetak. |
| **Pengampu Tahfidz + Wali Kelas** | `rifda` | Pakai satu akun untuk mengelola halaqah binaan dan menjalankan alur E-Rapor rombel binaan. |
| **PJ Tahfidz** | `pj_tahfidz` | Kelola mustawa, halaqah, dan pengaturan Tahfidz. Pantau penilaian dan kehadiran, lalu terbitkan rapor. |
| **Divisi Kesehatan / UKS** | `uks` | Tangani antrean laporan sakit KBM, pencatatan perawatan, dan pemulihan. |
| **Divisi / Koordinator Sarpras** | `sarpras` | Kelola lokasi dan aset, tangani tiket kerusakan, dan catat peminjaman serta pengembalian. |

> **Cara Menjalankan Ulang / Memuat Data Demo 2 Semester (`Ganjil` & `Genap`):**
> ```bash
> php artisan db:seed --class=PesantrenDemoSeeder
> ```
> Periksa semester aktif di **Master & Kurikulum → Kurikulum & KKM → Periode & Lembaga** sebelum menjajal alur demo. Gunakan akun `admin` untuk beralih antara semester Ganjil dan Genap.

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
Ada 4 cara memasukkan & mengelola penempatan data santri:
- **Cara Manual (Satu per Satu):** Buka **Master & Kurikulum → Data Santri & Biodata** → klik **+ Tambah Santri** → isi NIS, NISN, Nama, Jenis Kelamin, pilih Kelas (kelas Ikhwan hanya untuk Putra; kelas Akhwat hanya untuk Putri), serta lengkapi Biodata Orang Tua/Wali → klik **Simpan**.
- **Cara Massal di Kelas Tahun Aktif (`Manajemen Kelas`):** Buka **Master & Kurikulum → Manajemen Kelas** → pilih **Kelas Target** pada tahun ajaran aktif → cari/centang banyak santri sekaligus dari daftar kandidat → klik **Tambahkan ke Kelas**. Jika santri sudah memiliki nilai draft pada kelas sebelumnya di tahun yang sama, sistem menampilkan peringatan konfirmasi dan memindahkan nilai mapel yang cocok (`mata_pelajaran_id`) secara otomatis ke kelas tujuan.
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

> **Kebijakan Periode Tunggal:** Aplikasi hanya menjalankan **1 periode semester aktif** pada satu waktu yang ditetapkan oleh Super Admin / TU melalui menu **Kurikulum & KKM → Tab Periode & Lembaga**. Setelah ditetapkan, seluruh halaman operasional otomatis mengunci tampilan, input, dan edit pada semester aktif tersebut tanpa opsi dropdown pindah semester.

### Langkah 6 — Mengisi Nilai Mata Pelajaran (`Leger Nilai Akademik`)
**Siapa yang mengisi:** Ustadz Pengampu (untuk mapel yang diampunya) atau Admin/TU (untuk semua mapel).

1. Login, lalu buka menu **Penilaian & E-Rapor → Leger Nilai Akademik** (atau dari **Beranda**, klik **Mulai Entry Nilai** / **Isi Nilai Kelas**).
2. Pada panel atas, pilih **Rombel / Kelas** lalu **Mata Pelajaran** yang akan diisi nilainya (periode semester otomatis mengikuti semester aktif di header).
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

1. Buka **Penilaian & E-Rapor → Minat & Ekskul**.
2. Pilih **Rombel / Kelas**.
3. Pada tab **Nilai Ekstrakurikuler**:
   - Pilih kegiatan di dropdown **Ekstrakurikuler** (misal: *Pencak Silat Perisai Diri*).
   - Untuk santri yang **mengikuti** kegiatan tersebut, pilih predikat `A`, `B`, `C`, atau `D` pada kolom **Minat**, **Kesungguhan**, dan **Kreativitas / Inovasi**.
   - Untuk santri yang **tidak mengikuti**, biarkan ketiganya `-` agar tidak tercetak di raport santri tersebut.
   - Klik **Simpan Nilai Ekskul**.
4. *(Opsional)* Gunakan tab **Predikat Minat Mapel** jika ingin mengisi predikat minat mata pelajaran tanpa membuka halaman Leger Nilai.

---

### Langkah 8 — Mengisi 11 Aspek Sikap & 11 Aspek Perilaku (`Sikap & Perilaku`)
**Siapa yang mengisi:** Wali Kelas (untuk kelas binaannya) atau Admin/TU.

1. Buka **Penilaian & E-Rapor → Sikap & Perilaku**.
2. Pilih **Rombel / Kelas**.
3. **Tips Cepat agar Tidak Mengklik Satu per Satu:**
   - Di kanan atas halaman, klik **Isi Kosong Kelas = B** (atau **Isi Kosong Kelas = A**).
   - Sistem akan langsung mengisi semua aspek yang masih kosong (`-`) untuk seluruh santri di kelas tersebut dengan predikat pilihan Anda.
4. Selanjutnya, pilih santri di dropdown **Pilih Santri** untuk menyesuaikan nilai khusus pada aspek tertentu di **Bagian A (11 Aspek Sikap)** dan **Bagian B (11 Aspek Perilaku)**.
5. Klik **Simpan Sikap & Perilaku**.

---

### Langkah 9 — Mengisi Ketidakhadiran & Prestasi (`Absensi & Prestasi`)
**Siapa yang mengisi:** Wali Kelas atau Admin/TU.

1. Buka **Penilaian & E-Rapor → Absensi & Prestasi**.
2. Pilih **Rombel / Kelas**.
3. Isi angka jumlah hari **Sakit**, **Izin**, dan **Alpha** pada masing-masing santri (isi `0` jika tidak pernah absen).
4. Klik **Simpan Absensi**.
5. Jika ada santri yang memiliki prestasi lomba/tahfidz/akademik selama semester tersebut:
   - Klik tombol **+ Prestasi** di baris nama santri.
   - Isi **Jenis Kegiatan / Lomba** dan **Keterangan / Peringkat / Nilai**, lalu klik **Simpan Prestasi**.
   - Untuk menghapus prestasi yang salah entri, klik tanda `×` di samping label prestasinya.

---

### Langkah 10 — Menulis Catatan Wali Kelas (`Catatan Asatidz`)
**Siapa yang mengisi:** Wali Kelas atau Admin/TU.

1. Buka **Penilaian & E-Rapor → Catatan Asatidz**.
2. Pilih **Rombel / Kelas**.
3. Tuliskan **Catatan Asatidz / Wali Kelas** berupa pesan pembinaan, evaluasi akhlak, ibadah, atau motivasi belajar pada masing-masing santri.
4. Kolom **Tanggapan Orang Tua** boleh dikosongkan (otomatis menyediakan kotak kosong di lembaran raport untuk ditulis orang tua saat pembagian raport).
5. Klik **Simpan Catatan Asatidz**.

---

## 4. Tahap Verifikasi, Finalisasi & Cetak E-Rapor

### Langkah 11 — Cek Kesiapan Kelas & Hitung Peringkat (`Cetak E-Rapor`)
1. Buka **Penilaian & E-Rapor → Cetak E-Rapor**.
2. Pilih **Rombel / Kelas**.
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
5. Untuk melihat dan mengekspor **Daftar Santri Remedial (`.xlsx`)**: buka menu **Penilaian & E-Rapor → Daftar Remedial**, pilih filter **Rombel / Kelas** serta kategori (`Perlu Remedial` atau `Sudah Input Remedial`) untuk melihat matriks **Nilai Akhir** dan **Keterangan** per mata pelajaran (judul mapel *merge* 2 kolom), lalu klik **Ekspor Excel (.xlsx)**.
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

---

## 6. Panduan Modul Jurnal Pembelajaran & Absensi KBM

Modul ini mencatat materi pembelajaran sekaligus absensi pertemuan santri menggunakan metode ***Negative Attendance*** (seluruh santri dianggap hadir secara bawaan; pengajar cukup menandai santri yang sakit, izin, alpa, atau terlambat).

### 6.1 Mengisi Jurnal & Absensi (`Isi Jurnal & Absensi`)
**Siapa yang mengisi:** Ustadz Pengampu mapel atau Admin/TU.
1. Buka **Jurnal & Absensi KBM → Isi Jurnal & Absensi**.
2. Pilih **Rombel / Kelas**, **Mata Pelajaran**, dan **Tanggal**.
   - Jika ada santri yang sudah berstatus dirawat di UKS pada tanggal tersebut, sistem menampilkan **banner peringatan sakit otomatis** dan menandai santri tersebut sebagai Sakit (`S`).
3. Isi **Pertemuan Ke-**, rentang **Jam Ke-** (`mulai`–`selesai`, sistem mencegah bentrok jam dengan mapel lain di kelas yang sama), **Status Pertemuan**, **Materi Diajarkan**, dan **Rencana Pertemuan Berikutnya**.
4. Pada daftar santri di bawahnya, klik tombol **`S`** (Sakit), **`I`** (Izin), **`A`** (Alpa), atau **`T`** (Terlambat) hanya pada santri yang berhalangan.
   - Jika ada santri mendadak sakit di tengah kelas saat KBM, memilih **`S`** otomatis mengirim laporan berstatus **Menunggu Pemeriksaan UKS** ke Divisi Kesehatan.
5. Klik **Simpan Jurnal & Absensi**.

### 6.2 Riwayat Jurnal (`Riwayat Jurnal`)
- Menampilkan arsip materi pembelajaran dan rencana pertemuan berikutnya lintas tanggal/bulan/mapel dengan filter **Kelas**, **Mapel**, dan **Periode (Per Bulan / Satu Semester)**, serta tombol cepat untuk mengedit jurnal.

### 6.3 Rekap Absensi Pengampu, Wali & Admin
- **Rekap Absensi Pengampu**: Menghitung ketidakhadiran santri per **pertemuan (`ptm`)** untuk setiap mapel yang diampu.
- **Rekap Absensi Wali**: Menampilkan rekap ketidakhadiran **berdasarkan hari (`hr`)** sesuai aturan lembaga (`6 JP/hari`, ambang tidak masuk `≥ 4 JP/hari` = 1 hari absen raport). Wali Kelas dapat menekan tombol **Sinkronkan ke E-Rapor** untuk langsung menyalin akumulasi hari S/I/A ke halaman **Absensi & Prestasi** pada raport berstatus `draft`.
- **Rekap Absensi Semua (Admin / Mudir)**: Memantau rekap kehadiran seluruh santri lintas kelas dalam satuan hari serta mengekspor ke Excel (`.xlsx`).

---

## 7. Panduan Modul Tahfidz & Tahsin (Mustawa 1–6)

### 7.1 Persiapan Master & Penempatan (`Mustawa & Halaqah` & `Pengaturan Tahfidz`)
**Siapa yang mengelola:** PJ Tahfidz atau Super Admin.
1. Buka **Tahfidz & Tahsin → Pengaturan Tahfidz** untuk menetapkan KKM default Tahsin/Tahfizh, bobot nilai (`Bacaan Acak`, `Halaman Talaqqi`, `Lainnya`, `Tasmi'`, `Munaqosyah`), aturan pembulatan, serta daftar sesi absensi halaqah (mis. *Ba'da Subuh*, *Ba'da Ashar*, *Ba'da Maghrib*).
2. Buka **Tahfidz & Tahsin → Mustawa & Halaqah**:
   - Buat kelompok **Halaqah** Banin/Banat, tentukan **Mustawa (M1–M6)** dan **Muhaffizh/Musyrifah**.
   - Tempatkan santri ke masing-masing halaqah (mendukung pencarian nama/NIS dengan keyboard dan impor Excel migrasi awal).

### 7.2 Setoran Harian & Absensi Halaqah (`Setoran & Kehadiran` & `Absensi Halaqah`)
**Siapa yang mengisi:** Pengampu Tahfidz (untuk halaqah binaannya) atau PJ Tahfidz (monitoring & impor rekap).
1. **Setoran Harian (`/tahfidz/setoran`)**: Pilih **Kelompok Halaqah** → klik **+ Setoran** → pilih **Santri**, **Jenis Setoran** (`Ziyadah`, `Dauriyyah`, `Itqoniyyah`), rentang **Juz** & **Halaman** (1–604), **Predikat**, serta catatan kendala → simpan.
2. **Absensi Halaqah (`/tahfidz/absensi`)**: Pengampu memilih tanggal & waktu sesi halaqah lalu cukup menandai santri yang berhalangan (`S`/`I`/`A`/`T`), kemudian klik **Sinkronkan ke Rekap Bulanan** agar terakumulasi otomatis di rekap kehadiran raport Tahfidz.
3. **Tab Kehadiran Bulanan (`/tahfidz/setoran?tab=kehadiran`)**: Menampilkan predikat kehadiran (`A`–`D`) bulanan serta fitur impor template rekap kehadiran Excel bagi PJ Tahfidz/Admin.

### 7.3 Penilaian Mustawa, Sertifikasi & Cetak Raport Tahfidz
1. **Penilaian Mustawa (`/tahfidz/penilaian`)**:
   - **Mustawa 1 (Tahsin)**: Mengisi nilai *Bacaan Halaman Acak*, *Halaman Talaqqi*, *Nilai Lainnya*, serta rekomendasi kenaikan mustawa.
   - **Mustawa 2–6 (Tahfizh)**: Mencatat nilai ujian per **Juz** (*Tasmi'* & *Munaqosyah*, termasuk status *Remedial*) dan memperbarui total juz hafalan serta rincian juz pada profil santri.
   - PJ Tahfidz / Admin juga dapat mengunggah nilai massal lewat template Excel.
2. **PTM, PAM & Sertifikat (`/tahfidz/sertifikasi`)**: Mencatat ujian sertifikasi paket **PTM (3 Juz)** dan **PAM (6 Juz)** beserta penguji, nomor sertifikat, dan status kelulusan (`Draft`/`Terbit`/`Remedial`).
3. **Cetak Raport Tahfidz (`/tahfidz/cetak`)**: Cek persentase kesiapan halaqah → **Hitung Ulang**, **Finalisasi**, **Publikasikan** (oleh PJ Tahfidz / Admin), serta cetak **E-Rapor Tahfidz** dan **Sertifikat Juz** berformat A4.

---

## 8. Panduan Modul Manajemen Pesantren (Kesehatan, Harian, Kedisiplinan & Sarpras)

### 8.1 Unit Kesehatan Santri / UKS (`/kesehatan`)
- **Pencatatan Langsung oleh UKS (`uks` / `admin`)**: Klik **+ Catat Santri Sakit / Dirawat**, cari santri, pilih status (`Dirawat di UKS`, `Istirahat Asrama`, atau `Pulang Sakit`), dan isi keluhan serta tindakan medis. Status ini otomatis memunculkan pengingat sakit di **Jurnal KBM** dan **Absensi Harian**.
- **Verifikasi Laporan Mendadak dari Kelas**: Laporan sakit yang dikirim guru dari kelas muncul di tab **Menunggu Pemeriksaan UKS**. Petugas UKS dapat memilih **Setujui** (status perawatan aktif) atau **Tolak** (ketidakhadiran di jurnal kelas disesuaikan ke Hadir/Izin/Alpa).
- **Sembuh**: Jika santri telah pulih, klik **Tandai Sembuh** pada baris kasus aktif.

### 8.2 Absensi Santri Harian (`/absensi-harian`)
- Super Admin dan Musyrif mencatat absensi lintas kelas. Wali Kelas mengisi untuk rombel binaan. Mudir memakai halaman ini untuk memantau rekap.
- Mencatat presensi ibadah & kegiatan asrama harian (`Shalat Subuh`, `Apel Pagi`, `Dzuhur`, `Ashar`, `Maghrib`, `Isya`, `Belajar Malam`) dengan metode *Negative Attendance*.
- Pilih **Kelas / Rombel**, **Sesi Kegiatan**, dan **Tanggal**. Santri yang sedang dirawat di UKS (approved) atau sedang izin keluar/pulang otomatis bertanda `S` / `I` di form.
- Gunakan tab **Rekap Bulanan / Semester** dan **Ekspor Excel** untuk pelaporan kepengasuhan. Admin/Musyrif juga dapat menambah kegiatan harian baru melalui tombol **Kelola Kegiatan**.

### 8.3 Catatan Pelanggaran & Perizinan Asrama (`/pelanggaran`)
- Super Admin dan Musyrif mengelola kasus serta tata tertib. Wali Kelas mencatat dan menindaklanjuti kasus santri rombel binaan. Mudir meninjau catatan dan rekap.
- **Tab Catatan Pelanggaran & Akumulasi Poin**:
  1. Klik **+ Catat Pelanggaran**, cari santri dengan mengetik nama/NIS, pilih **Kategori Tata Tertib** (tingkat & poin otomatis terisi sesuai master), tulis uraian kejadian & tindakan pembinaan awal.
  2. Musyrif / Wali Kelas dapat memperbarui status kasus dari `Tercatat` → `Dalam Pembinaan` → `Selesai`, serta melihat papan **Akumulasi Poin** per santri.
  3. Super Admin dan Musyrif dapat menambah atau mengubah kategori dan poin melalui **Kelola Kategori**.
- **Tab Perizinan Keluar / Pulang**:
  1. Klik **+ Catat Perizinan**, isi jenis izin (`Keluar Pondok`, `Pulang`, `Kegiatan Luar`, `Pulang Sakit`), penjemput, waktu keluar, dan estimasi kembali.
  2. Ketika santri kembali ke pondok, klik **Catat Kembali** dan masukkan waktu kembali aktual. Jika melewati estimasi kembali, sistem otomatis menandai status **`Kembali Terlambat`**.

### 8.4 Koordinasi Sarpras (`/sarpras`)
Pengajar, wali kelas, dan musyrif dapat melapor atau mengajukan kebutuhan. Mudir memantau data. Koordinator Sarpras dan Super Admin menangani tiket, peminjaman, serta inventaris.

1. **Tab Tiket Kerusakan**:
   - **Pelapor (`ustadz`, `wali_kelas`, `musyrif`, `sarpras`)**: Klik **+ Laporkan Kerusakan**, pilih **Lokasi/Ruangan** dan **Barang Terkait** *(opsional)*, pilih urgensi (`Rendah`/`Sedang`/`Tinggi`), isi judul & uraian masalah, lalu kirim. Selama masih berstatus `Dilaporkan`, pelapor dapat membatalkan tiketnya.
   - **Divisi Sarpras (`sarpras` / `admin`)**: Klik **Tindak Lanjuti** untuk mengubah status (`Diproses`, `Menunggu Komponen`, `Selesai Diperbaiki`, atau `Ditolak` beserta alasan), menulis catatan perbaikan, dan memulihkan kondisi aset terkait menjadi `Baik`.
2. **Tab Peminjaman & Kebutuhan**:
   - Klik **+ Pinjam Alat** untuk mengajukan peminjaman aset (misal: *Proyektor*, *Mic Wireless*) atau permintaan perlengkapan habis pakai (*Spidol*, *Lampu*), lengkap dengan jumlah, tanggal pakai, dan rencana pengembalian.
   - Divisi Sarpras memverifikasi (`Disetujui`, `Sedang Dipinjam`, `Selesai / Dikembalikan`, atau `Ditolak`). Peminjaman aktif yang melewati tanggal rencana kembali otomatis ditandai **`Terlambat`**.
3. **Tab Inventaris Aset & Tab Lokasi & Ruangan**:
   - Divisi Sarpras dapat menambah/mengubah daftar **Lokasi & Ruangan** (termasuk menautkan ke kelas & penanggung jawab) serta mengelola **Inventaris Aset** per lokasi dan kondisi (`Baik`, `Rusak Ringan`, `Rusak Berat`, `Hilang`).
   - Klik **Laporkan Rusak** langsung dari baris aset atau **Ekspor Excel** untuk mengunduh laporan 3 sheet lengkap (*Laporan Kerusakan*, *Peminjaman & Kebutuhan*, *Inventaris Aset*).
