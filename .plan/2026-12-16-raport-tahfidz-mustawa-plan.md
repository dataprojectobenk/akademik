# Rencana Implementasi & Skema Database — Modul Tahfidz, Tahsin (Mustawa 1–6) & E-Rapor Tahfidz

> **Tanggal**: 16 Desember 2026  
> **Status**: **Disepakati (Fase 1 Selesai, Siap Lanjut Fase 2–5)**  
> **Referensi Dokumen Pencatatan**: [Google Sheet Tahfidz Mafatih](https://docs.google.com/spreadsheets/d/1yVACLH_mO6AtkmIs_I0iLGCDOpnz68bWWBFs7iKgZaI/edit?gid=1742740895#gid=1742740895) (8 tab aktif: `BANIN`, `PTM BANIN`, `PAM BANIN`, `BANAT`, `Input Ziyadah Dauriyyah Itqoniyyah`, `Rekap Respon`, `MASTER DATABASE`, `Rekap Kehadiran Triwulan 1 Sem Ganjil`)  
> **Basis Arsitektur**: `D:\Project\mafatih\akademik` (Laravel 13 + Inertia.js + React 19 + Tailwind CSS v4 + MySQL `db_akademik_mafatih`)

---

## 1. Hasil Audit Dokumen Google Sheet & Analisis Kebutuhan

Dari inspeksi langsung seluruh 8 tab pada Google Sheet pencatatan eksisting, ditemukan alur kerja nyata tim Tahfidz/Tahsin Pesantren Mafatih sebagai berikut:

| No | Tab Google Sheet | Fungsi Operasional Nyata | Temuan Kunci & Kesenjangan Sistem Saat Ini |
| :-: | :--- | :--- | :--- |
| 1 | `BANIN` & `BANAT` | Rekap ujian kenaikan juz per semester (Banin & Banat terpisah) | Mencatat **Kelas Formal** (`7–13`), **Mustawa** (`II–VI` / `-`), **Muhaffizh/Musyrifah**, **Total & Rincian Hafalan**, serta hingga 6 slot **Ujian Kenaikan Juz** (`Juz`, `Tasmi'`, `Munaqosyah`, `Penguji`). |
| 2 | `PTM BANIN` | Penilaian Tengah Mustawa (per 3 Juz, mis. `1,2,3`) | 3 slot juz (`Juz`, `Tasmi'`, `Munaqosyah`, `Penguji`), rata-rata Tasmi', rata-rata Munaqosyah, **Nilai Akhir**, **No Sertifikat**, dan **No Bulan Keluar**. |
| 3 | `PAM BANIN` | Penilaian Akhir Mustawa (per 6 Juz, mis. `1–6`, `5–10`) | 6 slot juz + sertifikat. **Temuan bug spreadsheet**: beberapa formula `AVERAGE` di tab `PAM` hanya menghitung 3 kolom awal alih-alih 6 juz, dan banyak sel kosong menghasilkan `#DIV/0!`. |
| 4 | `Input Ziyadah Dauriyyah Itqoniyyah` | Log setoran harian (`4.349` baris data) | Mencatat `Tanggal`, `Gender`, `Kelas`, `Nama Santri`, `Jenis Setoran` (`Ziyadah`, `Dauriyyah`, `Itqoniyyah`), `Jumlah Halaman`, `No Halaman`, `Juz`, `Nilai/Predikat` (`Mumtaz`, `Jayyid Jiddan`, `Jayyid`, `Maqbul`, `Rosib`), dan `Catatan/Kendala`. |
| 5 | `Rekap Respon` | Log form input pengawas (`815` baris) | Memiliki `ID Setoran`, `Mustawa`, `Musyrif`, dan `Email Penginput`. |
| 6 | `MASTER DATABASE` | Ringkasan profil tahfidz (`116` santri: `91` Banin, `25` Banat) | Menggabungkan `Mustawa`, `Pembimbing`, `Total Hafalan`, `Rincian Hafalan`, `Total Ziyadah`, `Total Dauriyyah`, `Frekuensi Setoran`, dan `Juz Saat Ini`. |
| 7 | `Rekap Kehadiran Triwulan 1 Sem Ganjil` | Penilaian kehadiran halaqah per bulan | Mencatat `Juz Awal Semester` serta predikat bulanan (`Juli`, `Agustus`, `September`) berskala `A` (Baik Tanpa Catatan), `B` (Cukup), `C` (Kurang & Perlu Perbaikan), `D` (Belum Ujian Kenaikan Juz / Buruk), `-`. |

### Masalah Utama Spreadsheet yang Diselesaikan Sistem Baru
1. **Inkonsistensi Identitas Santri**: Penulisan nama masih manual sehingga rentan typo (mis. `Taqitsaqif` vs `Taqistaqif`, `Kharunnisa` vs `Khairunnisa`) dan tidak terhubung ke `santris.nis`.
2. **Mustawa Lintas Kelas Formal**: Satu kelompok Mustawa berisi santri dari berbagai kelas formal (`7` s.d. `12`, bahkan `13`/pengabdian). Oleh karena itu, Mustawa & Halaqah **tidak boleh** disamakan dengan tabel `kelas` akademik.
3. **Mustawa 1 (Tahsin) Punya Skema Penilaian Khusus**: Berbeda total dengan Mustawa 2–6 (Tahfizh). Mustawa 1 hanya menilai:
   - **Nilai Bacaan Halaman Acak**
   - **Nilai Halaman Talaqqi**
   - **Nilai Lainnya (Materi/Hafalan)**
   - **Catatan**
4. **Kesalahan Kalkulasi Formula & `#DIV/0!`**: Perhitungan rata-rata PTM/PAM, total halaman setoran, dan nilai akhir harus dihitung otomatis oleh backend Laravel agar bebas error.

---

## 2. Pemetaan Sistem Mustawa & Aturan Bisnis

### 2.1 Klasifikasi Mustawa (Master Data `tahfidz_mustawas`)
| Kode | Nama Mustawa | Tipe Penilaian | Target Hafalan | Keterangan |
| :---: | :--- | :---: | :---: | :--- |
| `1` / `I` | **Mustawa 1 (Tahsin)** | `tahsin` | `0 Juz` (Pra-Tahfizh) | Penilaian fokus pada Halaman Acak, Halaman Talaqqi, Materi/Hafalan, dan Catatan. |
| `2` / `II` | **Mustawa 2 (Tahfizh)** | `tahfizh` | `1 – 6 Juz` | Ujian kenaikan per juz (`Tasmi'` & `Munaqosyah`), PTM (3 Juz), PAM (6 Juz). |
| `3` / `III` | **Mustawa 3 (Tahfizh)** | `tahfizh` | `7 – 12 Juz` | Idem |
| `4` / `IV` | **Mustawa 4 (Tahfizh)** | `tahfizh` | `13 – 18 Juz` | Idem |
| `5` / `V` | **Mustawa 5 (Tahfizh)** | `tahfizh` | `19 – 24 Juz` | Idem |
| `6` / `VI` | **Mustawa 6 (Tahfizh)** | `tahfizh` | `25 – 30 Juz` | Idem |
| `khatam` | **Khatam / Pasca-Tahfizh (30 Juz)** *(Opsional)* | `tahfizh` | `30 Juz` | Menampung santri berstatus `-` di sheet yang sudah 30 Juz (fokus Itqoniyyah/Dauriyyah atau remedial Munaqosyah). |

### 2.2 Pemisahan Struktur dari Raport Akademik
- **Raport Akademik** (`raports`) terikat pada `kelas_id` (Wustha/Ulya) dan `semester_id`.
- **Raport Tahfidz** (`tahfidz_raports`) terikat pada `semester_id`, `santri_id`, `mustawa_id`, dan `halaqah_id` (kelompok bimbingan Muhaffizh/Musyrifah).
- Pemisahan ini memastikan:
  - Kenaikan kelas formal tidak merusak riwayat kenaikan Mustawa (dan sebaliknya).
  - Santri yang belum memiliki raport akademik formal (mis. tingkat 13/pengabdian bila ada) tetap dapat didata hafalannya jika terdaftar di `santris`.
  - Penandatanganan/status publikasi raport Tahfidz (`draft` → `final` → `published`) berjalan independen namun tetap bisa ditampilkan di Portal Wali Santri.

---

## 3. Skema Database yang Diusulkan (11 Tabel Inti + 1 Pengaturan + 2 Tabel Absensi Negative Attendance)

### 3.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ tahfidz_pengaturans : "koordinator_tahfidz"
    users ||--o{ tahfidz_halaqahs : "muhaffizh_id"
    users ||--o{ tahfidz_setorans : "diinput_oleh"
    users ||--o{ tahfidz_absensi_sesis : "dicatat_oleh"
    users ||--o{ tahfidz_raport_juzs : "penguji"
    users ||--o{ tahfidz_raports : "updated_by"

    tahun_ajarans ||--o{ tahfidz_halaqahs : "periode_tahun"
    tahun_ajarans ||--o{ tahfidz_halaqah_santris : "riwayat_tahun"
    semesters ||--o{ tahfidz_raports : "periode_semester"
    semesters ||--o{ tahfidz_absensi_sesis : "semester_absensi"

    tahfidz_mustawas ||--o{ tahfidz_halaqahs : "level_mustawa"
    tahfidz_mustawas ||--o{ tahfidz_profils : "mustawa_saat_ini"
    tahfidz_mustawas ||--o{ tahfidz_raports : "mustawa_snapshot"
    tahfidz_mustawas ||--o{ tahfidz_sertifikats : "sertifikasi_mustawa"

    santris ||--|| tahfidz_profils : "profil_hafalan"
    santris ||--o{ tahfidz_halaqah_santris : "penempatan_halaqah"
    tahfidz_halaqahs ||--o{ tahfidz_halaqah_santris : "anggota"

    santris ||--o{ tahfidz_setorans : "setoran_harian"
    tahfidz_halaqahs ||--o{ tahfidz_setorans : "halaqah"
    semesters ||--o{ tahfidz_setorans : "semester"

    tahfidz_halaqahs ||--o{ tahfidz_absensi_sesis : "sesi_harian"
    tahfidz_absensi_sesis ||--o{ tahfidz_absensi_ketidakhadirans : "pengecualian_hadir"
    santris ||--o{ tahfidz_absensi_ketidakhadirans : "log_tidak_hadir"

    tahfidz_raports ||--|| tahfidz_raport_tahsins : "nilai_khusus_mustawa_1"
    tahfidz_raports ||--o{ tahfidz_raport_juzs : "ujian_kenaikan_juz"
    tahfidz_raports ||--o{ tahfidz_raport_kehadirans : "kehadiran_bulanan"

    santris ||--o{ tahfidz_sertifikats : "ujian_ptm_pam"
    tahfidz_sertifikats ||--o{ tahfidz_sertifikat_juzs : "rincian_juz_ptm_pam"
```

### 3.2 Script DBML (`dbdiagram.io`)

Salin blok DBML berikut langsung ke [https://dbdiagram.io/d](https://dbdiagram.io/d) (*sudah menyertakan 4 tabel induk eksisting yang direferensikan agar dapat langsung dirender tanpa error*):

```dbml
Project akademik_mafatih_tahfidz {
  database_type: 'MySQL'
  Note: 'Skema Database Modul Tahfidz, Tahsin (Mustawa 1-6) & E-Rapor Tahfidz - Pesantren Mafatih'
}

// ==========================================
// ENUMS (Hanya untuk master tabel kecil & stabil)
// Kolom status/jenis/predikat pada tabel transaksi memakai VARCHAR + PHP Backed Enum
// agar aman terhadap alter tabel saat data ratusan ribu baris.
// ==========================================
Enum tipe_mustawa {
  tahsin
  tahfizh
}

Enum jenis_kelamin_halaqah {
  L
  P
}

// ==========================================
// TABEL INDUK EKSISTING (REFERENSI)
// ==========================================
Table users {
  id bigint [pk, increment]
  username varchar(50) [unique, null]
  nama_lengkap varchar(150) [not null]
  jabatan varchar(50) [not null]
  role varchar(50) [not null]
  is_active boolean [not null, default: true]

  Note: 'Tabel eksisting - Akun SDM / Muhaffizh / Penguji / Mudir'
}

Table tahun_ajarans {
  id bigint [pk, increment]
  nama varchar(20) [unique, not null]
  is_active boolean [not null, default: false]

  Note: 'Tabel eksisting - Periode Tahun Ajaran'
}

Table semesters {
  id bigint [pk, increment]
  tahun_ajaran_id bigint [not null, ref: > tahun_ajarans.id]
  nama varchar(20) [not null]
  kode_angka tinyint [not null]
  is_active boolean [not null, default: false]
  is_locked boolean [not null, default: false]

  Note: 'Tabel eksisting - Periode Semester Ganjil/Genap'
}

Table santris {
  id bigint [pk, increment]
  nis varchar(30) [unique, not null]
  nisn varchar(20) [unique, null]
  nama_lengkap varchar(150) [not null]
  jenis_kelamin jenis_kelamin_halaqah [not null, default: 'L']
  tingkat_kelas_aktif tinyint [null]
  status_santri varchar(20) [not null, default: 'aktif']

  Note: 'Tabel eksisting - Master Data Santri'
}

// ==========================================
// KELOMPOK 1: PENGATURAN FLEKSIBEL, MUSTAWA, HALAQAH & PROFIL
// ==========================================
// 0. Pengaturan Fleksibel Modul Tahfidz & Tahsin (Setara pengaturan_lembagas di Raport Akademik)
Table tahfidz_pengaturans {
  id bigint [pk, increment]
  koordinator_tahfidz_id bigint [null, ref: > users.id, note: 'Penandatangan Koordinator Tahfidz (opsional)']
  kkm_tahsin_default decimal(5,2) [not null, default: 70.00]
  kkm_tahfizh_default decimal(5,2) [not null, default: 70.00]
  tahsin_mode_hitung varchar(20) [not null, default: 'rata_rata', note: 'rata_rata atau bobot_persen']
  tahsin_bobot_acak tinyint [not null, default: 34, note: 'Bobot % Bacaan Halaman Acak (jika mode bobot_persen)']
  tahsin_bobot_talaqqi tinyint [not null, default: 33, note: 'Bobot % Halaman Talaqqi']
  tahsin_bobot_lainnya tinyint [not null, default: 33, note: 'Bobot % Materi/Hafalan']
  tahfizh_bobot_tasmi tinyint [not null, default: 50, note: 'Default 50% sesuai PTM/PAM sheet']
  tahfizh_bobot_munaqosyah tinyint [not null, default: 50, note: 'Default 50% sesuai PTM/PAM sheet']
  pembulatan_nilai varchar(20) [not null, default: 'round_integer', note: 'round_integer (ala PTM/PAM sheet) atau decimal_2']
  mode_periode_kehadiran varchar(20) [not null, default: 'semester', note: 'semester (6 bulan per semester, default) atau triwulan (3 bulan)']
  bulan_kehadiran_aktif json [null, note: 'Default per semester (Ganjil: [7..12], Genap: [1..6]), dapat diubah manual']
  sesi_absensi_halaqah json [null, note: 'Daftar sesi absensi multi-sesi default Bada Subuh & Bada Ashar']
  terlambat_dihitung_hadir boolean [not null, default: true, note: 'Jika true, terlambat tetap dihitung hadir pada persentase kehadiran']
  ambang_predikat_kehadiran json [null, note: 'Ambang minimal % hadir dan batas Alpa untuk rekomendasi predikat A/B/C/D']
  sertakan_kelas_13_dan_khatam boolean [not null, default: true, note: 'Santri kelas 13 (Pengabdian) & status 30 Juz (-)']
  judul_raport_tahsin varchar(150) [not null, default: 'LAPORAN HASIL BELAJAR TAHSIN AL-QURAN']
  judul_raport_tahfidz varchar(150) [not null, default: 'LAPORAN HASIL BELAJAR TAHFIDZ AL-QURAN']
  tampilkan_rekap_setoran boolean [not null, default: true]
  tampilkan_riwayat_sertifikat boolean [not null, default: true]
  tampilkan_kehadiran_halaqah boolean [not null, default: true]
  tampilkan_ttd_mudir boolean [not null, default: true]
  tampilkan_ttd_koordinator boolean [not null, default: false]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]
}

// 1. Master Jenjang Mustawa (1-6 + opsional Khatam)
Table tahfidz_mustawas {
  id bigint [pk, increment]
  kode varchar(20) [unique, not null, note: 'M1, M2, M3, M4, M5, M6, KHATAM']
  angka_romawi varchar(10) [not null, note: 'I, II, III, IV, V, VI, -']
  urutan tinyint [not null]
  nama varchar(100) [not null, note: 'Contoh: Mustawa 1 (Tahsin)']
  tipe tipe_mustawa [not null, note: 'tahsin untuk M1, tahfizh untuk M2-M6']
  kkm_default decimal(5,2) [not null, default: 70.00, note: 'Override KKM per Mustawa (setara kelas.kkm_default)']
  target_juz_min tinyint [not null, default: 0]
  target_juz_max tinyint [not null, default: 0]
  deskripsi varchar(255) [null]
  is_active boolean [not null, default: true]
  created_at timestamp [null]
  updated_at timestamp [null]
}

// 2. Kelompok Halaqah (Pemetaan Muhaffizh/Musyrifah, Banin/Banat, & Mustawa per Tahun Ajaran)
Table tahfidz_halaqahs {
  id bigint [pk, increment]
  tahun_ajaran_id bigint [not null, ref: > tahun_ajarans.id]
  mustawa_id bigint [not null, ref: > tahfidz_mustawas.id]
  nama_halaqah varchar(100) [not null, note: 'Contoh: Halaqah Ust. Syukron - Mustawa II']
  jenis_kelamin jenis_kelamin_halaqah [not null, note: 'L = Banin, P = Banat']
  muhaffizh_id bigint [null, ref: > users.id, note: 'Pembimbing / Musyrif / Musyrifah']
  is_active boolean [not null, default: true]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (tahun_ajaran_id, nama_halaqah) [unique]
    (tahun_ajaran_id, mustawa_id, jenis_kelamin)
    (muhaffizh_id, is_active)
  }
}

// 3. Penempatan Santri ke Halaqah (Riwayat keanggotaan lintas kelas formal)
Table tahfidz_halaqah_santris {
  id bigint [pk, increment]
  tahun_ajaran_id bigint [not null, ref: > tahun_ajarans.id]
  halaqah_id bigint [not null, ref: > tahfidz_halaqahs.id]
  santri_id bigint [not null, ref: > santris.id]
  tanggal_gabung date [null]
  tanggal_keluar date [null, note: 'Diisi saat pindah halaqah / naik mustawa']
  is_active boolean [not null, default: true]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (halaqah_id, santri_id) [unique]
    (santri_id, is_active)
    (tahun_ajaran_id, santri_id, is_active)
  }
}

// 4. Profil Kumulatif Hafalan Santri (Setara tab MASTER DATABASE)
Table tahfidz_profils {
  id bigint [pk, increment]
  santri_id bigint [unique, not null, ref: - santris.id]
  mustawa_aktif_id bigint [null, ref: > tahfidz_mustawas.id]
  muhaffizh_aktif_id bigint [null, ref: > users.id]
  total_hafalan_juz decimal(4,1) [not null, default: 0.0, note: 'Contoh: 14.0 atau 2.5']
  rincian_hafalan text [null, note: 'Contoh: 30,29,1-11 atau 30,29, 18 halaman juz 28']
  juz_saat_ini tinyint [null, note: 'Juz yang sedang dijalani (1..30)']
  halaman_saat_ini smallint [null, note: 'Halaman terakhir (1..604)']
  is_khatam boolean [not null, default: false]
  catatan_umum text [null]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (mustawa_aktif_id)
    (muhaffizh_aktif_id)
  }
}

// ==========================================
// KELOMPOK 2: SETORAN HARIAN & SERTIFIKASI PTM/PAM
// ==========================================
// 5. Log Setoran Harian (Ziyadah, Dauriyyah, Itqoniyyah)
Table tahfidz_setorans {
  id bigint [pk, increment]
  semester_id bigint [not null, ref: > semesters.id]
  halaqah_id bigint [null, ref: > tahfidz_halaqahs.id]
  santri_id bigint [not null, ref: > santris.id]
  muhaffizh_id bigint [null, ref: > users.id, note: 'Pembimbing saat setoran']
  tanggal_setor date [not null]
  jenis_setoran varchar(20) [not null, note: 'ziyadah, dauriyyah, itqoniyyah (PHP Enum)']
  juz_mulai tinyint [null, note: 'Numerik terstruktur 1..30 untuk index query']
  juz_sampai tinyint [null, note: 'Numerik terstruktur 1..30 untuk rentang dauriyyah']
  juz varchar(30) [null, note: 'Label tampilan (12 atau 1 - 4)']
  halaman_mulai smallint [null, note: 'Numerik 1..604']
  halaman_sampai smallint [null, note: 'Numerik 1..604']
  no_halaman varchar(50) [null, note: 'Label tampilan (229 atau 22 - 41)']
  jumlah_halaman smallint [not null, default: 1]
  predikat varchar(25) [null, note: 'Mumtaz, Jayyid Jiddan, Jayyid, Maqbul, Rosib']
  nilai_angka decimal(5,2) [null, note: 'Opsional jika suatu saat dinilai angka']
  catatan_kendala text [null]
  input_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]
  deleted_at timestamp [null, note: 'Soft deletes untuk koreksi/audit setoran']

  indexes {
    (halaqah_id, tanggal_setor)
    (semester_id, santri_id, tanggal_setor)
    (semester_id, santri_id, jenis_setoran)
    (semester_id, jenis_setoran)
    (santri_id, juz_mulai, juz_sampai)
  }
}

// 6. Ujian Sertifikasi Kelipatan Juz: PTM (3 Juz) & PAM (6 Juz)
Table tahfidz_sertifikats {
  id bigint [pk, increment]
  santri_id bigint [not null, ref: > santris.id]
  semester_id bigint [null, ref: > semesters.id, note: 'Periode ujian berlangsung']
  mustawa_id bigint [not null, ref: > tahfidz_mustawas.id]
  jenis_ujian varchar(10) [not null, note: 'PTM (3 Juz) atau PAM (6 Juz)']
  paket_juz varchar(50) [not null, note: 'Contoh: 1,2,3 atau 1,2,3,4,5,6']
  rata_rata_tasmi decimal(5,2) [null]
  rata_rata_munaqosyah decimal(5,2) [null]
  nilai_akhir decimal(5,2) [null]
  no_sertifikat varchar(100) [null]
  no_bulan_keluar varchar(50) [null]
  tanggal_sertifikat date [null]
  status varchar(20) [not null, default: 'draft', note: 'draft, terbit, remedial']
  catatan text [null]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (santri_id, jenis_ujian)
    (semester_id, jenis_ujian, status)
    (no_sertifikat)
  }
}

// 7. Rincian Juz pada Ujian PTM / PAM
Table tahfidz_sertifikat_juzs {
  id bigint [pk, increment]
  tahfidz_sertifikat_id bigint [not null, ref: > tahfidz_sertifikats.id]
  juz_ke tinyint [not null, note: '1..30']
  urutan tinyint [not null, default: 1]
  nilai_tasmi decimal(5,2) [null]
  nilai_munaqosyah decimal(5,2) [null]
  penguji_id bigint [null, ref: > users.id]
  penguji_nama_snapshot varchar(150) [null]
  tanggal_ujian date [null]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (tahfidz_sertifikat_id, juz_ke) [unique]
    (penguji_id)
  }
}

// ==========================================
// KELOMPOK 3: TRANSAKSI E-RAPOR TAHFIDZ & TAHSIN
// ==========================================
// 8. Header Raport Tahfidz / Tahsin per Santri per Semester
Table tahfidz_raports {
  id bigint [pk, increment]
  semester_id bigint [not null, ref: > semesters.id]
  santri_id bigint [not null, ref: > santris.id]
  mustawa_id bigint [not null, ref: > tahfidz_mustawas.id]
  halaqah_id bigint [null, ref: > tahfidz_halaqahs.id]
  muhaffizh_id bigint [null, ref: > users.id]
  muhaffizh_nama_snapshot varchar(150) [null]
  total_juz_awal decimal(4,1) [null, note: 'Numerik juz awal semester agar bisa dihitung selisih']
  total_juz_akhir decimal(4,1) [null, note: 'Numerik juz akhir semester untuk ranking/statistik']
  rincian_hafalan_snapshot text [null, note: 'Contoh: 30,1-4']
  total_halaman_ziyadah int [not null, default: 0, note: 'Materialized sum dari tahfidz_setorans']
  total_halaman_dauriyyah int [not null, default: 0]
  total_halaman_itqoniyyah int [not null, default: 0]
  frekuensi_setoran int [not null, default: 0]
  rata_rata_tasmi decimal(5,2) [null, note: 'Khusus Mustawa 2-6']
  rata_rata_munaqosyah decimal(5,2) [null, note: 'Khusus Mustawa 2-6']
  nilai_akhir decimal(5,2) [null, note: 'Nilai akhir raport (Tahsin atau Tahfizh)']
  predikat_akhir varchar(30) [null]
  catatan_muhaffizh text [null]
  rekomendasi_kenaikan_mustawa boolean [null]
  status varchar(20) [not null, default: 'draft', note: 'draft, final, published']
  finalized_at timestamp [null]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (semester_id, santri_id) [unique]
    (semester_id, mustawa_id, status)
    (semester_id, halaqah_id)
    (santri_id, status, semester_id)
  }
}

// 9. Detail Penilaian Khusus Mustawa 1 (Tahsin) - Relasi 1-to-1 ke tahfidz_raports
Table tahfidz_raport_tahsins {
  id bigint [pk, increment]
  tahfidz_raport_id bigint [unique, not null, ref: - tahfidz_raports.id]
  nilai_bacaan_halaman_acak decimal(5,2) [null, note: 'Kategori 1: Nilai Bacaan Halaman Acak']
  nilai_halaman_talaqqi decimal(5,2) [null, note: 'Kategori 2: Nilai Halaman Talaqqi']
  nilai_lainnya decimal(5,2) [null, note: 'Kategori 3: Nilai Lainnya (Materi/Hafalan)']
  catatan text [null, note: 'Kategori 4: Catatan Tahsin']
  nilai_rata_rata decimal(5,2) [null, note: 'Rata-rata 3 komponen nilai tahsin']
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]
}

// 10. Detail Ujian Kenaikan Juz Semesteran (Khusus Mustawa 2-6)
Table tahfidz_raport_juzs {
  id bigint [pk, increment]
  tahfidz_raport_id bigint [not null, ref: > tahfidz_raports.id]
  juz_ke tinyint [not null, note: '1..30']
  urutan tinyint [not null, default: 1]
  nilai_tasmi decimal(5,2) [null]
  nilai_munaqosyah decimal(5,2) [null]
  nilai_akhir_juz decimal(5,2) [null, note: 'Rata-rata (Tasmi + Munaqosyah) / 2']
  penguji_id bigint [null, ref: > users.id]
  penguji_nama_snapshot varchar(150) [null]
  tanggal_ujian date [null]
  is_remedial boolean [not null, default: false]
  catatan text [null]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (tahfidz_raport_id, juz_ke) [unique]
    (penguji_id)
  }
}

// 11. Rekap Nilai Kehadiran Halaqah Bulanan (Juli, Agustus, September, dst.)
Table tahfidz_raport_kehadirans {
  id bigint [pk, increment]
  tahfidz_raport_id bigint [not null, ref: > tahfidz_raports.id]
  bulan tinyint [not null, note: '1..12']
  tahun smallint [not null]
  total_sesi smallint [null, note: 'Jumlah sesi efektif bulan ini (hasil agregasi atau impor Excel)']
  jumlah_hadir smallint [null, note: 'Total hadir dalam bulan ini']
  jumlah_sakit smallint [null, note: 'Total sakit dalam bulan ini']
  jumlah_izin smallint [null, note: 'Total izin dalam bulan ini']
  jumlah_alpa smallint [null, note: 'Total alpa dalam bulan ini']
  jumlah_terlambat smallint [null, note: 'Total terlambat dalam bulan ini']
  sumber_data varchar(20) [not null, default: 'manual', note: 'negative_attendance, import_excel, manual']
  predikat varchar(5) [null, note: 'A, B, C, D (NULL tampil -)']
  catatan varchar(255) [null]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (tahfidz_raport_id, tahun, bulan) [unique]
  }
}

// ==========================================
// KELOMPOK 4: ABSENSI HARIAN HALAQAH (NEGATIVE ATTENDANCE)
// ==========================================
// 12. Header Sesi Absensi Halaqah (1 baris per sesi halaqah, asumsi seluruh anggota hadir kecuali tercatat di tabel pengecualian)
Table tahfidz_absensi_sesis {
  id bigint [pk, increment]
  semester_id bigint [not null, ref: > semesters.id]
  halaqah_id bigint [not null, ref: > tahfidz_halaqahs.id]
  tanggal date [not null]
  waktu_sesi varchar(30) [not null, default: 'harian', note: 'harian, subuh, dhuha, ashar, maghrib (configurable)']
  total_santri_aktif smallint [not null, default: 0, note: 'Snapshot jumlah anggota aktif halaqah saat sesi dicatat']
  jumlah_tidak_hadir smallint [not null, default: 0, note: 'Total santri berstatus sakit, izin, atau alpa']
  jumlah_terlambat smallint [not null, default: 0, note: 'Total santri berstatus terlambat (tetap dihitung hadir)']
  jumlah_hadir smallint [not null, default: 0, note: 'total_santri_aktif - jumlah_tidak_hadir']
  catatan_sesi text [null]
  dicatat_oleh bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (halaqah_id, tanggal, waktu_sesi) [unique]
    (semester_id, tanggal)
    (dicatat_oleh)
  }
}

// 13. Log Pengecualian Ketidakhadiran / Keterlambatan (Negative Attendance)
Table tahfidz_absensi_ketidakhadirans {
  id bigint [pk, increment]
  tahfidz_absensi_sesi_id bigint [not null, ref: > tahfidz_absensi_sesis.id]
  santri_id bigint [not null, ref: > santris.id]
  status varchar(20) [not null, note: 'sakit, izin, alpa, terlambat (PHP Backed Enum)']
  keterangan varchar(255) [null]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (tahfidz_absensi_sesi_id, santri_id) [unique]
    (santri_id, status)
  }
}

// ==========================================
// TABLE GROUPS (VISUAL LAYOUT DBDIAGRAM)
// ==========================================
TableGroup core_existing {
  users
  tahun_ajarans
  semesters
  santris
}

TableGroup master_mustawa_halaqah {
  tahfidz_pengaturans
  tahfidz_mustawas
  tahfidz_halaqahs
  tahfidz_halaqah_santris
  tahfidz_profils
}

TableGroup setoran_dan_sertifikasi {
  tahfidz_setorans
  tahfidz_sertifikats
  tahfidz_sertifikat_juzs
}

TableGroup raport_tahfidz_tahsin {
  tahfidz_raports
  tahfidz_raport_tahsins
  tahfidz_raport_juzs
  tahfidz_raport_kehadirans
}

TableGroup absensi_negative_attendance {
  tahfidz_absensi_sesis
  tahfidz_absensi_ketidakhadirans
}
```

> **Catatan Jumlah Tabel**: **11 tabel inti** sudah dieksekusi pada Fase 1 (`2026_12_16_100001`–`100012`), **`tahfidz_pengaturans`** serta kolom `kkm_default` ditambahkan pada Fase 2, dan **2 tabel Negative Attendance** (`tahfidz_absensi_sesis`, `tahfidz_absensi_ketidakhadirans`), perluasan kolom rekap & sumber data pada `tahfidz_raport_kehadirans` (untuk sinkronisasi & impor Excel), plus kolom konfigurasi sesi pada `tahfidz_pengaturans` disiapkan pada **Fase 3B**.

### 3.3 Keputusan Optimasi Skalabilitas & Performa Jangka Panjang
1. **Materialized Summary di `tahfidz_raports` & `tahfidz_profils`**: Halaman leger, cetak PDF, dan API `portal-wali` membaca nilai agregat langsung tanpa melakukan `SUM`/`COUNT` terhadap ratusan ribu baris `tahfidz_setorans` secara real-time. Sinkronisasi dijalankan lewat `TahfidzAggregatorService` saat mutasi data serta fitur `Recalculate`.
2. **Kolom Numerik Terstruktur untuk Rentang Juz & Halaman**: `tahfidz_setorans` menyimpan `juz_mulai`, `juz_sampai`, `halaman_mulai`, `halaman_sampai` beserta index `(santri_id, juz_mulai, juz_sampai)` agar pencarian rentang Dauriyyah maupun validasi duplikasi memakai B-Tree index numerik, sementara `total_juz_awal`/`total_juz_akhir` di `tahfidz_raports` bertipe `decimal(4,1)` agar dapat diurutkan & dihitung selisihnya di SQL.
3. **Hindari `ENUM` MySQL pada Tabel Transaksi Besar**: Kolom `jenis_setoran`, `predikat`, `status`, dan `jenis_ujian` memakai `VARCHAR` (dengan validasi Backed Enum PHP di Laravel) agar perubahan daftar nilai di masa depan tidak memicu *table rebuild/lock* saat baris sudah ratusan ribu.
4. **Indexing Jalur Query Kritis & Audit**: Penambahan index `(halaqah_id, tanggal_setor)` & `(semester_id, santri_id, jenis_setoran)` pada `tahfidz_setorans`, `(santri_id, is_active)` & `(tahun_ajaran_id, santri_id, is_active)` pada `tahfidz_halaqah_santris`, `(santri_id, status, semester_id)` pada `tahfidz_raports`, serta `softDeletes` pada `tahfidz_setorans`.
5. **Tipe Integer `UNSIGNED` di Laravel Migration**: Seluruh kolom `id`, `juz_*`, `halaman_*`, `jumlah_halaman`, `bulan`, dan `tahun` wajib menggunakan `unsignedTinyInteger` / `unsignedSmallInteger` / `unsignedInteger` pada file migrasi.
6. **Efisiensi Penyimpanan Negative Attendance**: Dengan `tahfidz_absensi_sesis` + `tahfidz_absensi_ketidakhadirans`, santri yang hadir tidak menghasilkan baris transaksi harian (0 row jika nihil absen). Untuk 500 santri x 2 sesi/hari x 250 hari efektif/tahun, penyimpanan menyusut dari ~250.000 baris menjadi ~15.000–25.000 baris pengecualian per tahun (~90% lebih hemat) sekaligus menjaga akurasi histori berkat snapshot `total_santri_aktif`.

---

## 4. Rancangan Hak Akses (RBAC) & Integrasi Peran

Mengikuti pola `App\Support\PermissionCatalog` pada aplikasi eksisting (`jabatan` + `role` + `permissions` JSON), ditambahkan grup permission baru **"Tahfidz, Tahsin & E-Rapor Qur'an"**:

| Permission Key | Label | Deskripsi & Akses Default |
| :--- | :--- | :--- |
| `tahfidz.halaqah.manage` | Kelola Master Mustawa & Halaqah | Plotting Mustawa, Halaqah Banin/Banat, Muhaffizh/Musyrifah, dan migrasi Excel. (*Default: `super_admin`*) |
| `tahfidz.setoran` | Input Setoran Harian | Input/edit log Ziyadah, Dauriyyah, Itqoniyyah. (*Default: `super_admin`, `musyrif`, `ustadz` pembimbing*) |
| `tahfidz.nilai` | Input Nilai Tahsin & Ujian Juz | Input nilai Mustawa 1 (Tahsin), Tasmi'/Munaqosyah Mustawa 2–6, PTM/PAM, & kehadiran halaqah. (*Default: `super_admin`, `musyrif`, `ustadz`*) |
| `tahfidz.cetak` | Verifikasi & Cetak Raport Tahfidz | Finalisasi, publikasi, kalkulasi ringkasan, dan cetak PDF/A4 Raport Tahfidz. (*Default: `super_admin`, `mudir`, `musyrif`*) |

**Aturan Pembatasan Data (*Row-Level Authorization*)**:
- `super_admin`, `mudir`, & Admin/Koordinator Tahfidz: Dapat melihat seluruh halaqah Banin & Banat. Khusus pada modul **Absensi Halaqah (`/tahfidz/absensi`)**, akun Admin berfokus pada **monitoring rekap kehadiran & impor rekap Excel** (tanpa tampilan form input absen harian per santri).
- `musyrif` / `ustadz` (sebagai **Muhaffizh/Musyrifah**): Secara default hanya mengakses santri di halaqah binaannya (`tahfidz_halaqahs.muhaffizh_id === $user->id`) untuk input setoran harian, mengisi absensi harian (*negative attendance*), serta menginput nilai ujian juz jika ditunjuk sebagai **Penguji**.
- `wali_kelas`: Dapat melihat (read-only) progress tahfidz santri di kelas formal binaannya untuk sinkronisasi pembinaan.

---

## 5. Rancangan UI/UX & Alur Modul (Zenith UI)

Di sidebar `ZenithShell.jsx`, tambahkan grup menu baru **"Tahfidz & Tahsin"** (atau ditempatkan terstruktur di bawah *Akademik & E-Rapor*):

1. **Master Mustawa, Halaqah & Pengaturan Tahfidz** (`/tahfidz/halaqah` & `/tahfidz/pengaturan`)
   - **Menu Pengaturan Tahfidz & Tahsin** (dikelompokkan dalam **4 Tab**: *Penilaian & KKM*, *Absensi & Kehadiran*, *Cetak & Penandatangan*, *Master Mustawa* agar ringkas dan mudah dinavigasi):
     - **Tab Penilaian & KKM**: Bobot & mode hitung Mustawa 1 (`rata_rata` vs `bobot_persen`), Bobot Mustawa 2–6 (`50% Tasmi' + 50% Munaqosyah`), pembulatan, KKM default, serta kebijakan Santri Pengabdian (kelas `13`) & khatam 30 juz.
     - **Tab Absensi & Kehadiran**: Periode kehadiran halaqah (`Semester` / `Triwulan`) + bulan aktif, konfigurasi **multi-sesi harian** (default `Ba'da Subuh` & `Ba'da Ashar`, dapat ditambah/ubah), opsi perhitungan status `Terlambat`, serta **ambang batas persentase & maksimal Alpa** untuk konversi otomatis predikat `A / B / C / D`.
     - **Tab Cetak & Penandatangan**: Judul dokumen Tahsin/Tahfizh, Koordinator Tahfidz, dan toggle blok konten/tanda tangan pada cetakan A4.
     - **Tab Master Mustawa**: Manajemen 6 Mustawa (M1 Tahsin s.d. M6 Tahfizh + Khatam) beserta override KKM per Mustawa.
   - Manajemen Halaqah (Tahun Ajaran, Mustawa, Banin/Banat, Muhaffizh/Musyrifah) dan penempatan santri ke halaqah dalam tampilan 3 tab berbasis tabel (`Daftar Halaqah`, `Anggota Halaqah`, `Impor Data Excel / CSV`).
2. **Mutaba'ah Setoran Harian & Absensi Halaqah** (`/tahfidz/setoran` & `/tahfidz/absensi`)
   - **Setoran Harian (`/tahfidz/setoran`)**: Filter cepat berdasarkan Gender (Banin/Banat), Mustawa / Halaqah, Jenis Setoran (`Ziyadah` / `Dauriyyah` / `Itqoniyyah`), dan Tanggal; form input cepat setoran harian beserta rekap total halaman per santri secara real-time.
   - **Absensi Harian Halaqah — Metode Negative Attendance & Rekap Kehadiran (`/tahfidz/absensi` & `/tahfidz/setoran?tab=kehadiran`)**:
     - **Akun Ustadz Pengampu (`/tahfidz/absensi`)**: Halaman otomatis mengisi **Tanggal hari ini** & **Sesi aktif sesuai waktu dibuka** (multi-sesi), hanya menampilkan halaqah yang diampu (tanpa card KPI; menampilkan dropdown pemilih halaqah apabila mengampu > 1 halaqah). Seluruh anggota berstatus Hadir secara default; pengampu cukup mengetuk pengecualian (`Sakit`/`Izin`/`Alpa`/`Terlambat`) atau klik **Semua Hadir & Simpan**.
     - **Akun Admin / Koordinator (`/tahfidz/setoran` Tab `Kehadiran Halaqah`)**: Admin tidak memerlukan menu `/tahfidz/absensi` terpisah; seluruh rekap kehadiran bulanan dipusatkan di tab **Kehadiran Halaqah** pada `/tahfidz/setoran` (tata letak grid 3 kolom yang ringkas di mobile), lengkap dengan tombol **Impor Excel Rekap** (`OpenSpout`) untuk meng-cover halaqah yang pengampunya lupa mengisi atau pencatatannya masih manual.
3. **Penilaian Raport Mustawa** (`/tahfidz/penilaian`)
   - **Tampilan Adaptif Otomatis berdasarkan Mustawa yang dipilih**:
     - **Jika Mustawa 1 (Tahsin)**: Menampilkan tabel leger khusus berisi 4 kolom input:
       1. `Nilai Bacaan Halaman Acak`
       2. `Nilai Halaman Talaqqi`
       3. `Nilai Lainnya (Materi/Hafalan)`
       4. `Catatan`
       *(plus kolom Rata-rata & Rekomendasi Naik ke Mustawa 2)*
     - **Jika Mustawa 2–6 (Tahfizh)**: Menampilkan leger kenaikan juz dalam semester (tombol `+ Tambah Juz Ujian` per santri untuk `Juz ke-`, `Nilai Tasmi'`, `Nilai Munaqosyah`, `Penguji`), sekaligus ringkasan otomatis `Total Ziyadah/Dauriyyah/Itqoniyyah`, `Total Hafalan`, `Rincian Hafalan`, dan `Catatan Muhaffizh`.
   - **Sub-tab Kehadiran Halaqah**: Grid bulanan (mis. Juli–Desember / Januari–Juni atau Triwulan) dengan dropdown predikat `A / B / C / D / -` lengkap dengan legenda.
4. **Ujian PTM, PAM & Sertifikat** (`/tahfidz/sertifikasi`)
   - Pengelolaan ujian paket **PTM (3 Juz)** dan **PAM (6 Juz)** lengkap dengan input `Juz`, `Tasmi'`, `Munaqosyah`, `Penguji`, kalkulasi otomatis Nilai Akhir tanpa `#DIV/0!`, serta pencatatan **No. Sertifikat** dan **No. Bulan Keluar**.
5. **Cetak E-Rapor Tahfidz & Impor Migrasi** (`/tahfidz/cetak` & `/tahfidz/transfer`)
   - Pratinjau & Cetak A4 Portrait dengan **2 varian template otomatis**:
     - **Template Raport Tahsin (Mustawa 1)**: Identitas santri + Mustawa 1 (Tahsin) + Muhaffizh + Tabel 3 Komponen Nilai Tahsin + Kehadiran Halaqah + Catatan + Tanda Tangan (Muhaffizh, Orang Tua/Wali, Mudir).
     - **Template Raport Tahfizh (Mustawa 2–6)**: Identitas santri + Mustawa + Total & Rincian Hafalan + Tabel Ujian Kenaikan Juz (`Juz`, `Tasmi'`, `Munaqosyah`, `Nilai Akhir`, `Penguji`) + Rekap Setoran Harian (`Ziyadah`, `Dauriyyah`, `Itqoniyyah`) + Kehadiran Halaqah + Riwayat Sertifikasi PTM/PAM (bila ada) + Catatan Muhaffizh + Tanda Tangan.
   - **Tool Impor Migrasi Google Sheet (Excel/CSV)**: Impor data awal dari file ekspor Google Sheet (`MASTER DATABASE`, `BANIN/BANAT`, `PTM/PAM`, `Setoran`) dilengkapi fitur *matching* nama santri ke NIS (`santris`) sebelum disimpan.
6. **Integrasi API Portal Wali (`portal-wali`)**
   - Menambahkan endpoint read-only di `routes/api.php` (`/api/v1/portal-wali/santri/{nis}/raport-tahfidz`) agar wali santri dapat melihat progres setoran & raport tahfidz/tahsin berstatus `published`.

---

## 6. Roadmap Tahapan Eksekusi

| Fase | Ruang Lingkup Pekerjaan | Output / Deliverable |
| :---: | :--- | :--- |
| **Fase 1** | **Database, Model & Seeder** *(Selesai)* | 11 tabel migrasi MySQL (`tahfidz_*`), 11 Eloquent Model + relasi, 6 PHP Backed Enum, `TahfidzMustawaSeeder`, update `PermissionCatalog`. |
| **Fase 2** | **Pengaturan Fleksibel, Master Mustawa, Halaqah & Profil Santri** *(Selesai)* | Migrasi `tahfidz_pengaturans`, `kkm_default`, serta dukungan `santris.jenjang_aktif = 'pengabdian'` (kelas 13); halaman `/tahfidz/pengaturan` & `/tahfidz/halaqah`; CRUD Halaqah Banin/Banat; penempatan santri lintas kelas; dan layanan impor migrasi Google Sheet. |
| **Fase 3** | **Operasional Setoran Harian & Kehadiran** *(Selesai)* | Halaman `/tahfidz/setoran` (Ziyadah, Dauriyyah, Itqoniyyah), sinkronisasi agregat ke `tahfidz_profils` & `tahfidz_raports`, serta grid kehadiran halaqah per bulan dalam semester. |
| **Fase 3B** | **Absensi Harian Halaqah (Negative Attendance) & Impor Rekap Admin** *(Selesai)* | Migrasi `tahfidz_absensi_sesis` & `tahfidz_absensi_ketidakhadirans`, kolom rekap/sumber pada `tahfidz_raport_kehadirans`, serta konfigurasi multi-sesi & ambang predikat pada `tahfidz_pengaturans`; Pengaturan Tahfidz bertab; Enum & Model absensi; `TahfidzAbsensiController` & service impor rekap Excel (`OpenSpout`); halaman `/tahfidz/absensi` (Mode Pengampu: multi-sesi 1-klik "Semua Hadir" + pengecualian S/I/A/T; Mode Admin: rekap monitoring & impor Excel rekap); integrasi sinkronisasi ke `Kehadiran Halaqah`; serta feature tests. |
| **Fase 4** | **Penilaian Mustawa 1 (Tahsin), Mustawa 2–6 (Tahfizh) & PTM/PAM** *(Selesai)* | `TahfidzNilaiCalculator`, halaman `/tahfidz/penilaian` (form adaptif Tahsin vs Tahfizh + CRUD ujian kenaikan juz) & `/tahfidz/sertifikasi` (PTM 3 Juz, PAM 6 Juz, No. Sertifikat tanpa `#DIV/0!`), plus unit & feature tests. |
| **Fase 5** | **Cetak E-Rapor Tahfidz A4, Sertifikat Juz, API Portal Wali & Pengujian** *(Selesai)* | Halaman `/tahfidz/cetak`, 2 layout cetak resmi A4 (`PrintRaport.jsx` untuk Tahsin M1 & Tahfizh M2–M6) + cetak Sertifikat Juz (`PrintSertifikat.jsx`), endpoint API `portal-wali` (`/tahfidz/semesters` & `/raport-tahfidz`), serta feature tests (`php artisan test`). |

---

## 7. Keputusan Final & Pengaturan Fleksibel (Terkunci)

Seluruh poin aturan bisnis telah disepakati bersama berdasarkan dokumen Google Sheet serta parameter yang dibuat fleksibel melalui **Menu Pengaturan Tahfidz** (`/tahfidz/pengaturan`, sepola dengan `pengaturan_lembagas` pada Raport Akademik):

| No | Aspek Aturan Bisnis | Keputusan Final yang Disepakati | Fleksibilitas via Menu Pengaturan |
| :-: | :--- | :--- | :--- |
| 1 | **Penilaian Mustawa 1 (Tahsin)** | Memuat 4 kategori khusus: *Nilai Bacaan Halaman Acak*, *Nilai Halaman Talaqqi*, *Nilai Lainnya (Materi/Hafalan)*, dan *Catatan*. | Mode hitung (`rata_rata` 1/3 setara vs `bobot_persen` kustom total 100%) dan **KKM Tahsin** (`kkm_tahsin_default`) dapat diatur langsung dari Menu Pengaturan Tahfidz. |
| 2 | **Rumus Nilai Akhir Mustawa 2–6 (Tahfizh)** | Default **`50% Tasmi' + 50% Munaqosyah`** dengan pembulatan `round_integer` mengikuti tab `PTM BANIN` & `PAM BANIN`. Setoran harian & kehadiran halaqah tidak masuk hitungan nilai ujian. | Bobot Tasmi'/Munaqosyah, mode pembulatan (`round_integer` / `decimal_2`), KKM default, serta override KKM per Mustawa (`tahfidz_mustawas.kkm_default`) dapat diubah di UI. |
| 3 | **Kehadiran Halaqah Bulanan (Raport)** | **Masuk ke Raport Tahfidz saja** (tidak memengaruhi raport akademik maupun rumus nilai akhir ujian), dicatat **per bulan dalam 1 semester** (Ganjil: Jul–Des; Genap: Jan–Jun) berskala `A/B/C/D/-`. | Default mode `semester` (6 bulan penuh); bila sewaktu-waktu diperlukan mode `triwulan` (3 bulan) atau bulan aktif kustom, admin dapat menggantinya di Menu Pengaturan Tahfidz. |
| 3b | **Absensi Harian Halaqah (Negative Attendance) & Fallback Impor Excel** | Pencatatan dilakukan **multi-sesi** (default `Ba'da Subuh` & `Ba'da Ashar`) oleh pengampu dengan asumsi **semua santri Hadir**, hanya menandai `Sakit`/`Izin`/`Alpa`/`Terlambat` (`Terlambat` tetap dihitung hadir secara default). Pada akun Admin halaman hanya menampilkan **rekap** serta fitur **impor Excel rekap** untuk meng-cover jika pengampu lupa mengisi atau di lapangan masih memakai absensi manual. | Daftar sesi harian, aturan perhitungan `Terlambat`, serta ambang persentase & batas Alpa untuk konversi otomatis predikat `A/B/C/D` seluruhnya dapat dikonfigurasi di Tab *Absensi & Kehadiran* pada Menu Pengaturan Tahfidz. |
| 4 | **Santri Kelas `13` & Status Khatam `30 Juz` (`-`)** | **Santri Kelas `13` = Santri Pengabdian**. Data mereka disimpan di `santris` (`jenjang_aktif = 'pengabdian'`, `tingkat_kelas_aktif = 13`) agar tetap tercatat di halaqah, setoran, sertifikat, dan Raport Tahfidz tanpa masuk raport akademik Wustha/Ulya. | Tersedia toggle `sertakan_kelas_13_dan_khatam` di Menu Pengaturan Tahfidz. |
| 5 | **Format Cetak Raport & Sertifikat Kelulusan Juz** | Raport Tahfidz/Tahsin dicetak **terpisah dari raport akademik**, menggunakan layout A4 Portrait bergaya [PrintRaport.jsx](file:///D:/Project/mafatih/akademik/resources/js/Pages/Rapor/Cetak/PrintRaport.jsx) (2 varian isi: Tahsin M1 vs Tahfizh M2–M6). Sertifikat Kelulusan Juz (`PTM` 3 Juz & `PAM` 6 Juz) dikelola di modul Sertifikasi. | Judul raport, pemilihan penandatangan (Muhaffizh, Koordinator Tahfidz opsional, Mudir, Orang Tua/Wali), serta toggle blok konten cetakan dapat diatur di Menu Pengaturan Tahfidz. |
