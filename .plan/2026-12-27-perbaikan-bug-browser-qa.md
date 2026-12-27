# Rencana Perbaikan Bug Hasil Pengujian Browser QA

> **Status:** Selesai Diimplementasikan
> **Tanggal:** 2026-12-27
> **Sumber Temuan:** Pengujian browser real 10 akun peran pada `http://127.0.0.1:8000` (rekaman [recording.mp4](file:///C:/Users/Dokter%20Komputer/.gemini/antigravity-cli/brain/ead19fe3-e96d-4834-ac4f-41c13a2d7db3/recording.mp4))

---

## 1. Tujuan & Ruang Lingkup

Memperbaiki seluruh bug fungsional, ketidakkonsistenan data periode aktif, kejanggalan UI, serta kredensial akun demo yang ditemukan saat pengujian browser pada seluruh peran:

1. **[Bug Tinggi] Shell / Sidebar & Profil User Salah pada Halaman Sarpras (`/sarpras`)**
   - `resources/js/Pages/Pesantren/Sarpras/Index.jsx` tidak meneruskan prop `user={auth?.user}` ke `<ZenithShell>`, sehingga `ZenithShell` fallback ke identitas default `'TU / Admin'` (`super_admin`) dan menyembunyikan tombol Logout saat diakses oleh akun `sarpras` maupun peran non-admin lainnya.
   - Sekaligus memperkuat `resources/js/Components/ZenithShell.jsx` agar selalu fallback membaca `page.props?.auth?.user` apabila prop `user` lupa diteruskan halaman mana pun.
2. **[Bug Data & Konsistensi Periode] Tidak Ada Tahun Ajaran / Semester Aktif & Inkonsistensi Metrik Dashboard vs Modul**
   - Di database lokal saat ini, `TahunAjaran` (`is_active = false` semua) dan `Semester` (`is_active = false` semua) menyebabkan `/dashboard` menampilkan `"Belum Ada Periode"` dan KPI semester (`fauzi`, `pj_tahfidz`, `rifda`, `alvy`) bernilai `0`, sedangkan sub-halaman modul (`KesehatanController`, `Kbm`, `Tahfidz`) jatuh ke semester terbaru (`Genap · 2025 - 2026`) atau membaca lintas semester.
   - Memastikan mekanisme pengaktifan periode konsisten (mengaktifkan `Tahun Ajaran 2025 - 2026` & `Semester Ganjil` di DB demo + memastikan `RoleDashboardService` / `DashboardController` konsisten memakai semester aktif tunggal dan tidak mencampur data lintas semester saat periode null).
3. **[Bug UI Minor] 3 Teks Cacat di Halaman Master, Rapor, & Tahfidz**
   - `/manajemen-kelas`: `ManajemenKelasController` lupa menyertakan `kelas_count` pada prop `selectedTa`, sehingga kartu *Tahun Ajaran Aktif* menampilkan `"2025 - 2026 · undefined kelas"`.
   - `/rapor/nilai`: catatan kaki tabel menampilkan sintaks LaTeX mentah `$\ge$` alih-alih simbol `≥`.
   - `/tahfidz/setoran`: kolom `JUZ & HALAMAN` (desktop & mobile card) mem-prefix `"Juz "` pada nilai `row.juz` yang sudah berbentuk `"Juz 30"`, sehingga tampil `"Juz Juz 30"`.
4. **[Kredensial Demo] Akun `mudir` dan `putra` Tidak Bisa Login dengan `password`**
   - Di `PesantrenDemoSeeder`, `mudir` dan `putra` dibuat memakai `firstOrCreate` sehingga hash password lama dari seeder sebelumnya tidak ikut disamakan ke `SEED_DEFAULT_PASSWORD` (`password`).
   - Memperbarui seeder agar akun demo `mudir` dan `putra` disinkronkan password demonya secara aman, serta memperbarui database lokal demo dan memverifikasi ulang login keduanya di browser.

---

## 2. Kebutuhan Sistem & Dependensi

- Tidak ada penambahan paket/dependensi baru (`composer.json` dan `package.json` tetap).
- Pengujian regresi memakai PHPUnit (`php artisan test --compact`), `vendor/bin/pint --dirty --format agent`, `npm run build`, dan verifikasi ulang langsung di browser (`/browser` / Chrome DevTools).

---

## 3. Rancangan Teknis & Struktur Berkas

| Berkas / Target | Akar Masalah | Perubahan yang Direncanakan |
|---|---|---|
| `resources/js/Components/ZenithShell.jsx` | Jika halaman lupa mengirim prop `user`, `ZenithShell` memakai fallback `'super_admin'` & `'Tata Usaha'`. | Ambil `const resolvedUser = user ?? page.props?.auth?.user ?? null;` dan turunkan `userRole`, `userRoles`, `userPermissions`, `userInitials`, serta tombol Logout dari `resolvedUser`. |
| `resources/js/Pages/Pesantren/Sarpras/Index.jsx` | `usePage().props` belum mengambil `auth`, dan `<ZenithShell>` tidak menerima prop `user`. | Ambil `auth` dari `usePage().props` dan teruskan `user={auth?.user}` ke `<ZenithShell>`. |
| `app/Http/Controllers/Master/ManajemenKelasController.php` | Array `selectedTa` pada response Inertia tidak memiliki key `kelas_count`. | Tambahkan `'kelas_count' => $kelasList->count()` pada payload `selectedTa`. |
| `resources/js/Pages/Rapor/Nilai/Index.jsx` | Literal string `$\ge$` pada catatan kaki KKM (baris 511). | Ubah `$\ge$` menjadi `&ge;` (`≥`). |
| `resources/js/Pages/Tahfidz/Setoran/Index.jsx` | Template `` `Juz ${row.juz}` `` menggandakan kata `"Juz "` saat `row.juz` sudah berformat `"Juz 30"`. | Tambahkan helper `formatJuzLabel(juz)` yang hanya menambahkan awalan `"Juz "` jika belum diawali `juz` (case-insensitive), lalu pakai di mobile card & desktop table. |
| `app/Services/Dashboard/RoleDashboardService.php` & `app/Http/Controllers/DashboardController.php` | Saat `$semester === null`, sebagian query (`kesehatan`, `sarpras`, `musyrif`) tetap menghitung seluruh semester sementara bagian lain mengembalikan `0` dan halaman modul jatuh ke semester fallback. | Pastikan seluruh section pada `RoleDashboardService` memfilter `$semester?->id` secara konsisten (atau ketika `$semester === null`, tampilkan kondisi nol yang konsisten / selaras dengan kebijakan periode aktif tunggal). |
| `database/seeders/PesantrenDemoSeeder.php` & DB lokal | `mudir` dan `putra` memakai `firstOrCreate` sehingga password tidak tersinkron ke `'password'`; plus di DB lokal periode aktif sempat tidak ada yang `is_active = true`. | Pastikan `PesantrenDemoSeeder` menyinkronkan password demo untuk seluruh akun peran uji, aktifkan `Tahun Ajaran 2025 - 2026` & `Semester Ganjil` di DB lokal, dan pastikan hash password `mudir` & `putra` sesuai `password`. |
| `tests/Feature/...` | Belum ada regression test untuk prop `selectedTa.kelas_count` dan `Sarpras` / `RoleDashboard` scope. | Tambahkan/perbarui assertion test feature di PHPUnit (`ManajemenKelasTest` / `SarprasTest` / `RoleDashboardAndProgressTest`) untuk mencegah regresi. |

---

## 4. Tahapan Eksekusi Bertahap (Checklist)

### Fase 1: Perbaikan Shell, UI Minor, & Controller Prop
- [x] Perbarui `ZenithShell.jsx` agar fallback ke `page.props?.auth?.user` saat prop `user` tidak dikirim.
- [x] Teruskan `user={auth?.user}` di `resources/js/Pages/Pesantren/Sarpras/Index.jsx`.
- [x] Tambahkan `'kelas_count' => $kelasList->count()` pada `selectedTa` di `ManajemenKelasController.php`.
- [x] Perbaiki `$\ge$` → `&ge;` di `resources/js/Pages/Rapor/Nilai/Index.jsx`.
- [x] Terapkan helper `formatJuzLabel` di `resources/js/Pages/Tahfidz/Setoran/Index.jsx` agar tidak tampil `"Juz Juz ..."`.

### Fase 2: Konsistensi Periode Aktif & Seeder Akun Demo
- [x] Periksa & rapikan query tanpa `$semester` pada `RoleDashboardService.php` agar tidak menghitung lintas semester secara inkonsisten.
- [x] Perbarui `PesantrenDemoSeeder.php` agar seluruh akun demo (`mudir`, `putra`, dll.) selalu mendapat password demo standar saat seeder dijalankan.
- [x] Jalankan seeder / sinkronisasi DB lokal agar `Tahun Ajaran 2025 - 2026` (`Ganjil`) berstatus aktif dan akun `mudir` serta `putra` dapat login memakai `password`.

### Fase 3: Automated Tests & Build
- [x] Tambahkan/perbarui assertion feature test pada `tests/Feature/` untuk `ManajemenKelasController` (`selectedTa.kelas_count`) dan skenario terkait.
- [x] Jalankan `vendor/bin/pint --dirty --format agent`.
- [x] Jalankan `npm run build` untuk kompilasi aset frontend React/Inertia.
- [x] Jalankan PHPUnit suite terdampak (`php artisan test --compact ...`).

### Fase 4: Verifikasi Ulang Real di Browser
- [x] Uji ulang di browser:
  - Akun `sarpras` membuka `/sarpras` (pastikan sidebar, nama profil, dan tombol Logout sesuai `sarpras`, bukan `TU / Admin`).
  - Akun `mudir` dan `putra` berhasil login memakai `password` dan dashboard/fitur tampil sesuai amanah.
  - `/dashboard` menampilkan periode aktif `Ganjil · 2025 - 2026` dan KPI terisi (bukan `0`), serta metrik UKS selaras dengan `/kesehatan`.
  - `/manajemen-kelas` menampilkan jumlah kelas yang benar (bukan `undefined kelas`).
  - `/rapor/nilai` menampilkan `≥` (bukan `$\ge$`).
  - `/tahfidz/setoran` menampilkan `"Juz 30"`, `"Juz 7"`, dst. tanpa pengulangan `"Juz Juz"`.

---

## 5. Analisis Risiko & Mitigasi

- **Risiko 1 — Reset password di `PesantrenDemoSeeder` jika dijalankan pada environment non-demo:**
  - *Mitigasi:* `PesantrenDemoSeeder` memang seeder khusus simulasi demo (`SEED_DEFAULT_PASSWORD`), bukan seeder produksi (`JabatanRoleSeeder`). Tetap pertahankan penggunaan `env('SEED_DEFAULT_PASSWORD', 'password')`.
- **Risiko 2 — Perubahan `ZenithShell` memengaruhi halaman lain atau `Welcome.jsx`:**
  - *Mitigasi:* Gunakan `const resolvedUser = user ?? (disableRouteNavigation ? null : page.props?.auth?.user ?? null);` atau pastikan `Welcome.jsx` (preview/landing) tetap bisa memakai mode demo jika diperlukan.
- **Risiko 3 — Konsistensi test `RoleDashboardAndProgressTest` saat `$semester === null`:**
  - *Mitigasi:* Jalankan seluruh suite PHPUnit setelah perubahan `RoleDashboardService.php` untuk memastikan semua test tetap hijau.
