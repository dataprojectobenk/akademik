# Panduan Lengkap Penggunaan Aplikasi — Peran Divisi / Koordinator Sarpras

Dokumen ini adalah panduan operasional rinci untuk peran tunggal **Divisi / Koordinator Sarpras (`sarpras`)** pada Sistem Informasi Manajemen & Akademik **Ma'had Mafatih**. Petugas Sarpras bertugas mengelola master lokasi & ruangan pondok, mencatat inventaris aset beserta kondisinya, menindaklanjuti tiket laporan kerusakan fasilitas dari asatidz/musyrif/wali kelas, menyetujui serta memantau pengembalian peminjaman alat atau kebutuhan barang, dan mengekspor laporan Excel.

> [!NOTE]
> **Video Demo Penggunaan Peran Divisi / Koordinator Sarpras (`doc/video/`):**
> - **Video Demo Lengkap (`sarpras` — Ustadz Ridwan):** [10-demo-sarpras.mp4](video/10-demo-sarpras.mp4)

---

## Daftar Isi

1. [Cakupan Hak Akses & Perbedaan Peran di Modul Sarpras](#1-cakupan-hak-akses--perbedaan-peran-di-modul-sarpras)
2. [Masuk ke Sistem & Mengenal Beranda Divisi Sarpras](#2-masuk-ke-sistem--mengenal-beranda-divisi-sarpras)
3. [Mengelola Lokasi & Ruangan Pondok](#3-mengelola-lokasi--ruangan-pondok)
4. [Mengelola Inventaris Aset & Kondisi Barang](#4-mengelola-inventaris-aset--kondisi-barang)
5. [Menindaklanjuti Tiket Kerusakan Fasilitas](#5-menindaklanjuti-tiket-kerusakan-fasilitas)
6. [Menyetujui & Memantau Peminjaman Alat / Kebutuhan (+ Ekspor Excel)](#6-menyetujui--memantau-peminjaman-alat--kebutuhan--ekspor-excel)
7. [Filter Pencarian & Beranda Akhir Divisi Sarpras](#7-filter-pencarian--beranda-akhir-divisi-sarpras)

---

## 1. Cakupan Hak Akses & Perbedaan Peran di Modul Sarpras

Akun **Divisi / Koordinator Sarpras (`sarpras`)** memiliki izin `dashboard.view`, `pesantren.sarpras`, dan `pesantren.sarpras.manage`.

### Menu yang Tersedia di Sidebar (`2` menu di `2` grup):
1. **Ringkasan:** Beranda (`/dashboard`)
2. **Manajemen Pesantren:** Koordinasi Sarpras (`/sarpras`)

> [!IMPORTANT]
> **Pemisahan Kewenangan Sarpras:**
> - **Pengajar, Wali Kelas, Musyrif, & Mudir** (`pesantren.sarpras`): dapat mengirim tiket laporan kerusakan, mengajukan peminjaman/kebutuhan alat, membatalkan ajuan miliknya yang belum diproses, serta mengekspor laporan Excel.
> - **Divisi / Koordinator Sarpras & Super Admin** (`pesantren.sarpras.manage`): memiliki hak penuh untuk menambah/mengubah **Lokasi & Ruangan**, menambah/mengubah **Inventaris Aset**, memperbarui status **Tiket Kerusakan** (*Diproses*, *Menunggu Komponen*, *Selesai*, *Ditolak*) termasuk pemulihan kondisi aset otomatis, serta menyetujui/menandai dikembalikan **Peminjaman & Kebutuhan**.

---

## 2. Masuk ke Sistem & Mengenal Beranda Divisi Sarpras

### 2.1 Masuk ke Sistem (`/login`)

1. Buka halaman login aplikasi (`http://127.0.0.1:8000/login`).
2. Masukkan **Username** (`sarpras`) dan **Kata Sandi**, lalu klik **Masuk ke Sistem**.

![Halaman Login Akun Divisi Koordinator Sarpras](gambar/sarpras/01-login-sarpras.png)

### 2.2 Beranda Divisi Sarpras (`/dashboard`)

Setelah masuk, **Beranda** menampilkan dasbor tunggal **Divisi / Koordinator Sarpras** tanpa bar rangkap peran:
- **Header:** badge **`Divisi / Koordinator Sarpras`**, periode aktif (`Ganjil · 2025 - 2026`), tanggal titimangsa, dan tombol utama **Kelola Sarpras →**.
- **Perlu Tindak Lanjut Segera:** notifikasi merah apabila ada tiket kerusakan baru yang menunggu tindak lanjut.
- **4 Kartu KPI:** **Tiket Kerusakan Baru**, **Sedang Ditangani**, **Peminjaman Aktif**, dan **Aset Rusak / Hilang**.
- **Antrean Tiket Kerusakan Prioritas & Peminjaman Alat:** rangkuman laporan masuk (contoh: `SRP-202612-0001` — *"Spidol papan tulis kelas 7A habis & penghapus rusak"*) dan ajuan pinjam (`Kabel HDMI & Proyektor`), masing-masing disertai tautan cepat **Buka Tiket →** dan **Kelola Pinjaman →**.
- **Ringkasan Kondisi Inventaris per Lokasi:** status kesiapan aset di setiap ruangan (`Baik semua` vs jumlah unit rusak).

![Beranda Awal Divisi Sarpras dengan Antrean Tiket dan Peminjaman](gambar/sarpras/02-beranda-sarpras.png)

---

## 3. Mengelola Lokasi & Ruangan Pondok

Langkah awal sebelum mendaftarkan aset adalah memastikan ruangan/lokasi sudah lengkap di **Koordinasi Sarpras → tab *Lokasi & Ruangan*** (`/sarpras`). Secara bawaan tersedia 6 lokasi pondok (`ASR-PI`, `ASR-PA`, `KTR-01`, `UKS-01`, `MSJ-01`, `UMM-01`).

1. Buka tab **Lokasi & Ruangan**, lalu klik **+ Lokasi**.
2. Isikan:
   - **Kode Lokasi:** contoh `KLS-7AI`.
   - **Nama Lokasi / Ruangan:** contoh `Ruang Kelas 7A Ikhwan`.
   - **Kategori:** pilih *Ruang Kelas*, *Asrama / Kamar*, *Kantor / Lab / UKS*, *Masjid / Mushalla*, atau *Area Umum*.
   - **Kaitkan Kelas & Penanggung Jawab (opsional):** kaitkan dengan kelas `7A Ikhwan` dan PJ `Ustadz Ahmad Fauzi, Lc.`.
3. Klik simpan hingga lokasi baru masuk ke daftar. Gunakan tombol **Ubah** pada baris/kartu lokasi bila suatu saat perlu memperbarui nama atau penanggung jawabnya.

![Tab Lokasi dan Ruangan Setelah Menambah Ruang Kelas 7A Ikhwan](gambar/sarpras/03-sarpras-lokasi.png)

---

## 4. Mengelola Inventaris Aset & Kondisi Barang

Pindah ke tab **Inventaris Aset** untuk mendata perlengkapan di tiap ruangan:

1. Klik **+ Tambah Aset**.
2. Pilih **Lokasi / Ruangan** (contoh: `KTR-01` atau `KLS-7AI`), isi **Nama Barang** (contoh: `Proyektor Epson EB-X500` atau `Kipas Angin Dinding Kelas`), pilih **Kategori Barang** (*Elektronik & Audio/Visual*, *Listrik, Lampu & Sanitasi*, *Meja, Kursi & Lemari*, *Perlengkapan Ibadah*, atau *Lainnya*), isi **Jumlah** & **Satuan** (`unit`, `set`, `buah`), serta pilih **Kondisi** awal (`Baik`, `Rusak Ringan`, `Rusak Berat`, atau `Hilang`), lalu simpan.
3. Kode inventaris unik (seperti `INV-KTR01-001` dan `INV-KLS7AI-001`) dibuat otomatis oleh sistem.
4. Pada setiap baris inventaris tersedia aksi **Laporkan Rusak** (langsung membuka form tiket kerusakan tertaut ke aset tersebut), **Edit**, dan **Hapus**.

![Tab Inventaris Aset Menampilkan Daftar Aset dan Kondisi Barang](gambar/sarpras/04-sarpras-inventaris.png)

---

## 5. Menindaklanjuti Tiket Kerusakan Fasilitas

Buka tab **Tiket Kerusakan** untuk meninjau laporan dari pengajar, wali kelas, atau musyrif:

1. Klik tombol tindak lanjut / kelola pada baris tiket (contoh: `SRP-202612-0001` dari `Ustadz Zaki Mubarak, S.Pd.I.`).
2. Pada modal tindak lanjut tiket:
   - Ubah **Status** sesuai perkembangan penanganan (*Dilaporkan*, *Sedang Diproses*, *Menunggu Komponen*, *Selesai*, atau *Ditolak*).
   - Isi **Tindakan Perbaikan / Catatan Petugas** (contoh: `"Spidol whiteboard dan penghapus baru sudah dipesan ke bagian pengadaan"`).
   - Jika tiket tertaut ke suatu aset inventaris dan perbaikan telah selesai (*Selesai*), Anda dapat mencentang opsi **Pulihkan Kondisi Aset ke Baik** serta mengisi tanggal selesai.

![Modal Tindak Lanjut Tiket Kerusakan Fasilitas](gambar/sarpras/05-sarpras-modal-tiket.png)

3. Klik simpan. Status tiket dan uraian tindakan sarpras langsung terbarui dan terlihat pula oleh pelapor asal.

![Daftar Tiket Kerusakan Setelah Status Diperbarui ke Sedang Diproses](gambar/sarpras/06-sarpras-tiket-update.png)

---

## 6. Menyetujui & Memantau Peminjaman Alat / Kebutuhan (+ Ekspor Excel)

Buka tab **Peminjaman & Kebutuhan** untuk memproses pengajuan peminjaman aset maupun permintaan barang habis pakai:

1. Klik **Verifikasi / Status** pada baris ajuan (contoh: `PJM-202612-0001` — *"Kabel HDMI & Proyektor"* dari `Ustadz Zaki Mubarak, S.Pd.I.`).
2. Pada modal verifikasi peminjaman:
   - Pilih **Status** berikutnya: **Disetujui**, **Sedang Dipinjam** (ketika alat sudah diserahkan), **Dikembalikan** (disertai **Tanggal Kembali Aktual** saat alat diterima kembali), atau **Ditolak**.
   - Isi **Catatan Petugas** (contoh: `"Proyektor dan kabel HDMI 5m diserahkan dalam kondisi baik"`).

![Modal Verifikasi dan Pembaruan Status Peminjaman Alat](gambar/sarpras/07-sarpras-modal-pinjam.png)

3. Klik simpan. Peminjaman yang melewati tanggal rencana kembali tanpa status *Dikembalikan* otomatis ditandai badge keterlambatan untuk memudahkan penagihan.
4. Klik tombol **Ekspor Excel** (`/sarpras/export`) di kanan atas halaman untuk mengunduh rekap laporan kerusakan, peminjaman, maupun daftar inventaris sesuai filter lokasi/kondisi aktif dalam format `.xlsx`.

![Tab Peminjaman dan Kebutuhan dengan Status Sedang Dipinjam dan Tombol Ekspor Excel](gambar/sarpras/08-sarpras-peminjaman-ekspor.png)

---

## 7. Filter Pencarian & Beranda Akhir Divisi Sarpras

### 7.1 Filter Multi-Tab & Pencarian Cepat

Pada panel filter atas di `/sarpras`, gunakan kombinasi:
- **Lokasi / Ruangan** (`Semua Lokasi / Ruangan` atau ruangan spesifik)
- **Kondisi Aset / Status / Urgensi** (menyesuaikan tab aktif — misal filter `KONDISI ASET = Rusak Ringan` pada tab *Inventaris Aset* untuk memfokuskan barang yang butuh perbaikan)
- **Cari Tiket / Barang / Nama** (kode tiket, nama alat, atau lokasi), lalu klik **Cari**.

![Penerapan Filter Kondisi Aset Rusak Ringan dan Ringkasan 4 KPI Sarpras](gambar/sarpras/09-sarpras-filter.png)

### 7.2 Beranda Akhir (`/dashboard`)

Setelah mendaftarkan lokasi, aset inventaris, memproses tiket kerusakan, dan menyerahkan peminjaman alat, kembali ke **Beranda** (`/dashboard`): seluruh KPI terbarui (*Tiket Kerusakan Baru: 0*, *Sedang Ditangani: 1*, *Peminjaman Aktif: 1*, *Aset Rusak / Hilang: 1*, serta rincian kondisi per lokasi `KTR-01` & `KLS-7AI`).

![Beranda Akhir Divisi Sarpras Setelah Tindak Lanjut Tiket, Peminjaman, dan Inventaris](gambar/sarpras/10-beranda-sarpras-akhir.png)
