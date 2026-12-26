# Rencana Implementasi: Fitur Manajemen Kelas Massal (Tertaut Tahun Ajaran & Semester Aktif)

- **Tanggal**: 2026-12-26
- **Proyek**: `D:\Project\mafatih\akademik`
- **Status**: Selesai Diimplementasikan
- **Menggantikan**: `2026-12-26-perbaikan-kenaikan-kelas-dan-mapping-massal.md`

---

## 1. Tujuan & Perubahan Paradigma Fitur

Mengubah fitur **Kenaikan Kelas Massal** (`/kenaikan-kelas`) menjadi **Manajemen Kelas** (`/manajemen-kelas`) yang bertumpu pada **Tahun Ajaran & Semester Aktif**:
1. **Berbasis Tahun Ajaran Aktif**: Karena struktur `kelas` di database terikat pada `tahun_ajaran_id` (berlaku untuk Semester Ganjil & Genap dalam tahun ajaran tersebut), halaman **Manajemen Kelas** secara otomatis menautkan pengelolaannya ke **Tahun Ajaran Aktif** (dengan badge informasi Semester Aktif) serta tetap memberi pemilih Tahun Ajaran bila admin perlu meninjau/menyiapkan periode lain.
2. **Penempatan & Pengelolaan Anggota Kelas Massal**: Admin dapat memilih sebuah kelas pada tahun aktif lalu **memasukkan banyak santri sekaligus** (dari daftar santri tanpa kelas, mutasi/pindah dari kelas lain di tahun aktif, atau menarik dari kelas pada tahun ajaran sebelumnya) tanpa harus mengedit profil santri satu per satu.
3. **Peringatan & Migrasi Nilai Otomatis Saat Pindah Kelas di Semester Aktif**: Jika santri dipindahkan antar kelas pada **Tahun Ajaran yang sama** dan sudah memiliki nilai (`raport_nilais`) pada semester aktif berstatus `draft`:
   - Sistem **menampilkan peringatan** terlebih dahulu (nama santri, kelas asal, jumlah nilai mapel yang sudah ada, serta info kecocokan mapel).
   - Setelah admin menyetujui konfirmasi, sistem **otomatis memindahkan nilai mapel yang sama (`mata_pelajaran_id` cocok)** ke `kelas_mata_pelajaran` kelas tujuan beserta header `raports.kelas_id`-nya.
4. **Menghilangkan Error 500 `keputusan_naik`**: Menghapus query kolom non-eksisten `keputusan_naik` pada tabel `raports` yang sebelumnya menyebabkan `SQLSTATE[42S22]` pada MySQL.

---

## 2. Kebutuhan Sistem & Dependensi

- **Stack**: Laravel 13 (PHP 8.3), Inertia v3 + React, Tailwind CSS, PHPUnit.
- **Database**: Tidak membutuhkan migrasi tabel baru. Menggunakan tabel eksisting `tahun_ajarans`, `semesters`, `kelas`, `kelas_santris`, `kelas_mata_pelajarans`, `santris`, `raports`, dan `raport_nilais`.
- **Hak Akses**: Middleware `permission:kurikulum.manage` untuk semua endpoint `/manajemen-kelas/*` (dan kompatibilitas redirect `/kenaikan-kelas`).

---

## 3. Rancangan Teknis / Arsitektur & Struktur Berkas

### A. Backend (Service, Controller, & Routes)

