# Plan Implementasi: Perbaikan Akses Input Nilai Mudir (Rangkap Pengampu) & Scoping Nilai Ekstrakurikuler

> **Tanggal**: 21 Desember 2026
> **Status**: Menunggu Persetujuan Implementasi
> **Lingkup**: Modul Akademik & E-Rapor (`User`, `RaportWorkspaceService`, `LegerNilaiController`, `MinatEkskulController`, `DashboardController`, `Kurikulum`, `ZenithShell`, & Feature Tests)

---

## 1. Ringkasan Akar Masalah (*Root Cause Analysis*)

### Masalah A — Mudir Merangkap Pengampu Mapel Tidak Dapat Menginput Nilai Santri
1. **Gerbang Hak Akses (`PermissionCatalog` & `User::resolvedPermissions`)**:
   - Pada [`PermissionCatalog::defaultRoles()`](file:///D:/Project/mafatih/akademik/app/Support/PermissionCatalog.php#L169-L183), peran `mudir` hanya memiliki hak akses monitoring (`dashboard.view`, `santri.view`, `rapor.cetak`, `pesantren.*`, `tahfidz.cetak`) dan **tidak memiliki** `rapor.nilai` maupun `rapor.minat`.
   - Rute `/rapor/nilai/*` pada [`routes/web.php`](file:///D:/Project/mafatih/akademik/routes/web.php#L126-L132) dilindungi middleware `permission:rapor.nilai`, dan rute `/rapor/minat/*` dilindungi `permission:rapor.minat`. Akibatnya, saat Mudir sudah diplot sebagai `guru_pengampu_id` pada `kelas_mata_pelajarans` (Mudir bawaan di [`KurikulumAwalSeeder.php`](file:///D:/Project/mafatih/akademik/database/seeders/KurikulumAwalSeeder.php#L36-L46) memiliki `is_pengajar = true`), Mudir tetap mendapat `403` saat membuka atau menyimpan nilai.
2. **Menu Navigasi & CTA Dashboard (`ZenithShell.jsx` & `Dashboard.jsx`)**:
   - Karena `auth.user.permissions` di [`HandleInertiaRequests.php`](file:///D:/Project/mafatih/akademik/app/Http/Middleware/HandleInertiaRequests.php#L61-L70) tidak memuat `rapor.nilai`/`rapor.minat`, menu `Leger Nilai Akademik` dan `Minat & Ekskul` di [`ZenithShell.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Components/ZenithShell.jsx#L24-L27) tersembunyi, dan fallback `roles` pada item menu tersebut juga belum mencantumkan `'mudir'`.
   - Di [`Dashboard.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Dashboard.jsx#L122), `canEntryNilai` bernilai `false` dan tombol aksi kelas mengarah ke `kelasList[0].id` tanpa membedakan kelas mana yang benar-benar diampu oleh user.
3. **Pemilihan Kelas Default di [`LegerNilaiController::index()`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/LegerNilaiController.php#L33-L38)**:
   - Untuk `mudir`, `resolveAccessibleKelas()` mengembalikan seluruh rombel untuk kebutuhan monitoring. Ketika `/rapor/nilai` dibuka tanpa parameter `kelas_id`, sistem selalu memilih `$kelasList->first()` walaupun Mudir hanya mengampu mapel di kelas lain (misalnya kelas 12), sehingga Mudir langsung melihat mode `[Baca Saja]` di kelas pertama.

### Masalah B — Nilai Ekskul Terlihat oleh Semua Guru & Pengampu Ekskul Belum Terisolasi
1. **Tidak Ada Pemfilteran Daftar Ekskul di [`MinatEkskulController::index()`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/MinatEkskulController.php#L36-L45)**:
   - Query `$ekskulList` mengambil **seluruh** `Ekstrakurikuler` aktif tanpa memeriksa apakah user yang login adalah `pembina_id` ekskul tersebut, `wali_kelas_id` dari `$activeKelas`, atau `super_admin`/`mudir`.
   - Setiap `ustadz` (yang memiliki `rapor.minat` untuk mengisi predikat minat mapel yang diampu) otomatis membuka tab default `ekskul` di [`Rapor/Minat/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Rapor/Minat/Index.jsx#L28) dan langsung melihat nilai `nilai_minat`, `nilai_kesungguhan`, serta `nilai_inovasi` seluruh santri untuk semua ekskul—baik saat `pembina_id` belum diatur (`null`) maupun sudah diatur ke pembina lain.
2. **Pemfilteran Tab Predikat Minat Mapel & Toolbar Excel di `MinatEkskulController` / `Rapor/Minat/Index.jsx`**:
   - Pada [`MinatEkskulController::index()`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/MinatEkskulController.php#L82-L88), `$mapelOptions` tidak difilter `guru_pengampu_id` untuk guru non-wali/non-admin (berbeda dengan `LegerNilaiController`).
   - Pada [`Rapor/Minat/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Rapor/Minat/Index.jsx#L154-L162), `RaporExcelToolbar` (Template & Impor Non-Akademik) tampil saat `canEditEkskul` bernilai `true`. Padahal endpoint [`NonAkademikTransferController`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/NonAkademikTransferController.php#L22) membatasi akses hanya untuk `super_admin` atau `wali_kelas_id`, sehingga Pembina Ekskul non-wali akan mendapat `403` bila mengkliknya.
3. **Visibilitas Pengaturan Pengampu Ekskul di [`Master/Kurikulum/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/Kurikulum/Index.jsx#L1085-L1111)**:
   - Kolom `pembina_id` sudah ada pada tabel `ekstrakurikulers`, tetapi ekskul yang pengampunya masih kosong (`pembina_id = null`) belum ditandai secara jelas sebagai status peringatan agar Admin/TU segera menetapkan pengampunya.

---

## 2. Rencana Perubahan (*Implementation Plan*)

### Langkah 1 — Resolusi Hak Akses Kontekstual Berbasis Penugasan (`User.php` & `ZenithShell.jsx`)
- **File**: [`app/Models/User.php`](file:///D:/Project/mafatih/akademik/app/Models/User.php)
  - Perluas [`resolvedPermissions()`](file:///D:/Project/mafatih/akademik/app/Models/User.php#L134-L160) agar selain membaca izin dasar peran dari tabel `roles` / `PermissionCatalog`, sistem juga menambahkan hak akses akademik kontekstual apabila pengguna aktif (`is_active`) tercatat mengemban penugasan nyata di database:
    - Memiliki penugasan di `kelas_mata_pelajarans` (`guru_pengampu_id = user.id`) → pastikan `'rapor.nilai'` dan `'rapor.minat'` termasuk dalam `resolvedPermissions()` (membuat Mudir atau staf pengajar rangkap otomatis dapat mengakses `/rapor/nilai` & `/rapor/minat`, sementara Mudir yang tidak mengajar tetap hanya memiliki izin monitoring).
    - Memiliki penugasan di `ekstrakurikulers` aktif (`pembina_id = user.id`) → pastikan `'rapor.minat'` termasuk dalam `resolvedPermissions()`.
    - Memiliki penugasan di `kelas` (`wali_kelas_id = user.id`) → pastikan izin perwalian kelas (`rapor.nilai`, `rapor.minat`, `rapor.sikap`, `rapor.absensi`, `rapor.catatan`, `rapor.cetak`) termasuk dalam `resolvedPermissions()`.
  - Bungkus query pengecekan dengan `try/catch (\Throwable)` seperti pola `resolveActiveRoleRecord()` agar aman bila model dipakai di unit test tanpa skema DB penuh, dan hanya jalankan query `exists()` ketika izin terkait belum ada di daftar izin dasar peran.
- **File**: [`resources/js/Components/ZenithShell.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Components/ZenithShell.jsx#L24-L30)
  - Tambahkan `'mudir'` pada array `roles` fallback di item menu `leger-nilai`, `leger-minat`, serta item wali kelas bila diperlukan (visibilitas aktual tetap dikendalikan oleh `user.permissions` yang sudah dihitung oleh backend).

### Langkah 2 — Perbaikan UX & Default Kelas Pengampu untuk Mudir (`LegerNilaiController.php`, `DashboardController.php`, `Dashboard.jsx`)
- **File**: [`app/Http/Controllers/Rapor/LegerNilaiController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/LegerNilaiController.php#L33-L60)
  - Ketika `kelas_id` tidak dikirim di query string (`!$requestedKelasId`), prioritaskan `$activeKelas` ke rombel pertama dalam `$kelasList` di mana user memiliki `KelasMataPelajaran` dengan `guru_pengampu_id = $user->id` pada `$semester->id`, lalu fallback ke `$kelasList->first()`.
  - Pertahankan aturan ketat [`RaportWorkspaceService::canEditKelasMapel()`](file:///D:/Project/mafatih/akademik/app/Services/Raport/RaportWorkspaceService.php#L94-L97): hanya `super_admin` atau `guru_pengampu_id === $user->id` yang bisa mengubah nilai, impor Excel, dan ubah status (`belum_mulai`/`proses`/`selesai`). Mapel lain pada rombel yang dipantau Mudir tetap `[Baca Saja]`.
- **File**: [`app/Http/Controllers/DashboardController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/DashboardController.php) & [`resources/js/Pages/Dashboard.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Dashboard.jsx)
  - Tambahkan properti `can_entry_nilai` pada setiap item `kelasList` di `DashboardController`: bernilai `true` bila `super_admin`, atau `wali_kelas_id === $user->id`, atau user mengampu minimal satu mapel pada kelas tersebut di semester aktif.
  - Pada `Dashboard.jsx`, arahkan tombol CTA `"Mulai Entry Nilai"` ke kelas pertama yang memiliki `can_entry_nilai === true` (bukan selalu `kelasList[0]`), dan sesuaikan label tombol kartu kelas (`"Isi Nilai Kelas"` vs `"Lihat Cetak Raport"`).

### Langkah 3 — Isolasi Visibilitas Nilai Ekstrakurikuler & Minat Mapel (`MinatEkskulController.php` & `Rapor/Minat/Index.jsx`)
- **File**: [`app/Http/Controllers/Rapor/MinatEkskulController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Rapor/MinatEkskulController.php)
  - Tentukan scope akses ekskul pada `$activeKelas` & `$user`:
    - `isSuperAdmin` (`$user->role === 'super_admin'`)
    - `isMudir` (`$user->role === 'mudir'`)
    - `isWaliOfActiveKelas` (`$activeKelas !== null && (int) $activeKelas->wali_kelas_id === (int) $user->id`)
  - **Filter `$ekskulList`**:
    - Jika `isSuperAdmin || isMudir || isWaliOfActiveKelas`: tampilkan semua ekstrakurikuler aktif (`ekskulRows` dapat diedit oleh `super_admin`, `wali_kelas` rombel tersebut, atau `pembina_id === $user->id`; untuk `mudir` non-pembina bersifat baca-saja).
    - Selain itu (guru mapel biasa / pembina ekskul pada kelas yang bukan perwaliannya): filter ketat `->where('pembina_id', $user->id)`. Jika user bukan pembina ekskul mana pun (atau ekskul belum diatur pengampunya), `$ekskulList` menjadi kosong (`[]`), `$activeEkskul` menjadi `null`, dan `$ekskulRows` menjadi kosong (`[]`)—**tidak ada nilai ekskul yang terekspos**.
    - Jika user adalah pembina Ekskul A dan bukan pembina Ekskul B, hanya Ekskul A yang muncul di `$ekskulList` (permintaan query `?ekstrakurikuler_id=<Ekskul B>` otomatis tidak akan memuat nilai Ekskul B).
  - **Prioritas `$activeKelas` bagi Pembina Ekskul / Guru Mapel**:
    - Jika `$requestedKelasId` tidak ada dan user bukan `super_admin`/`mudir`/`wali`, atau bila perlu tetap konsisten, pastikan `resolveAccessibleKelas($user, $semester, 'minat')` tetap mengembalikan kelas yang bisa diakses (`pembina_id` mengakses semua kelas untuk anggota ekskulnya, `guru_pengampu_id` mengakses kelas mapel yang diampu).
  - **Filter `$mapelOptions` (Tab Predikat Minat Mapel)**:
    - Terapkan filter yang sama seperti `LegerNilaiController`: jika `! in_array($user->role, ['super_admin', 'mudir'], true) && (int) $activeKelas->wali_kelas_id !== (int) $user->id`, filter `$mapelOptions` dengan `->where('guru_pengampu_id', $user->id)` agar guru mapel hanya melihat/mengisi predikat minat mapel yang ia ampu.
  - Kirim prop `canManageNonAkademik` (`$user->role === 'super_admin' || $isWaliOfActiveKelas`) ke halaman `Rapor/Minat/Index` untuk mengontrol visibilitas `RaporExcelToolbar`.
- **File**: [`resources/js/Pages/Rapor/Minat/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Rapor/Minat/Index.jsx)
  - Jika `ekskulOptions.length === 0 && mapelOptions.length > 0`, jadikan tab `'mapel'` sebagai tab default awal agar guru pengampu mapel (yang bukan pembina ekskul) langsung masuk ke tab Predikat Minat Mapel.
  - Pada tab `ekskul`, tampilkan status informatif bila `ekskulOptions.length === 0` (*"Anda belum ditetapkan sebagai pengampu/pembina ekstrakurikuler. Nilai ekskul hanya dapat dilihat oleh pengampu ekskul terkait, wali kelas rombel, atau admin."*) dan tampilkan banner mode baca-saja apabila `!canEditEkskul`.
  - Tampilkan `RaporExcelToolbar` hanya ketika `canManageNonAkademik` bernilai `true` (bukan berdasarkan `canEditEkskul`), sehingga pembina ekskul non-wali tidak menemui tombol impor yang menghasilkan `403`.

### Langkah 4 — Penegasan Pengaturan Pengampu Ekskul di Master Kurikulum (`Master/Kurikulum/Index.jsx`)
- **File**: [`resources/js/Pages/Master/Kurikulum/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/Kurikulum/Index.jsx)
  - Perjelas label `"Pembina / Pengampu Ekskul"` pada daftar ekskul dan modal edit ekskul.
  - Tampilkan badge peringatan kontras (mis. `"Pengampu belum diatur"`) pada ekskul yang `pembina_id`-nya masih `null`, beserta catatan ringkas bahwa pengampu yang dipilih pada daftar ini menentukan hak lihat & input nilai ekskul oleh guru di modul E-Rapor.
  - Pertimbangkan pemfilteran/pengurutan dropdown pengampu ekskul pada `asatidzOptions` (tetap mengizinkan seluruh asatidz/staf aktif agar fleksibel bila pembina berasal dari musyrif atau mudir).

---

## 3. Rencana Verifikasi & Pengujian Otomatis

Tambahkan/perbarui feature test pada [`tests/Feature/RaporModuleStage5Test.php`](file:///D:/Project/mafatih/akademik/tests/Feature/RaporModuleStage5Test.php) dan [`tests/Feature/AuthAndRbacTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/AuthAndRbacTest.php) untuk mencakup seluruh skenario:
1. **Mudir tanpa mapel ampu**:
   - Tetap dapat mengakses `/rapor/cetak` (baca-saja) dan tetap ditolak `403` untuk finalisasi rapor dan rute operasional tahfidz.
   - Tidak mendapat izin edit di `/rapor/nilai`.
2. **Mudir merangkap sebagai pengampu mapel (`guru_pengampu_id`)**:
   - `resolvedPermissions()` memuat `rapor.nilai` dan `rapor.minat`.
   - Dapat membuka `/rapor/nilai` (otomatis memilih kelas yang diampu bila `kelas_id` tidak diset), menyimpan nilai santri (`PUT /rapor/nilai/{km}`), memperbarui status input (`selesai`), mengunduh template, dan mengimpor Excel pada mapel yang diampu.
   - Tetap ditolak `403` saat mencoba menyimpan/mengubah/mengimpor mapel yang diampu guru lain, dan tetap ditolak `403` saat mencoba memfinalisasi/mengunci semester atau membuka modul wali (`sikap`/`absensi`/`catatan`) pada kelas yang bukan perwaliannya.
   - Dapat mengisi `predikat_minat` mapel ampuannya di `/rapor/minat`.
3. **Scoping Nilai Ekskul berdasarkan Pengampu Ekskul (`pembina_id`)**:
   - Ustadz pengampu mapel yang **bukan** `pembina_id` ekskul mana pun dan bukan `wali_kelas` tidak menerima `ekskulOptions` maupun `ekskulRows` di `/rapor/minat` (nilai ekskul santri tidak terlihat), bahkan jika parameter `?ekstrakurikuler_id=...` dikirim paksa di URL, serta mendapat `403` saat mencoba `PUT /rapor/minat/{kelas}/ekskul`.
   - Guru yang ditetapkan sebagai `pembina_id` Ekskul A hanya melihat Ekskul A di `/rapor/minat`, dapat menyimpan nilai Ekskul A, tetapi tidak melihat dan mendapat `403` untuk Ekskul B (yang pengampunya guru lain atau belum diatur).
   - Wali kelas tetap dapat melihat dan mengisi nilai ekskul untuk kelas perwaliannya, tetapi di kelas lain (di mana ia hanya mengajar mapel dan bukan wali kelas) ia tidak melihat nilai ekskul kecuali yang ia bina.
4. **Build & Style Check**:
   - Jalankan `php artisan test --compact tests/Feature/AuthAndRbacTest.php tests/Feature/RaporModuleStage5Test.php` serta full test suite `php artisan test --compact`.
   - Jalankan `vendor/bin/pint --dirty --format agent` untuk PHP dan `npm run build` untuk memastikan aset Vite/React terkompilasi tanpa galat.
