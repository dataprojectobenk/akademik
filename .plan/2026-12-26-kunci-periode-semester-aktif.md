# Plan Implementasi: Penguncian Alur 1 Periode / Semester Aktif Tunggal (Single Active Period Lock)

- **Tanggal**: 2026-12-26
- **Status**: Selesai Diimplementasikan
- **Cakupan**: Backend (Services, Controllers, Validation) & Frontend (Pages, Components) + Automated Feature Tests

---

## 1. Tujuan & Ruang Lingkup

### Tujuan
Menegakkan kebijakan bahwa di dalam aplikasi hanya terdapat **1 periode / semester aktif tunggal** pada satu waktu yang ditetapkan secara eksklusif oleh **Admin (`super_admin`)** melalui menu **Kurikulum & Periode → Tab Periode & Rapor**. Setelah semester aktif ditetapkan:
1. Seluruh halaman operasional (input data, tampilan data, rekap, ekspor Excel, dan cetak) **tidak lagi menampilkan dropdown/opsi pemilihan semester atau tahun ajaran**.
2. Seluruh backend service dan controller fitur operasional **mengunci secara paksa** konteks baca (`GET`) maupun tulis/ubah/hapus (`POST`/`PUT`/`PATCH`/`DELETE`) hanya ke **semester aktif** (`is_active = true`), menolak atau mengabaikan upaya manipulasi/override parameter `semester_id` ke semester non-aktif.
3. Informasi periode aktif cukup ditampilkan melalui indikator header global di `ZenithShell` (`Ganjil · 2025 - 2026`) maupun teks info read-only jika diperlukan.

### Ruang Lingkup & Batasan Peran
| Zona | Kebijakan | Alasan |
| :--- | :--- | :--- |
| **A. Admin Pengaturan Periode (`/kurikulum` Tab Periode & Rapor)** | **TETAP BISA** melihat daftar Tahun Ajaran & Semester, membuat TA/Semester baru, mengedit titimangsa/lock, serta mengklik **"Aktifkan Semester"** (`activate-semester`). | Wewenang eksklusif Admin untuk memindah periode aktif aplikasi. |
| **B. Semua Fitur Operasional Harian & Rapor** (KBM, Rapor, Kesehatan, Pelanggaran & Perizinan, Absensi Harian, Tahfidz Setoran/Absensi/Penilaian/Sertifikasi/Cetak) | **DIKUNCI PENUH ke Semester Aktif**. Hapus semua dropdown pilih semester di UI; backend memaksa `$activeSemester` pada `resolvePeriod()` & menolak/memaksa `semester_id` di seluruh endpoint mutasi & ekspor/cetak. | Mencegah salah input ke semester lain dan menjaga UI bersih sesuai permintaan pengguna. |
| **C. Manajemen Master Terkait Periode (`/kurikulum` Tab Plotting Mapel, `/rombel`, `/manajemen-kelas`, `/tahfidz/halaqah`, `/transfer-data`)** | **DIKUNCI ke Tahun Ajaran & Semester Aktif** (setelah Admin mengaktifkan periode baru di Tab Periode & Rapor, maka Rombel, Manajemen Kelas, Halaqah, dan Plotting Mapel otomatis bekerja pada periode aktif tersebut; khusus fitur *Salin/Clone Mapel* di `/kurikulum` tetap menyediakan pemilih *semester sumber* untuk menyalin mapel dari semester lampau ke semester aktif saat ini). | Selaras dengan aturan: *"setelah periode di atur mana yang aktif maka semua fitur mengunci saat input data, menampilkan data atau edit berdasarkan periode / semester yang aktif"*. |
| **D. API Eksternal Portal Wali (`/api/v1/portal-wali/...`)** | **TIDAK DIUBAH** (`PortalWaliRaportController` & `PortalWaliTahfidzController` tetap melayani arsip e-rapor yang sudah `published` lintas semester berdasarkan `semester_id`). | Konsumen API eksternal (aplikasi wali/santri) membutuhkan akses riwayat rapor semester sebelumnya yang telah terbit. |