1. **`app/Services/Master/AcademicTransitionService.php`**:
   - Pertahankan metode kloning periode/rombel yang sudah berjalan (`cloneMapelBetweenSemesters`, `cloneRombelAndMapelToTahunAjaran`).
   - Tambahkan metode terpusat pengelolaan anggota kelas massal:
     - **`previewAssignSantrisToKelas(Kelas $targetKelas, array $santriIds, ?Semester $activeSemester = null)`**:
       - Validasi gender (`L` Ikhwan / `P` Akhwat) dan identifikasi santri yang:
         1. Belum memiliki kelas aktif di `$targetKelas->tahun_ajaran_id`.
         2. Akan berpindah dari kelas lain di `$targetKelas->tahun_ajaran_id` yang sama (`status = 'mutasi'` pada kelas lama).
         3. Sudah memiliki `raports` pada semester aktif/terbuka di `$targetKelas->tahun_ajaran_id`:
            - Hitung jumlah baris `raport_nilais` yang sudah terisi nilainya (`nilai_akademik`, `nilai_pts`, `uh_1..uh_4`, `nilai_pas`, `nilai_remedial`, `predikat_minat`).
            - Deteksi apakah seluruh mapel bernilai tersebut memiliki pasangan `mata_pelajaran_id` di kelas tujuan (`matched_count`) dan apakah ada mapel bernilai yang belum di-plot di kelas tujuan (`unmatched_mapel_names`).
            - Tandai jika `raports.status !== 'draft'` (`final` / `published`), karena raport yang sudah final harus dibuka ke `draft` terlebih dahulu sebelum dipindahkan dalam semester berjalan.
     - **`assignSantrisToKelas(Kelas $targetKelas, array $santriIds, bool $confirmMigrateGrades = false, ?int $actingUserId = null)`** (dalam `DB::transaction`):
       - Validasi seluruh `santri_id` aktif dan sesuai `jenis_kelamin` kelas tujuan (`$targetKelas->jenis_kelamin ?? 'L'`).
       - Untuk setiap santri yang sebelumnya berstatus `aktif` di kelas lain **pada Tahun Ajaran yang sama**:
         - Jika pada semester terbuka (`is_locked = false`) di tahun ajaran tersebut santri memiliki `raports` dengan status `final` atau `published`, tolak pemindahan dengan pesan jelas (*"Raport [Nama] pada semester [Semester] berstatus Final/Published. Buka ke Draft terlebih dahulu di menu Cetak E-Rapor sebelum memindahkan kelas."*).
         - Jika memiliki nilai pada `raports` berstatus `draft` dan `$confirmMigrateGrades === false`, lempar `ValidationException` yang meminta konfirmasi persetujuan pemindahan nilai.
         - Jika `$confirmMigrateGrades === true` (atau belum punya nilai):
           - Migrasikan baris `raport_nilais` ke `kelas_mata_pelajaran_id` milik `$targetKelas` yang `mata_pelajaran_id`-nya cocok pada semester tersebut (jika sudah ada record target kosong, perbarui & bersihkan yang lama agar aman terhadap `unique(raport_id, kelas_mata_pelajaran_id)`).
           - Perbarui `raports.kelas_id = $targetKelas->id` dan `wali_kelas_nama_snapshot = $targetKelas->waliKelas?->nama_lengkap`.
           - Ubah status `kelas_santris` kelas lama pada tahun ajaran tersebut menjadi `'mutasi'`.
       - Jika santri berasal dari **Tahun Ajaran berbeda** (mis. baru masuk ke TA aktif dari kelas TA sebelumnya):
         - Ubah `kelas_santris` aktif pada TA sebelumnya menjadi `'naik_kelas'` (atau biarkan bila sudah non-aktif), sehingga arsip raport TA lama tetap utuh.
       - `updateOrCreate` `kelas_santris` pada `$targetKelas` dengan `status = 'aktif'`.
       - Perbarui profil santri: `jenjang_aktif = $targetKelas->jenjang`, `tingkat_kelas_aktif = $targetKelas->tingkat_kelas`, `status_santri = 'aktif'`.
       - Kembalikan ringkasan (`assigned_count`, `migrated_santri_count`, `migrated_nilai_count`, `unmatched_warnings`).
     - **`removeSantrisFromKelas(Kelas $kelas, array $santriIds, string $exitStatus = 'mutasi')`**:
       - Mengeluarkan banyak santri sekaligus dari `$kelas` (mengubah status `kelas_santris` menjadi `'mutasi'` atau `'lulus'`/`'pengabdian'` sesuai pilihan admin, serta memperbarui `status_santri` jika `lulus`/`pengabdian`).

