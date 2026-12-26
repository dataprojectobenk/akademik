# Rencana Revisi: Tampilan Rekap Absensi KBM (Satuan Hari & Pertemuan, Tanpa Rekap JP)

- **Tanggal**: 2026-12-26
- **Proyek**: `D:\Project\mafatih\akademik`
- **Status**: Selesai Diimplementasikan
- **Berkas Terkait**:
  - [`app/Services/Kbm/KbmAbsensiService.php`](file:///D:/Project/mafatih/akademik/app/Services/Kbm/KbmAbsensiService.php)
  - [`resources/js/Pages/Kbm/Rekap/Index.jsx`](file:///D:/Project/mafatih/akademik/resources/js/Pages/Kbm/Rekap/Index.jsx)
  - [`tests/Feature/KbmJurnalAndKesehatanTest.php`](file:///D:/Project/mafatih/akademik/tests/Feature/KbmJurnalAndKesehatanTest.php)

---

## 1. Tujuan & Ruang Lingkup

Menyesuaikan tampilan data dan ekspor **Rekap Absensi KBM** agar lebih bersih dan mudah dibaca:
1. **Tampilan Wali Kelas & Admin (`/kbm/rekap/wali`, `/kbm/rekap/admin`, `/kbm/rekap`)**:
   - **Menghilangkan tampilan rekap JP** pada tabel (`0 JP` baris atas) dan stat pill (`(16 JP)`), serta pada sheet *Rekap Absensi* ekspor Excel.
   - Menampilkan hitungan ketidakhadiran (`S`, `I`, `A`) dalam **satuan hari saja** (`raport_sakit_hari`, `raport_izin_hari`, `raport_alpa_hari`, serta `sakit_pending_hari` jika masih menunggu verifikasi UKS).
   - Kalkulasi internal konversi harian dari aturan lembaga tetap dipertahankan di backend agar fungsi **Sinkron ke Raport** tetap akurat.
2. **Tampilan Guru Pengampu (`/kbm/rekap/pengampu`)**:
   - Memastikan data rekap (`S`, `I`, `A`) di UI maupun ekspor Excel ditampilkan secara eksplisit dalam **satuan pertemuan (`ptm`)**, bukan JP.

---

## 2. Rancangan Perubahan Teknis

### A. Backend (`app/Services/Kbm/KbmAbsensiService.php`)
1. **`calculateDailyRaportAbsences()`**, **`buildRecapData()`**, dan **`buildRecapAllKelasData()`**:
   - Tambahkan perhitungan **`sakit_pending_hari`** (jumlah hari/tanggal ketika terdapat sakit berstatus `pending` yang berkontribusi mencapai ambang harian) agar indikator pending di tampilan Wali/Admin memakai satuan **hari**, bukan `sakit_pending_jp`.
   - Pertahankan field `raport_sakit_hari`, `raport_izin_hari`, `raport_alpa_hari`, `sakit_pertemuan`, `izin_pertemuan`, `alpa_pertemuan`.
2. **`generateRecapWorkbook()`**:
   - Pada sheet `Rekap Absensi` untuk Wali/Admin (`!$isPengampuView`), hapus seluruh kolom JP (`Total JP`, `Sakit (JP)`, `Sakit Pending (JP)`, `Izin (JP)`, `Alpa (JP)`) dan tampilkan hanya data satuan hari (`Raport Sakit (Hr)`, `Sakit Pending (Hr)`, `Raport Izin (Hr)`, `Raport Alpa (Hr)`).
   - Sheet `Rekap Absensi` untuk Pengampu (`$isPengampuView`) tetap memakai `Total Pertemuan`, `Sakit (Pertemuan)`, `Sakit Pending`, `Izin (Pertemuan)`, `Alpa (Pertemuan)`.

### B. Frontend (`resources/js/Pages/Kbm/Rekap/Index.jsx`)
1. **Header & Subtitle**:
   - Untuk Wali Kelas & Admin: ubah keterangan menjadi ringkas berbasis satuan **hari** (*"Rekap ketidakhadiran santri dalam satuan hari."*), tanpa menonjolkan hitungan JP di ringkasan data rekap.
   - Untuk Pengampu: *"Rekap ketidakhadiran santri per pertemuan pada mata pelajaran yang Anda ampu."*
2. **Inline Stat Pill**:
   - Tampilkan `Pertemuan: {stats.total_pertemuan}` saja untuk semua scope (hapus `({stats.total_jp} JP)`).
3. **Kolom Tabel `S`, `I`, `A`**:
   - **Wali & Admin (`!isPengampuView`)**: tampilkan satu baris saja berupa hitungan hari (`{row.raport_sakit_hari} hr`, `{row.raport_izin_hari} hr`, `{row.raport_alpa_hari} hr`), serta badge `+{row.sakit_pending_hari}p` bila masih ada hari sakit menunggu verifikasi UKS.
   - **Pengampu (`isPengampuView`)**: tampilkan hitungan pertemuan (`{row.sakit_pertemuan ?? 0} ptm`, `{row.izin_pertemuan ?? 0} ptm`, `{row.alpa_pertemuan ?? 0} ptm`, serta `+{row.sakit_pending_pertemuan}p` bila ada pending).
4. **Footer Keterangan**:
   - Sesuaikan teks keterangan bawah tabel agar mencerminkan satuan **hari** (untuk Wali/Admin) atau **pertemuan** (untuk Pengampu).

### C. Pengujian (`tests/Feature/KbmJurnalAndKesehatanTest.php`)
- Perbarui asersi uji rekap & ekspor Excel untuk memastikan:
  - Sheet `Rekap Absensi` milik Wali/Admin memuat kolom hari (`Raport Sakit (Hr)`, `Raport Izin (Hr)`, `Raport Alpa (Hr)`) dan **tidak lagi memuat** kolom JP (`Total JP`, `Sakit (JP)`, `Izin (JP)`, `Alpa (JP)`).
  - Rekap Guru Pengampu menghitung dan mengekspor dalam satuan pertemuan.
  - Uji `php vendor/bin/pint --dirty --format agent`, `npm run build`, dan `php artisan test --compact`.

---

## 3. Tahapan Eksekusi

- [x] **Fase 1**: Perbarui `KbmAbsensiService.php` (`sakit_pending_hari` + hapus kolom JP di Excel `Rekap Absensi` Wali/Admin).
- [x] **Fase 2**: Perbarui `resources/js/Pages/Kbm/Rekap/Index.jsx` (tampilan hari saja untuk Wali/Admin, tampilan pertemuan untuk Pengampu, hapus tampilan JP).
- [x] **Fase 3**: Perbarui & jalankan test di `tests/Feature/KbmJurnalAndKesehatanTest.php`, Pint, `npm run build`, dan `php artisan test --compact`.
