# Rencana Implementasi & Skema Database — Modul Tahfidz, Tahsin (Mustawa 1–6) & E-Rapor Tahfidz

> **Tanggal**: 16 Desember 2026  
> **Status**: **Draft Evaluasi Bersama (Belum Dieksekusi)**  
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

## 3. Skema Database yang Diusulkan (11 Tabel Baru)

### 3.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ tahfidz_halaqahs : "muhaffizh_id"
    users ||--o{ tahfidz_setorans : "diinput_oleh"
    users ||--o{ tahfidz_raport_juzs : "penguji"
    users ||--o{ tahfidz_raports : "updated_by"

    tahun_ajarans ||--o{ tahfidz_halaqahs : "periode_tahun"
    tahun_ajarans ||--o{ tahfidz_halaqah_santris : "riwayat_tahun"
    semesters ||--o{ tahfidz_raports : "periode_semester"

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
// KELOMPOK 1: MASTER MUSTAWA, HALAQAH & PROFIL
// ==========================================
// 1. Master Jenjang Mustawa (1-6 + opsional Khatam)
Table tahfidz_mustawas {
  id bigint [pk, increment]
  kode varchar(20) [unique, not null, note: 'M1, M2, M3, M4, M5, M6, KHATAM']
  angka_romawi varchar(10) [not null, note: 'I, II, III, IV, V, VI, -']
  urutan tinyint [not null]
  nama varchar(100) [not null, note: 'Contoh: Mustawa 1 (Tahsin)']
  tipe tipe_mustawa [not null, note: 'tahsin untuk M1, tahfizh untuk M2-M6']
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
// TABLE GROUPS (VISUAL LAYOUT DBDIAGRAM)
// ==========================================
TableGroup core_existing {
  users
  tahun_ajarans
  semesters
  santris
}

TableGroup master_mustawa_halaqah {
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
```

> **Catatan Jumlah Tabel**: Terdapat **11 tabel** baru (termasuk pemisahan header `tahfidz_sertifikats` dan detail `tahfidz_sertifikat_juzs` agar PTM 3 Juz maupun PAM 6 Juz dinormalisasi bersih tanpa batas kolom tetap).

### 3.3 Keputusan Optimasi Skalabilitas & Performa Jangka Panjang
1. **Materialized Summary di `tahfidz_raports` & `tahfidz_profils`**: Halaman leger, cetak PDF, dan API `portal-wali` membaca nilai agregat langsung tanpa melakukan `SUM`/`COUNT` terhadap ratusan ribu baris `tahfidz_setorans` secara real-time. Sinkronisasi dijalankan lewat `TahfidzAggregatorService` saat mutasi data serta fitur `Recalculate`.
2. **Kolom Numerik Terstruktur untuk Rentang Juz & Halaman**: `tahfidz_setorans` menyimpan `juz_mulai`, `juz_sampai`, `halaman_mulai`, `halaman_sampai` beserta index `(santri_id, juz_mulai, juz_sampai)` agar pencarian rentang Dauriyyah maupun validasi duplikasi memakai B-Tree index numerik, sementara `total_juz_awal`/`total_juz_akhir` di `tahfidz_raports` bertipe `decimal(4,1)` agar dapat diurutkan & dihitung selisihnya di SQL.
3. **Hindari `ENUM` MySQL pada Tabel Transaksi Besar**: Kolom `jenis_setoran`, `predikat`, `status`, dan `jenis_ujian` memakai `VARCHAR` (dengan validasi Backed Enum PHP di Laravel) agar perubahan daftar nilai di masa depan tidak memicu *table rebuild/lock* saat baris sudah ratusan ribu.
4. **Indexing Jalur Query Kritis & Audit**: Penambahan index `(halaqah_id, tanggal_setor)` & `(semester_id, santri_id, jenis_setoran)` pada `tahfidz_setorans`, `(santri_id, is_active)` & `(tahun_ajaran_id, santri_id, is_active)` pada `tahfidz_halaqah_santris`, `(santri_id, status, semester_id)` pada `tahfidz_raports`, serta `softDeletes` pada `tahfidz_setorans`.
5. **Tipe Integer `UNSIGNED` di Laravel Migration**: Seluruh kolom `id`, `juz_*`, `halaman_*`, `jumlah_halaman`, `bulan`, dan `tahun` wajib menggunakan `unsignedTinyInteger` / `unsignedSmallInteger` / `unsignedInteger` pada file migrasi.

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
- `super_admin` & `mudir` (view/cetak): Dapat melihat seluruh halaqah Banin & Banat.
- `musyrif` / `ustadz` (sebagai **Muhaffizh/Musyrifah**): Secara default hanya mengakses santri di halaqah binaannya (`tahfidz_halaqahs.muhaffizh_id === $user->id`), serta dapat menginput nilai ujian juz jika ditunjuk sebagai **Penguji**.
- `wali_kelas`: Dapat melihat (read-only) progress tahfidz santri di kelas formal binaannya untuk sinkronisasi pembinaan.

---

## 5. Rancangan UI/UX & Alur Modul (Zenith UI)

Di sidebar `ZenithShell.jsx`, tambahkan grup menu baru **"Tahfidz & Tahsin"** (atau ditempatkan terstruktur di bawah *Akademik & E-Rapor*):

1. **Master Mustawa & Halaqah** (`/tahfidz/halaqah`)
   - Manajemen 6 Mustawa (M1 Tahsin s.d. M6 Tahfizh + opsional Khatam).
   - Manajemen Halaqah (Tahun Ajaran, Mustawa, Banin/Banat, Muhaffizh/Musyrifah) dan penempatan santri ke halaqah (*transfer/naik mustawa massal*).
2. **Mutaba'ah Setoran Harian** (`/tahfidz/setoran`)
   - Filter cepat: Gender (Banin/Banat), Mustawa / Halaqah, Jenis Setoran (`Ziyadah` / `Dauriyyah` / `Itqoniyyah`), Tanggal.
   - Form input cepat (*quick entry*) ala form harian di Google Sheet + rekap total halaman per santri real-time (pengganti tab `Input Ziyadah...`, `Rekap Respon`, dan `MASTER DATABASE`).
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
| **Fase 1** | **Database, Model & Seeder** | 11 tabel migrasi MySQL, 11 Eloquent Model + relasi, `MustawaSeeder` (M1–M6 + Khatam), update `PermissionCatalog` & `JabatanRoleSeeder`. |
| **Fase 2** | **Master Mustawa, Halaqah & Profil Santri** | Halaman `/tahfidz/halaqah`, CRUD Halaqah Banin/Banat, penempatan santri lintas kelas, profil hafalan awal, dan layanan impor migrasi dari spreadsheet eksisting. |
| **Fase 3** | **Operasional Setoran Harian & Kehadiran** | Halaman `/tahfidz/setoran` (Ziyadah, Dauriyyah, Itqoniyyah), sinkronisasi agregat ke `tahfidz_profils` & `tahfidz_raports`, serta grid kehadiran halaqah bulanan. |
| **Fase 4** | **Penilaian Mustawa 1 (Tahsin), Mustawa 2–6 (Tahfizh) & PTM/PAM** | Halaman `/tahfidz/penilaian` (form adaptif Tahsin vs Tahfizh) + `/tahfidz/sertifikasi` (PTM 3 Juz, PAM 6 Juz, No. Sertifikat) + service kalkulasi otomatis. |
| **Fase 5** | **Cetak E-Rapor Tahfidz A4, API Portal Wali & Pengujian** | Halaman `/tahfidz/cetak`, 2 layout cetak resmi (`PrintRaportTahsin` & `PrintRaportTahfidz`), endpoint API `portal-wali`, dan feature tests (`php artisan test`). |

---

## 7. Poin Evaluasi & Pertanyaan Keputusan Bersama

Sebelum fase eksekusi dimulai, mohon konfirmasi beberapa poin aturan bisnis berikut agar desain benar-benar presisi:

1. **Rumus Nilai Akhir & Predikat Mustawa 1 (Tahsin)**:
   - Apakah 3 komponen nilai Tahsin (**Bacaan Halaman Acak**, **Halaman Talaqqi**, **Lainnya/Materi/Hafalan**) memiliki bobot **rata-rata sama besar (1/3 masing-masing)**, atau ada bobot khusus (misal Acak 40%, Talaqqi 40%, Lainnya 20%)?
   - Apakah ada **KKM / Batas Lulus** tertentu untuk naik dari Mustawa 1 ke Mustawa 2 (misal KKM `70` atau `75`)?
2. **Rumus Nilai Akhir Mustawa 2–6 (Tahfizh)**:
   - Pada tab `PTM/PAM`, terlihat `Nilai Akhir = (Rata-rata Tasmi' + Rata-rata Munaqosyah) / 2` (50% : 50%). Apakah aturan yang sama berlaku untuk **Nilai Akhir per Juz** dan **Nilai Akhir Raport Semesteran**?
   - Apakah **Kehadiran Halaqah** (`A/B/C/D`) dan **Setoran Harian** ikut masuk bobot nilai akhir raport, atau ditampilkan sebagai komponen tersendiri di lembar raport?
3. **Periode Kehadiran Halaqah**:
   - Di Google Sheet tertulis *Triwulan 1 Sem Ganjil (Juli, Agustus, September)*. Di sistem e-rapor semesteran, apakah kolom kehadiran halaqah sebaiknya fleksibel **per bulan dalam semester** (Ganjil: Jul–Des, Genap: Jan–Jun) atau tetap per **Triwulan (3 bulan)**?
4. **Santri Kelas `13` (Pengabdian) & Status Khatam `30 Juz` (`-`)**:
   - Di Google Sheet terdapat santri kelas `13` dan Mustawa `-` (30 Juz). Apakah santri kelas `13` ini nantinya dimasukkan ke tabel `santris` (dengan jenjang/status khusus, mis. `pengabdian`/`takhassus`), atau hanya santri aktif Wustha (7–9) & Ulya (10–12) yang masuk E-Rapor Tahfidz?
5. **Format Cetak Raport Tahfidz**:
   - Apakah Raport Tahfidz dicetak sebagai **dokumen tersendiri** (1–2 lembar A4 khusus Tahfidz/Tahsin dengan kop Ma'had & tanda tangan Muhaffizh + Mudir + Wali), dan apakah perlu mengadopsi layout tertentu (jika ada contoh/template PDF/Word raport tahfidz eksisting)?