---

## 2. Kebutuhan Sistem & Dependensi

- **Backend**: Laravel 13, PHP 8.3, tidak memerlukan migrasi tabel baru (`semesters.is_active` & `tahun_ajarans.is_active` sudah menjadi sumber kebenaran tunggal).
- **Frontend**: React + Inertia v3 + Tailwind CSS (tidak ada paket eksternal baru; memanfaatkan `periodeAktif` di `ZenithShell`).
- **Standar Kode (`AGENTS.md`)**:
  - Jalankan `php vendor/bin/pint --dirty --format agent` setelah ubah file PHP.
  - Jalankan `npm run build` setelah ubah file React/JSX.
  - Jalankan `php artisan test --compact` pada seluruh test suite terkait.

---

## 3. Rancangan Teknis / Arsitektur & Struktur Berkas

### A. Penguncian Sentral di Backend Services (`resolvePeriod`)
1. `app/Services/Raport/RaportWorkspaceService.php`:
   - Ubah `resolvePeriod(Request $request)` agar `selectedSemester` **selalu** bernilai `$activeSemester` (mengabaikan query parameter `?semester_id=`).
   - Pastikan `serializePeriodProps()` tetap mengirim `activeSemester` / `selectedSemester` (= aktif) serta `periodeAktif` untuk tampilan banner read-only atau ID internal form jika dibutuhkan, atau hapus ketergantungan daftar `semesters` di fitur operasional.
   - Tambahkan helper pengaman terpusat (mis. `assertActiveSemester(int|string|null $requestedSemesterId): Semester` atau paksa di controller): jika endpoint menerima `semester_id` dari payload dan nilainya **berbeda** dari `$activeSemester->id`, tolak dengan `ValidationException` (`422`) atau `abort(422, 'Operasi hanya diizinkan pada semester aktif.')`, dan bila kosong langsung pakai `$activeSemester->id`.
2. `app/Services/Tahfidz/TahfidzWorkspaceService.php`:
   - Ubah `resolvePeriod(Request $request)` agar `selectedSemester` **selalu** dikunci ke `$activeSemester` (tidak membaca `$request->integer('semester_id')`).
   - Tambahkan helper validasi semester aktif serupa agar tidak ada mutasi lintas semester di Tahfidz.

### B. Penegakan di Controllers Operasional (Baca, Mutasi, Impor/Ekspor, Cetak)
1. **Modul KBM**:
   - `app/Http/Controllers/Kbm/KbmJurnalController.php`: Gunakan `$activeSemester` di `index()`, `store()`, `update()`, `destroy()`. Validasi `semester_id` harus sama dengan `$activeSemester->id` (atau paksa `$activeSemester->id`).
   - `app/Http/Controllers/Kbm/KbmRekapAbsensiController.php`: Kunci `index()`, `syncRaport()`, `export()` hanya ke `$activeSemester`.
2. **Modul Rapor**:
   - `app/Http/Controllers/Rapor/LegerNilaiController.php` (`Rapor/Nilai`), `MinatEkskulController.php`, `SikapPerilakuController.php`, `AbsensiPrestasiController.php`, `CatatanAsatidzController.php`, `CetakRaportController.php`, `RemedialController.php`, `NonAkademikTransferController.php`:
   - Kunci seluruh aksi `index`, `store`/`upsert`, `lock`/`unlock`/`publish`, `import`/`export`, `sync`, dan `cetak` ke `$activeSemester` (tolak `422` bila request mengirim `semester_id` selain `$activeSemester->id`).
3. **Modul Kesehatan & Kepesantrenan**:
   - `app/Http/Controllers/Kesehatan/KesehatanController.php`: Hapus ketergantungan `semester_id` dari dropdown/filter; paksa `store()` & seluruh action menggunakan `$activeSemester->id`.
   - `app/Http/Controllers/Pesantren/PelanggaranPerizinanController.php`: Hapus `semesters` filter override; kunci create/update/delete/pembinaan/perizinan/export ke `$activeSemester->id`.
   - `app/Http/Controllers/Pesantren/AbsensiHarianController.php`: Kunci index/store/export ke `$activeSemester->id`.
