# INSTRUKSI RESMI
## TATA CARA PENGOPERASIAN SISTEM AKADEMIK & PENGISIAN E-RAPOR
### PESANTREN MAFATIH PURWAKARTA

**Nomor Dokumen:** SOP-AKD-01/MAFATIH  
**Sasaran Pelaksana:** Staf Tata Usaha (Super Admin), Dewan Asatidz (Guru Pengampu), Wali Kelas, Pembina Ekstrakurikuler, dan Mudir Ma'had  
**Media Aplikasi:** Sistem Informasi Akademik & E-Rapor Pesantren Mafatih

---

## 1. TUJUAN DAN KETENTUAN UMUM

1. Instruksi resmi ini ditetapkan sebagai pedoman baku pelaksanaan input nilai, evaluasi sikap/perilaku, absensi, catatan pembinaan, finalisasi peringkat, hingga pencetakan E-Rapor resmi jenjang **Wustha** dan **Ulya**.
2. Seluruh pelaksana wajib menggunakan akun masing-masing berbasis **Username** sesuai peran hak akses yang telah ditetapkan oleh Tata Usaha / Super Admin.
3. Kerahasiaan akun menjadi tanggung jawab pemegang akun. Dilarang saling meminjamkan akun antar-asatidz atau kepada pihak yang tidak berwenang.

---

## 2. INSTRUKSI PELAKSANAAN BERDASARKAN URUTAN KERJA

Pengoperasian sistem wajib mengikuti empat tahapan berurutan berikut agar proses pengisian nilai berjalan tertib tanpa kendala akses.

### TAHAP I — PERSIAPAN DATA INDUK & KURIKULUM
**Penanggung Jawab:** Staf Tata Usaha / Super Admin  
**Batas Waktu:** Wajib diselesaikan **sebelum** jadwal pengisian nilai oleh Dewan Asatidz dibuka.

1. **Penetapan Periode Aktif dan Titimangsa**
   - Masuk ke menu **Master & Kurikulum → Kurikulum & KKM → tab Periode & Lembaga**.
   - Pastikan **Identitas Ma'had**, nama **Mudir Aktif**, serta **Bobot Penilaian Default** (`UH 40%`, `PTS 30%`, `PAS 30%`) telah sesuai ketentuan.
   - Tetapkan Tahun Ajaran dan Semester yang sedang berjalan menjadi status **Aktif**, serta isi **Kota Titimangsa** dan **Tanggal Titimangsa Raport** resmi.
2. **Pendaftaran Akun Pengguna & Dewan Asatidz**
   - Masuk ke menu **Master & Kurikulum → Pengguna & Asatidz**.
   - Pastikan seluruh Mudir, Wali Kelas, dan Guru Pengampu terdaftar lengkap dengan gelar akademik/kesantrian yang benar (untuk kebutuhan cetak tanda tangan raport), aktif, dan tercentang sebagai pengajar apabila mengampu mata pelajaran.
   - Berikan **Username** dan **Kata Sandi** kepada seluruh Ustadz Pengampu dan Wali Kelas yang bertugas melakukan input mandiri.
3. **Pembentukan Kelas Terpisah Ikhwan & Akhwat serta Penetapan Wali Kelas**
   - Masuk ke menu **Master & Kurikulum → Rombel & Wali Kelas**.
   - Pastikan rombongan belajar putra (**Ikhwan**) dan putri (**Akhwat**) dibuat secara terpisah, memiliki **KKM Default**, dan telah ditetapkan **Wali Kelas**-nya.
4. **Pemutakhiran Data Santri & Penempatan Kelas**
   - Masuk ke menu **Master & Kurikulum → Data Santri & Biodata** (atau **Impor & Ekspor Data** untuk impor Excel maupun sinkronisasi dari aplikasi kantin `kasa_apps`).
   - Pastikan seluruh santri aktif telah ditempatkan ke kelas yang sesuai dengan jenis kelaminnya (**Putra ke kelas Ikhwan**, **Putri ke kelas Akhwat**), serta lengkapi **NISN** dan **Biodata Orang Tua/Wali** guna kelengkapan lembar Biodata Raport.
