# Rencana Perbaikan: Kenaikan Kelas Massal & Fitur Mapping Kelas Massal

- **Tanggal**: 2026-12-26
- **Proyek**: `D:\Project\mafatih\akademik`
- **Status**: Digantikan oleh [`2026-12-26-manajemen-kelas-tahun-aktif.md`](file:///D:/Project/mafatih/akademik/.plan/2026-12-26-manajemen-kelas-tahun-aktif.md) (*Superseded*)
- **Referensi**:
  - [`KenaikanKelasController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/KenaikanKelasController.php)
  - [`AcademicTransitionService.php`](file:///D:/Project/mafatih/akademik/app/Services/Master/AcademicTransitionService.php)
  - [`KenaikanKelas/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/KenaikanKelas/Index.jsx)
  - [`Rombel/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/Rombel/Index.jsx)

---

## 1. Tujuan & Analisis Akar Masalah (*Root Cause*)

### A. Error 500 pada `GET /kenaikan-kelas`
Saat halaman `/kenaikan-kelas` dibuka pada database MySQL (`db_akademik_mafatih`), sistem melempar:
> `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'keputusan_naik' in 'field list'`

**Akar Masalah**:
- [`KenaikanKelasController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/KenaikanKelasController.php#L106-L148) memilih kolom `keputusan_naik` dari tabel `raports`, padahal skema tabel [`raports`](file:///D:/Project/mafatih/akademik/database/migrations/2026_12_11_100012_create_raports_table.php) dan model [`Raport.php`](file:///D:/Project/mafatih/akademik/app/Models/Raport.php) tidak memiliki kolom tersebut.

### B. Celah Logika & UX pada Kenaikan Kelas Massal
1. **Fallback Tahun Ajaran Tujuan Salah Arah**:
   - Pada database saat ini hanya tersedia TA `2024 - 2025` dan `2025 - 2026` (aktif). Karena belum ada TA baru (`2026 - 2027`), logika di [`KenaikanKelasController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/KenaikanKelasController.php#L40-L44) menjatuhkan pilihan **Tahun Ajaran Tujuan** ke `2024 - 2025` (tahun ajaran yang lebih lama).
   - Belum ada tombol cepat membuat Tahun Ajaran baru langsung dari halaman `/kenaikan-kelas`.
2. **Ketidaksinkronan Checkbox `Pilih` dengan Tombol `Proses Kenaikan`**:
   - Di [`KenaikanKelas/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Master/KenaikanKelas/Index.jsx), checkbox hanya mengatur *"Terapkan ke Terpilih"*, sedangkan tombol **Proses Kenaikan** tetap memproses semua baris (termasuk yang tidak dicentang) dan langsung terkunci (*disabled*) jika ada baris tak dicentang yang kelas tujuannya masih kosong.
3. **Saran Kelas `Tinggal Kelas` & `Pengabdian (13)` Belum Konsisten**:
   - Saat keputusan baris diubah ke `Tinggal Kelas`, kelas tujuan tidak otomatis disarankan ke kelas dengan `tingkat_kelas` dan `jenis_kelamin` yang sama di TA tujuan.
   - Saat kelas asal berada di tingkat `12`, default `bulkAction` di toolbar masih tetap `Naik Kelas` alih-alih `Lulus`.
   - Opsi `Pengabdian (13)` belum mendukung penempatan opsional ke rombel Pengabdian bila sudah tersedia di TA tujuan.
4. **Error Baris & Tampilan Mobile**:
   - Error validasi `items.{idx}.target_kelas_id` dari server belum dipetakan langsung ke baris terkait, dan belum tersedia tampilan kartu mobile (`< md`) serta kolom cari santri.

### C. Kebutuhan Fitur Baru: **Mapping Kelas Massal** (Tanpa Edit Profil 1 per 1)
- Saat ini menempatkan santri yang **belum memiliki kelas** (hasil impor Excel/kantin atau input baru) maupun **memindahkan beberapa santri antar rombel dalam Tahun Ajaran yang sama** (mis. pemecahan kelas `7A` → `7B` atau revisi salah kelas) masih harus dilakukan satu per satu melalui modal edit di Data Santri ([`SantriController.php`](file:///D:/Project/mafatih/akademik/app/Http/Controllers/Master/SantriController.php)).
- Dibutuhkan antarmuka **Mapping Kelas Massal** agar admin cukup memilih sumber santri, mencentang banyak santri sekaligus, lalu memetakan mereka ke kelas tujuan dalam satu kali simpan.

---

## 2. Kebutuhan Sistem & Dependensi

- **Stack**: Laravel 13 (PHP 8.3), Inertia v3 + React, Tailwind CSS, PHPUnit.
- **Database**: Tidak memerlukan migrasi tabel baru. Memanfaatkan tabel eksisting `tahun_ajarans`, `semesters`, `kelas`, `kelas_santris` (termasuk enum status `'aktif'`, `'naik_kelas'`, `'tinggal_kelas'`, `'lulus'`, `'mutasi'`), `santris`, dan `raports`.
- **Hak Akses**: Middleware `permission:kurikulum.manage` pada grup rute `/kenaikan-kelas/*`.

---

## 3. Rancangan Teknis / Arsitektur & Struktur Berkas

### A. Backend
1. **`app/Http/Controllers/Master/KenaikanKelasController.php`**:
   - **Fix Bug 500**: Hapus seluruh referensi/kolom `keputusan_naik` pada query `Raport`. Ambil `santri_id`, `rata_rata_nilai`, `status` saja (opsional tampilkan jumlah mapel di bawah KKM dari `raport_nilais` sebagai info pendukung tanpa memaksakan kolom DB baru).
   - **Perbaikan Default `targetTa`**: Hanya auto-pilih TA dengan `tahun_mulai > sourceTa->tahun_mulai`. Jika belum ada TA yang lebih baru, kirim `targetTa = null` agar UI menampilkan ajakan & tombol buat TA baru secara eksplisit (tidak salah arah ke TA lampau).
   - **Saran Kelas Ganda (`suggestedTargetKelasId` & `suggestedRetainKelasId`)**: Kirim saran kelas tujuan untuk `naik_kelas` (`tingkat + 1`, JK sama) maupun `tinggal_kelas` (`tingkat` sama, JK sama), serta dukungan rombel Pengabdian (`jenjang = 'pengabdian'` / tingkat `13`).
   - **Riwayat Santri Sudah Diproses**: Kirim daftar santri dari `activeSourceKelas` yang status `kelas_santris`-nya sudah non-aktif (`naik_kelas`, `tinggal_kelas`, `lulus`) beserta kelas tujuannya di TA tujuan agar admin bisa memantau dan melakukan pembatalan (*undo*) bila keliru.
   - **Data Tab Mapping Kelas Massal**: Sediakan `mappingCandidates` (santri aktif yang difilter berdasarkan `mapping_mode`: `unplaced` / belum punya kelas aktif, `kelas` tertentu di TA terpilih, atau `all` santri aktif; ditambah filter `jenis_kelamin`, `tingkat`, dan `q` pencarian) serta `mappingTahunAjaran` & `mappingTargetKelasList`.
   - **Endpoint Baru**:
     - `POST /kenaikan-kelas/mapping` (`KenaikanKelasController::mapMassal`) — memetakan banyak `santri_id` ke `target_kelas_id` secara massal (penempatan awal maupun mutasi pindah rombel).
     - `POST /kenaikan-kelas/undo` (`KenaikanKelasController::undo`) — membatalkan perpindahan santri tertentu pada `source_kelas_id` kembali ke status `aktif` (dengan proteksi aman bila belum memiliki data raport/nilai pada kelas tujuan).

2. **`app/Services/Master/AcademicTransitionService.php`**:
   - Perbarui `executeKenaikanKelas()`:
     - Mendukung `target_kelas_id` opsional pada `pengabdian` bila admin memilih kelas tingkat 13 / pengabdian di TA tujuan.
     - Menolak dengan pesan yang jelas jika `targetTa->tahun_mulai < sourceKelas->tahunAjaran->tahun_mulai` (kecuali mode pindah kelas di TA yang sama di tab Mapping).
     - Menjaga akurasi `jenjang_aktif` dan `tingkat_kelas_aktif` pada model `Santri`.
   - Tambah `executeMassClassMapping(Kelas $targetKelas, array $santriIds)`:
     - Validasi kecocokan `jenis_kelamin` seluruh santri dengan `targetKelas->jenis_kelamin`.
     - Dalam `DB::transaction`: nonaktifkan keanggotaan `aktif` lama di `tahun_ajaran_id` yang sama (`status = 'mutasi'`) atau lintas kelas bila berpindah rombel, lalu `updateOrCreate` keanggotaan baru pada `targetKelas` dengan `status = 'aktif'`, serta sinkronkan `santris.jenjang_aktif`, `tingkat_kelas_aktif`, dan `status_santri = 'aktif'`.
   - Tambah `undoKenaikanKelas(Kelas $sourceKelas, TahunAjaran $targetTa, array $santriIds)`:
     - Cek keamanan: tolak jika santri sudah memiliki `Raport` pada kelas tujuan di `targetTa`.
     - Hapus keanggotaan `aktif` pada kelas tujuan di `targetTa` dan kembalikan `kelas_santris` pada `$sourceKelas` menjadi `'aktif'` beserta `jenjang_aktif` & `tingkat_kelas_aktif` pada `Santri`.

3. **`routes/web.php`**:
   - Tambahkan `POST /kenaikan-kelas/mapping` (`kenaikan-kelas.mapping`) dan `POST /kenaikan-kelas/undo` (`kenaikan-kelas.undo`) di dalam group `permission:kurikulum.manage`.

### B. Frontend
1. **`resources/js/Pages/Master/KenaikanKelas/Index.jsx`**:
   - **Struktur 2 Tab Utama**:
     - **Tab 1 — Kenaikan Kelas (Antar Tahun Ajaran)**:
       - Panel cepat buat Tahun Ajaran baru (+ opsi salin rombel & mapel) bila `targetTa` belum ada atau saat admin menekan tombol `+ Buat TA Baru`.
       - Perilaku checkbox konsisten: hanya baris tercentang (`selectedIds`) yang dihitung pada `Proses Kenaikan (N)` dan dikirim saat eksekusi; baris tak tercentang otomatis dianggap dilewati dan tidak mengunci tombol eksekusi.
       - Otomatis menyesuaikan `target_kelas_id` ketika aksi baris diubah antara `Naik Kelas` ↔ `Tinggal Kelas` ↔ `Lulus`/`Pengabdian`, serta menyinkronkan default `bulkAction` untuk kelas 12.
       - Pencarian nama/NIS, pemetaan error baris (`items.{idx}.target_kelas_id`), tampilan tabel desktop & kartu mobile (`< md`), serta bagian/modal riwayat **Sudah Diproses & Batalkan**.
     - **Tab 2 — Mapping Kelas Massal (Penempatan & Pindah Rombel)**:
       - Filter sumber: *Belum Punya Kelas Aktif*, *Dari Kelas Asal (Mutasi/Pecah Rombel)*, atau *Semua Santri Aktif*, ditambah filter pencarian Nama/NIS & Gender (`Semua / Ikhwan / Akhwat`).
       - Pilih banyak santri via checkbox → pilih Tahun Ajaran & Kelas Tujuan (otomatis menampilkan kelas sesuai filter/gender) → tombol **"Petakan N Santri ke Kelas Tujuan"**.
2. **`resources/js/Pages/Master/Rombel/Index.jsx`**:
   - Tambahkan tautan cepat **"Mapping Santri"** pada daftar rombel yang mengarahkan langsung ke `/kenaikan-kelas?tab=mapping&target_tahun_ajaran_id=...&target_kelas_id=...`.

### C. Pengujian (`tests/Feature/KurikulumTransitionAndKenaikanKelasTest.php`)
- Pastikan test membuka `/kenaikan-kelas` saat `raports` memiliki data di semester terbaru TA asal (menguji langsung regresi `keputusan_naik` pada kondisi terisi raport).
- Uji kasus saat belum ada TA yang lebih baru (`targetTa` tidak mundur ke TA lampau).
- Uji **Mapping Kelas Massal**: menempatkan santri tanpa kelas sekaligus & memindahkan sebagian santri dari satu kelas ke kelas lain pada TA yang sama (`status = 'mutasi'`), serta penolakan beda gender.
- Uji **Undo Kenaikan Kelas**: mengembalikan santri yang terlanjur diproses ke kelas asal.

---

## 4. Tahapan Eksekusi Bertahap

- [ ] **Fase 1 — Perbaikan Backend & Service (`KenaikanKelasController`, `AcademicTransitionService`, `routes/web.php`)**
  - Hapus query kolom `keputusan_naik`, perbaiki fallback `targetTa`, tambah saran `tinggal_kelas`, tambah method/route `mapMassal` dan `undo`.
- [ ] **Fase 2 — Pembaruan UI `KenaikanKelas/Index.jsx` & Tautan `Rombel/Index.jsx`**
  - Implementasi Tab *Kenaikan Kelas* (sinkronisasi checkbox + buat TA baru inline + riwayat/undo + responsif mobile) dan Tab *Mapping Kelas Massal*.
- [ ] **Fase 3 — Pengujian Otomatis & Verifikasi**
  - Tambah feature test lengkap pada `KurikulumTransitionAndKenaikanKelasTest.php`.
  - Jalankan `php vendor/bin/pint --dirty --format agent`, `npm run build`, dan `php artisan test --compact`.

---

## 5. Analisis Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Santri dipindahkan lewat Mapping Massal saat sudah punya nilai raport pada kelas lama di TA yang sama | Nilai raport tertinggal di kelas lama | Tampilkan peringatan jumlah santri yang sudah memiliki raport di semester berjalan, dan pertahankan proteksi mutasi/undo di service |
| Admin mencentang santri beda gender (`L` & `P`) sekaligus ke kelas khusus Ikhwan/Akhwat | Gagal validasi di backend | Filter/tandai ketidaksesuaian gender langsung di UI sebelum tombol submit aktif dan validasi ulang per item di `DB::transaction` |
| Undo kenaikan kelas dilakukan setelah raport semester di TA baru mulai diisi | Inkonsistensi data nilai pada TA baru | Tolak pembatalan secara atomik bila santri sudah memiliki record `raports` pada kelas tujuan di TA tujuan |