4. **Modul Tahfidz Operasional**:
   - `app/Http/Controllers/Tahfidz/TahfidzSetoranController.php`, `TahfidzAbsensiController.php`, `TahfidzPenilaianController.php`, `TahfidzSertifikasiController.php`, `TahfidzCetakController.php`: Kunci seluruh GET/POST/PUT/DELETE/Import/Export/Cetak ke `$activeSemester`.
5. **Modul Master / Admin**:
   - `app/Http/Controllers/Master/KurikulumController.php`:
     - Pada `index()` Tab **Periode & Rapor**, tetap kirim `tahunAjarans` lengkap agar Admin bisa melihat seluruh daftar TA/Semester dan mengaktifkan semester (`activateSemester`), membuat TA/Semester baru (`storePeriode`), dan mengedit metadata (`updateSemester`).
     - Pada `index()` Tab **Plotting Mapel Kelas** (`selectedSemester`) dan `rombel()`, kunci target ke `$activeSemester` / `$activeSemester->tahun_ajaran_id` (sedangkan `sourceCloneSemesters` tetap menyediakan semester lain sebagai *sumber* salin mapel ke semester aktif).
   - `app/Http/Controllers/Master/ManajemenKelasController.php`: Kunci `selectedTa` ke Tahun Ajaran aktif (`$activeSemester?->tahun_ajaran_id`).
   - `app/Http/Controllers/Tahfidz/TahfidzHalaqahController.php`: Kunci `selectedTahunAjaranId` ke Tahun Ajaran aktif pada halaman Halaqah & mutasi Halaqah (`store`, `syncSantri`).
   - `app/Http/Controllers/Master/DataTransferController.php`: Kunci proses impor/ekspor kelas & nilai ke `$activeSemester`.

### C. Pembersihan UI Dropdown Semester & Tahun Ajaran (`resources/js`)
Hapus elemen `<select>` periode/semester (beserta label `SEMESTER` / `PERIODE SEMESTER` / `TAHUN AJARAN` switcher) dan ubah grid filter agar rapih & simetris tanpa ruang kosong:
1. **Komponen Bersama**:
   - `resources/js/Components/RaporPeriodKelasBar.jsx`: Hapus kolom `<select id="rapor-sem-select">`, pertahankan pemilih **Rombel / Kelas** dan `extraContent` (sesuaikan grid menjadi `sm:grid-cols-2` atau `lg:grid-cols-2`/proporsional agar tidak ada kolom kosong).
   - `resources/js/Components/RaporExcelToolbar.jsx`: Tetap kompatibel mengirim `semesterId` aktif (atau tidak perlu switcher).
2. **Halaman Rapor**:
   - `resources/js/Pages/Rapor/Nilai/Index.jsx`: Hapus `<select id="rn-sem">` dan sesuaikan grid 3 kolom menjadi 2 kolom (`Rombel / Kelas` & `Mata Pelajaran`).
   - `resources/js/Pages/Rapor/Remedial/Index.jsx`: Hapus `<select id="rem-sem">` dan sesuaikan grid menjadi `Rombel / Kelas` + `Filter Status` (`sm:grid-cols-2`).
   - Halaman yang memakai `RaporPeriodKelasBar` (`Absensi`, `Catatan`, `Cetak`, `Minat`, `Sikap`) otomatis bersih dari dropdown semester setelah `RaporPeriodKelasBar.jsx` diperbarui.
3. **Halaman KBM**:
   - `resources/js/Pages/Kbm/Jurnal/Index.jsx`: Hapus `<select>` semester (`navigateFilter` tidak perlu ganti `semester_id`), rapikan grid filter menjadi proporsional (`Rombel / Kelas`, `Mata Pelajaran`, `Tanggal`).
   - `resources/js/Pages/Kbm/Rekap/Index.jsx` & `Kbm/RiwayatJurnal/Index.jsx`: Pastikan tidak ada dropdown semester (pastikan label deskriptif selaras).