2. **`app/Http/Controllers/Master/ManajemenKelasController.php`** *(menggantikan peran `KenaikanKelasController`)*:
   - **`index(Request $request)`**:
     - Secara default menautkan ke **Tahun Ajaran Aktif** (`tahun_ajarans.is_active = true` / tahun ajaran `Semester` aktif), namun tetap menerima `?tahun_ajaran_id=` bila admin memilih tahun lain (dan mengirim badge jelas apakah periode terpilih sedang **Aktif**).
     - Memilih kelas target pada tahun ajaran tersebut (`?kelas_id=`, default kelas pertama di TA terpilih).
     - Mengirimkan:
       - `tahunAjarans`, `selectedTa`, `activeSemester`, `kelasList` (dengan jumlah anggota aktif, wali kelas, jenjang, tingkat, jenis kelamin), `activeTargetKelas`.
       - **`currentMembers`**: anggota `aktif` pada `activeTargetKelas` beserta status raport semester aktifnya.
       - **`candidateSantris`**: daftar santri yang dapat dimasukkan ke `activeTargetKelas`, difilter berdasarkan:
         - `source`: `'unplaced'` (belum punya kelas aktif di TA terpilih — default bila ada santri tanpa kelas), `'kelas'` (anggota kelas tertentu pada TA terpilih maupun TA sebelumnya via `source_kelas_id`), atau `'all'` (semua santri aktif yang belum ada di kelas target).
         - `gender`: default mengikuti `activeTargetKelas.jenis_kelamin` (bisa diubah filter).
         - `q`: pencarian Nama / NIS / NISN.
         - Menyertakan metadata `current_kelas_nama`, `same_ta_transfer` (boolean), `active_nilai_count`, `active_raport_status`, `matched_mapel_count`, dan `unmatched_mapel_names` untuk setiap kandidat sehingga UI dapat langsung menampilkan lencana & peringatan sebelum konfirmasi.
       - Daftar `sourceKelasOptions` (kelas lain di TA terpilih + kelas dari TA lain untuk penarikan awal tahun).
   - **`assign(Request $request)`** (`POST /manajemen-kelas/assign`):
     - Validasi `target_kelas_id`, `santri_ids` (array `min:1`), `confirm_migrate_grades` (boolean).
     - Memanggil `AcademicTransitionService::assignSantrisToKelas()` dan mengembalikan flash message rinci (jumlah santri ditambahkan + jumlah nilai yang ikut dipindahkan).
   - **`remove(Request $request)`** (`POST /manajemen-kelas/remove`):
     - Validasi `kelas_id`, `santri_ids`, `status` (`mutasi` | `lulus` | `pengabdian`).
     - Memanggil `AcademicTransitionService::removeSantrisFromKelas()`.
   - Pertahankan alias/kompatibilitas sementara atau hapus `KenaikanKelasController` setelah test & route diarahkan bersih (saran: redirect `GET /kenaikan-kelas` → `/manajemen-kelas` di dalam middleware `permission:kurikulum.manage` agar bookmark lama & test proteksi RBAC tetap aman).

3. **`routes/web.php`**:
   - Daftarkan di bawah `permission:kurikulum.manage`:
     - `GET /manajemen-kelas` (`manajemen-kelas.index`)
     - `POST /manajemen-kelas/assign` (`manajemen-kelas.assign`)
     - `POST /manajemen-kelas/remove` (`manajemen-kelas.remove`)
     - `GET /kenaikan-kelas` → redirect ke `route('manajemen-kelas.index')`.

### B. Frontend (React + Inertia)

1. **`resources/js/Components/ZenithShell.jsx`**:
   - Ubah item menu `kenaikan-kelas` di grup `Master & Kurikulum` menjadi:
     - `id: 'manajemen-kelas'`, `label: 'Manajemen Kelas'`, `href: '/manajemen-kelas'`, `permissions: ['kurikulum.manage']`, `roles: ['super_admin']`.
