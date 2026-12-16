# Rencana Implementasi — Fitur Cetak Raport Mandiri & Ekspor PDF di Portal Wali

> **Tanggal**: 14 Desember 2026  
> **Status**: **Disepakati (Siap Eksekusi)**  
> **Lingkup Proyek**:  
> - Utama: `D:\Project\mafatih\portal-wali` (React 19 + Vite + Tailwind CSS v3)  
> - Referensi Kontrak & Layout: `D:\Project\mafatih\akademik` & `D:\Project\mafatih\kasa_apps`

---

## 1. Keputusan Final yang Disepakati

1. **Metode Ekspor PDF**: **Sisi klien (*Client-Side*)** menggunakan `jspdf` + `html2canvas` (dikombinasikan dengan *native print* `window.print()` pada halaman pratinjau cetak).
   - Tidak memerlukan perubahan endpoint backend di `akademik` maupun `kasa_apps` karena API `GET /api/v1/santri/raport` sudah mengirimkan seluruh data dokumen cetak resmi berstatus `published`.
   - Berjalan langsung pada browser mobile (Android/iOS) maupun desktop dengan hasil file unduhan `.pdf` berukuran A4 Portrait tepat 2 halaman.
2. **Cakupan Dokumen Cetak**: **Lembar Hasil Belajar E-Rapor (2 halaman A4)** saja (paritas visual dengan `akademik/resources/js/Pages/Rapor/Cetak/PrintRaport.jsx`), tanpa halaman Sampul maupun Biodata.

---

## 2. Analisis Kondisi Saat Ini & Kesiapan Ekosistem

1. **Backend `akademik` (`PortalWaliRaportController`)**:
   - Endpoint `GET /api/v1/portal-wali/santri/{nis}/raport` sudah memanggil `RaportWorkspaceService::buildPrintableDocument()` untuk raport berstatus **`published`**.
   - Payload JSON yang dikembalikan mencakup: `lembaga` (`nama_mahad`, `mudir_nama`), `periode` (`tahun_ajaran`, `semester`, `kode_angka`, `kota_titimangsa`, `titimangsa`), `santri` (`nis`, `nisn`, `nama_lengkap`, `kelas`, `wali_kelas`), `mapel_pokok`, `mapel_tambahan`, `rekap`, `ekskuls`, `sikaps`, `perilakus`, `absensi`, `prestasis`, `catatan_asatidz`, dan `tanggapan_orang_tua`.
2. **BFF `kasa_apps` (`PortalSantriController`)**:
   - Endpoint terautentikasi santri `GET /api/v1/santri/raport` meneruskan seluruh payload `data` tersebut ke Portal Wali secara aman (anti-IDOR berbasis `$request->user()->nis`).
3. **Frontend `portal-wali`**:
   - Halaman `src/pages/ERaporSantri.jsx` saat ini hanya menampilkan ringkasan kartu mobile-first tanpa tombol cetak maupun ekspor PDF.
   - Belum ada aset logo watermark `logo-mafatih.png` di `portal-wali/public/images/` dan belum ada komponen lembar A4 resmi 2 halaman.

---

## 3. Rencana Implementasi Teknis (`portal-wali`)

### Langkah 1 — Instalasi Dependensi & Aset Logo
1. Tambahkan paket NPM di `D:\Project\mafatih\portal-wali`:
   - `jspdf`
   - `html2canvas`
2. Salin aset logo watermark dari `D:\Project\mafatih\akademik\public\images\logo-mafatih.png` ke `D:\Project\mafatih\portal-wali\public\images\logo-mafatih.png` agar watermark pada kolom tanda tangan Mudir Ma'had tampil identik (menggunakan prefix `import.meta.env.BASE_URL`).

### Langkah 2 — Komponen Dokumen A4 Resmi (`src/components/rapor/RaportA4Document.jsx`)
Buat komponen presentasional murni yang menerima prop `raport` (payload JSON dari `/santri/raport`) dan merender **2 lembar `A4Sheet` (`210mm × 297mm`)** dengan paritas penuh terhadap `PrintRaport.jsx`:
- **Halaman 1** (`data-raport-page="1"`):
  - Header 2 kolom: `Nama Ma'had`, `Nama Santri`, `Kelas`, `Tahun Ajaran`, `Semester`, `No. Induk` (`nisn || nis`).
  - **A. PENILAIAN MATA PELAJARAN**: Tabel `1. Mata Pelajaran Pondok` dan `2. Mata Pelajaran Tambahan` (`No.`, `Mata Pelajaran`, `KKM`, `Rata-Rata`, `Akademik` + tanda `*` remedial, `Minat`, `Keterangan`), ringkasan `Jumlah Nilai`, `Rata-Rata`, `Peringkat X dari Y santri`, serta catatan kaki remedial `*` bila ada.
  - **B. KEGIATAN EKSTRA KURIKULER**: Minimal 2 baris (`Minat`, `Kesungguhan`, `Kreativitas/ Inovasi`).
  - **C. SIKAP DAN PERILAKU SANTRI** (bagian tabel `Sikap`).
