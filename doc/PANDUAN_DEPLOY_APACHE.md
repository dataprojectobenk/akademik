# Panduan Resmi Deploy ke Apache Server (Production)

Dokumen ini menjelaskan langkah demi langkah deployment ekosistem **Pesantren Mafatih** pada server Apache (VPS Ubuntu/Debian maupun Shared Hosting/cPanel) untuk tiga aplikasi yang saling terhubung:

| Aplikasi | Lokasi Repo Lokal | URL Produksi Target | Jenis Aplikasi |
| :--- | :--- | :--- | :--- |
| **Akademik & E-Rapor** | `D:\Project\mafatih\akademik` | `https://pesantren.mafatih.or.id/akademik` | Laravel 13 + Inertia React (Subfolder) |
| **Kantin & BFF Portal** | `D:\Project\mafatih\kasa_apps` | `https://pesantren.mafatih.or.id/kantin` | Laravel + React + API Gateway (Subfolder) |
| **Portal Wali Santri** | `D:\Project\mafatih\portal-wali` | `https://walisantri.mafatih.or.id` | React Vite SPA Statis (Subdomain) |

---

## 1. Prasyarat Server Apache

Pastikan komponen berikut terpasang dan aktif di server produksi:

1. **PHP `>= 8.3`** beserta ekstensi:
   `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip` *(wajib untuk ekspor/impor Excel OpenSpout)*.
2. **Apache Modules**:
   - `mod_rewrite` (wajib untuk Laravel routing & SPA `.htaccess`)
   - `mod_headers` & `mod_ssl`
   ```bash
   sudo a2enmod rewrite headers ssl alias
   sudo systemctl reload apache2
   ```
3. **Database**: MySQL `8.x` atau MariaDB `10.6+` dengan dua database terpisah:
   - `db_akademik_mafatih` (untuk `akademik`)
   - `kantin_mafatih` (untuk `kasa_apps`)
4. **Tools Build**: Composer `2.x` dan Node.js `20+` (jika mem-build aset langsung di server; atau build di komputer lokal lalu upload folder `public/build/` dan `dist/`).
5. **Sinkronisasi Waktu Server (NTP)**: pastikan jam sistem akurat karena autentikasi HMAC antara `kasa_apps` dan `akademik` memiliki toleransi waktu **±300 detik**.

---

## 2. Deploy `akademik` (`https://pesantren.mafatih.or.id/akademik`)

### Langkah 2.1 — Siapkan Kode & Dependensi
Upload proyek ke server (misal `/var/www/pesantren/akademik`) tanpa menyertakan `node_modules/` atau `.env` lokal:
```bash
cd /var/www/pesantren/akademik
composer install --no-dev --optimize-autoloader
```

