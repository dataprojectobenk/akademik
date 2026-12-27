# Plan Implementasi: Modul Koordinasi Sarpras (Sarana & Prasarana Pesantren)

- **Tanggal**: 2026-12-26
- **Status**: Selesai Diimplementasikan
- **Cakupan**: RBAC (`sarpras` & `pesantren.sarpras.manage`), Skema Database (`sarpras_lokasis`, `sarpras_inventaris`, `sarpras_laporans`, `sarpras_peminjamans`), Backend Service/Controller, Frontend Zenith UI (3 Tab), & Feature Tests

---

## 1. Tujuan & Ruang Lingkup

### Tujuan
Menyediakan pusat koordinasi sarana dan prasarana pesantren (`Koordinasi Sarpras`) yang terintegrasi untuk menggantikan laporan manual via chat yang sering tercecer. Modul ini menghubungkan **pelapor di lapangan** (Ustadz Pengajar, Wali Kelas, Musyrif Asrama) dengan **penanggung jawab Sarpras / Admin** serta **Mudir** dalam satu alur terstruktur:
1. Pendataan **Lokasi/Ruangan & Inventaris Aset** pesantren (kelas, asrama, masjid, kantor/lab, area umum).
2. Pengajuan & pemantauan **Tiket Laporan Kerusakan / Keluhan Fasilitas** beserta tindak lanjut perbaikannya (tanpa upload foto agar hemat ruang penyimpanan server).
3. Pengajuan & persetujuan **Peminjaman Alat / Ruangan & Permintaan Perlengkapan** beserta kontrol pengembalian dan deteksi keterlambatan.
4. Monitoring kondisi fasilitas & rekap laporan per semester aktif (terkunci otomatis pada **1 Periode / Semester Aktif Tunggal**).

---

## 2. Evaluasi Alur & Pembagian Peran (Untuk Diskusi Bersama)

