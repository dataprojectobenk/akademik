# Rencana Implementasi: Notifikasi Otomatis Santri Izin Belum Kembali untuk Guru Pengampu & Absensi KBM

> **Tanggal:** 28 Desember 2026  
> **Status:** Selesai Diimplementasikan  
> **Basis Kode:** `D:\Project\mafatih\akademik`

---

## 1. Hasil Pemeriksaan Alur Program Saat Ini

Dari penelusuran langsung pada alur kode program, ditemukan **3 celah utama** antara alur **Sakit (UKS)** dan **Izin Keluar/Pulang (`PesantrenPerizinan`)**:

1. **Halaman `Isi Jurnal & Absensi KBM` (`/kbm/jurnal`) Belum Terhubung ke `PesantrenPerizinan`:**
   - Saat ini `KbmAbsensiService::resolveHealthStatusesForKelas()` dan `KbmJurnalController::index()` baru memeriksa tabel `kesehatan_perawatans` (UKS).
   - Dampaknya: jika ada santri sedang izin (`StatusPerizinan::Keluar` dan `tanggal_kembali_aktual === null`), guru pengampu yang membuka `/kbm/jurnal` **tidak menerima banner info izin**, **tidak melihat badge status izin pada baris santri**, dan **status absensi santri tidak otomatis ter-set `Izin`** (berbeda dengan santri sakit UKS yang otomatis mendapat pill `Info UKS`, badge di daftar santri, dan status `Sakit` otomatis).
2. **Anomali Status `Terlambat` vs `Belum Kembali` di Dashboard (`RoleDashboardService`):**
   - Pada `PelanggaranPerizinanService::markPerizinanReturned()`, status `StatusPerizinan::Terlambat` (*Kembali Terlambat*) baru dicatat **ketika santri SUDAH kembali ke pondok** (`tanggal_kembali_aktual !== null`).
   - Sementara santri yang **sedang izin & belum kembali** (baik masih dalam batas waktu maupun sudah melewati `estimasi_kembali`) tetap berstatus `StatusPerizinan::Keluar` dengan `tanggal_kembali_aktual === null`.
   - Saat ini `RoleDashboardService` (`buildPengampuMapelSection()`, `buildWaliKelasSection()`, `buildMudirSection()`) memakai `whereIn('status', [Keluar, Terlambat])`, sehingga:
     - Santri yang **sudah kembali** (status `Terlambat`) masih muncul sebagai berhalangan izin.
     - Santri berstatus `Keluar` yang **melewati estimasi kembali** belum ditandai jelas sebagai *Belum Kembali (Melewati Estimasi)*.
   - Selain itu, pada `buildPengampuMapelSection()`, daftar `santri_berhalangan` menumpuk `sakitRows` (limit 6) lalu `izinRows` (limit 6) kemudian dipotong `array_slice(..., 0, 8)`, sehingga bila ada banyak santri sakit, data santri izin berisiko terpotong.
3. **Batas Tanggal di `AbsensiHarianService::resolveAutoFlagsForKelas()`:**
   - Deteksi `izin_by_santri` di `/absensi-harian` memakai syarat `whereDate('estimasi_kembali', '>=', $tanggal)`. Jika santri belum kembali melewati `estimasi_kembali` (*overdue*), deteksi otomatisnya berhenti meski santri masih berada di luar pondok (`status = keluar`, `tanggal_kembali_aktual = null`).

---

## 2. Tujuan & Ruang Lingkup

Menyamakan perlakuan informasi otomatis **santri izin belum kembali** dengan **santri sakit UKS** bagi guru pengampu mata pelajaran (dan menyelaraskan deteksi izin di dashboard & absensi harian):
- **Guru Pengampu di `/kbm/jurnal`:** otomatis menerima banner **Info Izin**, badge status pada baris santri (termasuk penanda bila melewati estimasi kembali), dan pre-select status absensi `Izin` beserta keterangan keperluan izin saat mengisi jurnal pertemuan baru.
- **Guru Pengampu (dan Wali Kelas/Mudir) di `/dashboard`:** blok *Info Santri Sakit UKS / Izin di Kelas yang Anda Ajar* menampilkan seluruh santri yang benar-benar masih belum kembali (`status = keluar` & `tanggal_kembali_aktual = null`), dibedakan jelas antara `Sakit UKS`, `Izin Keluar`, dan `Belum Kembali (Lewat Estimasi)`, serta tidak ikut menampilkan santri yang sudah kembali (`kembali` / `terlambat`).
- **Absensi Harian Pesantren (`/absensi-harian`):** tetap mendeteksi santri berstatus `keluar` yang belum kembali meski telah melewati tanggal estimasi kembali.