### Langkah 2.2 — Konfigurasi `.env` Produksi
Salin dari template [.env.apache.example](file:///D:/Project/mafatih/akademik/.env.apache.example):
```bash
cp .env.apache.example .env
php artisan key:generate
```

Pastikan variabel kunci di `.env` terisi benar:
```env
APP_NAME="Akademik Pesantren Mafatih"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pesantren.mafatih.or.id/akademik

# Wajib agar asset Vite, route Inertia, dan HTTPS deteksi subfolder tepat
APP_SUBPATH=/akademik
ASSET_URL=/akademik
FORCE_HTTPS=true

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_akademik_mafatih
DB_USERNAME=<user_db_akademik>
DB_PASSWORD=<password_db_akademik>

# Session khusus path /akademik agar tidak bentrok cookie dengan /kantin
SESSION_DRIVER=database
SESSION_PATH=/akademik
SESSION_SECURE_COOKIE=true

# Kunci integrasi Read-Only API E-Rapor untuk BFF kasa_apps
PORTAL_WALI_API_KEY=<generate-random-key-panjang>
PORTAL_WALI_API_SECRET=<generate-random-secret-panjang>
```
> **Penting**: nilai `PORTAL_WALI_API_KEY` dan `PORTAL_WALI_API_SECRET` harus **sama persis** dengan `AKADEMIK_API_KEY` dan `AKADEMIK_API_SECRET` di `.env` produksi `kasa_apps`. Anda bisa membuat kunci acak di server dengan `openssl rand -hex 24` dan `openssl rand -hex 32`.

### Langkah 2.3 — Build Aset Vite untuk Subfolder `/akademik`
Karena `vite.config.js` di `akademik` menggunakan `APP_SUBPATH` untuk mengatur prefix `/akademik/build/`, pastikan build dijalankan dengan variabel `APP_SUBPATH=/akademik`:

- **Jika build di server Linux** (setelah `.env` diisi):
  ```bash
  npm ci
  npm run build
  ```
- **Jika build di laptop Windows PowerShell lalu upload `public/build/`**:
  ```powershell
  $env:APP_SUBPATH="/akademik"
  $env:ASSET_URL="/akademik"
  npm run build
  Remove-Item Env:\APP_SUBPATH, Env:\ASSET_URL
  ```
  > Jangan lupa hapus variabel env PowerShell tersebut setelah selesai jika ingin lanjut development lokal, atau jalankan pada terminal terpisah.

### Langkah 2.4 — Migrasi Database & Izin Direktori
```bash
php artisan migrate --force
# Jalankan seeder awal HANYA jika database masih kosong:
# php artisan db:seed --force

php artisan storage:link
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

php artisan optimize
```

### Langkah 2.5 — Konfigurasi Apache untuk Subfolder `/akademik`

#### Opsi A — VPS / Akses Root VirtualHost (Direkomendasikan)
Tambahkan blok `Alias` dan `<Directory>` di dalam `<VirtualHost *:443>` untuk `pesantren.mafatih.or.id` agar DocumentRoot `/akademik` mengarah langsung ke folder `public/`:

```apache
Alias /akademik /var/www/pesantren/akademik/public

<Directory /var/www/pesantren/akademik/public>
    Options -Indexes +FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```
> File [public/.htaccess](file:///D:/Project/mafatih/akademik/public/.htaccess) sudah meneruskan header `Authorization` & `X-XSRF-Token` dan mengarahkan request ke `index.php`.

#### Opsi B — Shared Hosting / cPanel (`public_html/akademik`)
Jika Anda hanya bisa meletakkan seluruh folder proyek di dalam `public_html/akademik/`:
- Biarkan file [.htaccess](file:///D:/Project/mafatih/akademik/.htaccess) bawaan di root folder proyek tetap ada — file ini otomatis memblokir akses langsung ke `.env`, `.git`, `composer.json`, `app/`, `config/`, `storage/`, `vendor/` serta meneruskan seluruh trafik ke `public/`.
- Pastikan isi [public/.htaccess](file:///D:/Project/mafatih/akademik/public/.htaccess) juga utuh.

### Langkah 2.6 — Scheduler Cron (Pembersihan Token API)
Tambahkan Cron Laravel (jalankan `crontab -e` pada user `www-data` atau root):
```cron
* * * * * cd /var/www/pesantren/akademik && php artisan schedule:run >> /dev/null 2>&1
```
*(Menjalankan `model:prune` agar token Sanctum kadaluarsa > 1 hari dibersihkan otomatis.)*

---

## 3. Deploy / Update `kasa_apps` (`https://pesantren.mafatih.or.id/kantin`)

`kasa_apps` berperan sebagai backend kantin sekaligus **BFF Gateway** aman bagi Portal Wali agar kredensial HMAC Akademik tidak pernah terekspos ke browser.

1. Pastikan rute terbaru sudah ter-upload (`routes/api.php`, `app/Services/AkademikRaportGateway.php`, `app/Http/Controllers/PortalSantriController.php`, `config/services.php`).
2. Tambahkan variabel berikut pada `.env` produksi `kasa_apps`:
   ```env
   ROUTE_PREFIX=kantin
   APP_URL=https://pesantren.mafatih.or.id/kantin
   ASSET_URL=/kantin

   AKADEMIK_API_BASE_URL=https://pesantren.mafatih.or.id/akademik/api/v1
   AKADEMIK_API_KEY=<isi-sama-dengan-PORTAL_WALI_API_KEY-akademik>
   AKADEMIK_API_SECRET=<isi-sama-dengan-PORTAL_WALI_API_SECRET-akademik>
   AKADEMIK_API_TIMEOUT=5
   ```
3. Tambahkan alias Apache serupa di VirtualHost `pesantren.mafatih.or.id`:
   ```apache
   Alias /kantin /var/www/pesantren/kasa_apps/public

   <Directory /var/www/pesantren/kasa_apps/public>
       Options -Indexes +FollowSymLinks
       AllowOverride All
       Require all granted
   </Directory>
   ```
4. Bersihkan & cache ulang konfigurasi dan route Laravel di server:
   ```bash
   cd /var/www/pesantren/kasa_apps
   php artisan migrate --force
   php artisan optimize:clear
   php artisan optimize
   ```
5. Pastikan di `config/cors.php` milik `kasa_apps`, origin `https://walisantri.mafatih.or.id` (atau `*`) diizinkan pada path `api/*` dan `kantin/api/*`.

---

## 4. Deploy `portal-wali` (`https://walisantri.mafatih.or.id`)

`portal-wali` adalah aplikasi React SPA statis sehingga di server produksi **tidak membutuhkan Node.js atau PHP** — cukup folder hasil build `dist/`.

### Langkah 4.1 — Verifikasi `.env.production`
File [.env.production](file:///D:/Project/mafatih/portal-wali/.env.production) di repositori `portal-wali` sudah disiapkan untuk domain target:
```env
VITE_APP_ENV=production
VITE_APP_BASE_PATH=/
VITE_PUBLIC_URL=https://walisantri.mafatih.or.id
VITE_API_URL=https://pesantren.mafatih.or.id/kantin/api/v1
```

### Langkah 4.2 — Build Produksi
Jalankan di komputer lokal (atau CI/CD) di folder `D:\Project\mafatih\portal-wali`:
```bash
npm ci
npm run build
```
Pastikan folder `dist/` terbentuk dan berisi:
- `dist/index.html`
- `dist/assets/...`
- `dist/.htaccess` *(otomatis disalin dari `public/.htaccess` agar refresh route `/dashboard`, `/riwayat`, `/rapor`, `/profil` tidak 404)*

### Langkah 4.3 — Upload `dist/` & VirtualHost Subdomain
Upload **seluruh isi folder `dist/`** (termasuk file tersembunyi `.htaccess`) ke DocumentRoot subdomain, misalnya `/var/www/walisantri/public_html`:

```apache
<VirtualHost *:80>
    ServerName walisantri.mafatih.or.id
    DocumentRoot /var/www/walisantri/public_html

    <Directory /var/www/walisantri/public_html>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/walisantri_error.log
    CustomLog ${APACHE_LOG_DIR}/walisantri_access.log combined
</VirtualHost>
```
Aktifkan site dan pasang sertifikat HTTPS Let's Encrypt:
```bash
sudo a2ensite walisantri.conf
sudo systemctl reload apache2
sudo certbot --apache -d walisantri.mafatih.or.id
```

---

## 5. Checklist Verifikasi Pasca-Deploy

1. **Health Check API Akademik**:
   Buka `https://pesantren.mafatih.or.id/akademik/api/v1/health`:
   - Harus mengembalikan JSON `{"status":"ok","base_path":"/akademik",...}`.
2. **Halaman Web Akademik**:
   Buka `https://pesantren.mafatih.or.id/akademik/login`, cek DevTools (tidak ada CSS/JS 404), coba login dan buka **Daftar Remedial → Ekspor Excel (.xlsx)** serta **Cetak E-Rapor / Sampul**.
3. **Alur Portal Wali (`walisantri.mafatih.or.id`)**:
   - Login sebagai salah satu wali santri (`NIS` + password).
   - Cek kartu **Saldo & Mutasi** serta tab **E-Rapor**.
   - Lakukan *hard refresh* (`Ctrl + F5`) di URL `https://walisantri.mafatih.or.id/rapor` — pastikan tidak 404.

---

## 6. Pemecahan Masalah Umum (Troubleshooting)

| Gejala | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| Halaman `akademik` tampil polos tanpa CSS/JS (404 pada `/build/assets/...`) | `npm run build` dilakukan tanpa `APP_SUBPATH=/akademik` | Build ulang dengan `APP_SUBPATH=/akademik` dan `ASSET_URL=/akademik`, lalu jalankan `php artisan optimize:clear && php artisan optimize`. |
| `419 Page Expired` saat login `akademik` | Cookie sesi terhalang `SESSION_PATH` atau `SESSION_SECURE_COOKIE` | Pastikan `SESSION_PATH=/akademik` dan akses memakai `https://` jika `SESSION_SECURE_COOKIE=true`. |
| Portal Wali menampilkan *"Layanan E-Rapor akademik sedang mengalami gangguan sementara"* (HTTP 503) | `AKADEMIK_API_KEY` / `AKADEMIK_API_SECRET` di `kasa_apps` tidak cocok dengan `PORTAL_WALI_API_*` di `akademik`, atau jam server berbeda > 5 menit | Samakan kedua pasang kunci di `.env`, jalankan `php artisan optimize` di kedua app Laravel, dan sinkronkan NTP (`timedatectl`). |
| Portal Wali menampilkan *"E-Rapor Belum Tersedia"* padahal santri punya nilai | Raport santri di `akademik` masih berstatus `draft` atau `final` (belum `published`) | Buka **Cetak E-Rapor** di `akademik`, lalu klik **Publikasikan** agar status menjadi `published`. |
| Error `404 Not Found` saat refresh browser di `https://walisantri.mafatih.or.id/rapor` | File `.htaccess` tidak ikut ter-upload ke DocumentRoot atau `AllowOverride None` di Apache | Pastikan `dist/.htaccess` ada di root domain `walisantri.mafatih.or.id` dan aktifkan `AllowOverride All`. |
| Impor/Ekspor `.xlsx` gagal di produksi | Ekstensi PHP `zip` atau `xml` belum terpasang, atau folder temporary tidak dapat ditulis | Pasang `php8.3-zip php8.3-xml` dan restart Apache (`sudo systemctl restart apache2`). |