2. **`resources/js/Pages/Master/ManajemenKelas/Index.jsx`**:
   - **Header & Bar Konteks Tahun Aktif**:
     - Menampilkan Tahun Ajaran terpilih dengan lencana hijau **"Tahun Aktif"** + info **Semester Aktif** (mis. `Ganjil · 2025 - 2026`).
     - Dropdown **Pilih Tahun Ajaran** (default Tahun Aktif) & dropdown **Pilih Kelas Tujuan** (dengan badge `Ikhwan`/`Akhwat`, wali kelas, & jumlah santri aktif saat ini).
     - Bila tahun terpilih belum memiliki kelas sama sekali, tampilkan banner ajakan buat kelas di `/rombel` atau tombol salin rombel dari tahun sebelumnya.
   - **Tampilan Split / 2 Bagian Terintegrasi (Responsif Desktop & Mobile)**:
     - **Bagian 1 — Masukkan Santri ke Kelas Secara Massal**:
       - Filter sumber: *Belum Punya Kelas di TA Ini*, *Pindah dari Kelas Lain (TA Ini / TA Lalu)*, *Semua Santri Aktif*.
       - Jika memilih *Pindah dari Kelas Lain*, muncul dropdown pilih Kelas Sumber (dikelompokkan berdasarkan Tahun Ajaran).
       - Pencarian cepat Nama/NIS + filter gender + checkbox *Pilih Semua* + tombol aksi **"+ Masukkan (N) Santri ke {Kelas}"**.
       - Tiap baris kandidat menampilkan nama, NIS, kelas asal saat ini (jika ada), serta lencana peringatan kuning/biru jika santri tersebut **sudah memiliki nilai draft** di semester aktif kelas asalnya.
     - **Modal Konfirmasi Peringatan Migrasi Nilai (`ModalDialog`)**:
       - Muncul otomatis saat salah satu santri terpilih terdeteksi **pindah dari kelas lain di Tahun Ajaran yang sama dan sudah punya nilai raport di semester aktif**.
       - Menampilkan daftar santri terdampak, jumlah nilai yang sudah terisi, daftar mapel yang cocok (`mata_pelajaran_id` sama → otomatis dipindahkan), dan peringatan bila ada mapel yang belum ada di kelas tujuan.
       - Jika ada santri yang raportnya sudah `final`/`published`, tampilkan peringatan jelas bahwa santri tersebut perlu dibuka ke `draft` dulu atau tidak diikutsertakan.
       - Tombol **"Setujui & Pindahkan Santri + Nilai"** mengirim `confirm_migrate_grades: true`.
     - **Bagian 2 — Anggota Kelas Saat Ini (`{activeTargetKelas.nama_kelas}`)**:
       - Daftar santri aktif di kelas terpilih + checkbox massal + pencarian.
       - Tombol aksi massal/baris untuk mengeluarkan/memutasi santri dari kelas (`Keluarkan (Mutasi)`), atau menandai `Lulus` / `Pengabdian (13)` bila kelas tingkat akhir.
3. **`resources/js/Pages/Master/Rombel/Index.jsx` & `resources/js/Pages/Master/Santri/Index.jsx`**:
   - Perbarui tombol header dari `Kenaikan Kelas Massal` / `Naik Kelas Massal` menjadi **Manajemen Kelas** (`/manajemen-kelas`).
   - Pada setiap baris/kartu kelas di `Rombel/Index.jsx`, tambahkan tombol cepat **"Kelola Santri"** yang membuka `/manajemen-kelas?tahun_ajaran_id={ta_id}&kelas_id={kelas_id}`.

### C. Pengujian (`tests/Feature/KurikulumTransitionAndKenaikanKelasTest.php` / `ManajemenKelasTest.php`)
- Uji membuka `/manajemen-kelas` otomatis tertaut ke **Tahun Ajaran Aktif** dan tidak memicu error `keputusan_naik` meskipun tabel `raports` sudah terisi data di MySQL/SQLite.
- Uji **memasukkan banyak santri sekaligus** (santri belum punya kelas) ke kelas di Tahun Ajaran Aktif (`kelas_santris` tercipta, `santris.jenjang_aktif` & `tingkat_kelas_aktif` sinkron).
- Uji **pindah kelas massal di Tahun Ajaran & Semester yang sama dengan nilai draft**:
  - Memastikan permintaan tanpa `confirm_migrate_grades = true` ditahan dengan peringatan validasi.
  - Memastikan dengan `confirm_migrate_grades = true`: `kelas_santris` lama menjadi `'mutasi'`, kelas baru `'aktif'`, `raports.kelas_id` berpindah ke kelas tujuan, dan `raport_nilais` pada `mata_pelajaran_id` yang cocok otomatis berpindah ke `kelas_mata_pelajaran_id` kelas tujuan dengan nilai tetap utuh.