5. **Penetapan Mata Pelajaran Kelas & Penugasan Guru Pengampu**
   - Masuk ke menu **Master & Kurikulum → Kurikulum & KKM → tab Plotting Mapel**.
   - Pilih masing-masing kelas, klik **+ Pilih Mapel Kelas**, dan centang hanya mata pelajaran yang diajarkan di kelas tersebut.
   - Tetapkan **Guru Pengampu** pada setiap baris mata pelajaran, sesuaikan **Urutan**, **KKM**, serta pastikan jumlah bobot **UH% + PTS% + PAS% = 100%**, kemudian klik **Simpan Plotting**.
   - *Perhatian:* Guru Pengampu tidak dapat melihat mata pelajaran pada halaman Leger Nilai sebelum namanya ditetapkan pada langkah ini.

---

### TAHAP II — PENGISIAN NILAI AKADEMIK MATA PELAJARAN
**Penanggung Jawab:** Ustadz Guru Pengampu Mata Pelajaran (atau Tata Usaha bila pengisian terpusat)

1. **Akses Menu Leger Nilai**
   - Login ke aplikasi, kemudian buka menu **Akademik & E-Rapor → Leger Nilai Akademik** (atau klik **Mulai Entry Nilai** pada halaman **Beranda**).
   - Pilih **Periode Semester**, **Rombel / Kelas**, dan **Mata Pelajaran** yang menjadi tanggung jawabnya.
2. **Pengisian Komponen Nilai**
   - Masukkan nilai angka (`0` s.d. `100`) pada kolom **PTS**, **UH 1**, **UH 2**, **UH 3**, **UH 4**, dan **PAS** sesuai catatan penilaian masing-masing guru.
   - Pilih **Predikat Minat** mata pelajaran (`A`, `B`, `C`, `D`, atau `-`).
   - Komponen yang sengaja tidak diisi akan dihitung bernilai `0` pada perhitungan **Nilai Murni**.
   - Klik tombol **Simpan Leger Nilai** setelah pengisian selesai agar data tersimpan dan peringkat kelas terhitung otomatis.
3. **Pelaksanaan dan Pengisian Nilai Remedial**
   - Apabila pada kolom **Ket.** muncul label **Perlu Rem** (Nilai Akhir Murni di bawah KKM), guru pengampu wajib melaksanakan evaluasi/remedial dan mengisikan hasilnya ke kolom **Rem** (Remedial).
   - Sistem secara otomatis menerapkan ketentuan nilai remedial Pesantren Mafatih:
     - Jika **Nilai Remedial ≥ KKM**, maka nilai akhir raport (**NA Final**) dikunci tepat sebesar **KKM** mata pelajaran tersebut.
     - Jika **Nilai Remedial < KKM**, maka sistem mengambil nilai terbaik antara **Nilai Murni** dan **Nilai Remedial**.
   - Klik kembali **Simpan Leger Nilai** setelah mengisi nilai remedial.
4. **Penyelesaian Input Mapel**
   - Setelah seluruh nilai dan remedial pada mata pelajaran terkait dipastikan benar dan lengkap, klik tombol **Tandai Selesai** di bagian kanan atas halaman.

---

### TAHAP III — PENGISIAN DATA NON-AKADEMIK & PEMBINAAN
**Penanggung Jawab:** Wali Kelas (khusus kelas binaannya) dan Pembina Ekstrakurikuler

Wali Kelas wajib melengkapi empat bagian berikut secara berurutan sebelum batas waktu finalisasi:

1. **Minat & Ekstrakurikuler (`Akademik & E-Rapor → Minat & Ekskul`)**
   - Pilih kelas dan jenis ekstrakurikuler pada tab **Nilai Ekstrakurikuler**.
   - Berikan predikat `A`, `B`, `C`, atau `D` pada kolom **Minat**, **Kesungguhan**, dan **Kreativitas / Inovasi** khusus bagi santri yang aktif mengikuti kegiatan tersebut.
   - Santri yang tidak mengikuti kegiatan terkait wajib dibiarkan bernilai `-` pada ketiga kolom agar tidak tercantum di lembar raportnya, lalu klik **Simpan Nilai Ekskul**.
2. **Penilaian Sikap & Perilaku (`Akademik & E-Rapor → Sikap & Perilaku`)**
   - Lengkapi seluruh **11 Aspek Sikap** dan **11 Aspek Perilaku** (total 22 indikator) dengan skala `A`, `B`, `C`, atau `D` untuk setiap santri di kelas binaannya.
   - Wali Kelas dapat menggunakan tombol **Isi Kosong Kelas = B** atau **= A** terlebih dahulu untuk mempercepat pengisian massal, lalu menyesuaikan per santri melalui dropdown **Pilih Santri** dan menekan **Simpan Sikap & Perilaku**.
