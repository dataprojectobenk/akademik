# Rencana Implementasi — API Read-Only E-Rapor (`akademik`) & Konfigurasi `.env` Local/Production (`portal-wali`)

> **Tanggal**: 12 Desember 2026  
> **Lingkup Proyek**:  
> - `D:\Project\mafatih\akademik` (Penyempurnaan Tahap 5: API Read-Only E-Rapor)  
> - `D:\Project\mafatih\portal-wali` (Konfigurasi `.env` Local & Production, Vite base path, Apache SPA fallback)  
> - `D:\Project\mafatih\kasa_apps` (Opsional/Direkomendasikan: BFF Proxy server-to-server sesuai ADR-001)

---

## 1. Kondisi Saat Ini & Masalah yang Diselesaikan

1. **`akademik`** sudah memiliki modul web E-Rapor lengkap (`CetakRaportController::buildPrintableDocument()`), tetapi belum memiliki endpoint API *read-only* di `routes/api.php` untuk diambil oleh ekosistem Portal Wali Santri.
2. **`portal-wali`** saat ini baru memiliki satu file `.env` berisi `VITE_API_URL=https://pesantren.mafatih.or.id/kantin/api/v1`:
   - `vite.config.js` masih menanam proxy hardcoded ke `https://pesantren.mafatih.or.id`.
   - `<BrowserRouter>` di `src/App.jsx` dan redirect `window.location.href = '/login'` di `src/services/api.js` belum membaca `BASE_URL` / `VITE_APP_BASE_PATH`, sehingga berisiko 404 bila di-deploy di subfolder Apache (seperti `/wali`).
   - Belum ada `.htaccess` untuk routing SPA React ketika halaman di-refresh pada hosting Apache.
3. **Aturan Keamanan (ADR-001 & Security Guidelines)**:
   - Aplikasi React (`portal-wali`) berjalan di browser publik sehingga **tidak boleh menyimpan API Key / HMAC Secret rahasia** di variabel `VITE_*`.
   - Token login Portal Wali berada di `kasa_apps` (`ability:santri`), sehingga cara paling aman adalah **Server-to-Server BFF melalui `kasa_apps`** (atau aplikasi server internal berotorisasi), sehingga `nis` santri dikunci dari token terautentikasi (`$request->user()->nis`, anti-IDOR) dan secret HMAC tetap berada di `.env` server.

---

## 2. Rancangan Teknis Per Proyek

### A. Proyek `akademik` — API Read-Only E-Rapor (`Tahap 5`)

1. **Konfigurasi Layanan (Tanpa Secret Hardcoded)**
   - Tambahkan konfigurasi pada `config/services.php` dan placeholder di `.env.example`:
     ```env
     PORTAL_WALI_API_KEY=change-this-portal-wali-api-key
     PORTAL_WALI_API_SECRET=change-this-portal-wali-hmac-secret
     ```
2. **Refactor DRY Pembentuk Dokumen E-Rapor**
   - Pindahkan `buildPrintableDocument()` dan `buildCoverPayload()` dari `App\Http\Controllers\Rapor\CetakRaportController` ke `App\Services\Raport\RaportWorkspaceService` agar tampilan Web Cetak PDF (`PrintRaport.jsx`) dan JSON API Portal Wali menggunakan sumber logika tunggal yang konsisten.
3. **Middleware Keamanan Hybrid (`EnsurePortalWaliApiAuthorized`)**
   - Registrasikan alias middleware `'portal_wali.auth'` di `bootstrap/app.php`:
     - **Jalur 1 (Server-to-Server BFF)**: Validasi header `X-API-KEY` (`hash_equals` terhadap `config('services.portal_wali.api_key')`). Jika `PORTAL_WALI_API_SECRET` diisi, wajibkan `X-TIMESTAMP` (toleransi ±300 detik untuk cegah *replay attack*) dan `X-SIGNATURE` (`hash_hmac('sha256', "{$timestamp}.{$method}.{$path}", $secret)`).
     - **Jalur 2 (Bearer Token Internal API Client)**: Mengizinkan user aktif dengan token Sanctum `auth:sanctum` yang memiliki izin `rapor.cetak` / `santri.view` (atau `super_admin` / `mudir`).
     - **Fail-Closed**: Jika kredensial/token tidak valid atau key server belum dikonfigurasi, kembalikan `401 Unauthorized`.
4. **Endpoint Read-Only di `routes/api.php` (`/api/v1/portal-wali/...`, throttle `api-sensitive`)**
   - `GET /api/v1/portal-wali/santri/{nis}/semesters`
     - Mengembalikan profil ringkas santri aktif (bukan terhapus) dan daftar semester yang sudah memiliki raport berstatus **`published`**.
   - `GET /api/v1/portal-wali/santri/{nis}/raport` (opsional `?semester_id={id}`; default mengambil raport `published` terbaru)
     - Mengembalikan struktur lengkap hasil belajar (`lembaga`, `periode`, `santri`, `rekap`, `mapel_pokok`, `mapel_tambahan`, `ekskuls`, `sikaps`, `perilakus`, `absensi`, `prestasis`, `catatan_asatidz`, `tanggapan_orang_tua`, `available_semesters`).
     - **Proteksi ketat**: Raport berstatus `draft` atau `final` **tidak akan pernah dikembalikan** (`404` jika belum ada yang `published`).
