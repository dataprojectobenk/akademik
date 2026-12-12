# Rencana Implementasi Tema Zenith UI (Opsi A) pada `Welcome.jsx`

> **Status**: Selesai Diimplementasikan  
> **Tanggal**: 11 Desember 2026  
> **Skill Acuan**: `zenith-ui` (Opsi A — Enterprise Minimalist + Adaptasi Identitas Pesantren Mafatih) & `modern-web-guidance` (`dark-mode`, `dark-mode-toggle`, `responsive-table`)  

---

## 1. Tujuan & Ruang Lingkup

Menerapkan dan menguji coba tema **Zenith UI (Opsi A)** pada halaman [Welcome.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Welcome.jsx) sebagai *visual prototype* awal bagi **Aplikasi Akademik & E-Rapor Pesantren Mafatih** (sebelum eksekusi migrasi database).

### Ruang Lingkup Prototipe
1. **Master Shell Zenith UI**:
   - **Top Header Bar** (`h-16`, sticky): Logo Pesantren Mafatih, search box dengan shortcut `Ctrl+K`, indikator status periode aktif (`● Semester Ganjil 2025/2026`), dropdown pemilih kelas/jenjang (`12 Ulya` / `Wustha & Ulya`), tombol notifikasi dengan counter badge, **Light/Dark Theme Toggle** (dengan anti-FOUC & sinkronisasi `<meta name="color-scheme">`), serta badge profil pengguna.
   - **Collapsible Sidebar Navigation**: Navigasi terkelompok khusus domain Akademik & E-Rapor:
     - *RINGKASAN*: Dashboard Progress Nilai (Aktif)
     - *ENTRY DATA RAPORT*: Leger Nilai (PTS/UH 1–4/PAS/Remedial), Minat & Ekskul, Sikap & Perilaku, Absensi & Prestasi, Catatan Asatidz
     - *MASTER & CETAK*: Data Santri & Biodata, Kurikulum & KKM, Cetak E-Rapor
     - *Footer Sidebar*: Kartu profil *Super Admin / TU* & tombol collapse/mobile drawer toggle.
2. **Konten Utama (Preview Dashboard Monitoring & Leger E-Rapor)**:
   - **Header Halaman & Breadcrumb**: `Akademik > Progress Entry Raport` beserta action pill kelas (`12 Ulya · KKM 60`).
   - **4 Kartu KPI Metrik + Sparkline SVG** (token semantik Zenith: *Emerald, Sky, Violet, Amber*):
     - *Total Santri Aktif* (`17` santri di `12 Ulya`), *Progress Input Mapel* (`76.9%`), *Perlu Remedial PAS* (`4` entri), dan *Kesiapan Cetak Raport* (`12/17`).
   - **Panel 2-Kolom**:
     - **Kiri (`lg:col-span-7`) — Tabel Monitoring Input Nilai per Mapel** (mengikuti panduan aksesibilitas `responsive-table` dengan `role="region"`, `tabindex="0"`, header semantik, dan badge status `Selesai` / `Proses` / `Belum Mulai` + rasio kelengkapan `PTS/UH/PAS`).
     - **Kanan (`lg:col-span-5`) — Widget Progress Komponen Non-Akademik** (Ekskul, 11 Sikap, 11 Perilaku, Absensi, Catatan Asatidz dengan progress bar multi-warna Zenith).
   - **Preview Mini Leger Nilai (`PTS 30% + UH 1–4 40% + PAS 30% + Remedial Cap KKM`)**:
     - Tabel responsif dengan *sticky header* & *sticky column* nama santri yang mendemonstrasikan perhitungan NA murni vs Remedial Cap KKM (`TUNTAS` / `TIDAK TUNTAS`) dengan data sampel dari spreadsheet (`Ahmad Salman Dzahaby`, `Faishal Ibrahim`, `Fauzan Eli`, dll.).

---

## 2. Kebutuhan Sistem & Dependensi