3. **Rekap Ketidakhadiran & Prestasi (`Akademik & E-Rapor → Absensi & Prestasi`)**
   - Masukkan jumlah hari **Sakit**, **Izin**, dan **Alpha** (isi `0` apabila nihil) untuk seluruh santri, kemudian klik **Simpan Absensi**.
   - Bagi santri yang meraih prestasi selama semester berjalan, klik **+ Prestasi**, lengkapi nama kegiatan beserta keterangannya, lalu simpan.
4. **Catatan Pembinaan Asatidz (`Akademik & E-Rapor → Catatan Asatidz`)**
   - Tuliskan **Catatan Asatidz / Wali Kelas** yang santun, objektif, dan memotivasi untuk setiap santri, kemudian klik **Simpan Catatan Asatidz**.

---

### TAHAP IV — VERIFIKASI, FINALISASI, PENGUNCIAN & PENCETAKAN
**Penanggung Jawab:** Wali Kelas, Staf Tata Usaha (Super Admin), dan Mudir Ma'had

1. **Pemeriksaan Kelengkapan (`Akademik & E-Rapor → Cetak E-Rapor`)**
   - Wali Kelas dan Tata Usaha memeriksa indikator **Kesiapan Cetak Kelas** hingga mencapai **100%**, memastikan:
     - Seluruh mata pelajaran berstatus **Selesai** dan tidak ada santri yang masih berstatus **Perlu Rem**.
     - Penilaian Sikap & Perilaku (`22/22` aspek) dan Catatan Asatidz telah terisi bagi seluruh santri.
2. **Penetapan Peringkat & Finalisasi Kelas**
   - Klik tombol **Hitung Peringkat** untuk memvalidasi perhitungan **Jumlah Nilai**, **Rata-rata**, dan **Peringkat** kelas.
   - Wali Kelas mengklik **Finalisasi Kelas** sehingga status seluruh raport berubah menjadi **FINAL** (terkunci dari perubahan tidak sengaja).
3. **Penguncian Periode & Publikasi (Khusus Super Admin / TU)**
   - Setelah diperiksa dan disetujui oleh Mudir Ma'had / Tata Usaha:
     - Tata Usaha mengklik **Publikasikan** pada halaman **Cetak E-Rapor** untuk menetapkan status resmi **PUBLISHED**.
     - Tata Usaha mengaktifkan kunci semester pada **Kurikulum & KKM → Periode & Lembaga** apabila seluruh proses penilaian semester telah resmi ditutup.
   - Apabila ditemukan kesalahan yang sah sebelum pembagian raport, hanya **Super Admin / TU** yang berwenang membuka kembali status melalui tombol **Buka Draft** (dan **Buka Kunci Mapel** bila mapel sudah dikunci).
4. **Pencetakan Resmi Format A4**
   - Cetak lembaran resmi dari menu **Cetak E-Rapor** dengan ukuran kertas **A4 Portrait**:
     - **Biodata**: dicetak bagi santri baru atau santri yang mengalami pembaruan biodata identitas & orang tua.
     - **Cetak Raport / Cetak Semua Raport**: dicetak untuk dibagikan kepada Orang Tua/Wali setelah ditandatangani oleh **Wali Kelas** dan **Mudir Ma'had**.

---

## 3. PENGAWASAN DAN KEPATUHAN

1. **Mudir Ma'had** memantau progres pengisian nilai seluruh kelas secara berkala melalui halaman **Beranda** dan memverifikasi hasil akhir di **Cetak E-Rapor**.
2. Perubahan nilai setelah status raport menjadi **FINAL** atau **PUBLISHED** hanya dapat dilakukan atas sepengetahuan Wali Kelas dan persetujuan Tata Usaha / Mudir Ma'had.
3. Instruksi ini mulai berlaku sejak tanggal ditetapkan dan wajib dipedomani oleh seluruh unsur pengelola akademik Pesantren Mafatih.

---

Ditetapkan di: **Purwakarta**  
Pesantren Mafatih Purwakarta

**Mudir Ma'had / Kepala Bagian Akademik**