5. **Pengujian Otomatis (`tests/Feature/PortalWaliRaportApiTest.php`)**
   - Uji akses ditolak (`401`) tanpa key/token, signature salah, dan timestamp kedaluwarsa.
   - Uji akses berhasil via `X-API-KEY` + HMAC signature maupun via Bearer token Sanctum.
   - Pastikan hanya raport `published` yang muncul (raport `draft` & `final` tetap tersembunyi).

---

### B. Proyek `portal-wali` — Pengaturan `.env` Local & Production + Deploy Ready

1. **Keputusan Deploy & Environment User (Final)**
   - **Domain Production**: `https://walisantri.mafatih.or.id` (`VITE_APP_BASE_PATH=/`, bukan subfolder).
   - **Target Dev Lokal (`npm run dev`)**: Proxy API mengarah ke `http://127.0.0.1:8000` (`VITE_DEV_PROXY_TARGET=http://127.0.0.1:8000`, `VITE_API_URL=/api/v1`).
   - **Cakupan Eksekusi**: Lengkap (`akademik` API → `kasa_apps` BFF → `portal-wali` env/deploy + menu/halaman E-Rapor).

2. **Pemisahan File Environment (Standar Vite)**
   - `.env.example`: template dokumentasi seluruh variabel environment (`VITE_APP_NAME`, `VITE_APP_BASE_PATH`, `VITE_API_URL`, `VITE_DEV_PROXY_TARGET`).
   - `.env.development`: setelan standar pengerjaan lokal (`npm run dev`):
     - `VITE_APP_BASE_PATH=/`
     - `VITE_API_URL=/api/v1` (melewati Vite dev proxy ke `http://127.0.0.1:8000`, sehingga zero CORS saat local dev).
     - `VITE_DEV_PROXY_TARGET=http://127.0.0.1:8000` (dapat di-override pribadi via `.env.local`).
   - `.env.production`: setelan siap build produksi (`npm run build`):
     - `VITE_APP_BASE_PATH=/`
     - `VITE_API_URL=https://pesantren.mafatih.or.id/kantin/api/v1`
     - `VITE_PUBLIC_URL=https://walisantri.mafatih.or.id`
3. **Penyesuaian Kode SPA agar Agnostik terhadap Subfolder & Subdomain**
   - `vite.config.js`: gunakan `loadEnv(mode, process.cwd(), '')` untuk mengatur `base: env.VITE_APP_BASE_PATH || '/'` serta proxy `/api` & `/kantin/api` memakai `env.VITE_DEV_PROXY_TARGET`.
   - `src/App.jsx`: tambahkan `basename={import.meta.env.BASE_URL}` pada `<BrowserRouter>`.
   - `src/services/api.js`: perbaiki redirect 401 menjadi menggunakan `import.meta.env.BASE_URL` (`${import.meta.env.BASE_URL}login`) agar tetap valid baik di root subdomain maupun jika suatu saat dipindahkan ke subfolder.
   - `public/.htaccess`: tambahkan aturan Apache `mod_rewrite` untuk SPA fallback ke `index.html` sehingga *hard refresh* pada `/dashboard`, `/riwayat`, `/rapor`, `/profil` tetap berjalan mulus di `https://walisantri.mafatih.or.id`.
   - `src/pages/ERaporSantri.jsx` & update `BottomNav.jsx`: halaman E-Rapor mobile-first untuk wali santri memantau nilai, sikap, absensi, prestasi, peringkat, dan catatan asatidz per semester.

---

### C. Proyek `kasa_apps` — BFF Endpoint untuk Portal Wali (Jika Sekalian Menghubungkan UI E-Rapor)

- Menambahkan konfigurasi `services.akademik` (`AKADEMIK_API_BASE_URL`, `AKADEMIK_API_KEY`, `AKADEMIK_API_SECRET`) dan endpoint terautentikasi santri (`ability:santri`):
  - `GET /api/v1/santri/raport/semesters`
  - `GET /api/v1/santri/raport`
- `kasa_apps` menandatangani request dengan HMAC SHA-256 ke `akademik` menggunakan `nis` dari user yang login (sehingga wali santri hanya dapat melihat rapor anaknya sendiri), lalu `portal-wali` menampilkan tab **E-Rapor** pada navigasi HP.

---

## 3. Verifikasi Rencana Setelah Eksekusi

1. Di `akademik`: `php artisan test` lulus 100% termasuk `PortalWaliRaportApiTest.php`.
2. Di `portal-wali`: `npm run lint` dan `npm run build` berjalan tanpa error, aset `dist/` menggunakan base path yang sesuai `.env.production`.
3. Jika bagian `kasa_apps` & UI `portal-wali` dikerjakan sekaligus: uji kontrak respons JSON antara `akademik` → `kasa_apps` → `portal-wali`.