- Uji penolakan bila `raports.status` sudah `'final'`/`'published'` atau beda gender Ikhwan/Akhwat.
- Uji menarik santri dari kelas Tahun Ajaran sebelumnya ke Tahun Ajaran Aktif baru (memastikan histori raport TA lama tetap terjaga di `RaportWorkspaceService`).
- Uji RBAC pada [`AuthAndRbacTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/AuthAndRbacTest.php) dan hapus/update referensi `KenaikanKelas` lama.

---

## 4. Tahapan Eksekusi Bertahap

- [x] **Fase 1 — Backend & Migrasi Logika ke Manajemen Kelas (`AcademicTransitionService`, `ManajemenKelasController`, `routes/web.php`)**
  - Implementasi preview/deteksi nilai aktif, `assignSantrisToKelas()` dengan migrasi nilai mapel yang cocok (`mata_pelajaran_id`), dan `removeSantrisFromKelas()`.
  - Hapus query `keputusan_naik` dan aktifkan rute `/manajemen-kelas/*` serta redirect `/kenaikan-kelas`.
- [x] **Fase 2 — Antarmuka Manajemen Kelas & Tautan Navigasi (`ZenithShell`, `ManajemenKelas/Index.jsx`, `Rombel/Index.jsx`, `Santri/Index.jsx`)**
  - Bangun halaman Manajemen Kelas tertaut Tahun Aktif (filter kandidat massal, anggota kelas saat ini, dan modal konfirmasi peringatan migrasi nilai).
  - Perbarui menu sidebar & tombol aksi di Rombel dan Data Santri.
- [x] **Fase 3 — Pengujian Otomatis, Formatting & Build Produksi**
  - Tambah & perbarui feature test untuk seluruh skenario manajemen kelas & migrasi nilai draft.
  - Jalankan `php vendor/bin/pint --dirty --format agent`, `npm run build`, dan `php artisan test --compact`.

---

## 5. Analisis Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Santri pindah kelas di semester aktif saat sudah ada nilai `raport_nilais`, tetapi ada 1 mapel di kelas asal yang belum di-plot di kelas tujuan | Nilai mapel yang belum di-plot tidak punya target `kelas_mata_pelajaran_id` | Tampilkan nama mapel yang tidak cocok pada modal peringatan sebelum eksekusi; hanya migrasikan mapel yang `mata_pelajaran_id`-nya cocok dan pertahankan baris yang tak cocok tanpa crash |
| Bentrok `unique(raport_id, kelas_mata_pelajaran_id)` saat migrasi nilai jika sudah ada record kosong di kelas tujuan | Query `SQLSTATE[23000]` duplicate entry | Cek eksistensi target `RaportNilai` terlebih dahulu di dalam `DB::transaction`; update baris target jika nilainya masih kosong atau pindahkan dengan aman |
| Nilai `jumlah_nilai`, `rata_rata_nilai`, dan `peringkat` di `raports` usang setelah pindah kelas | Peringkat kelas asal/tujuan sementara tidak akurat | Hitung ulang atau reset/sinkronkan ringkasan nilai raport pada kelas asal & kelas tujuan setelah migrasi selesai |
| Santri yang sudah difinalisasi/published raportnya dipindah paksa di semester aktif | Inkonsistensi dokumen resmi Portal Wali | Tolak pemindahan dalam semester aktif jika `raports.status` adalah `final` atau `published` hingga admin membukanya ke `draft` |