- **Halaman 2** (`data-raport-page="2"`, `breakBefore`):
  - Lanjutan **C**: Tabel `Perilaku` (dengan format italic untuk *Birrul Walidain* dan *Amar Ma'ruf Nahi Munkar*).
  - **D. KETIDAKHADIRAN** (`Sakit`, `Izin`, `Tanpa Keterangan`).
  - **E. PRESTASI** (minimal 2 baris).
  - **F. CATATAN ASATIDZ** dan **G. TANGGAPAN ORANG TUA/ WALI**.
  - **Blok Tanda Tangan**: `Kota, Titimangsa`, kolom `Orang Tua/ Wali`, `Mengetahui, Mudir Ma'had` + watermark `logo-mafatih.png` (`opacity-15`), dan `Wali Kelas`.

### Langkah 3 — Utilitas Ekspor PDF Sisi Klien (`src/utils/exportRaportPdf.js`)
Buat fungsi `exportRaportToPdf({ containerElement, raport })`:
1. Tunggu `document.fonts.ready` dan pastikan seluruh elemen `<img>` di dalam kontainer sudah termuat sempurna.
2. Ambil elemen halaman `[data-raport-page]` (Halaman 1 dan Halaman 2) di dalam kontainer *off-screen* berukuran tetap `210mm` (`left: -9999px`) agar hasil render tidak terpengaruh lebar layar HP.
3. Tangkap tiap halaman menggunakan `html2canvas(pageEl, { scale: 2, useCORS: true, backgroundColor: '#ffffff', logging: false })`.
4. Susun dokumen `new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4', compress: true })` dengan ukuran tepat `210 × 297 mm` per halaman.
5. Unduh otomatis berkas PDF dengan format nama file yang aman & deskriptif:
   `E-Rapor_{NIS}_{NamaSantri}_{TahunAjaran}_{Semester}.pdf`.

### Langkah 4 — Halaman Pratinjau & Cetak (`src/pages/ERaporCetak.jsx`) + Rute `/rapor/cetak`
1. Tambahkan halaman baru `ERaporCetak.jsx`:
   - Membaca query `?semester_id=...` agar sinkron dengan semester yang sedang dipilih di `/rapor`.
   - Memanggil `GET /santri/raport` (menangani state loading dan error bila raport belum *published*).
   - Menyediakan **Action Bar (`print:hidden`)** responsif:
     - Tombol **Kembali ke E-Rapor** (`/rapor`).
     - Tombol **Unduh PDF** (indikator loading saat proses render PDF + toast sukses/gagal).
     - Tombol **Cetak / Print** (`window.print()`).
   - Menampilkan pratinjau dokumen 2 halaman A4 yang nyaman digulir di layar mobile maupun penuh di desktop, ditambah kontainer *off-screen* `210mm` khusus untuk `exportRaportToPdf`.
2. Daftarkan rute terproteksi di `src/App.jsx`:
   - `<Route path="/rapor/cetak" element={<ERaporCetak />} />` di dalam `<Route element={<ProtectedRoute />}>` (di luar `MobileLayout` agar tampilan cetak bebas navigasi bawah).
   - Tambahkan `print:hidden` pada `src/components/layout/BottomNav.jsx` dan rule `@page { size: A4 portrait; margin: 0; }` di `src/index.css`.

### Langkah 5 — Integrasi Tombol Aksi di Halaman E-Rapor (`src/pages/ERaporSantri.jsx`)
1. Pada halaman `src/pages/ERaporSantri.jsx` ketika `raport` tersedia:
   - Tombol **Pratinjau & Cetak** → navigasi ke `/rapor/cetak?semester_id=${selectedSemesterId}`.
   - Tombol **Unduh PDF** → ekspor PDF 1-klik langsung dari `/rapor` melalui kontainer *off-screen* `RaportA4Document` + status loading & notifikasi toast.

---

## 4. Rencana Verifikasi Setelah Implementasi

1. **Build & Lint (`portal-wali`)**:
   - `npm run lint` bersih tanpa error.
   - `npm run build` sukses menghasilkan bundle produksi di `dist/` beserta aset `logo-mafatih.png`.
2. **Pengujian End-to-End (Browser / Chrome DevTools)**:
   - Uji menggunakan akun santri kelas XI yang raport-nya berstatus `published` (mis. `NIS 220007` dan `NIS 220006` dengan kasus remedial `*`).
   - Verifikasi unduhan berkas `.pdf` dari `/rapor` maupun `/rapor/cetak` berjumlah tepat 2 halaman A4 portrait, rapi, watermark tampil, dan data sinkron per semester.
   - Verifikasi tampilan pada viewport mobile (`390×844`), desktop (`1280×800`), serta mode `@media print`.
