# Rencana Perbaikan Fitur — Transisi Semester Genap & Kenaikan Kelas Massal

> **Tanggal**: 20 Desember 2026  
> **Status**: **Usulan Plan (Menunggu Persetujuan)**  
> **Cakupan**: Modul Kurikulum & Rombel (`KurikulumController`), Data Santri (`SantriController`), Workspace E-Rapor (`RaportWorkspaceService`), serta UI `Kurikulum`, `Rombel`, dan `Santri`.

---

## 1. Analisis Kondisi Saat Ini (Root Cause)

### 1.1 Masalah 1: Aktivasi Semester Genap Memerlukan Plotting Mapel (dan Rombel) Ulang
Dari inspeksi skema database dan kode aktual:
- Tabel `kelas` berelasi ke `tahun_ajaran_id` ([2026_12_11_100004_create_kelas_table.php](file:///D:/Project/mafatih/akademik/database/migrations/2026_12_11_100004_create_kelas_table.php)), sehingga **rombel (`kelas`) dan anggota kelas (`kelas_santris`) sebenarnya sudah dipakai bersama** oleh Semester Ganjil dan Semester Genap dalam satu Tahun Ajaran yang sama.
- Namun tabel `kelas_mata_pelajarans` berelasi ke `semester_id` ([2026_12_11_100009_create_kelas_mata_pelajarans_table.php](file:///D:/Project/mafatih/akademik/database/migrations/2026_12_11_100009_create_kelas_mata_pelajarans_table.php)).
- Saat `KurikulumController::storePeriode()` atau `activateSemester()` ([KurikulumController.php](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/KurikulumController.php#L304-L350)) membuat/mengaktifkan Semester Genap (`kode_angka = 2`), sistem **tidak menyalin** `kelas_mata_pelajarans` dari Semester Ganjil (`kode_angka = 1`). Akibatnya seluruh kelas di Semester Genap berstatus `0 mapel`, sehingga admin terpaksa memilih ulang mapel, guru pengampu, KKM, bobot UH/PTS/PAS, dan urutan pada setiap kelas satu per satu.
- Selain itu:
  1. `KurikulumController::storeKelas()` hanya melakukan `syncMapelForKelasAndSemester()` ke 1 semester (`first()`), bukan otomatis mengikuti seluruh semester aktif/terbuka di Tahun Ajaran berjalan.
  2. Ketika memasuki **Tahun Ajaran baru** (misalnya dari `2025 - 2026` ke `2026 - 2027`), belum ada fitur salin/kloning struktur rombel dan plotting mapel dari Tahun Ajaran sebelumnya, sehingga seluruh kelas dan mapel harus dibuat dari nol.

### 1.2 Masalah 2: Belum Ada Fitur Kenaikan Kelas Massal
- Tabel `kelas_santris` ([2026_12_11_100007_create_kelas_santris_table.php](file:///D:/Project/mafatih/akademik/database/migrations/2026_12_11_100007_create_kelas_santris_table.php)) sudah memiliki enum `status` (`aktif`, `naik_kelas`, `tinggal_kelas`, `lulus`, `mutasi`), dan `santris` menyimpan `jenjang_aktif` (`wustha` | `ulya` | `pengabdian`), `tingkat_kelas_aktif` (`7..13`), dan `status_santri`.
- Saat ini perpindahan kelas hanya tersedia per individu melalui modal edit di [SantriController.php](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/SantriController.php#L172-L209) (`assignToKelas`). Belum ada mekanisme massal untuk memindahkan 1 rombel sekaligus (naik kelas, tinggal kelas, lulus, atau pindah ke Pengabdian/Kelas 13).
- **Risiko Historis Leger/Raport yang Harus Dicegah**:
  - Di seluruh sistem (`SantriController`, `RaportWorkspaceService`, `PortalWali`), keanggotaan kelas aktif dibaca dengan `where('status', 'aktif')`.
  - Di `RaportWorkspaceService::ensureKelasRosterWithRaports()` ([RaportWorkspaceService.php](file:///D:/Project/mafatih/akademik/app/Services/Raport/RaportWorkspaceService.php#L125-L150)), roster kelas diambil dari `kelas_santris` dengan `status = 'aktif'`. Jika kelas lama diubah statusnya menjadi `'naik_kelas'` saat kenaikan kelas ke TA baru, membuka kembali Leger/Cetak TA lama yang sudah terkunci berisiko tidak menampilkan roster santri yang sudah naik kelas jika tidak memakai fallback histori `raports` pada `(semester_id, kelas_id)`.

---

## 2. Solusi & Desain Perbaikan

### Bagian A — Efisiensi Transisi Semester Genap & Tahun Ajaran Baru

#### A.1 Service Terpusat `AcademicTransitionService`
Buat service baru `app/Services/Master/AcademicTransitionService.php` untuk menangani 3 skenario secara idempoten (aman dipanggil berulang tanpa duplikasi) dalam `DB::transaction`:

1. **Auto-Clone Plotting Mapel Semester Ganjil → Genap (`cloneMapelToGenap`)**
   - **Pemicu otomatis**: Dipanggil saat `KurikulumController::activateSemester()` atau `storePeriode()` mengaktifkan/membuat Semester Genap (`kode_angka = 2`) dalam Tahun Ajaran yang memiliki Semester Ganjil (`kode_angka = 1`).
   - **Aturan penyalinan**:
     - Untuk setiap `kelas` di `tahun_ajaran_id` tersebut, cek apakah kelas sudah punya `kelas_mata_pelajarans` pada Semester Genap.
     - Jika **belum ada**, salin seluruh `kelas_mata_pelajarans` dari Semester Ganjil (`mata_pelajaran_id`, `guru_pengampu_id`, `kkm`, `bobot_uh`, `bobot_pts`, `bobot_pas`, `urutan`) dengan `status_input = 'belum_mulai'`, `submitted_at = null`, `submitted_by = null`.
     - Jika **sebagian sudah ada**, gunakan `firstOrCreate` berdasarkan `(kelas_id, semester_id, mata_pelajaran_id)` agar tidak menimpa mapel yang sudah sempat diedit di Semester Genap.
     - Catat jumlah kelas & mapel yang disalin pada pesan flash sukses (mis. *"Semester Genap aktif. 42 plotting mapel dari 6 kelas disalin otomatis dari Semester Ganjil."*).

2. **Tombol Aksi Manual "Salin Plotting dari Semester Lain" di Kurikulum**
   - Untuk kasus Semester Genap sudah telanjur dibuat/diaktifkan sebelum fitur ini ada, atau ada perubahan guru/mapel massal di Ganjil yang ingin disinkronkan ke Genap:
   - Tambahkan endpoint `POST /kurikulum/semester/{semester}/clone-mapel` (dengan parameter opsional `kelas_id` untuk 1 kelas atau `null` untuk semua kelas, serta `source_semester_id` default Semester Ganjil di TA yang sama / semester terakhir sebelumnya).
   - Mode sinkronisasi yang aman:
     - **Tambah yang belum ada** (default): hanya menambah mapel yang belum ada di semester target.
     - **Perbarui mapel yang belum dimulai (`belum_mulai`)**: memperbarui `guru_pengampu_id`, `kkm`, `bobot_*`, `urutan` hanya jika di semester target belum ada nilai (`raport_nilais` kosong) dan status masih `belum_mulai`.

3. **Kloning Struktur Rombel & Mapel ke Tahun Ajaran Baru (`cloneRombelFromTahunAjaran`)**
   - Untuk efisiensi saat memulai **Tahun Ajaran baru** (atau saat modal `+ Periode Baru` membuat TA baru):
   - Tambahkan opsi **"Salin Rombel & Plotting Mapel dari Tahun Ajaran Sebelumnya"** pada:
     - Modal `+ Periode Baru` di [Kurikulum/Index.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/Kurikulum/Index.jsx) (opsional via checkbox + dropdown TA sumber).
     - Tombol **"Salin Rombel TA Lalu"** di [Rombel/Index.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/Rombel/Index.jsx).
   - Aturan penyalinan:
     - Menyalin `kelas` (`jenjang`, `tingkat_kelas`, `nama_kelas`, `jenis_kelamin`, `wali_kelas_id`, `kkm_default`) ke TA tujuan (skip jika `nama_kelas` sudah ada di TA tujuan karena constraint `unique(tahun_ajaran_id, nama_kelas)`).
     - Menyalin plotting `kelas_mata_pelajarans` ke semester target di TA baru (`status_input = 'belum_mulai'`).
     - **Tidak** menyalin `kelas_santris` (anggota santri), karena penempatan santri ke TA baru diproses melalui fitur **Kenaikan Kelas Massal** (Bagian B).
   - Perbaiki juga `KurikulumController::storeKelas()`: saat `auto_sync_mapel` / `mata_pelajaran_ids` dicentang, sinkronkan ke **semester aktif** (atau semua semester yang belum dikunci di `tahun_ajaran_id` kelas tersebut).

---

### Bagian B — Fitur Kenaikan Kelas Massal (Bulk Promotion & Graduation)

#### B.1 Menjaga Histori Rombel TA Sebelumnya
Sebelum mengeksekusi kenaikan kelas massal, pastikan histori raport TA lama tetap utuh:
- Perbarui `RaportWorkspaceService::ensureKelasRosterWithRaports()` ([RaportWorkspaceService.php](file:///D:/Project/mafatih/akademik/app/Services/Raport/RaportWorkspaceService.php#L125-L165)):
  - Jika `$semester->is_locked` atau sudah terdapat record `raports` untuk `(semester_id, kelas_id)` dari santri yang status `kelas_santris`-nya kini `'naik_kelas'`/`'tinggal_kelas'`/`'lulus'`, gabungkan santri yang sudah memiliki `raports` pada `(semester_id, kelas_id)` tersebut ke dalam roster agar **Leger & Cetak Raport TA lama tetap menampilkan seluruh santri historis kelas itu** tanpa membuat draft raport baru untuk santri yang sudah tidak aktif di kelas tersebut.
  - Pastikan `resolveAccessibleKelas()` dan halaman Rapor tetap konsisten saat melihat periode lampau.

#### B.2 Endpoint & Validasi Kenaikan Kelas Massal
Tambahkan controller dedicated `app/Http/Controllers/Master/KenaikanKelasController.php` (atau method terstruktur di `Rombel`/baru) di bawah middleware `permission:kurikulum.manage` / `santri.manage`:

1. **`GET /kenaikan-kelas`** (`index`):
   - Parameter filter: `source_tahun_ajaran_id`, `source_kelas_id`, `target_tahun_ajaran_id`.
   - Mengirimkan:
     - Daftar Tahun Ajaran & daftar kelas pada TA sumber dan TA tujuan.
     - Daftar santri pada kelas sumber (`kelas_santris` berstatus `aktif`, plus ringkasan status raport semester terakhir di TA sumber sebagai referensi/indikator kelulusan atau ketuntasan bila ada).
     - Saran kelas tujuan otomatis (`autoSuggestedTargetKelasId`): mencocokkan kelas di TA tujuan dengan `tingkat_kelas + 1` (atau `10` jika dari `9` Wustha ke Ulya) dan `jenis_kelamin` yang sama.
2. **`POST /kenaikan-kelas/execute`** (`execute`):
   - Payload tervalidasi:
     - `source_kelas_id` (`exists:kelas,id`)
     - `target_tahun_ajaran_id` (`exists:tahun_ajarans,id`)
     - `items`: array per santri:
       - `santri_id` (`exists:santris,id`)
       - `aksi`: `naik_kelas` | `tinggal_kelas` | `lulus` | `pengabdian` | `lewati`
       - `target_kelas_id` (`nullable|exists:kelas,id` — wajib jika `aksi` adalah `naik_kelas` atau `tinggal_kelas`)
   - **Validasi Aturan Bisnis Ketat**:
     - `target_kelas_id` harus berada di `target_tahun_ajaran_id` dan tidak boleh sama dengan `source_kelas_id`.
     - Untuk `naik_kelas` / `tinggal_kelas`: validasi kecocokan `jenis_kelamin` santri dengan `target_kelas->jenis_kelamin` (Ikhwan vs Akhwat tidak boleh tercampur).
     - Cek santri belum punya keanggotaan `aktif` di kelas lain pada `target_tahun_ajaran_id` (atau bila sebelumnya sudah dipindah ke TA tujuan, berikan error yang jelas per nama santri agar tidak terjadi penempatan ganda).
   - **Eksekusi Atomik (`DB::transaction`)** per item:
     - `naik_kelas`:
       - `kelas_santris` lama (`kelas_id = source_kelas_id`) → `status = 'naik_kelas'`.
       - `kelas_santris` baru (`kelas_id = target_kelas_id`) → `updateOrCreate` dengan `status = 'aktif'`.
       - `santris` → update `jenjang_aktif = targetKelas.jenjang`, `tingkat_kelas_aktif = targetKelas.tingkat_kelas`, `status_santri = 'aktif'`.
     - `tinggal_kelas`:
       - `kelas_santris` lama (`kelas_id = source_kelas_id`) → `status = 'tinggal_kelas'`.
       - `kelas_santris` baru (`kelas_id = target_kelas_id`) → `updateOrCreate` dengan `status = 'aktif'`.
       - `santris` → update `jenjang_aktif = targetKelas.jenjang`, `tingkat_kelas_aktif = targetKelas.tingkat_kelas`, `status_santri = 'aktif'`.
     - `lulus`:
       - `kelas_santris` lama → `status = 'lulus'`.
       - `santris` → `status_santri = 'lulus'`.
     - `pengabdian` (khusus kelas 12 / akhir Ulya):
       - `kelas_santris` lama → `status = 'lulus'`.
       - `santris` → `jenjang_aktif = 'pengabdian'`, `tingkat_kelas_aktif = 13`, `status_santri = 'aktif'`.
     - `lewati`: tidak ada perubahan.

#### B.3 Desain UI Kenaikan Kelas Massal (`resources/js/Pages/Master/KenaikanKelas/Index.jsx`)
- **Akses Navigasi**:
  - Tambahkan tautan/tombol **"Kenaikan Kelas Massal"** di halaman [Rombel/Index.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/Rombel/Index.jsx) dan [Santri/Index.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/Santri/Index.jsx), serta item navigasi di `ZenithShell.jsx` pada grup `Master & Kurikulum`.
- **Alur Antarmuka Ringkas (1 Halaman Operasional)**:
  1. **Panel Konteks Atas**: Pilih `TA & Kelas Asal` → `TA Tujuan`. Jika TA tujuan belum punya rombel, tampilkan banner + tombol **"Salin Rombel dari TA Asal"** langsung di tempat.
  2. **Toolbar Aksi Massal**: Checkbox pilih semua + dropdown **"Terapkan ke Santri Terpilih"** (`Naik ke Kelas ...`, `Tinggal Kelas ke ...`, `Luluskan`, `Jadikan Pengabdian (13)`).
  3. **Tabel Santri Interaktif**:
     - Kolom: Checkbox, No, NIS, Nama Santri, Gender, Ringkasan Nilai/Status Raport TA Asal (jika ada), Dropdown Aksi per Santri, Dropdown Kelas Tujuan per Santri (dengan badge peringatan jika gender tidak cocok).
  4. **Modal Konfirmasi Ringkasan**: Menampilkan rekap jumlah (`X Naik Kelas`, `Y Tinggal Kelas`, `Z Lulus`, `W Pengabdian`, `K Dilewati`) sebelum commit ke server.

---

## 3. Daftar File yang Akan Dibuat / Diubah

| Komponen | File | Perubahan |
| :--- | :--- | :--- |
| Service Transisi | `app/Services/Master/AcademicTransitionService.php` *(baru)* | `cloneMapelBetweenSemesters`, `cloneRombelAndMapelToTahunAjaran`, `executeKenaikanKelas`. |
| Controller Kurikulum | [KurikulumController.php](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/KurikulumController.php) | Auto-clone mapel saat aktivasi/buat Semester Genap, endpoint `cloneMapel` & `cloneTahunAjaran`, opsi kloning di `storePeriode`, perbaiki `storeKelas` agar sync ke semester aktif/terbuka. |
| Controller Kenaikan Kelas | `app/Http/Controllers/Master/KenaikanKelasController.php` *(baru)* | Halaman `index` + eksekusi `execute` kenaikan kelas massal & salin rombel antar TA. |
| Workspace Raport | [RaportWorkspaceService.php](file:///D:/Project/mafatih/akademik/app/Services/Raport/RaportWorkspaceService.php) | Pertahankan roster historis raport TA lama saat santri sudah berstatus `naik_kelas`/`tinggal_kelas`/`lulus`. |
| Routes | [web.php](file:///D:/Project/mafatih/akademik/routes/web.php) | Route `clone-mapel`, `clone-rombel`, serta `GET /kenaikan-kelas` dan `POST /kenaikan-kelas/execute`. |
| UI Kurikulum & Rombel | [Kurikulum/Index.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/Kurikulum/Index.jsx), [Rombel/Index.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/Rombel/Index.jsx), [Santri/Index.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/Santri/Index.jsx), [ZenithShell.jsx](file:///D:/Project/mafatih/akademik/resources/js/Components/ZenithShell.jsx) | Tombol salin plotting mapel dari Ganjil, opsi salin rombel saat TA baru, dan akses ke Kenaikan Kelas Massal. |
| UI Kenaikan Kelas | `resources/js/Pages/Master/KenaikanKelas/Index.jsx` *(baru)* | Antarmuka tabel + aksi massal + validasi gender + modal konfirmasi eksekusi. |
| Automated Tests | `tests/Feature/KurikulumTransitionAndKenaikanKelasTest.php` *(baru)* | Menguji auto-clone Ganjil→Genap, idempotensi clone manual, kloning rombel TA baru, kenaikan kelas massal (naik, tinggal, lulus, pengabdian, tolak beda gender), serta keutuhan histori raport TA lama. |

---

## 4. Urutan Eksekusi Implementasi

1. **Tahap 1 — Service & Histori Raport**: Implementasikan `AcademicTransitionService` serta proteksi histori roster di `RaportWorkspaceService::ensureKelasRosterWithRaports()`.
2. **Tahap 2 — Endpoint Kurikulum & Rombel**: Perbarui `KurikulumController` (auto-clone Genap, salin mapel manual, salin rombel TA baru, perbaikan `storeKelas`) dan `routes/web.php`.
3. **Tahap 3 — Endpoint Kenaikan Kelas Massal**: Implementasikan `KenaikanKelasController` dan validasi transaksi massal.
4. **Tahap 4 — Frontend Inertia/React**: Perbarui `Kurikulum/Index.jsx`, `Rombel/Index.jsx`, `Santri/Index.jsx`, `ZenithShell.jsx`, dan buat `Master/KenaikanKelas/Index.jsx`.
5. **Tahap 5 — Verifikasi**: Jalankan `vendor/bin/pint --dirty --format agent`, `npm run build`, dan seluruh PHPUnit feature tests.
