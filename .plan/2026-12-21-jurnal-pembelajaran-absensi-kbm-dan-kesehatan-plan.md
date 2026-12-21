# Plan Implementasi: Jurnal Pembelajaran, Absensi KBM (*Negative Attendance*), Rekap Raport (6 JP/Hari), & Integrasi Divisi Kesehatan

> **Tanggal**: 21 Desember 2026
> **Status**: Draft untuk Evaluasi Pengguna (*Review Before Implementation*)
> **Referensi Arsitektur**: Pola *Negative Attendance* & sinkronisasi raport mengikuti pola yang sudah berjalan pada modul Tahfidz ([TahfidzAbsensiService.php](file:///D:/Project/mafatih/akademik/app/Services/Tahfidz/TahfidzAbsensiService.php), [TahfidzAbsensiController.php](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Tahfidz/TahfidzAbsensiController.php)) serta modul E-Rapor ([AbsensiPrestasiController.php](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/AbsensiPrestasiController.php)).

---

## 1. Tujuan & Ruang Lingkup Fitur

1. **Jurnal Pembelajaran & Absensi Pertemuan (*Negative Attendance*)**:
   - Asatidz pengampu mata pelajaran mengisi jurnal pembelajaran di setiap pertemuan: **catatan materi yang telah diajarkan** dan **rencana pertemuan selanjutnya**, beserta tanggal, rentang Jam Pelajaran (JP), dan catatan opsional pertemuan.
   - Bersamaan dengan pengisian jurnal, asatidz mencatat absensi santri dengan metode ***Negative Attendance*** (semua santri aktif rombel default **Hadir**; hanya santri `sakit`, `izin`, `alpa`, atau `terlambat` yang dicatat sebagai pengecualian).
2. **Rekap Absensi per Bulan & per Semester**:
   - Asatidz, Wali Kelas, Mudir, dan Super Admin dapat memantau rekap absensi KBM per bulan maupun akumulasi satu semester (per mapel maupun gabungan seluruh mapel dalam satu rombel), serta riwayat jurnal pembelajaran.
3. **Konversi Otomatis Absensi KBM ke Rekap Absensi Raport (Aturan 6 JP/Hari, Ambang 4 JP)**:
   - Asumsi standar 1 hari KBM memiliki **6 JP**.
   - Jika dalam satu tanggal kalender akumulasi ketidakhadiran santri mencapai **$\ge 4$ JP**, maka santri dianggap **tidak masuk 1 hari** pada tanggal tersebut dan disinkronkan ke kolom `sakit`, `izin`, atau `tanpa_keterangan` pada tabel [`raports`](file:///D:/Project/mafatih/akademik/database/migrations/2026_12_11_100012_create_raports_table.php#L15-L20).
4. **Integrasi Lanjutan — Divisi Kesehatan (UKS / Kesehatan Ma'had)**:
   - **Alur Kesehatan → Asatidz**: Jika santri sedang berstatus sakit/dirawat oleh Divisi Kesehatan, sistem otomatis memberi notifikasi/penandaan di kelas yang sedang diampu asatidz dan menandai default status absensi santri tersebut sebagai `Sakit` (terverifikasi).
   - **Alur Asatidz → Divisi Kesehatan (Sakit Mendadak di Kelas)**: Jika santri sakit di tengah pelajaran (belum tercatat oleh Divisi Kesehatan) lalu asatidz mencatatnya sebagai `Sakit`, sistem mengirim laporan ke antrean pemeriksaan Divisi Kesehatan dengan status `pending`. Status `Sakit` resmi baru disahkan (*approved*) setelah Divisi Kesehatan memeriksa dan menyetujui bahwa santri benar-benar sakit.

---

## 2. Aturan Bisnis & Formula Perhitungan

### A. Aturan Jam Pelajaran (JP) & *Negative Attendance*
- Setiap pertemuan KBM mencatat:
  - `jam_ke_mulai` (`1..N`, mis. `1`) dan `jam_ke_selesai` (`1..N`, mis. `2`), sehingga `jumlah_jp = (jam_ke_selesai - jam_ke_mulai) + 1` (mis. `2 JP`).
  - Konfigurasi lembaga di [`pengaturan_lembagas`](file:///D:/Project/mafatih/akademik/database/migrations/2026_12_11_100001_create_pengaturan_lembagas_table.php#L13-L25) ditambah kolom fleksibel dengan default:
    - `jp_per_hari`: `6` JP
    - `ambang_jp_tidak_masuk`: `4` JP (minimal akumulasi JP tidak masuk dalam 1 hari agar dihitung absen 1 hari di raport)
    - `kbm_terlambat_dihitung_hadir`: `true` (status `terlambat` dicatat di metrik keterlambatan bulanan/semester, tetapi tidak mengurangi kehadiran harian raport)
- **Validasi Bentrok Slot JP**: Pada `(kelas_id, tanggal)`, sistem mencegah dua jurnal pertemuan aktif menumpuk pada slot `jam_ke` yang sama agar total JP harian tidak terhitung ganda (*double counting*).

### B. Formula Konversi Harian untuk Rekap Raport (6 JP/Hari → $\ge 4$ JP = 1 Hari Absen)
Untuk setiap santri pada suatu `kelas_id` & `semester_id`, seluruh entri `kbm_absensi_ketidakhadirans` dikelompokkan per `tanggal`:
1. Hitung JP absen efektif pada `tanggal` tersebut per kategori:
   - `jp_sakit`: jumlah `jumlah_jp` dari pertemuan di mana santri berstatus `sakit` dan `status_verifikasi_kesehatan === 'approved'` *(catatan: selama masih `pending`, tidak langsung disahkan sebelum diperiksa Divisi Kesehatan; lihat poin C)*.
   - `jp_izin`: jumlah `jumlah_jp` dari pertemuan di mana santri berstatus `izin`.
   - `jp_alpa`: jumlah `jumlah_jp` dari pertemuan di mana santri berstatus `alpa`.
   - *(Opsional jika `kbm_terlambat_dihitung_hadir = false`)*: `jp_terlambat` ikut dihitung ke `jp_alpa`/ketidakhadiran; default `true` sehingga tidak dihitung absen harian.
2. Hitung `total_jp_tidak_masuk = jp_sakit + jp_izin + jp_alpa`.
3. **Evaluasi Ambang Harian**:
   - Jika `total_jp_tidak_masuk < ambang_jp_tidak_masuk` (mis. hanya absen 2 JP atau 3 JP dari 6 JP dalam sehari): santri **tetap dianggap masuk** pada hari tersebut di rekap harian raport (tetap tercatat di rekap JP per mapel).
   - Jika `total_jp_tidak_masuk >= ambang_jp_tidak_masuk` (mis. $\ge 4$ JP): hari tersebut dihitung sebagai **1 hari tidak masuk**.
4. **Penentuan Kategori Hari (`sakit` vs `izin` vs `tanpa_keterangan`) jika Campuran dalam 1 Hari**:
   - Dipilih kategori dengan **akumulasi JP terbanyak** pada tanggal tersebut (mis. 4 JP `sakit` + 2 JP `izin` → hari dihitung `Sakit`).
   - Jika terjadi seri (mis. 2 JP `sakit` + 2 JP `izin`, atau 2 JP `izin` + 2 JP `alpa`), diterapkan urutan prioritas yang konsisten: **`sakit` > `izin` > `alpa`** *(atau dapat disesuaikan saat evaluasi plan)*.
5. **Sinkronisasi ke Raport**:
   - Di halaman Rekap KBM maupun di [`/rapor/absensi`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/AbsensiPrestasiController.php), Wali Kelas / Super Admin dapat melihat pratinjau kalkulasi (`Sakit`, `Izin`, `Tanpa Keterangan` dalam satuan hari) dan menekan tombol **"Sinkronkan ke Absensi Raport"** (memperbarui `raports.sakit`, `raports.izin`, `raports.tanpa_keterangan` untuk raport berstatus `draft` pada semester yang tidak terkunci).
   - Kolom absensi di [`/rapor/absensi`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/AbsensiPrestasiController.php) tetap dapat diedit/disesuaikan secara manual atau diimpor via Excel bila dibutuhkan penyesuaian akhir oleh wali kelas.

### C. Alur Dua Arah Divisi Kesehatan
1. **Sakit Tercatat Oleh Divisi Kesehatan (`sumber = 'divisi_kesehatan'`, `status_verifikasi = 'approved'`)**:
   - Petugas Divisi Kesehatan mencatat santri yang sedang dirawat di UKS / istirahat asrama / pulang sakit beserta `tanggal_mulai` dan `tanggal_selesai` (nullable jika masih dirawat).
   - Saat Asatidz membuka form Jurnal & Absensi pada tanggal yang masuk rentang perawatan:
     - Sistem menampilkan **panel peringatan/informasi otomatis** di atas daftar santri (*"Santri berikut tercatat sedang sakit/dirawat oleh Divisi Kesehatan"*).
     - Baris santri otomatis diberi lencana status kesehatan (mis. `Dirawat UKS` / `Istirahat Sakit`) dan status absensinya otomatis terisi awal sebagai **`Sakit`** (`approved`).
     - Jika santri ternyata sudah masuk ke kelas, asatidz tetap dapat mengubahnya menjadi `Hadir`.
2. **Sakit Mendadak di Tengah Pelajaran (`sumber = 'laporan_kelas'`, `status_verifikasi = 'pending'`)**:
   - Jika santri **belum** tercatat sakit di Divisi Kesehatan pada `tanggal` tersebut, lalu Asatidz mencatat santri sebagai **`Sakit`**:
     - Entri ketidakhadiran disimpan dengan `status = 'sakit'` dan `status_verifikasi_kesehatan = 'pending'`.
     - Sistem otomatis membuat tiket/catatan pemeriksaan di Divisi Kesehatan (`kesehatan_perawatans` dengan `sumber = 'laporan_kelas'`, `status_verifikasi = 'pending'`, merujuk ke `kbm_jurnal_pertemuan_id` & `dilaporkan_oleh`).
     - Pada hari yang sama, guru di jam pelajaran berikutnya melihat lencana `"Dilaporkan sakit — menunggu pemeriksaan UKS"` agar tidak terjadi duplikasi tiket pada hari yang sama.
   - **Tindakan Verifikasi Divisi Kesehatan**:
     - **Approve (Benar-benar Sakit)**: `status_verifikasi = 'approved'`, jenis perawatan ditetapkan (`dirawat_uks`, `istirahat_asrama`, `pulang_sakit`), dan seluruh entri absensi `pending` milik santri pada rentang tanggal tersebut otomatis berubah menjadi `approved` (sah masuk hitungan `Sakit`). Guru jam berikutnya otomatis mendapat notifikasi santri sedang dirawat.
     - **Reject (Tidak Terbukti Sakit / Kembali ke Kelas)**: `status_verifikasi = 'rejected'` dengan `catatan_verifikasi` dan pilihan tindak lanjut status absensi pada pertemuan pelapor: **`hadir`** (dikembalikan ke kelas), **`izin`**, atau **`alpa`** (jika bolos dengan alasan sakit tidak benar). Entri absensi `pending` otomatis diperbarui sesuai keputusan Divisi Kesehatan.

---

## 3. Rancangan Skema Database (Migrasi Baru)

### A. Penambahan Pengaturan KBM pada `pengaturan_lembagas`
- `jp_per_hari` (`unsignedTinyInteger`, default `6`)
- `ambang_jp_tidak_masuk` (`unsignedTinyInteger`, default `4`)
- `kbm_terlambat_dihitung_hadir` (`boolean`, default `true`)

### B. Tabel 1: `kbm_jurnal_pertemuans` (Header Jurnal + Ringkasan *Negative Attendance*)
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `semester_id` | `foreignId -> semesters` | `cascadeOnDelete` |
| `kelas_id` | `foreignId -> kelas` | `cascadeOnDelete` |
| `kelas_mata_pelajaran_id` | `foreignId -> kelas_mata_pelajarans` | `cascadeOnDelete` |
| `guru_id` | `foreignId -> users` | Pengisi jurnal/pengajar pertemuan (`nullOnDelete`) |
| `tanggal` | `date` | Tanggal pertemuan |
| `pertemuan_ke` | `unsignedSmallInteger` | Nomor urut pertemuan pada mapel & kelas terkait |
| `jam_ke_mulai` | `unsignedTinyInteger` | Jam pelajaran mulai (`1..12`) |
| `jam_ke_selesai` | `unsignedTinyInteger` | Jam pelajaran selesai (`>= jam_ke_mulai`) |
| `jumlah_jp` | `unsignedTinyInteger` | Selisih JP terhitung (`jam_ke_selesai - jam_ke_mulai + 1`) |
| `status_pertemuan` | `string(20)` | `terlaksana`, `diganti`, `kosong` (default `terlaksana`) |
| `materi_diajarkan` | `text` | Catatan materi yang telah diajarkan |
| `rencana_pertemuan_berikutnya` | `text nullable` | Rencana materi/aktivitas pertemuan selanjutnya |
| `catatan_kbm` | `text nullable` | Catatan tambahan suasana kelas/kendala |
| `total_santri_aktif` | `unsignedSmallInteger` | Snapshot jumlah santri aktif |
| `jumlah_hadir` | `unsignedSmallInteger` | Snapshot hadir |
| `jumlah_tidak_hadir` | `unsignedSmallInteger` | Snapshot tidak hadir (`S + I + A` sesuai aturan) |
| `jumlah_terlambat` | `unsignedSmallInteger` | Snapshot terlambat |
| `updated_by` | `foreignId -> users nullable` | Audit pengubah terakhir |
| `timestamps` | | |
- **Indeks**:
  - Index `(semester_id, kelas_id, tanggal)` untuk agregasi cepat aturan 6 JP/hari.
  - Index `(kelas_mata_pelajaran_id, tanggal)` untuk daftar jurnal per mapel.

### C. Tabel 2: `kbm_absensi_ketidakhadirans` (Detail Pengecualian *Negative Attendance*)
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `kbm_jurnal_pertemuan_id` | `foreignId -> kbm_jurnal_pertemuans` | `cascadeOnDelete` |
| `santri_id` | `foreignId -> santris` | `cascadeOnDelete` |
| `status` | `string(20)` | `sakit`, `izin`, `alpa`, `terlambat` |
| `status_verifikasi_kesehatan` | `string(20) nullable` | Khusus jika `status = sakit`: `approved`, `pending`, `rejected` |
| `kesehatan_perawatan_id` | `foreignId -> kesehatan_perawatans nullable` | `nullOnDelete` |
| `keterangan` | `string(255) nullable` | Alasan/keluhan santri |
| `updated_by` | `foreignId -> users nullable` | `nullOnDelete` |
| `timestamps` | | |
- **Unique & Indeks**:
  - Unique `(kbm_jurnal_pertemuan_id, santri_id)`
  - Index `(santri_id, status)`
  - Index `(status_verifikasi_kesehatan)`

### D. Tabel 3: `kesehatan_perawatans` (Catatan Sakit/Perawatan & Antrean Verifikasi UKS)
| Kolom | Tipe | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `semester_id` | `foreignId -> semesters` | `cascadeOnDelete` |
| `santri_id` | `foreignId -> santris` | `cascadeOnDelete` |
| `tanggal_mulai` | `date` | Tanggal mulai sakit/dirawat |
| `tanggal_selesai` | `date nullable` | Tanggal sembuh/keluar perawatan (`null` = masih berlangsung) |
| `status_perawatan` | `string(30)` | `dirawat_uks`, `istirahat_asrama`, `pulang_sakit`, `sembuh` |
| `keluhan_awal` | `string(255) nullable` | Keluhan yang dicatat asatidz atau petugas UKS |
| `tindakan_medis` | `text nullable` | Catatan pemeriksaan/penanganan Divisi Kesehatan |
| `sumber` | `string(30)` | `divisi_kesehatan`, `laporan_kelas` |
| `status_verifikasi` | `string(20)` | `approved`, `pending`, `rejected` |
| `tindak_lanjut_ditolak` | `string(20) nullable` | Jika `rejected`: `hadir`, `izin`, `alpa` |
| `kbm_jurnal_pertemuan_id` | `foreignId -> kbm_jurnal_pertemuans nullable` | Pertemuan pemicu bila `laporan_kelas` (`nullOnDelete`) |
| `dilaporkan_oleh` | `foreignId -> users nullable` | Guru pelapor / pencatat awal (`nullOnDelete`) |
| `diverifikasi_oleh` | `foreignId -> users nullable` | Petugas Divisi Kesehatan (`nullOnDelete`) |
| `verified_at` | `timestamp nullable` | Waktu verifikasi |
| `catatan_verifikasi` | `string(255) nullable` | Alasan persetujuan/penolakan |
| `timestamps` | | |
- **Indeks**:
  - Index `(santri_id, status_verifikasi, tanggal_mulai, tanggal_selesai)` untuk pengecekan cepat santri sakit aktif pada tanggal pertemuan.
  - Index `(status_verifikasi, tanggal_mulai)` untuk antrean Divisi Kesehatan.

---

## 4. Peran, Hak Akses (RBAC), & Navigasi

### A. Penambahan di [`PermissionCatalog.php`](file:///D:/Project/mafatih/akademik/app/Support/PermissionCatalog.php)
1. **Grup `Akademik & E-Rapor`** (atau subgrup operasional KBM):
   - `kbm.jurnal` — *Jurnal Pembelajaran & Absensi KBM*: mengisi jurnal materi, rencana pertemuan berikutnya, dan absensi pertemuan mapel yang diampu.
   - `kbm.rekap` — *Rekap Absensi KBM & Sinkron Raport*: melihat rekap absensi KBM bulanan/semester dan menyinkronkan ke raport.
2. **Grup `Manajemen Pesantren` / `Divisi Kesehatan`**:
   - `kesehatan.view` — *Lihat Status Kesehatan Santri*: melihat daftar santri yang sedang sakit/dirawat.
   - `kesehatan.manage` — *Kelola Divisi Kesehatan & Verifikasi*: mencatat santri sakit/dirawat serta menyetujui/menolak laporan sakit dari kelas.
3. **Pemetaan Peran Default**:
   - `super_admin`: semua izin.
   - `ustadz`: tambah `kbm.jurnal`, `kbm.rekap`.
   - `wali_kelas`: tambah `kbm.jurnal`, `kbm.rekap`.
   - `mudir`: tambah `kbm.rekap`, `kesehatan.view` *(dan jika Mudir merangkap sebagai pengampu mapel di `kelas_mata_pelajarans`, [`User::mergeContextualAssignmentPermissions()`](file:///D:/Project/mafatih/akademik/app/Models/User.php#L168-L202) otomatis menyertakan `kbm.jurnal`!)*.
   - **Jabatan & Peran Baru `kesehatan`** (*Divisi Kesehatan / UKS*): `dashboard.view`, `santri.view`, `kesehatan.view`, `kesehatan.manage`.
4. **Migrasi Sinkronisasi Role & Jabatan**:
   - Tambah migrasi aman untuk menyisipkan `kbm.jurnal`/`kbm.rekap` ke role sistem (`ustadz`, `wali_kelas`, `mudir`) dan membuat role/jabatan `kesehatan`.

### B. Menu Sidebar ([`ZenithShell.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Components/ZenithShell.jsx))
- Di grup **`Akademik & E-Rapor`**:
  - `Jurnal & Absensi KBM` (`/kbm/jurnal`, izin: `kbm.jurnal`)
  - `Rekap Absensi KBM` (`/kbm/rekap`, izin: `kbm.rekap`)
- Di grup **`Manajemen Pesantren`**:
  - `Unit Kesehatan (UKS)` (`/kesehatan`, izin: `kesehatan.view`, `kesehatan.manage`) — tidak lagi berstatus *planned*, menjadi modul aktif!

---

## 5. Rancangan Backend (Models, Enums, Services, Controllers, Routes)

1. **Enums** (`app/Enums/Kbm/` & `app/Enums/Kesehatan/`):
   - `StatusAbsensiKbm`: `sakit`, `izin`, `alpa`, `terlambat`
   - `StatusPertemuanKbm`: `terlaksana`, `diganti`, `kosong`
   - `StatusPerawatanKesehatan`: `dirawat_uks`, `istirahat_asrama`, `pulang_sakit`, `sembuh`
   - `StatusVerifikasiKesehatan`: `approved`, `pending`, `rejected`
2. **Models**:
   - `KbmJurnalPertemuan`
   - `KbmAbsensiKetidakhadiran`
   - `KesehatanPerawatan`
   - Relasi tambahan pada `Santri`, `Kelas`, `KelasMataPelajaran`, `Semester`, `User`.
3. **Services**:
   - `App\Services\Kbm\KbmAbsensiService`:
     - `resolveActiveHealthAlertsForKelas(Kelas $kelas, string $tanggal)`: mengambil status sakit `approved` maupun `pending` untuk santri di kelas pada tanggal terkait.
     - `recordJurnalAndAbsensi(...)`: validasi bentrok slot JP pada `(kelas_id, tanggal)`, simpan `kbm_jurnal_pertemuans` + pengecualian *negative attendance*, serta otomatis membuat/menautkan `kesehatan_perawatans` (`pending`) bila ada santri baru ditandai `sakit` yang belum tercatat di Divisi Kesehatan.
     - `buildMonthlyAndSemesterRecap(...)`: menghasilkan:
       1) **Rekap per Pertemuan / Jurnal** (materi diajarkan & rencana berikutnya)
       2) **Rekap per Santri** (Total Pertemuan, Total JP, Hadir JP, Sakit JP, Izin JP, Alpa JP, Terlambat, `% Hadir`, plus status pending kesehatan)
       3) **Rekap Konversi Harian Raport** (berdasarkan aturan `jp_per_hari = 6` dan `ambang_jp_tidak_masuk = 4`, beserta rincian tanggal mana saja yang terhitung tidak masuk)
     - `syncToRaport(Kelas $kelas, Semester $semester, int $actorId)`: menghitung akumulasi satu semester penuh per tanggal dan memperbarui `raports.sakit`, `raports.izin`, `raports.tanpa_keterangan` untuk raport berstatus `draft`.
   - `App\Services\Kesehatan\KesehatanService`:
     - `createDirectRecord(...)`: pencatatan santri sakit langsung oleh Divisi Kesehatan (`approved`), sekaligus menaikkan status entri absensi `pending` di tanggal terkait menjadi `approved`.
     - `verifyClassReport(...)`: menyetujui (`approved`) atau menolak (`rejected` + konversi status `hadir`/`izin`/`alpa` pada `kbm_absensi_ketidakhadirans` serta recalculation counter header `kbm_jurnal_pertemuans`).
     - `markRecovered(...)`: menandai santri sembuh (`status_perawatan = 'sembuh'`, `tanggal_selesai`) sehingga hari berikutnya tidak lagi otomatis ditandai sakit di kelas.
4. **Controllers & Routes** (`routes/web.php`):
   - `KbmJurnalController` (`/kbm/jurnal`):
     - `GET /kbm/jurnal` (`index` — pilih semester, kelas, mapel, tanggal, daftar riwayat jurnal & form input jurnal + absensi negative attendance dengan notifikasi kesehatan)
     - `POST /kbm/jurnal` (`store` — simpan jurnal pertemuan baru + absensi)
     - `PUT /kbm/jurnal/{jurnal}` (`update` — ubah jurnal pertemuan & absensi yang dibuat)
     - `DELETE /kbm/jurnal/{jurnal}` (`destroy` — hapus pertemuan bila salah input; otomatis bersihkan tiket kesehatan pending yang hanya terikat ke pertemuan ini)
   - `KbmRekapAbsensiController` (`/kbm/rekap`):
     - `GET /kbm/rekap` (`index` — filter semester, mode `bulanan`/`semester`, bulan, kelas, mapel; tampilkan tabel rekap JP, pratinjau konversi hari raport $\ge 4$ JP, dan riwayat materi jurnal)
     - `POST /kbm/rekap/{kelas}/sync-raport` (`syncRaport` — hanya Wali Kelas rombel atau Super Admin, jika semester tidak terkunci)
     - `GET /kbm/rekap/export` (`exportExcel` — opsional ekspor rekap bulanan/semester & daftar jurnal ke `.xlsx`)
   - `KesehatanController` (`/kesehatan`):
     - `GET /kesehatan` (`index` — tab Antrean Laporan Sakit dari Kelas [`pending`], Daftar Santri Sedang Dirawat [`approved` & aktif], serta Riwayat/Sembuh)
     - `POST /kesehatan` (`store` — catat santri sakit/dirawat langsung oleh Divisi Kesehatan)
     - `PATCH /kesehatan/{perawatan}/verify` (`verify` — Approve atau Reject laporan sakit dari kelas)
     - `PATCH /kesehatan/{perawatan}/sembuh` (`markRecovered` — tandai santri sudah sembuh/kembali ke kelas)
   - Pembaruan minor pada `KurikulumController::updateLembaga` & `Master/Kurikulum/Index.jsx`:
     - Tambahkan field konfigurasi `jp_per_hari` (default `6`), `ambang_jp_tidak_masuk` (default `4`), dan `kbm_terlambat_dihitung_hadir` pada pengaturan lembaga agar aturan raport transparan & bisa disesuaikan tanpa ubah kode.
   - Pembaruan minor pada `AbsensiPrestasiController::index()` & `Rapor/Absensi/Index.jsx`:
     - Tampilkan ringkasan perbandingan / tombol **"Tarik Rekap dari Jurnal KBM"** langsung dari halaman Absensi & Prestasi Raport agar alur wali kelas menyatu.

---

## 6. Rancangan Antarmuka (Zenith UI)

### A. Halaman `/kbm/jurnal` (`resources/js/Pages/Kbm/Jurnal/Index.jsx`)
1. **Header & Filter Bar**: Pilih `Semester`, `Rombel / Kelas`, dan `Mata Pelajaran` (otomatis terfilter sesuai mapel ampu bagi ustadz/mudir pengampu; lengkap bagi super admin/wali kelas).
2. **Panel Input Jurnal Pertemuan & Absensi**:
   - Input `Tanggal`, `Pertemuan Ke-`, `Jam Pelajaran Mulai` – `Selesai` (menampilkan badge otomatis e.g. `2 JP`), `Status Pertemuan` (`Terlaksana`/`Diganti`/`Kosong`).
   - Textarea **`Materi yang Telah Diajarkan`** (wajib) dan **`Rencana Pertemuan Selanjutnya`**, plus `Catatan Tambahan`.
   - **Banner Otomatis Divisi Kesehatan** (muncul otomatis jika ada santri di kelas tersebut yang sedang berstatus sakit/dirawat pada tanggal terpilih): menampilkan nama santri, status perawatan UKS, dan penandaan otomatis.
   - **Tabel/Kartu Roster *Negative Attendance***:
     - Tombol cepat `"Semua Hadir"`, kolom cari santri, badge counter live (`Hadir`, `Sakit`, `Izin`, `Alpa`, `Terlambat`).
     - Setiap baris menampilkan pilihan segmented pill status (`Hadir` default aktif, `Sakit`, `Izin`, `Alpa`, `Terlambat`) + input keterangan singkat (muncul saat status $\neq$ `Hadir`) + badge status kesehatan (`Terverifikasi UKS` / `Menunggu UKS` / `Ditolak UKS`).
3. **Daftar Riwayat Jurnal Pertemuan Terbaru** di sisi/bawah: menampilkan tanggal, JP, materi yang diajarkan, rencana pertemuan berikutnya, ringkasan hadir/tidak hadir, serta tombol `Edit` / `Hapus`.

### B. Halaman `/kbm/rekap` (`resources/js/Pages/Kbm/Rekap/Index.jsx`)
1. **Mode Filter**: Pilih `Semester`, Mode Rekap (`Per Bulan` atau `Satu Semester`), `Bulan` (jika mode bulanan), `Kelas`, dan `Mata Pelajaran` (`Semua Mapel Kelas` untuk rekap harian raport, atau pilih mapel spesifik).
2. **KPI Ringkas**: Total Pertemuan, Total JP Terlaksana, Rata-rata Kehadiran (%), dan Santri dengan Absen Raport ($\ge 4$ JP/hari).
3. **Tab 1 — Rekap Kehadiran Santri**:
   - Menampilkan per santri: `Hadir (JP)`, `Sakit (JP)`, `Izin (JP)`, `Alpa (JP)`, `Terlambat`, `% Kehadiran`, dan **Estimasi Hari Absen Raport** (`Sakit / Izin / Tanpa Keterangan` hasil aturan $\ge 4$ JP dari 6 JP/hari, termasuk badge indikator bila masih ada tiket `pending` UKS).
   - Tombol **"Sinkronkan ke Absensi Raport"** (khusus Wali Kelas rombel & Super Admin) + **"Ekspor Excel"**.
4. **Tab 2 — Rekap Jurnal Pembelajaran**:
   - Tabel historis materi yang telah diajarkan & rencana pertemuan selanjutnya per mapel/tanggal untuk supervisi Mudir, Wali Kelas, dan arsip Asatidz.

### C. Halaman `/kesehatan` (`resources/js/Pages/Kesehatan/Index.jsx`)
1. **Tab 1 — Antrean Laporan Kelas (`Pending`)**:
   - Kartu/tabel santri yang dilaporkan `Sakit` oleh asatidz saat KBM berlangsung: nama santri, kelas, mapel, jam ke-, guru pelapor, keluhan awal.
   - Aksi cepat:
     - **Setujui Sakit (*Approve*)** → pilih `Status Perawatan` (`Dirawat di UKS` / `Istirahat Asrama` / `Pulang Sakit`), opsional tanggal selesai & catatan tindakan medis.
     - **Tolak (*Reject*)** → pilih konversi absensi di kelas pelapor (`Kembalikan Hadir` / `Ubah ke Izin` / `Ubah ke Alpa`) + alasan penolakan.
2. **Tab 2 — Santri Sedang Sakit / Dirawat (`Aktif Approved`)**:
   - Daftar santri yang saat ini berstatus sakit aktif (otomatis terbaca di seluruh jadwal KBM asatidz) + tombol **"Catat Santri Sakit"** dan **"Tandai Sembuh"**.
3. **Tab 3 — Riwayat Pemeriksaan & Perawatan**:
   - Log historis seluruh kasus sakit/perawatan per semester.

---

## 7. Pembagian Fase Eksekusi (Disarankan)

Agar implementasi rapi, mudah diuji, dan minim risiko regresi:
- **Fase A — Fondasi Database, Enum, RBAC, & Konfigurasi JP**:
  - Migrasi `pengaturan_lembagas` (kolom JP), `kbm_jurnal_pertemuans`, `kbm_absensi_ketidakhadirans`, `kesehatan_perawatans`, penambahan izin & role `kesehatan` di `PermissionCatalog` + migrasi sinkronisasi role/jabatan.
- **Fase B — Layanan Inti & Modul Divisi Kesehatan (`/kesehatan`)**:
  - `KesehatanService`, `KesehatanController`, dan UI `Kesehatan/Index.jsx` (catat langsung, antrean pending dari kelas, approve/reject, tandai sembuh).
- **Fase C — Modul Jurnal Pembelajaran & Absensi *Negative Attendance* (`/kbm/jurnal`)**:
  - `KbmAbsensiService` (pencatatan jurnal + negative attendance + integrasi dua arah Kesehatan), `KbmJurnalController`, dan UI `Kbm/Jurnal/Index.jsx`.
- **Fase D — Rekap Bulanan/Semester & Konversi Raport 6 JP/Hari (`/kbm/rekap` & `/rapor/absensi`)**:
  - `KbmRekapAbsensiController`, kalkulasi aturan $\ge 4$ JP per hari, sinkronisasi ke `raports`, integrasi tombol tarik rekap di `/rapor/absensi`, dan UI `Kbm/Rekap/Index.jsx` (+ ekspor Excel).
- **Fase E — Pengujian Otomatis & Verifikasi**:
  - Unit test kalkulasi konversi 6 JP / $\ge 4$ JP hari absen & aturan tie-breaker.
  - Feature test penuh: RBAC asatidz/mudir-pengampu/wali kelas/divisi kesehatan, negative attendance, bentrok slot JP, notifikasi otomatis sakit dari UKS ke kelas, pelaporan sakit mendadak (`pending` → `approved` / `rejected`), rekap bulanan/semester, dan sinkronisasi ke `raports`.

---

## 8. Poin Evaluasi untuk Pengguna (Mohon Konfirmasi Sebelum Implementasi)

Sebelum mulai menulis kode, mohon konfirmasi beberapa detail aturan bisnis berikut:
1. **Kategori Hari Absen Campuran dalam 1 Hari (mis. 2 JP Sakit + 2 JP Izin = 4 JP)**:
   - Rencana di atas memakai aturan **jumlah JP terbanyak** pada hari tersebut; jika jumlah JP seri (mis. 2 JP Sakit + 2 JP Alpa), urutan prioritasnya: `Sakit > Izin > Alpa`. Apakah urutan prioritas ini sudah sesuai?
2. **Keputusan Jika Divisi Kesehatan Menolak (*Reject*) Laporan Sakit dari Kelas**:
   - Rencana menyediakan pilihan bagi petugas kesehatan saat menolak: mengubah status pertemuan pelapor menjadi **`Hadir`** (jika santri hanya kelelahan ringan lalu kembali ke kelas), **`Izin`**, atau **`Alpa`** (jika bolos tanpa sakit). Apakah opsi fleksibel ini sesuai, atau harus langsung otomatis menjadi status tertentu (misal `Alpa`)?
3. **Rentang Jam Pelajaran (JP) per Pertemuan & Keterlambatan**:
   - Apakah pengajar memilih rentang **`Jam Ke-` (mis. JP 1–2)** dalam 1 hari (default maks `6` JP, atau bisa melebihi 6 bila ada jam tambahan), dan apakah status **`Terlambat`** ikut dihitung sebagai `Hadir` (tidak menambah JP absen raport) seperti pada modul Tahfidz?
4. **Cakupan Eksekusi**:
   - Apakah langsung diimplementasikan **keseluruhan Fase A–E sekaligus** (termasuk UI modul Divisi Kesehatan `/kesehatan`), atau hanya sampai kerangka/hook kesehatan terlebih dahulu?