4. **Halaman Kesehatan & Kepesantrenan**:
   - `resources/js/Pages/Kesehatan/Index.jsx`: Hapus `<select aria-label="Semester">`, sesuaikan grid filter & tombol `Cari` agar tetap ringkas baik di desktop maupun mobile.
   - `resources/js/Pages/Pesantren/Pelanggaran/Index.jsx`: Hapus blok `PERIODE SEMESTER` (`#plg-sem`), sesuaikan kolom filter (`Filter Kelas` & `Cari Santri`).
   - `resources/js/Pages/Pesantren/AbsensiHarian/Index.jsx`: Hapus blok `Periode Semester` (`#ah-sem`), sesuaikan kolom filter (`Kelas / Rombel`, `Mode`, `Tanggal` / `Kegiatan`).
5. **Halaman Tahfidz**:
   - `resources/js/Pages/Tahfidz/Setoran/Index.jsx`: Hapus `<select>` semester di bar filter; gunakan grid bersih untuk `Halaqah` + filter tanggal/tab.
   - `resources/js/Pages/Tahfidz/Penilaian/Index.jsx`: Hapus `<select>` semester; sisakan `Halaqah`, `Mode Penilaian`, dsb.
   - `resources/js/Pages/Tahfidz/Sertifikasi/Index.jsx`: Hapus `<select aria-label="Filter semester">`.
   - `resources/js/Pages/Tahfidz/Cetak/Index.jsx`: Hapus `<select>` semester; sisakan `Halaqah` / pencarian.
   - `resources/js/Pages/Tahfidz/Absensi/Index.jsx`: Hapus `semester_id` override di filter navigasi jika ada; kunci ke aktif.
6. **Halaman Master Admin**:
   - `resources/js/Pages/Master/Kurikulum/Index.jsx`:
     - Tab **Periode & Rapor**: Tetap tampilkan tabel daftar Tahun Ajaran & Semester + tombol **Aktifkan Semester** / tambah periode baru / lock.
     - Tab **Plotting Mapel Kelas**: Hapus `<select id="kur-sem-select">` (tampilkan badge teks statis periode aktif saat ini di samping selector `Kelas:`); pada modal *Clone Mapel*, biarkan pemilih *Semester Sumber* untuk menyalin ke semester aktif sekarang.
   - `resources/js/Pages/Master/Rombel/Index.jsx`: Hapus dropdown filter Tahun Ajaran di filter list & form buat kelas baru (tampilkan badge Tahun Ajaran Aktif secara read-only).
   - `resources/js/Pages/Master/ManajemenKelas/Index.jsx`: Hapus `<select id="mk-ta">` (ganti badge info Tahun Ajaran Aktif di header/filter atau sisakan dropdown `Kelas Target` full-width proporsional).
   - `resources/js/Pages/Tahfidz/Halaqah/Index.jsx`: Hapus dropdown Tahun Ajaran pada halaman operasional Halaqah & modal tambah Halaqah (tampilkan Tahun Ajaran Aktif).

---

## 4. Tahapan Eksekusi Bertahap

### Fase 1: Backend Period Lock (Services & Core Enforcement)
- [x] Perbarui `RaportWorkspaceService::resolvePeriod()` agar selalu mengunci `selectedSemester` ke `$activeSemester`, plus helper validasi `assertSemesterMatchesActive(?int $semesterId)`.
- [x] Perbarui `TahfidzWorkspaceService::resolvePeriod()` agar selalu mengunci `selectedSemester` ke `$activeSemester`, plus helper validasi `assertSemesterMatchesActive(?int $semesterId)`.
- [x] Terapkan penguncian ke `$activeSemester` di seluruh controller KBM, Rapor, Kesehatan, Pelanggaran/Perizinan, Absensi Harian, Tahfidz (Setoran, Absensi, Penilaian, Sertifikasi, Cetak), serta Master (`KurikulumController`, `ManajemenKelasController`, `TahfidzHalaqahController`, `DataTransferController`), tetap menjaga fungsi Admin *Periode & Rapor* di `KurikulumController` & API eksternal *Portal Wali*.