---

## 3. Kebutuhan Sistem & Dependensi

- Backend: Laravel 13 (`KbmAbsensiService`, `KbmJurnalController`, `AbsensiHarianService`, `PelanggaranPerizinanService`, `RoleDashboardService`).
- Frontend: Inertia React (`resources/js/Pages/Kbm/Jurnal/Index.jsx`, `resources/js/Components/Dashboard/AcademicSections.jsx`), rebuild Vite asset (`APP_SUBPATH='/'`, `ASSET_URL='/'`, `APP_ENV='local'` untuk dev lokal, serta memastikan compatibility produksi).
- Pengujian: PHPUnit (`tests/Feature/KbmJurnalAndKesehatanTest.php`, `tests/Feature/AbsensiHarianPesantrenTest.php`), Pint formatter.

---

## 4. Rancangan Teknis & Struktur Berkas

### 4.1 Layanan & Kontroler Backend
1. **`app/Services/Kbm/KbmAbsensiService.php`**
   - Tambah method `resolveIzinStatusesForKelas(Kelas $kelas, string $tanggal): array`:
     - Mengambil `santri_id` aktif di `$kelas`.
     - Query `PesantrenPerizinan` pada santri kelas tersebut dengan syarat:
       - `tanggal_kembali_aktual === null`, AND
       - Salah satu kondisi:
         - `status === StatusPerizinan::Keluar->value` dengan `tanggal_keluar <= $tanggal` (mencakup izin aktif maupun *overdue* yang belum kembali), ATAU
         - `status === StatusPerizinan::Disetujui->value` dengan `tanggal_keluar <= $tanggal` dan `estimasi_kembali >= $tanggal`.
     - Menghitung `is_overdue` memakai `PelanggaranPerizinanService::resolveDeadline()` terhadap tanggal/referensi waktu saat ini (atau akhir hari `$tanggal` / `now()` bila tanggal hari ini).
     - Mengembalikan map `by_santri` berisi: `perizinan_id`, `santri_id`, `nama_lengkap`, `nis`, `jenis_izin`, `jenis_label`, `status`, `status_label`, `is_overdue`, `keperluan`, `tanggal_keluar`, `estimasi_kembali`, `jam_estimasi_kembali`.
2. **`app/Http/Controllers/Kbm/KbmJurnalController.php`**
   - Pada `index()`:
     - Panggil `$izinAlerts = $activeKelas ? $this->kbmService->resolveIzinStatusesForKelas($activeKelas, $tanggal) : [];`.
     - Kirim prop `izinBannerAlerts => array_values($izinAlerts)`.
     - Pada mapping `$roster`:
       - Tambahkan key `'active_izin' => $activeIzin`.
       - Bila `! $editingJurnal`:
         - Jika `$approvedHealth !== null`: pre-select `sakit` (prioritas kesehatan tetap di atas).
         - Else jika `$activeIzin !== null`: pre-select `'izin'` dengan keterangan default `"{$activeIzin['jenis_label']}: {$activeIzin['keperluan']}"` (dipotong rapi bila panjang).
3. **`app/Services/Pesantren/AbsensiHarianService.php`**
   - Pada `resolveAutoFlagsForKelas(Kelas $kelas, string $tanggal)`:
     - Ubah query `$izinRecords` agar `status = Keluar` + `tanggal_kembali_aktual IS NULL` + `tanggal_keluar <= $tanggal` tetap terdeteksi walaupun sudah melewati `estimasi_kembali` (tambahkan penanda `Belum kembali / lewat estimasi`), sedangkan `status = Disetujui` tetap memakai rentang `tanggal_keluar <= $tanggal <= estimasi_kembali`.
4. **`app/Services/Dashboard/RoleDashboardService.php`**
   - Pada `buildPengampuMapelSection()` & `buildWaliKelasSection()`:
     - Query santri sedang izin / belum kembali: `where('status', StatusPerizinan::Keluar->value)->whereNull('tanggal_kembali_aktual')` (tidak memasukkan `StatusPerizinan::Terlambat` yang sudah kembali).
     - Evaluasi `is_overdue` menggunakan `PelanggaranPerizinanService::isCurrentlyOverdue()` (di-inject melalui constructor atau helper).
     - Bedakan `jenis`: `'Izin Keluar'` vs `'Izin Belum Kembali'` (saat `is_overdue`), dan tampilkan detail `keperluan` + `estimasi_kembali` pada `keterangan`.
     - Pada `buildPengampuMapelSection()`, pastikan daftar `santri_berhalangan` menampung keduanya tanpa memotong `izinRows` akibat `sakitRows` (naikkan batas/gabungkan proporsional hingga misal `12` entri).

