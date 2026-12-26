# Rencana Implementasi: Modul Absensi Santri Harian (`pesantren.absensi`)

- **Tanggal**: 2026-12-26
- **Proyek**: `D:\Project\mafatih\akademik`
- **Status**: Selesai Diimplementasikan
- **Referensi**:
  - [`PermissionCatalog.php`](file:///D:/Project/mafatih/akademik/app/Support/PermissionCatalog.php) (`pesantren.absensi`)
  - [`ZenithShell.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Components/ZenithShell.jsx#L93-L99)
  - Pola *Negative Attendance* & integrasi UKS/Izin: [`KbmAbsensiService.php`](file:///D:/Project/mafatih/akademik/app/Services/Kbm/KbmAbsensiService.php), [`PelanggaranPerizinanService.php`](file:///D:/Project/mafatih/akademik/app/Services/Pesantren/PelanggaranPerizinanService.php)

---

## 1. Tujuan & Ruang Lingkup

Mengaktifkan menu **Absensi Santri Harian** (`/absensi-harian`, `pesantren.absensi`) untuk pencatatan kehadiran shalat wajib, apel, dan kegiatan kepengasuhan asrama menggunakan metode ***Negative Attendance***:
1. **Input Cepat Berbasis *Negative Attendance***:
   - Petugas memilih **Kelas/Rombel**, **Tanggal**, dan **Sesi Kegiatan Harian** (`Subuh`, `Dzuhur`, `Ashar`, `Maghrib`, `Isya`, `Apel Pagi`, `Belajar Malam`, atau sesi kustom lainnya).
   - Seluruh santri aktif di kelas default dianggap **Hadir**; petugas cukup menandai pengecualian (`Sakit`, `Izin`, `Alpa`, atau `Terlambat`).
2. **Integrasi Otomatis dengan Modul Kesehatan (UKS) & Perizinan**:
   - Jika pada tanggal absensi santri tercatat **sedang dirawat/istirahat sakit terverifikasi UKS** (`KesehatanPerawatan`), baris santri otomatis bertanda **Sakit (UKS)** secara default.
   - Jika santri tercatat **sedang izin keluar/pulang** (`PesantrenPerizinan` berstatus `keluar`/`disetujui` pada rentang tanggal tersebut), baris santri otomatis bertanda **Izin (Perizinan)** secara default.
   - Petugas tetap dapat menyesuaikan status secara manual bila santri sudah kembali/hadir mengikuti kegiatan.
3. **Rekap Bulanan / Semester & Ekspor Excel**:
   - Rekap kehadiran per santri (total sesi tercatat, `S`, `I`, `A`, `T`, dan persentase hadir) beserta ekspor `.xlsx` via OpenSpout.

---

## 2. Hak Akses & Pembatasan Peran (RBAC)

- Menggunakan izin existing **`pesantren.absensi`** (sudah dimiliki `super_admin`, `mudir`, `wali_kelas`, dan `musyrif`):
  - **Super Admin & Musyrif Asrama**: mencatat/mengubah absensi seluruh kelas dan mengelola daftar master sesi kegiatan harian.
  - **Wali Kelas**: mencatat dan melihat rekap absensi harian khusus rombel perwaliannya di semester aktif.
  - **Mudir**: monitoring (*read-only*) terhadap seluruh data absensi & rekap.
  - **Peran tanpa `pesantren.absensi`** (seperti `ustadz` pengajar murni / `kesehatan`): ditolak (`403 Forbidden`).

---

## 3. Rancangan Database (1 Migrasi Baru)

Berkas migrasi: `database/migrations/2026_12_26_100002_create_pesantren_absensi_harian_tables.php`

### A. `pesantren_absensi_kegiatans`
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `kode` | `string(30) unique` | Mis. `SUBUH`, `DZUHUR`, `ASHAR`, `MAGHRIB`, `ISYA`, `APEL_PAGI`, `MALAM` |
| `nama` | `string(100)` | Nama sesi kegiatan |
| `kategori` | `string(20)` | `shalat`, `asrama`, `umum` |
| `jam_target` | `string(10) nullable` | Jam target pelaksanaan (`04:30`, dst.) |
| `is_active` | `boolean default true` | Status aktif |
| `urutan` | `unsignedSmallInteger` | Urutan tampil |
| `timestamps` | | |

### B. `pesantren_absensi_sesis`
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `semester_id` | `foreignId -> semesters` | `cascadeOnDelete` |
| `kelas_id` | `foreignId -> kelas` | `cascadeOnDelete` |
| `kegiatan_id` | `foreignId -> pesantren_absensi_kegiatans` | `cascadeOnDelete` |
| `tanggal` | `date` | Tanggal pelaksanaan |
| `total_santri_aktif` | `unsignedSmallInteger` | Snapshot jumlah santri aktif |
| `jumlah_hadir` | `unsignedSmallInteger` | Snapshot jumlah hadir |
| `jumlah_tidak_hadir` | `unsignedSmallInteger` | Snapshot `S + I + A` |
| `jumlah_terlambat` | `unsignedSmallInteger` | Snapshot terlambat |
| `catatan` | `text nullable` | Catatan pengawas/musyrif |
| `dicatat_oleh` | `foreignId -> users nullable` | `nullOnDelete` |
| `updated_by` | `foreignId -> users nullable` | `nullOnDelete` |
| `timestamps` | | |
- Unique: `(semester_id, kelas_id, kegiatan_id, tanggal)`.

### C. `pesantren_absensi_ketidakhadirans`
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `pesantren_absensi_sesi_id` | `foreignId -> pesantren_absensi_sesis` | `cascadeOnDelete` |
| `santri_id` | `foreignId -> santris` | `cascadeOnDelete` |
| `status` | `string(20)` | `sakit`, `izin`, `alpa`, `terlambat` |
| `keterangan` | `string(255) nullable` | Alasan atau rujukan UKS/izin |
| `sumber_otomatis` | `string(30) nullable` | `manual`, `kesehatan`, `perizinan` |
| `updated_by` | `foreignId -> users nullable` | `nullOnDelete` |
| `timestamps` | | |
- Unique: `(pesantren_absensi_sesi_id, santri_id)`.

---

## 4. Rancangan Kode (Backend, Frontend, & Pengujian)

1. **Enums & Models**:
   - `app/Enums/Pesantren/KategoriKegiatanHarian.php` (`Shalat`, `Asrama`, `Umum`)
   - `app/Enums/Pesantren/StatusAbsensiHarian.php` (`Sakit`, `Izin`, `Alpa`, `Terlambat`)
   - `app/Models/PesantrenAbsensiKegiatan.php`, `PesantrenAbsensiSesi.php`, `PesantrenAbsensiKetidakhadiran.php`
2. **Service & Controller**:
   - `app/Services/Pesantren/AbsensiHarianService.php`:
     - `resolveAutoFlagsForKelas()`: cek `KesehatanPerawatan` (approved aktif pada tanggal) & `PesantrenPerizinan` (`keluar`/`disetujui` pada tanggal).
     - `recordSesi()`: simpan/perbarui header & detail pengecualian secara atomik (`DB::transaction`).
     - `buildRecap()`: agregasi kehadiran bulanan / semester per santri dan riwayat sesi.
     - `generateRecapWorkbook()`: ekspor `.xlsx` OpenSpout (sheet `Rekap Absensi Harian` & `Riwayat Sesi Kegiatan`).
   - `app/Http/Controllers/Pesantren/AbsensiHarianController.php` + rute `/absensi-harian/*` di `routes/web.php`.
3. **Frontend**:
   - Aktifkan menu `absensi-harian` di `resources/js/Components/ZenithShell.jsx`.
   - Bangun `resources/js/Pages/Pesantren/AbsensiHarian/Index.jsx` dengan 3 tab (`Input Absensi`, `Rekap Kehadiran`, `Master Sesi Kegiatan`), indikator otomatis UKS & Izin, serta gunakan `SearchableSelect` untuk pemilih kelas/kegiatan bila daftar panjang.
4. **Pengujian**:
   - `tests/Feature/AbsensiHarianPesantrenTest.php`: uji RBAC, *Negative Attendance* idempoten, prefill otomatis UKS + Perizinan, rekap bulanan/semester, dan ekspor Excel.

---

## 5. Tahapan Eksekusi Bertahap

- [x] **Fase 1 — Migrasi, Enums & Models Absensi Harian**
- [x] **Fase 2 — `AbsensiHarianService`, `AbsensiHarianController` & Rute `/absensi-harian/*`**
- [x] **Fase 3 — UI `Pesantren/AbsensiHarian/Index.jsx` & Aktivasi Menu `ZenithShell.jsx`**
- [x] **Fase 4 — Feature Tests, Update Master Plan Waterfall, Pint & Production Build**
