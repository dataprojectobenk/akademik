# Rencana Tahap 2: Autentikasi (`username`), RBAC, Layout Zenith UI & Auto-Deteksi Subfolder Apache (`domain/akademik`)

> **Status**: Selesai Diimplementasikan (Catatan: Portal Wali dipisah ke sibling `../portal-wali`)  
> **Tanggal**: 11 Desember 2026  
> **Acuan**: [00-architecture-decisions.md](file:///D:/Project/mafatih/akademik/.plan/00-architecture-decisions.md), [01-database-schema-raport.md](file:///D:/Project/mafatih/akademik/.plan/01-database-schema-raport.md), `zenith-ui`, `modern-web-guidance` (`autofill-sign-in-form`, `forms`, `navbar`)

---

## 1. Tujuan & Ruang Lingkup

Menyelesaikan **Tahap 2** pengembangan Aplikasi Akademik Pesantren Mafatih sekaligus menanamkan **deteksi otomatis lingkungan & subpath Apache (`domain/akademik`)** agar seluruh aset Vite/font, rute Inertia, form action, dan pemanggilan API berjalan identik baik di lokal (`http://localhost:8000`) maupun di server produksi Apache (`https://domain.com/akademik`).

### Cakupan Fitur
1. **Auto-Deteksi Lingkungan & Subfolder Apache (`/akademik`)**:
   - Deteksi otomatis `basePath` dan skema HTTPS di Laravel (`EnvironmentPathResolver` + `AppServiceProvider`) dari `APP_SUBPATH`, `ASSET_URL`, path `APP_URL`, header `X-Forwarded-Prefix`, atau `SCRIPT_NAME` Apache (termasuk kasus `/akademik/public/index.php`).
   - Konfigurasi dinamis `vite.config.js` agar build produksi (`assets/*.js`, `assets/*.css`, dan `@font-face` pada `fonts-*.css`) menggunakan `base` subpath yang tepat (`APP_SUBPATH` / `ASSET_URL` / subpath `APP_URL`).
   - Root `.htaccess` (untuk hosting yang mengarahkan `domain/akademik` langsung ke folder proyek, aman memblokir `.env`/`.git`/`storage`) + `public/.htaccess`.
   - Shared props `basePath` & `baseUrl` di `HandleInertiaRequests` + helper frontend `resources/js/lib/url.js` (`appUrl()`, `apiUrl()`, `assetUrl()`) agar tidak ada URL/API yang memanggil root `/` secara keliru.
2. **Autentikasi Multi-Gate & RBAC**:
   - Login Internal berbasis **`username` + `password`** (tanpa `email`) dengan validasi `is_active === true` dan `username !== null`.
   - Tab Login **Portal Wali Santri** berbasis **`nis` + `password`** yang disiapkan untuk verifikasi *server-to-server* ke `kasa_apps` (`KantinAuthService` + guard `santri` terpisah, dengan pesan error ramah jika layanan kantin sedang tidak terjangkau).
   - Middleware RBAC (`EnsureUserHasRole` dengan alias `role`) untuk membatasi akses per peran (`super_admin`, `mudir`, `wali_kelas`, `ustadz`, `musyrif`).
   - Pengalihan rute `/` → mengarah ke `/dashboard` jika sudah login atau `/login` (atau landing ringkas menuju login) jika belum login.
3. **Proteksi Serangan Request API (Rate Limiting) & Token Kadaluarsa 1 Hari**:
   - **Rate Limiting Berlapis** (`RateLimiter` di `AppServiceProvider` + middleware `throttle` pada rute web/login & API):
     - `login`: maks **5 percobaan / menit** per kombinasi `username|nis` + IP.
     - `api`: maks **60 request / menit** per `user_id` atau IP (mengembalikan HTTP `429 Too Many Requests` JSON + header `Retry-After`).
     - `api-sensitive`: maks **20 request / menit** untuk endpoint integrasi `kasa_apps` / proses berat agar mencegah amplifikasi beban server.
   - **Token API (`laravel/sanctum`) dengan Masa Berlaku 1 Hari & Auto-Prune**:
     - `expiration` dikonfigurasi ke **`1440` menit (1 hari / 24 jam)**.
     - Custom `PersonalAccessToken` (menggunakan trait `MassPrunable`) + `Sanctum::authenticateAccessTokensUsing(...)` sehingga token yang sudah melewati 1 hari **atau tidak digunakan selama 1 hari (`last_used_at`)** otomatis ditolak dan **dihapus otomatis dari database** via Laravel Scheduler (`routes/console.php` menjalankan `model:prune` setiap jam).
4. **Antarmuka Zenith UI Terintegrasi Auth**:
   - Halaman `Pages/Auth/Login.jsx` bertema Zenith UI (Light/Dark) sesuai panduan aksesibilitas `autofill-sign-in-form` & `forms` (`<form>`, `<label>`, `autocomplete="username"`, `spellcheck="false"`, `autoCapitalize="none"`, `autocomplete="current-password"`, tombol intip password, *Ingat saya*).
   - Integrasi `ZenithShell.jsx` dengan user aktif (`auth.user.nama_lengkap`, `auth.user.role`), menu sidebar terfilter per peran, tombol **Keluar** (`POST` ke `appUrl('/logout')`), serta halaman `Pages/Dashboard.jsx` sesuai peran.

---

## 2. Kebutuhan Sistem & Dependensi

- Menggunakan stack terpasang (Laravel `13.x`, Inertia `3.8`, React `19.3`, Tailwind CSS `v4`, MySQL `db_akademik_mafatih`).
- **Paket Tambahan**: `laravel/sanctum` (`composer require laravel/sanctum`) untuk manajemen token API yang mendukung masa kadaluarsa dan pembersihan otomatis.
- Konfigurasi `.env` & `.env.example` ditambah variabel opsional, serta disediakan berkas template khusus server Apache **[`.env.apache.example`](file:///D:/Project/mafatih/akademik/.env.apache.example)** (siap disalin menjadi `.env` di server produksi Apache):
  ```env
  APP_ENV=production
  APP_DEBUG=false
  APP_URL=https://domain-anda.com/akademik
  APP_SUBPATH=/akademik
  ASSET_URL=/akademik
  FORCE_HTTPS=true
  SANCTUM_TOKEN_EXPIRATION=1440
  ```
  *(Jika `APP_SUBPATH`/`ASSET_URL` dikosongkan, sistem otomatis mendeteksi dari `APP_URL` atau `Request` Apache yang masuk).*

---

## 3. Rancangan Teknis & Struktur Berkas

### A. Deteksi Lingkungan & Subfolder Apache
1. `app/Support/EnvironmentPathResolver.php`:
   - `resolveBasePath(?Request $request = null): string` → mengembalikan `''` (root) atau `'/akademik'` (tanpa trailing slash).
   - Urutan prioritas deteksi:
     1. `APP_SUBPATH` atau `ASSET_URL` (jika diisi eksplisit di `.env`).
     2. Path dari `APP_URL` jika `APP_ENV === 'production'` dan memiliki subpath.
     3. Runtime `Request`: header `X-Forwarded-Prefix`, atau `SCRIPT_NAME` yang dibersihkan dari `/public/index.php` dan `/index.php`.
2. `app/Providers/AppServiceProvider.php`:
   - Memaksa `URL::forceRootUrl(...)` ketika berada di belakang subfolder/reverse proxy sehingga `url()`, `route()`, `asset()`, dan redirect Laravel selalu menyertakan `/akademik`.
   - Memaksa `URL::forceScheme('https')` bila `FORCE_HTTPS=true` atau `X-Forwarded-Proto: https`.
   - Menyelaraskan `Vite::useAssetUrl(...)` apabila `ASSET_URL` kosong tetapi `basePath` terdeteksi (mis. `/akademik`).
3. `vite.config.js` & `package.json`:
   - Membaca `.env` via `loadEnv` untuk menentukan `base` (`${basePath}/build/` saat `command === 'build'` dan `basePath !== ''`).
   - Menambah script `"build:subdir": "cross-env ..."` atau skrip Node lintas-OS di `package.json` (Windows PowerShell & Linux) agar build untuk `/akademik` cukup 1 perintah (`npm run build:akademik`) meskipun `.env` lokal memakai `localhost:8000`.
4. `.htaccess` (root proyek), `public/.htaccess`, & `.env.apache.example`:
   - Root `.htaccess` memblokir akses ke berkas sensitif (`.env`, `.git`, `composer.*`, `artisan`) serta meneruskan seluruh request ke `public/$1`.
   - `.env.apache.example` berisi konfigurasi lengkap siap pakai untuk server Apache di subfolder `/akademik` (MySQL `db_akademik_mafatih`, `APP_SUBPATH=/akademik`, `ASSET_URL=/akademik`, `FORCE_HTTPS=true`, `SESSION_PATH=/akademik`, `SANCTUM_TOKEN_EXPIRATION=1440`, dan placeholder `KANTIN_API_*`).
5. `resources/views/app.blade.php`, `app/Http/Middleware/HandleInertiaRequests.php`, & `resources/js/lib/url.js`:
   - Menyuntikkan `window.__APP_BASE_PATH__` + shared prop `basePath`, dan menyediakan `appUrl()`, `apiUrl()`, `assetUrl()` di frontend.

### B. Autentikasi & RBAC
1. `config/auth.php` & `config/services.php`:
   - Tambah konfigurasi `services.kantin` (`base_url`, `key`, `secret`, `timeout`) dari `.env` (`KANTIN_API_*`).
   - Tambah guard `santri` (`session` + provider `santris`) pada `config/auth.php` untuk sesi Wali Santri.
2. `app/Http/Requests/Auth/LoginRequest.php`:
   - Validasi `username` (`required|string`), `password` (`required|string`), `remember` (`boolean`).
   - Cek `Auth::attempt(['username' => ..., 'password' => ..., 'is_active' => true], $remember)` dengan rate limiter (5 percobaan/menit) agar akun nonaktif atau tanpa `username` tidak bisa masuk.
3. `app/Services/Kantin/KantinAuthService.php`:
   - Mengirim `POST /santri/verify-login` ber-header HMAC (`X-API-KEY`, `X-TIMESTAMP`, `X-SIGNATURE`) ke `kasa_apps`, dengan `timeout` terkonfigurasi dan *graceful error* bila layanan kantin offline.
4. `app/Http/Controllers/Auth/AuthenticatedSessionController.php` & `WaliLoginController.php`:
   - `create()` merender `Pages/Auth/Login`.
   - `store()` login internal (`username`) -> regenerate session -> redirect intended ke `/dashboard`.
   - `storeWali()` login wali (`nis` + `password`) -> verifikasi via `KantinAuthService` -> login ke guard `santri` -> redirect ke `/wali/dashboard`.
   - `destroy()` logout guard aktif -> invalidate session -> redirect ke `/login`.
5. `app/Http/Middleware/EnsureUserHasRole.php` (alias `role` di `bootstrap/app.php`):
   - Memeriksa `$request->user()->role` termasuk dalam daftar peran yang diizinkan (mengembalikan HTTP `403` bila tidak berwenang).
### C. Keamanan API (Rate Limiting & Token 1 Hari Auto-Prune)
1. `routes/api.php` & `bootstrap/app.php`:
   - Mendaftarkan file `routes/api.php` pada `Application::configure()->withRouting(..., api: __DIR__.'/../routes/api.php')` dengan middleware `throttle:api`.
   - Endpoint contoh kesiapan API (`/api/v1/health`, `/api/v1/auth/token`, `/api/v1/auth/me`, `/api/v1/auth/logout`) untuk menguji proteksi rate limit & siklus hidup token.
2. `app/Providers/AppServiceProvider.php`:
   - `RateLimiter::for('login', ...)` (5/menit per identifier + IP).
   - `RateLimiter::for('api', ...)` (60/menit per user/IP, respons JSON `429`).
   - `RateLimiter::for('api-sensitive', ...)` (20/menit per user/IP).
   - `Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class)` dan `Sanctum::authenticateAccessTokensUsing(...)` untuk menolak token yang tidak aktif >= 24 jam (`last_used_at`).
3. `app/Models/PersonalAccessToken.php` & `config/sanctum.php`:
   - `'expiration' => (int) env('SANCTUM_TOKEN_EXPIRATION', 1440)` (1 hari = 1440 menit).
   - Trait `MassPrunable`: query `prunable()` menghapus token di mana `expires_at <= now()` **atau** (`last_used_at IS NOT NULL AND last_used_at <= now()->subDay()`) **atau** (`last_used_at IS NULL AND created_at <= now()->subDay()`).
4. `routes/console.php`:
   - Menjadwalkan `Schedule::command('model:prune', ['--model' => [PersonalAccessToken::class]])->hourly();` agar token kadaluarsa/tidak terpakai dihapus otomatis (di server Apache dijalankan lewat cron `* * * * * php artisan schedule:run`).

### D. Antarmuka Zenith UI Terintegrasi Auth
- `app/Http/Controllers/DashboardController.php`, `resources/js/Pages/Auth/Login.jsx`, `resources/js/Pages/Dashboard.jsx`, dan `resources/js/Pages/Wali/Dashboard.jsx`:
  - Dashboard terautentikasi bertema **Zenith UI** menggunakan `ZenithShell.jsx` yang menampilkan menu & statistik sesuai peran pengguna (data live dari tabel `santris`, `kelas`, `kelas_mata_pelajarans`, `raports`).

---

## 4. Tahapan Eksekusi Bertahap

- [x] **Fase 1 — Deteksi Lingkungan & Subfolder Apache (`/akademik`)**: Membuat `EnvironmentPathResolver`, konfigurasi `AppServiceProvider`, pembaruan `vite.config.js` + `package.json`, `.htaccess` root, `.env.apache.example`, serta `HandleInertiaRequests` + `resources/js/lib/url.js`.
- [x] **Fase 2 — Instalasi Sanctum, Rate Limiting & Backend Auth/RBAC**: Memasang `laravel/sanctum`, mengonfigurasi `expiration = 1440` + `PersonalAccessToken` (`MassPrunable`) + scheduler `routes/console.php`, `RateLimiter` (`login`, `api`, `api-sensitive`), `routes/api.php`, `LoginRequest`, `AuthenticatedSessionController`, `EnsureUserHasRole`, dan routing `routes/web.php` *(Portal Wali tidak dibuat ulang karena ada di proyek sibling `../portal-wali`)*.
- [x] **Fase 3 — Antarmuka Zenith UI Auth & Dashboard**: Membangun `Pages/Auth/Login.jsx`, memperbarui `ZenithShell.jsx` (menu berbasis role + logout menggunakan `appUrl()`), membangun `Pages/Dashboard.jsx`, serta mengarahkan `/` sesuai status login.
- [x] **Fase 4 — Pengujian & Verifikasi Build**: Menulis Feature Test (login `username`, blokir nonaktif, rate limit `429` pada login & API, kadaluarsa token 1 hari + pruning otomatis token tidak terpakai, RBAC `403`/`200`, simulasi subfolder `/akademik`), serta menjalankan `npm run build:akademik`, `npm run build`, dan `php artisan test`.

---

## 5. Analisis Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Asset CSS/Font Vite masih meminta `/build/...` saat berada di `/akademik` | Font & style gagal dimuat di Apache subfolder | `vite.config.js` otomatis membaca `APP_BASE_PATH`/`ASSET_URL`/subpath `APP_URL`, ditambah script `npm run build:akademik` khusus build produksi subfolder. |
| Redirect Laravel atau link Inertia mengarah ke domain root `/` alih-alih `/akademik/` | Error 404 saat klik menu atau submit form login | `AppServiceProvider` memaksa root URL dengan `basePath`, dan seluruh navigasi/form frontend wajib memakai helper `appUrl()` / `apiUrl()`. |
| Akses langsung ke `.env` atau `storage/` jika DocumentRoot Apache berada di root folder proyek | Kebocoran konfigurasi | Root `.htaccess` memblokir seluruh dotfile dan direktori internal Laravel sebelum meneruskan request ke `public/`. |
| Layanan `kasa_apps` sedang tidak aktif saat Wali Santri mencoba login | Crash/500 Unhandled Exception | `KantinAuthService` membungkus panggilan HTTP dengan `try/catch` & timeout singkat lalu menampilkan pesan validasi yang jelas. |
| Flooding / Brute-force request API berulang kali | CPU/worker Apache penuh hingga server down | Middleware `throttle` (`login`: 5/mnt, `api`: 60/mnt, `api-sensitive`: 20/mnt) mengembalikan HTTP `429` sebelum menyentuh query berat. |
| Penumpukan token API usang / token bocor tetap aktif selamanya | Celah keamanan & pembengkakan tabel token | `SANCTUM_TOKEN_EXPIRATION=1440` (1 hari) + `PersonalAccessToken` (`MassPrunable`) + scheduler `model:prune` tiap jam menghapus token kadaluarsa maupun yang tidak dipakai ≥ 1 hari. |