- **Stack Terpasang** (sudah ada di [package.json](file:///D:/Project/mafatih/akademik/package.json)):
  - React `19.3.1`, `@inertiajs/react` `3.11.0`, Tailwind CSS `4.0.0` (`@tailwindcss/vite`).
- **Dependensi Baru**: **Tidak perlu install paket eksternal tambahan** — ikon menggunakan SVG inline presisi standar `zenith-ui` (atau dapat ditambah `lucide-react` pada tahap modul penuh nanti), sehingga proses build tetap ringan dan cepat.
- **Dukungan Dark Mode Tailwind v4**:
  - Konfigurasi `@custom-variant dark (&:where(.dark, .dark *));` dan CSS design tokens `--zenith-*` di [app.css](file:///D:/Project/mafatih/akademik/resources/css/app.css).
  - Penambahan `<meta name="color-scheme" content="light dark">` dan skrip inline pencegahan FOUC di [app.blade.php](file:///D:/Project/mafatih/akademik/resources/views/app.blade.php).

---

## 3. Rancangan Teknis & Struktur Berkas

### Berkas yang Akan Dimodifikasi / Dibuat
1. [resources/views/app.blade.php](file:///D:/Project/mafatih/akademik/resources/views/app.blade.php)
   - Tambah `<meta name="color-scheme" content="light dark">` + skrip inline anti-FOUC untuk menerapkan preferensi tema dari `localStorage` dan kelas `.dark` pada `<html>` sebelum render pertama.
2. [resources/css/app.css](file:///D:/Project/mafatih/akademik/resources/css/app.css)
   - Tambah `@custom-variant dark (&:where(.dark, .dark *));`, aturan `:root` `color-scheme: light dark` dengan refleksi `<meta name="color-scheme">`, serta token warna Zenith UI (Light `#F8FAFC` / `#FFFFFF` / `#E2E8F0` & Dark `#0B0F17` / `#111827` / `#1F2937`) dan aksen identitas Pesantren Mafatih (**Emerald `#10B981`** + **Deep Slate `#0F172A`**).
3. [resources/js/Components/ZenithShell.jsx](file:///D:/Project/mafatih/akademik/resources/js/Components/ZenithShell.jsx) *(Komponen Layout Reusable)*
   - Memisahkan Top Bar, Collapsible Sidebar (responsif mobile drawer + desktop collapse), dan hook/handler Theme Toggle (mendukung 2-state toggle pintar yang mengembalikan ke sistem bila cocok dengan OS + sinkronisasi `storage` event antar tab).
4. [resources/js/Pages/Welcome.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Welcome.jsx)
   - Merender prototipe dashboard tema **Zenith UI** menggunakan `ZenithShell`, 4 KPI Stat Cards + Sparklines, tabel monitoring progress input mapel, widget progress non-akademik, dan simulasi interaktif mini leger nilai (`PTS`, `UH 1–4`, `PAS`, `Remedial`) agar dapat dievaluasi langsung rasa visual, keterbacaan tabel angka, dan mode terang/gelapnya.

---

## 4. Tahapan Eksekusi Bertahap

- [x] **Fase 1 — Konfigurasi Token Tema & Anti-FOUC Dark Mode**: Memperbarui [app.blade.php](file:///D:/Project/mafatih/akademik/resources/views/app.blade.php) dan [app.css](file:///D:/Project/mafatih/akademik/resources/css/app.css) dengan token Zenith UI, `@custom-variant dark`, serta `color-scheme: light dark`.
- [x] **Fase 2 — Komponen Shell Navigasi (`ZenithShell.jsx`)**: Membangun Top Navigation Bar (`Ctrl+K`, switcher kelas/periode, notifikasi, theme toggle Sun/Moon) dan Collapsible Sidebar + mobile drawer yang aksesibel (`aria-label`, `aria-expanded`).
- [x] **Fase 3 — Implementasi Halaman Evaluasi Tema (`Welcome.jsx`)**: Menyusun 4 KPI Stat Cards + Sparklines, Tabel Monitoring Progress Input Mapel, Widget Progress Non-Akademik, serta Tabel Preview Leger Nilai + Kalkulasi Remedial Cap KKM (`responsive-table` dengan sticky header/column).
- [x] **Fase 4 — Verifikasi Build & Pengujian**: Menjalankan `npm run build` dan `php artisan test` untuk memastikan tidak ada error kompilasi Vite/React maupun regresi test Laravel.

---

## 5. Analisis Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Tailwind v4 default memakai `prefers-color-scheme` sehingga toggle manual `.dark` tidak bekerja | Tombol Sun/Moon tidak mengubah tema | Tambahkan `@custom-variant dark (&:where(.dark, .dark *));` di `app.css` dan sinkronkan kelas `.dark` + `<meta name="color-scheme">`. |
| Tabel leger lebar terpotong di layar kecil | Angka nilai sulit dibaca di mobile/tablet | Gunakan wrapper `tabindex="0" role="region"` dengan `overflow-auto`, sticky `thead`, dan sticky kolom nama santri. |
| Flash tema putih saat halaman di-refresh di mode gelap (FOUC) | Mengganggu kenyamanan visual | Pasang skrip inline sinkron di `<head>` `app.blade.php` tepat setelah `<meta name="color-scheme">`. |