### Fase 2: Frontend UI Cleanup (Hapus Dropdown Semester & Rapikan Grid)
- [x] Perbarui komponen bersama `RaporPeriodKelasBar.jsx` dan halaman Rapor (`Nilai`, `Remedial`).
- [x] Perbarui halaman KBM (`Jurnal`, cek `Rekap` & `RiwayatJurnal`), `Kesehatan`, `Pelanggaran`, dan `AbsensiHarian`.
- [x] Perbarui halaman Tahfidz (`Setoran`, `Absensi`, `Penilaian`, `Sertifikasi`, `Cetak`, `Halaqah`) dan Master (`Kurikulum` Tab Plotting, `Rombel`, `ManajemenKelas`).

### Fase 3: Penyelarasan & Penambahan Regression Tests
- [x] Periksa dan perbarui test existing yang terdampak apabila masih mengirim parameter non-aktif ke halaman operasional (tetap pertahankan test switching periode di `KurikulumTransitionAndKenaikanKelasTest` dan arsip published di `PortalWaliRaportApiTest` / `TahfidzStage5Test`).
- [x] Tambahkan test regresi baru yang memverifikasi bahwa:
  1. Permintaan `GET` operasional dengan `?semester_id=<non-aktif>` tetap merender/mengunci data semester aktif (`selectedSemester.id === activeSemester.id`).
  2. Permintaan `POST`/`PUT` operasional dengan `semester_id=<non-aktif>` ditolak (`422`) atau dicegah agar tidak mencemari data semester lain.
  3. Admin masih dapat mengganti semester aktif lewat `/kurikulum/periode/activate-semester`, lalu seluruh aplikasi otomatis mengikuti semester aktif baru.

### Fase 4: Verifikasi Akhir & Build
- [x] Jalankan `php vendor/bin/pint --dirty --format agent` pada semua file PHP yang berubah.
- [x] Jalankan `npm run build` dan pastikan zero error Vite/React build.
- [x] Jalankan `php artisan test --compact` dan pastikan seluruh test suite lulus tanpa regresi.
- [x] Update status fase di dokumen plan ini menjadi selesai.

---

## 5. Analisis Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| **Test suite lama menyertakan `?semester_id={$semester->id}` atau menguji data di semester non-aktif** | Test gagal jika controller menolak request atau selalu menimpa ke active semester. | Sebagian besar test lama ternyata memakai `$semester = Semester::where('is_active', true)->firstOrFail()` sehingga cocok; untuk skenario historis (seperti `PortalWaliRaportApiTest`), API eksternal tetap mendukung arsip published, dan untuk skenario `Rapor` non-aktif di `KurikulumTransition` dipastikan memakai active/switch period yang sah. |
| **Admin perlu mengaktifkan semester baru sebelum bisa menata Rombel / Mapel / Halaqah** | Perubahan alur kerja Admin saat pergantian semester. | Sediakan catatan UI jelas di `/kurikulum` Tab Periode & Rapor serta tombol *Salin Mapel dari Semester Sebelumnya* (`cloneMapel`) tetap aktif di tab Plotting sehingga setelah Admin mengaktifkan semester baru, Admin dapat langsung menyalin seluruh struktur mapel dari semester sebelumnya tanpa input ulang. |
| **Belum ada semester dengan `is_active = true` di database fresh** | Potensi null pointer di `$activeSemester`. | `resolvePeriod()` mempertahankan fallback `?? $semesters->first()` hanya bila sama sekali belum ada `is_active = true`, dan `DatabaseSeeder` / `Periode` memastikan selalu ada 1 semester aktif. |
| **Perubahan grid filter merusak tata letak mobile/desktop** | Kolom kosong atau tombol tidak sejajar di layar sempit/lebar. | Sesuaikan class `grid-cols-*` dan `col-span-*` pada setiap file `.jsx` yang dihapus dropdown-nya dan verifikasi build. |
