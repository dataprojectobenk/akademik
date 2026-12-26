# Rencana Implementasi: Modul Catatan Pelanggaran & Perizinan Asrama (`pesantren.pelanggaran`)

- **Tanggal**: 2026-12-26
- **Proyek**: `D:\Project\mafatih\akademik`
- **Status**: Selesai Diimplementasikan
- **Referensi**:
  - [`PermissionCatalog.php`](file:///D:/Project/mafatih/akademik/app/Support/PermissionCatalog.php) (`pesantren.pelanggaran`)
  - [`ZenithShell.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Components/ZenithShell.jsx#L103-L109)
  - Pola modul sejenis: [`KesehatanController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Kesehatan/KesehatanController.php) & [`Kesehatan/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Kesehatan/Index.jsx)

---

## 1. Tujuan & Ruang Lingkup

Mengaktifkan modul **Catatan Pelanggaran & Perizinan Asrama** pada grup menu **Manajemen Pesantren** (`pesantren.pelanggaran`) agar Musyrif Asrama, Wali Kelas, Admin, dan Mudir dapat:
1. **Mencatat Pelanggaran & Poin Kedisiplinan**:
   - Mengelola master kategori/pasal tata tertib beserta tingkat (`ringan`, `sedang`, `berat`), bobot poin, dan tindakan pembinaan bawaan.
   - Mencatat pelanggaran santri per semester, memantau akumulasi poin tiap santri, serta melacak progres pembinaan/ta'zir (`tercatat` → `pembinaan` → `selesai`).
2. **Mengelola Perizinan Keluar Pondok & Pulang**:
   - Mencatat pengajuan/pemberian izin (`keluar_pondok`, `pulang`, `kegiatan_luar`, `sakit_pulang`) lengkap dengan keperluan, penjemput, kontak penjemput, waktu keluar, dan estimasi kembali.
   - Memproses persetujuan (`disetujui` / `keluar` / `ditolak`), memantau santri yang **masih di luar pondok** atau **melewati estimasi kembali**, dan mencatat kepulangan aktual (`kembali` / `terlambat`).
3. **Monitoring & Ekspor Laporan**:
   - Dashboard KPI ringkas (total kasus, dalam pembinaan, sedang izin keluar, melewati estimasi kembali) serta ekspor laporan `.xlsx` (OpenSpout).

---

## 2. Kebutuhan Sistem & Hak Akses (RBAC)

- **Izin Existing (`pesantren.pelanggaran`)**: Sudah tersedia pada peran `super_admin`, `mudir`, `wali_kelas`, dan `musyrif`.
- **Aturan Akses Granular**:
  - **Super Admin & Musyrif**: akses penuh mencatat/mengelola pelanggaran, perizinan seluruh santri, dan master kategori tata tertib.
  - **Wali Kelas**: melihat & mencatat pelanggaran/perizinan untuk santri pada rombel perwaliannya di semester aktif.
  - **Mudir**: akses monitoring (*read-only*) terhadap seluruh data pelanggaran, akumulasi poin, dan perizinan (tidak dapat memodifikasi langsung kecuali diberi peran tambahan).
  - **Ustadz Pengampu / Tahfidz / Kesehatan (tanpa `pesantren.pelanggaran`)**: ditolak (`403 Forbidden`).

---

## 3. Rancangan Skema Database (1 Migrasi Baru)

Berkas migrasi: `database/migrations/2026_12_26_100001_create_pesantren_pelanggaran_and_perizinan_tables.php`

### A. `pesantren_pelanggaran_kategoris`
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `kode` | `string(20) unique` | Kode pasal/aturan (mis. `TT-01`) |
| `nama` | `string(150)` | Nama pelanggaran tata tertib |
| `tingkat` | `string(20)` | `ringan`, `sedang`, `berat` |
| `poin` | `unsignedSmallInteger` | Bobot poin default (`default 5`) |
| `tindakan_bawaan` | `string(255) nullable` | Saran pembinaan/ta'zir awal |
| `is_active` | `boolean default true` | Status aktif kategori |
| `urutan` | `unsignedSmallInteger` | Urutan tampil |
| `timestamps` | | |

### B. `pesantren_pelanggarans`
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `semester_id` | `foreignId -> semesters` | `cascadeOnDelete` |
| `santri_id` | `foreignId -> santris` | `cascadeOnDelete` |
| `kategori_id` | `foreignId -> pesantren_pelanggaran_kategoris nullable` | `nullOnDelete` |
| `tanggal` | `date` | Tanggal kejadian |
| `tingkat` | `string(20)` | `ringan`, `sedang`, `berat` |
| `poin` | `unsignedSmallInteger` | Poin tercatat (`default 0`) |
| `uraian` | `text` | Kronologi / deskripsi kejadian |
| `tindakan_pembinaan` | `text nullable` | Ta'zir / pembinaan yang diberikan |
| `status` | `string(20) default 'tercatat'` | `tercatat`, `pembinaan`, `selesai` |
| `catatan_penyelesaian` | `text nullable` | Catatan akhir setelah selesai pembinaan |
| `dicatat_oleh` | `foreignId -> users nullable` | `nullOnDelete` |
| `diselesaikan_oleh` | `foreignId -> users nullable` | `nullOnDelete` |
| `selesai_at` | `timestamp nullable` | Waktu penyelesaian |
| `timestamps` | | |
- Indeks: `(semester_id, santri_id)`, `(semester_id, status, tanggal)`.

### C. `pesantren_perizinans`
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `semester_id` | `foreignId -> semesters` | `cascadeOnDelete` |
| `santri_id` | `foreignId -> santris` | `cascadeOnDelete` |
| `jenis_izin` | `string(30)` | `keluar_pondok`, `pulang`, `kegiatan_luar`, `sakit_pulang` |
| `keperluan` | `string(255)` | Alasan / keperluan izin |
| `penjemput` | `string(150) nullable` | Nama wali / penjemput |
| `no_hp_penjemput` | `string(30) nullable` | Kontak penjemput |
| `tanggal_keluar` | `date` | Tanggal mulai izin/keluar |
| `jam_keluar` | `string(10) nullable` | Jam keluar (`HH:MM`) |
| `estimasi_kembali` | `date` | Batas tanggal kembali |
| `jam_estimasi_kembali` | `string(10) nullable` | Batas jam kembali (`HH:MM`) |
| `status` | `string(20) default 'keluar'` | `menunggu`, `disetujui`, `keluar`, `kembali`, `terlambat`, `ditolak` |
| `tanggal_kembali_aktual` | `timestamp nullable` | Waktu kembali aktual |
| `catatan` | `text nullable` | Catatan musyrif / keterlambatan |
| `diajukan_oleh` | `foreignId -> users nullable` | `nullOnDelete` |
| `disetujui_oleh` | `foreignId -> users nullable` | `nullOnDelete` |
| `dicatat_kembali_oleh` | `foreignId -> users nullable` | `nullOnDelete` |
| `timestamps` | | |
- Indeks: `(semester_id, status, estimasi_kembali)`, `(santri_id, tanggal_keluar)`.

---

## 4. Rancangan Arsitektur Kode

### A. Enums, Models & Seeder
- `app/Enums/Pesantren/`:
  - `TingkatPelanggaran.php` (`Ringan`, `Sedang`, `Berat`)
  - `StatusPelanggaran.php` (`Tercatat`, `Pembinaan`, `Selesai`)
  - `JenisPerizinan.php` (`KeluarPondok`, `Pulang`, `KegiatanLuar`, `SakitPulang`)
  - `StatusPerizinan.php` (`Menunggu`, `Disetujui`, `Keluar`, `Kembali`, `Terlambat`, `Ditolak`)
- `app/Models/`:
  - `PesantrenPelanggaranKategori.php`
  - `PesantrenPelanggaran.php`
  - `PesantrenPerizinan.php`
- Seed default 8–10 kategori tata tertib umum pesantren secara idempoten melalui migrasi atau `PesantrenTataTertibSeeder` agar sistem langsung siap dipakai.

### B. Service, Controller & Routes
- `app/Services/Pesantren/PelanggaranPerizinanService.php`:
  - Agregasi KPI (jumlah kasus, pembinaan aktif, santri izin keluar aktif, izin lewat batas estimasi, top poin santri).
  - Logika pencatatan & pembaruan status pelanggaran.
  - Logika pencatatan perizinan, verifikasi (`disetujui`/`keluar`/`ditolak`), dan pencatatan kepulangan (`kembali` vs otomatis `terlambat` bila waktu kembali aktual melewati batas `estimasi_kembali` + `jam_estimasi_kembali`).
  - Pembuatan file `.xlsx` (3 sheet: `Catatan Pelanggaran`, `Akumulasi Poin Santri`, `Perizinan Santri`) memakai OpenSpout.
- `app/Http/Controllers/Pesantren/PelanggaranPerizinanController.php`:
  - `index`, `storePelanggaran`, `updatePelanggaranStatus`, `destroyPelanggaran`, `storePerizinan`, `verifyPerizinan`, `returnPerizinan`, `storeKategori`, `updateKategori`, `exportExcel`.
- `routes/web.php` (dalam `permission:pesantren.pelanggaran`):
  - `GET /pelanggaran`
  - `POST /pelanggaran/kasus`, `PATCH /pelanggaran/kasus/{pelanggaran}/status`, `DELETE /pelanggaran/kasus/{pelanggaran}`
  - `POST /pelanggaran/izin`, `PATCH /pelanggaran/izin/{perizinan}/verify`, `PATCH /pelanggaran/izin/{perizinan}/kembali`
  - `POST /pelanggaran/kategori`, `PUT /pelanggaran/kategori/{kategori}`
  - `GET /pelanggaran/export`

### C. Frontend
- `resources/js/Components/ZenithShell.jsx`:
  - Aktifkan item menu `pelanggaran` (`label: 'Pelanggaran & Perizinan'`, `href: '/pelanggaran'`, hapus `planned: true`).
- `resources/js/Pages/Pesantren/Pelanggaran/Index.jsx`:
  - Filter semester, kelas (opsional), & pencarian Nama/NIS.
  - Strip KPI 4 kartu (`Kasus Pelanggaran`, `Dalam Pembinaan`, `Sedang Izin Keluar/Pulang`, `Izin Terlambat`).
  - 3 Tab utama: **Catatan Pelanggaran**, **Perizinan Keluar & Pulang**, **Master Tata Tertib & Poin** (beserta modal tambah/tindak lanjut, tampilan kartu mobile `< md` & tabel desktop `>= md`, dan tombol **Ekspor Excel**).

### D. Pengujian (`tests/Feature/PelanggaranAndPerizinanTest.php`)
- Uji RBAC (`musyrif`, `wali_kelas` ter-scope kelas binaan, `mudir` read-only, `super_admin`, serta penolakan `403` bagi `ustadz`/`kesehatan`).
- Uji pencatatan pelanggaran, auto-poin kategori, alur status pembinaan → selesai, & akumulasi poin per santri.
- Uji pencatatan perizinan, verifikasi, deteksi otomatis terlambat saat pengembalian melewati estimasi, dan ekspor Excel OpenSpout.

---

## 5. Tahapan Eksekusi Bertahap

- [x] **Fase 1 — Migrasi, Enums, Models & Seeder Tata Tertib**
- [x] **Fase 2 — Service, Controller & Rute `/pelanggaran/*`**
- [x] **Fase 3 — Antarmuka `Pesantren/Pelanggaran/Index.jsx` & Aktivasi Menu `ZenithShell.jsx`**
- [x] **Fase 4 — Feature Tests, Update Master Plan Waterfall, Pint & Production Build**