### A. Pembagian Hak Akses (RBAC)
Mengikuti pola modul **Unit Kesehatan (UKS)** (`kesehatan.view` & `kesehatan.manage`), diusulkan pemisahan 2 level izin pada [`PermissionCatalog.php`](file:///D:/Project/mafatih/akademik/app/Support/PermissionCatalog.php):
- **`pesantren.sarpras` (Akses Pelapor & Monitoring — Sudah Ada)**:
  - Dimiliki oleh `wali_kelas`, `ustadz`, `musyrif`, `mudir`, dan peran baru `sarpras`.
  - **Ustadz / Wali Kelas / Musyrif**: Melihat daftar lokasi & inventaris, membuat tiket laporan kerusakan baru, membatalkan tiket miliknya yang masih berstatus `dilaporkan`, memantau status & catatan perbaikan, mengajukan peminjaman alat/kebutuhan, serta membatalkan pengajuan miliknya selama berstatus `menunggu`.
  - **Mudir**: Mode *read-only* penuh (melihat seluruh KPI, kondisi aset, daftar tiket kerusakan, daftar peminjaman, dan mengekspor laporan Excel tanpa mengubah data operasional).
- **`pesantren.sarpras.manage` (Akses Divisi / Koordinator Sarpras — Izin Baru + Peran & Jabatan Baru `sarpras`)**:
  - Dimiliki oleh `super_admin` dan peran baru **`sarpras` (`Divisi / Koordinator Sarpras`)** beserta jabatan bawaan **`sarpras`** di [`PermissionCatalog.php`](file:///D:/Project/mafatih/akademik/app/Support/PermissionCatalog.php).
  - Berwenang mengelola master lokasi & inventaris, menerima/menolak laporan, mengubah status pengerjaan (`diproses`, `menunggu_komponen`, `selesai`, `ditolak`), mencatat tindakan perbaikan, menyetujui/menolak peminjaman, menandai pengambilan & pengembalian alat.

### B. Alur Operasional Final

```text
[1. Master Lokasi & Inventaris]
Tim Sarpras mendata Ruang/Area (7A, Asrama Umar, Masjid, dll.) & Aset + Kondisi Awal

[2. Alur Tiket Laporan Kerusakan]
Pelapor (Ustadz / Wali / Musyrif) pilih Lokasi + Barang (opsional) + Urgensi + Uraian (tanpa foto)
  ─► Status [Dilaporkan]
  ─► Tim Sarpras: [Diproses / Menunggu Komponen] atau [Ditolak + alasan]
  ─► Tim Sarpras selesaikan: Catat Tindakan Perbaikan & Tanggal Selesai ─► Status [Selesai]
  ─► Kondisi barang otomatis tersinkronisasi (rusak saat laporan aktif / baik saat selesai)

[3. Alur Peminjaman Alat & Permintaan Kebutuhan]
Pemohon pilih Jenis (Peminjaman Aset / Permintaan Barang), pilih Lokasi/Aset atau tulis kebutuhan,
isi jumlah, keperluan, Tgl Pakai & Rencana Kembali
  ─► Status [Menunggu]
  ─► Tim Sarpras: [Disetujui] / [Dipinjam] atau [Ditolak + alasan]
  ─► Pengembalian dicatat ─► Status [Dikembalikan] (otomatis mendeteksi Terlambat jika melewati Tgl Rencana)

[4. Rekap & Ekspor Excel]
Statistik kerusakan & peminjaman aktif per semester aktif ─► Unduh Rekap Excel (OpenSpout)
```

### C. Keputusan Evaluasi Ditetapkan
1. **Peran Khusus Divisi Sarpras**: **Ya** — tambahkan jabatan & peran default **`sarpras`** (*Divisi / Koordinator Sarpras*) di [`PermissionCatalog.php`](file:///D:/Project/mafatih/akademik/app/Support/PermissionCatalog.php) + migrasi sinkronisasi role/jabatan ke DB.
2. **Peminjaman Alat & Permintaan Kebutuhan**: **Ya** — disertakan sebagai Tab ke-3 (**Peminjaman & Permintaan**) pada halaman `Koordinasi Sarpras`.
3. **Upload Foto Bukti Kerusakan**: **Tidak disertakan** (menghemat kapasitas penyimpanan server).
4. **Kolom Biaya Perbaikan**: **Tidak disertakan** saat ini (belum terhubung ke sistem keuangan).

---

## 3. Kebutuhan Sistem & Dependensi

- **Backend**: Laravel 13, PHP 8.3, MySQL (`db_akademik_mafatih`).
- **Paket**: Tidak ada paket tambahan. Ekspor Excel memakai **OpenSpout** yang sudah terpasang; tidak ada fitur upload gambar agar penggunaan storage tetap ringan.
- **Kepatuhan Aturan Proyek**:
  - Nama foreign key constraint MySQL `<= 64` karakter.
  - Terikat ke periode/semester aktif tunggal (`RaportWorkspaceService::resolveActiveSemesterOrFail()`), tanpa dropdown pilihan semester di UI.
  - Semua selector data banyak memakai `SearchableSelect` yang mendukung navigasi keyboard.

---

## 4. Rancangan Teknis / Arsitektur & Struktur Berkas

### A. Database Schema (1 Migrasi Baru `2026_12_26_100003_create_pesantren_sarpras_tables.php`)
1. **`sarpras_lokasis`** (Master Ruangan / Area):
   - `id`, `kode` (unique, mis. `KLS-7A`, `ASR-01`, `MSJ-01`), `nama`, `kategori` (`kelas`, `asrama`, `masjid`, `kantor_lab`, `umum`), `kelas_id` (nullable FK `kelas`), `penanggung_jawab_id` (nullable FK `users`), `keterangan`, `is_active`, timestamps.
2. **`sarpras_inventaris`** (Master Aset / Barang per Lokasi):
   - `id`, `lokasi_id` (FK `sarpras_lokasis`), `kode_inventaris` (unique opsional/otomatis), `nama_barang`, `kategori_barang` (`meja_kursi`, `elektronik`, `listrik_air`, `bangunan`, `ibadah`, `lainnya`), `jumlah`, `satuan` (`unit`, `buah`, `set`, `paket`), `kondisi` (`baik`, `rusak_ringan`, `rusak_berat`, `hilang`), `catatan`, `is_active`, timestamps.
3. **`sarpras_laporans`** (Tiket Kerusakan & Tindak Lanjut):
   - `id`, `kode_tiket` (unique, mis. `SRP-202612-0001`), `semester_id` (FK `semesters`), `lokasi_id` (FK `sarpras_lokasis`), `inventaris_id` (nullable FK `sarpras_inventaris`), `pelapor_id` (FK `users`), `urgensi` (`rendah`, `sedang`, `tinggi`), `judul`, `uraian`, `jumlah_terdampak`, `status` (`dilaporkan`, `diproses`, `menunggu_komponen`, `selesai`, `ditolak`), `petugas_id` (nullable FK `users`), `tindakan_perbaikan` (nullable text), `catatan_penolakan` (nullable text), `tanggal_lapor` (date), `tanggal_selesai` (nullable date), timestamps.
4. **`sarpras_peminjamans`** (Koordinasi Peminjaman Alat/Ruangan & Permintaan Perlengkapan):
   - `id`, `kode_peminjaman` (unique, mis. `PJM-202612-0001`), `semester_id` (FK `semesters`), `lokasi_id` (nullable FK `sarpras_lokasis`), `inventaris_id` (nullable FK `sarpras_inventaris`), `pemohon_id` (FK `users`), `jenis` (`peminjaman_aset`, `permintaan_barang`), `nama_kebutuhan`, `jumlah`, `keperluan`, `tanggal_pakai` (date), `tanggal_kembali_rencana` (nullable date), `tanggal_kembali_aktual` (nullable date), `status` (`menunggu`, `disetujui`, `dipinjam`, `dikembalikan`, `ditolak`), `disetujui_oleh` (nullable FK `users`), `catatan_petugas` (nullable text), timestamps.

### B. Enums & Models
- `app/Enums/Pesantren/`:
  - `KategoriLokasiSarpras.php` (`kelas`, `asrama`, `masjid`, `kantor_lab`, `umum`)
  - `KategoriBarangSarpras.php` (`meja_kursi`, `elektronik`, `listrik_air`, `bangunan`, `ibadah`, `lainnya`)
  - `KondisiSarpras.php` (`baik`, `rusak_ringan`, `rusak_berat`, `hilang`)
  - `UrgensiLaporanSarpras.php` (`rendah`, `sedang`, `tinggi`)
  - `StatusLaporanSarpras.php` (`dilaporkan`, `diproses`, `menunggu_komponen`, `selesai`, `ditolak`)
  - `JenisPeminjamanSarpras.php` (`peminjaman_aset`, `permintaan_barang`)
  - `StatusPeminjamanSarpras.php` (`menunggu`, `disetujui`, `dipinjam`, `dikembalikan`, `ditolak`)
- `app/Models/`: `SarprasLokasi.php`, `SarprasInventaris.php`, `SarprasLaporan.php`, `SarprasPeminjaman.php`.

### C. Service, Controller & Routes
- `app/Services/Pesantren/SarprasService.php`: Generator kode tiket/inventaris, kalkulasi KPI dashboard sarpras, sinkronisasi kondisi inventaris saat laporan dibuat/selesai, dan ekspor Excel OpenSpout.
- `app/Http/Controllers/Pesantren/SarprasController.php`: Handler index, store/update/destroy lokasi & inventaris (`pesantren.sarpras.manage`), store/cancel laporan (`pesantren.sarpras`), proses/selesai/tolak tindak lanjut (`pesantren.sarpras.manage`), export Excel.
- `routes/web.php`: Grup route `/sarpras` di bawah middleware `auth` & `permission:pesantren.sarpras` (plus pembatasan khusus aksi kelola pada `pesantren.sarpras.manage`).

### D. Frontend (`Zenith UI`)
- `resources/js/Pages/Pesantren/Sarpras/Index.jsx`:
  - **KPI Strip (4 kartu ringkas)**: Aset Baik, Aset Perlu Perhatian/Rusak, Laporan Aktif, Peminjaman Berjalan/Terlambat (Semester Aktif).
  - **Tab 1 — Tiket Laporan Kerusakan**: Filter status/urgensi/lokasi/cari + daftar tiket (tabel desktop, card ringkas mobile) + tombol `+ Laporkan Kerusakan` & modal detail/tindak lanjut Sarpras.
  - **Tab 2 — Peminjaman & Kebutuhan**: Filter status/jenis/cari + tombol `+ Ajukan Peminjaman / Kebutuhan` + aksi persetujuan/serahkan/kembalikan bagi Tim Sarpras.
  - **Tab 3 — Inventaris & Lokasi**: Filter per Lokasi/Ruangan & Kondisi + CRUD Master Lokasi & Barang (khusus pemegang `pesantren.sarpras.manage`) + tombol cepat *"Laporkan Rusak"* langsung dari baris barang.
- `resources/js/Components/ZenithShell.jsx`: Aktifkan menu `Koordinasi Sarpras` (`href: '/sarpras'`, hapus flag `planned: true`, tambahkan role `sarpras` ke `NAV_GROUPS` & item menu terkait).

---

## 5. Tahapan Eksekusi Bertahap (Setelah Disetujui)

### Fase 1: RBAC, Migrasi, Enums & Models
- [x] Perbarui `PermissionCatalog.php` (tambah `pesantren.sarpras.manage` & role `sarpras` jika disetujui) dan seeder sinkronisasi role existing bila diperlukan.
- [x] Buat migrasi `2026_12_26_100003_create_pesantren_sarpras_tables.php`, jalankan `php artisan migrate`.
- [x] Buat Enum & Model Eloquent beserta relasi dan method `casts()`.

### Fase 2: Backend Service, Controller, Routes & Excel Export
- [x] Implementasikan `SarprasService.php` (business logic, validasi active semester, auto-update kondisi aset, ekspor Excel OpenSpout).
- [x] Implementasikan `SarprasController.php` & daftarkan route `/sarpras` pada `routes/web.php`.

### Fase 3: Frontend Zenith UI & Navigasi
- [x] Aktifkan menu `Koordinasi Sarpras` pada `ZenithShell.jsx`.
- [x] Bangun `resources/js/Pages/Pesantren/Sarpras/Index.jsx` dengan layout responsif mobile & `SearchableSelect` keyboard-navigable.

### Fase 4: Testing, Master Plan Update & Build
- [x] Buat `tests/Feature/SarprasTest.php` (RBAC pelapor vs sarpras vs mudir vs ustadz non-izin, pengajuan tiket, tindak lanjut & perubahan kondisi aset, penguncian semester aktif, ekspor Excel).
- [x] Jalankan `php vendor/bin/pint --dirty --format agent`, `npm run build`, dan `php artisan test --compact`.
- [x] Tandai selesainya `Koordinasi Sarpras` pada `.plan/2026-12-26-master-plan-waterfall-akademik.md`.

---

## 6. Analisis Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| **Role existing di DB produksi/lokal belum memiliki permission baru (`pesantren.sarpras.manage`) atau role `sarpras` karena seeder memakai `firstOrCreate`** | Petugas Sarpras belum muncul di UI Hak Akses sebelum re-seed | `Super Admin` otomatis bypass `isSuperAdmin()`, dan pada migrasi/seeder baru langsung sisipkan jabatan & peran `sarpras` (via `firstOrCreate`) beserta sinkronisasi `pesantren.sarpras.manage` ke `super_admin` dan `sarpras`. |
| **Bentrok penghapusan inventaris yang sudah punya riwayat laporan kerusakan / peminjaman** | Kehilangan jejak audit riwayat perbaikan & peminjaman | Gunakan `nullOnDelete()` pada `inventaris_id` dan blokir penghapusan lokasi/inventaris yang masih memiliki tiket atau peminjaman aktif (arahkan ke nonaktif `is_active = false`). |