### 4.2 Antarmuka Frontend (React / Inertia)
5. **`resources/js/Pages/Kbm/Jurnal/Index.jsx`**
   - Terima prop `izinBannerAlerts = []`.
   - Tambahkan state `izinExpanded` (mirip `healthExpanded`) dan pill tombol **`Info Izin: {izinBannerAlerts.length} santri di luar pondok`** di sebelah tombol `Info UKS` pada panel filter atas, lengkap dengan rincian expandable (nama, NIS, jenis izin, keperluan, status/estimasi kembali, serta informasi otomatis ditandai Izin di absensi).
   - Pada Tab **2. Absensi Santri**, tampilkan alert info biru jika `izinBannerAlerts.length > 0` di bawah alert `Info UKS`.
   - Pada baris santri di `$roster`, tampilkan badge status izin (`Sedang Keluar / Pulang` atau `Lewat Est. Kembali`) ketika `row.active_izin` ada (mengikuti pola badge UKS `row.approved_health` / `row.pending_health`).
6. **`resources/js/Components/Dashboard/AcademicSections.jsx`**
   - Perbarui tampilan item `santri_berhalangan` pada `PengampuMapelSection`:
     - Gunakan styling warna terpisah untuk `Sakit UKS` (amber), `Izin Keluar` (sky), dan `Lewat Estimasi` / `Belum Kembali` (rose).
     - Perbarui teks label kartu bila perlu agar jelas mencerminkan `Info Santri Sakit UKS & Izin Belum Kembali di Kelas yang Anda Ajar`.

### 4.3 Pengujian
7. **`tests/Feature/KbmJurnalAndKesehatanTest.php` & `tests/Feature/AbsensiHarianPesantrenTest.php`**
   - Tambah pengujian integrasi KBM Jurnal + Perizinan (status `keluar` aktif, status `keluar` lewat estimasi/overdue, dan status `kembali`/`terlambat` yang sudah pulang sehingga tidak muncul lagi).
   - Pastikan test dashboard `RoleDashboardService` / `DashboardTest` memverifikasi santri `keluar` belum kembali muncul pada dashboard pengampu mapel sedangkan `terlambat` (sudah kembali) tidak muncul sebagai masih di luar pondok.

---

## 5. Tahapan Eksekusi Bertahap

- [x] **Fase 1:** Implementasi backend di `KbmAbsensiService`, `KbmJurnalController`, `AbsensiHarianService`, dan `RoleDashboardService`.
- [x] **Fase 2:** Pembaruan antarmuka UI di `Kbm/Jurnal/Index.jsx` dan `AcademicSections.jsx`, lalu build aset Vite.
- [x] **Fase 3:** Penambahan & eksekusi feature test PHPUnit (`KbmJurnalAndKesehatanTest`, `AbsensiHarianPesantrenTest`, `DashboardTest`, `PelanggaranAndPerizinanTest`) + `vendor/bin/pint --dirty --format agent`.
- [x] **Fase 4:** Verifikasi live di browser sebagai Ustadz Pengajar `zaki` pada `/dashboard` dan `/kbm/jurnal` (`7A Ikhwan`, `2026-12-28`) lulus seluruh skenario (`Info Izin` pill, banner tab 2, badge `Izin · Lewat Estimasi`, dan auto pre-select `Izin`).

---

## 6. Analisis Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Santri izin berstatus `keluar` bertepatan dengan status `sakit` UKS | Status ganda saat pre-select absensi KBM | Berikan prioritas terurut (`Sakit UKS` lebih dulu untuk status awal `sakit`, namun tetap tampilkan badge info `active_izin` bila ada). |
| Edit jurnal KBM lama (`$editingJurnal`) tertimpa status izin hari ini | Merusak data absensi historis | Pre-select otomatis hanya berlaku saat `! $editingJurnal`, sama seperti aturan `approved_health`. |
| Santri `terlambat` (sudah kembali) terdeteksi masih keluar di dashboard | Guru mengira santri belum di kelas | Query dashboard khusus mengecek `status = Keluar` dan `tanggal_kembali_aktual IS NULL`; status `Terlambat` hanya dihitung pada metrik riwayat keterlambatan kembali. |
| Perbedaan tanggal `today` vs tanggal yang dipilih guru di form `/kbm/jurnal` | Guru mengisi jurnal tanggal kemarin/tertentu | `resolveIzinStatusesForKelas($kelas, $tanggal)` menggunakan parameter `$tanggal` dari form KBM agar akurat terhadap tanggal pertemuan mapel. |
