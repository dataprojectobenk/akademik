# Analisis Template Spreadsheet & Skema Database E-Rapor — Pesantren Mafatih

> **Status**: Final (Revisi 2 — `users` gabungan Asatidz berbasis `username`, 17 Tabel Total termasuk `users`)  
> **Sumber Template**: Google Sheets (`1f5A75b8erFLBUvp77kbo2aywpP_Q2WXR` — Contoh kelas `12 Ulya`, Semester Ganjil `2025 - 2026`, 17 santri) & Formula Rekap Nilai Akhir TA 2026/2027 (`PTS 30% + UH1 10% + UH2 10% + UH3 10% + UH4 10% + PAS 30%`)  
> **Target DBMS**: MySQL (`db_akademik_mafatih`, selaras dengan [00-architecture-decisions.md](file:///D:/Project/mafatih/akademik/.plan/00-architecture-decisions.md))

---

## 1. Hasil Analisis 8 Sheet Spreadsheet & Keputusan Revisi

### Ringkasan 8 Sheet Template
| No | Nama Sheet | Peran | Cakupan Data |
| :-: | :--- | :--- | :--- |
| 1 | `DATA RAPORT` | Master & Konfigurasi | Nama Ma'had, Semester, Tahun Ajaran, Kelas, KKM, Titimangsa, Mudir, Wali Kelas, Mapel Pokok & Tambahan, Ekskul, 11 Sikap, 11 Perilaku. |
| 2 | `DATA SANTRI` | Master Biodata | 18 kolom biodata santri, data Ayah, Ibu, dan Wali. |
| 3 | `LEGER NILAI` | Input Nilai & Absensi | Nilai angka (desimal), rata-rata mapel, jumlah, rata-rata santri, peringkat, serta absensi (*Sakit, Izin, Tanpa Keterangan*). |
| 4 | `LEGER MINAT` | Input Minat, Ekskul & Prestasi | Predikat Minat per mapel, Ekskul (*Minat, Kesungguhan, Inovasi*), dan Prestasi. |
| 5 | `LEGER SP` | Input Sikap & Perilaku | Penilaian 11 indikator Sikap & 11 indikator Perilaku (`A/B/C/D` atau `-`). |
| 6 | `BIODATA` | Output Cetak | Layout cetak *Identitas Santri* + tanda tangan Mudir. |
| 7 | `NOTES` | Input Catatan | Catatan Asatidz per santri. |
| 8 | `RAPORT` | Output Cetak | Layout final raport (Bagian A–G), status `TUNTAS`/`TIDAK TUNTAS`, Tanggapan Orang Tua/Wali, Titimangsa, dan Tanda Tangan. |

### Keputusan Revisi yang Diterapkan
1. **Penggabungan `users` & `asatidzs` Berbasis `username` (Tanpa `email`)**:
   - Karena Portal Wali Santri login menggunakan `nis` + `password` dari aplikasi `kasa_apps` (guard terpisah), tabel `users` dikhususkan 100% bagi internal pesantren (`super_admin`, `mudir`, `wali_kelas`, `ustadz`, `musyrif`).
   - Kolom `email` dihapus dan diganti `username` (`UNIQUE NULL`) + `password` (`NULL`) agar pada **Tahap 1** Admin tetap bisa mendaftarkan nama Mudir, Wali Kelas, dan Guru Pengampu tanpa wajib memberi kredensial login.
2. **NIS Wajib + NISN Opsional**: `santris.nis` wajib diisi (`UNIQUE NOT NULL`) karena mudah dihafal sekaligus kunci sinkronisasi `kasa_apps`; `nisn` tetap disimpan sebagai `VARCHAR(20) UNIQUE NULL`.
3. **Skala Predikat Lengkap**: Semua kolom predikat (Minat, Ekskul, Sikap, Perilaku) menyediakan pilihan `A`, `B`, `C`, `D`, serta `NULL` (ditampilkan sebagai `-`).
4. **Komponen Nilai Akademik + Remedial PAS (Locked)**:
   - Komponen per mapel mengikuti standar Pesantren Mafatih: **PTS (`30%`)**, **UH 1 (`10%`)**, **UH 2 (`10%`)**, **UH 3 (`10%`)**, **UH 4 (`10%`)**, dan **PAS (`30%`)**. Total bobot UH 1–4 = `40%`, PTS = `30%`, PAS = `30%` (bobot dapat di-override per mapel).
   - **Aturan Nilai Kosong**: Komponen yang belum terisi dihitung `0` saat menghitung `nilai_murni`.
   - **Aturan Remedial Menimpa Nilai Akhir Mapel**: Jika santri belum tuntas (`nilai_murni < kkm`) dan mengikuti remedial setelah PAS:
     - Bila `nilai_remedial >= kkm` → **nilai akhir raport (`nilai_akademik`) otomatis dikunci pada nilai KKM** (`kkm_snapshot`).
     - Bila `nilai_remedial < kkm` → diambil nilai terbaik (`MAX(nilai_murni, nilai_remedial)`) agar nilai tidak turun.
     - Bila tidak remedial (`nilai_remedial IS NULL`) → `nilai_akademik = nilai_murni`.
5. **KKM Dapat Di-override**: `kelas.kkm_default` menjadi nilai bawaan saat mapel didaftarkan ke kelas, namun `kelas_mata_pelajarans.kkm` dapat di-override per mata pelajaran.
6. **Akses Bertahap & Monitoring Progress Input Nilai**:
   - **Tahap Awal**: `super_admin` dapat menginput/mengubah nilai seluruh mata pelajaran, ekskul, sikap/perilaku, absensi, prestasi, dan catatan.
   - **Tahap Selanjutnya**: Masing-masing `ustadz` menginput nilai untuk mapel yang diampu (`kelas_mata_pelajarans.guru_pengampu_id`), dan `wali_kelas` menginput sikap/perilaku, absensi, prestasi, serta catatan kelasnya.
   - **Monitoring Progress**: `super_admin` dan `wali_kelas` dapat memantau progress kelengkapan input nilai per kelas, per mapel (beserta status pengampu), hingga per santri secara *real-time*.

---

## 2. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ pengaturan_lembagas : "mudir_aktif"
    users ||--o{ kelas : "wali_kelas"
    users ||--o{ kelas_mata_pelajarans : "guru_pengampu"
    users ||--o{ kelas_mata_pelajarans : "submitted_by"
    users ||--o{ ekstrakurikulers : "pembina"
    users ||--o{ raport_nilais : "updated_by"

    tahun_ajarans ||--o{ semesters : "memiliki"
    tahun_ajarans ||--o{ kelas : "memiliki"

    santris ||--|| santri_orang_tuas : "biodata_keluarga"
    santris ||--o{ kelas_santris : "riwayat_kelas"
    kelas ||--o{ kelas_santris : "beranggotakan"

    kelas ||--o{ kelas_mata_pelajarans : "kurikulum"
    semesters ||--o{ kelas_mata_pelajarans : "berlaku_pada"
    mata_pelajarans ||--o{ kelas_mata_pelajarans : "diajarkan_di"

    semesters ||--o{ raports : "periode"
    kelas ||--o{ raports : "rombel"
    santris ||--o{ raports : "memiliki"

    raports ||--o{ raport_nilais : "nilai_mapel"
    kelas_mata_pelajarans ||--o{ raport_nilais : "mapel"

    raports ||--o{ raport_ekstrakurikulers : "nilai_ekskul"
    ekstrakurikulers ||--o{ raport_ekstrakurikulers : "ekskul"

    raports ||--o{ raport_sikap_perilakus : "nilai_sp"
    aspek_sikap_perilakus ||--o{ raport_sikap_perilakus : "indikator"

    raports ||--o{ raport_prestasis : "prestasi"
```

### Script `dbdiagram.io` (DBML)
Salin blok DBML berikut langsung ke [https://dbdiagram.io/d](https://dbdiagram.io/d) untuk menampilkan diagram relasi interaktif lengkap (`17` tabel total termasuk `users`):

```dbml
Project akademik_mafatih_erapor {
  database_type: 'MySQL'
  Note: 'Skema Database E-Rapor & Akademik Pesantren Mafatih (db_akademik_mafatih) - 17 Tabel'
}

// ==========================================
// ENUMS
// ==========================================
Enum user_role {
  super_admin
  mudir
  wali_kelas
  ustadz
  musyrif
}

Enum user_jabatan {
  mudir
  wali_kelas
  pengajar
  musyrif
  staff_tu
}

Enum semester_nama {
  Ganjil
  Genap
}

Enum jenjang_pendidikan {
  wustha
  ulya
}

Enum jenis_kelamin {
  L
  P
}

Enum status_santri {
  aktif
  cuti
  lulus
  pindah
  keluar
}

Enum status_kelas_santri {
  aktif
  naik_kelas
  tinggal_kelas
  lulus
  mutasi
}

Enum kategori_mapel {
  pokok
  tambahan
}

Enum status_input_mapel {
  belum_mulai
  proses
  selesai
  terkunci
}

Enum kategori_sikap_perilaku {
  sikap
  perilaku
}

Enum status_raport {
  draft
  final
  published
}

Enum predikat_nilai {
  A
  B
  C
  D
}

// ==========================================
// KELOMPOK A: USER/ASATIDZ, PENGATURAN & PERIODE
// ==========================================
Table users {
  id bigint [pk, increment]
  username varchar(50) [unique, null, note: 'Login tanpa email; boleh NULL sebelum diberi akses login']
  password varchar(255) [null, note: 'Boleh NULL sebelum diberi akses login']
  niy varchar(30) [unique, null, note: 'Nomor Induk Yayasan/Pegawai']
  nama_lengkap varchar(150) [not null, note: 'Lengkap dengan gelar untuk cetak raport']
  no_hp varchar(20) [null]
  jabatan user_jabatan [not null, default: 'pengajar']
  role user_role [not null, default: 'ustadz']
  is_pengajar boolean [not null, default: true, note: 'Filter dropdown guru pengampu/wali kelas']
  is_active boolean [not null, default: true]
  remember_token varchar(100) [null]
  created_at timestamp [null]
  updated_at timestamp [null]
}

Table pengaturan_lembagas {
  id bigint [pk, increment]
  nama_mahad varchar(150) [not null]
  kota varchar(100) [not null]
  alamat text [null]
  logo_path varchar(255) [null]
  mudir_aktif_id bigint [null, ref: > users.id]
  bobot_uh_default tinyint [not null, default: 40, note: 'Total 4 UH (10% x 4)']
  bobot_pts_default tinyint [not null, default: 30]
  bobot_pas_default tinyint [not null, default: 30]
  created_at timestamp [null]
  updated_at timestamp [null]
}

Table tahun_ajarans {
  id bigint [pk, increment]
  tahun_mulai smallint [not null]
  tahun_selesai smallint [not null]
  nama varchar(20) [unique, not null, note: 'Contoh: 2025 - 2026']
  is_active boolean [not null, default: false]
  created_at timestamp [null]
  updated_at timestamp [null]
}

Table semesters {
  id bigint [pk, increment]
  tahun_ajaran_id bigint [not null, ref: > tahun_ajarans.id]
  nama semester_nama [not null]
  kode_angka tinyint [not null, note: '1 = Ganjil, 2 = Genap']
  titimangsa_raport date [null]
  kota_titimangsa varchar(100) [not null, default: 'Purwakarta']
  mudir_nama_snapshot varchar(150) [null]
  is_active boolean [not null, default: false]
  is_locked boolean [not null, default: false]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (tahun_ajaran_id, kode_angka) [unique]
  }
}

// ==========================================
// KELOMPOK B: MASTER KELAS & SANTRI
// ==========================================
Table kelas {
  id bigint [pk, increment]
  tahun_ajaran_id bigint [not null, ref: > tahun_ajarans.id]
  jenjang jenjang_pendidikan [not null]
  tingkat_kelas tinyint [not null, note: '7-9 Wustha, 10-12 Ulya (sync kasa_apps)']
  nama_kelas varchar(50) [not null]
  wali_kelas_id bigint [null, ref: > users.id]
  kkm_default decimal(5,2) [not null, default: 60.00]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (tahun_ajaran_id, nama_kelas) [unique]
  }
}

Table santris {
  id bigint [pk, increment]
  nis varchar(30) [unique, not null, note: 'Wajib, mudah dihafal & kunci sync kasa_apps']
  nisn varchar(20) [unique, null]
  nama_lengkap varchar(150) [not null]
  tempat_lahir varchar(100) [null]
  tanggal_lahir date [null]
  jenis_kelamin jenis_kelamin [not null, default: 'L']
  agama varchar(30) [not null, default: 'Islam']
  pendidikan_sebelumnya varchar(150) [null]
  alamat text [null]
  jenjang_aktif jenjang_pendidikan [null]
  tingkat_kelas_aktif tinyint [null, note: '7..12']
  status_santri status_santri [not null, default: 'aktif']
  created_at timestamp [null]
  updated_at timestamp [null]
  deleted_at timestamp [null]
}

Table santri_orang_tuas {
  id bigint [pk, increment]
  santri_id bigint [unique, not null, ref: - santris.id]
  nama_ayah varchar(150) [null]
  profesi_ayah varchar(100) [null]
  alamat_ayah text [null]
  nama_ibu varchar(150) [null]
  profesi_ibu varchar(100) [null]
  alamat_ibu text [null]
  nama_wali varchar(150) [null]
  profesi_wali varchar(100) [null]
  alamat_wali text [null]
  no_hp_orang_tua varchar(20) [null]
  created_at timestamp [null]
  updated_at timestamp [null]
}

Table kelas_santris {
  id bigint [pk, increment]
  kelas_id bigint [not null, ref: > kelas.id]
  santri_id bigint [not null, ref: > santris.id]
  no_urut smallint [null]
  status status_kelas_santri [not null, default: 'aktif']
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (kelas_id, santri_id) [unique]
  }
}

// ==========================================
// KELOMPOK C: KURIKULUM, BOBOT & INDIKATOR
// ==========================================
Table mata_pelajarans {
  id bigint [pk, increment]
  kode varchar(20) [unique, null]
  nama varchar(100) [not null]
  kategori kategori_mapel [not null]
  is_active boolean [not null, default: true]
  created_at timestamp [null]
  updated_at timestamp [null]
}

Table kelas_mata_pelajarans {
  id bigint [pk, increment]
  kelas_id bigint [not null, ref: > kelas.id]
  semester_id bigint [not null, ref: > semesters.id]
  mata_pelajaran_id bigint [not null, ref: > mata_pelajarans.id]
  guru_pengampu_id bigint [null, ref: > users.id, note: 'Ustadz pengampu mapel']
  kkm decimal(5,2) [not null, note: 'Bisa di-override per mapel']
  bobot_uh tinyint [not null, default: 40]
  bobot_pts tinyint [not null, default: 30]
  bobot_pas tinyint [not null, default: 30]
  urutan tinyint [not null, default: 1]
  status_input status_input_mapel [not null, default: 'belum_mulai']
  submitted_at timestamp [null]
  submitted_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (kelas_id, semester_id, mata_pelajaran_id) [unique]
  }
}

Table ekstrakurikulers {
  id bigint [pk, increment]
  nama varchar(100) [not null]
  pembina_id bigint [null, ref: > users.id]
  is_active boolean [not null, default: true]
  created_at timestamp [null]
  updated_at timestamp [null]
}

Table aspek_sikap_perilakus {
  id bigint [pk, increment]
  kategori kategori_sikap_perilaku [not null]
  nama varchar(150) [not null]
  urutan tinyint [not null, default: 1]
  is_active boolean [not null, default: true]
  created_at timestamp [null]
  updated_at timestamp [null]
}

// ==========================================
// KELOMPOK D: TRANSAKSI ENTRY DATA RAPORT
// ==========================================
Table raports {
  id bigint [pk, increment]
  semester_id bigint [not null, ref: > semesters.id]
  kelas_id bigint [not null, ref: > kelas.id]
  santri_id bigint [not null, ref: > santris.id]
  sakit tinyint [not null, default: 0]
  izin tinyint [not null, default: 0]
  tanpa_keterangan tinyint [not null, default: 0]
  catatan_asatidz text [null]
  tanggapan_orang_tua text [null]
  jumlah_nilai decimal(8,2) [null]
  rata_rata_nilai decimal(5,2) [null]
  peringkat smallint [null]
  status status_raport [not null, default: 'draft']
  wali_kelas_nama_snapshot varchar(150) [null]
  finalized_at timestamp [null]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (semester_id, santri_id) [unique]
  }
}

Table raport_nilais {
  id bigint [pk, increment]
  raport_id bigint [not null, ref: > raports.id]
  kelas_mata_pelajaran_id bigint [not null, ref: > kelas_mata_pelajarans.id]
  nilai_pts decimal(5,2) [null, note: 'Bobot default 30%']
  uh_1 decimal(5,2) [null, note: 'Bobot default 10%']
  uh_2 decimal(5,2) [null, note: 'Bobot default 10%']
  uh_3 decimal(5,2) [null, note: 'Bobot default 10%']
  uh_4 decimal(5,2) [null, note: 'Bobot default 10%']
  nilai_pas decimal(5,2) [null, note: 'Bobot default 30%']
  nilai_murni decimal(5,2) [null, note: 'NA sebelum remedial']
  nilai_remedial decimal(5,2) [null, note: 'Menimpa NA akhir (cap di KKM bila >= KKM)']
  is_remedial boolean [not null, default: false]
  nilai_akademik decimal(5,2) [null, note: 'NA Final Raport']
  predikat_minat predikat_nilai [null]
  kkm_snapshot decimal(5,2) [not null]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (raport_id, kelas_mata_pelajaran_id) [unique]
  }
}

Table raport_ekstrakurikulers {
  id bigint [pk, increment]
  raport_id bigint [not null, ref: > raports.id]
  ekstrakurikuler_id bigint [not null, ref: > ekstrakurikulers.id]
  nilai_minat predikat_nilai [null]
  nilai_kesungguhan predikat_nilai [null]
  nilai_inovasi predikat_nilai [null]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (raport_id, ekstrakurikuler_id) [unique]
  }
}

Table raport_sikap_perilakus {
  id bigint [pk, increment]
  raport_id bigint [not null, ref: > raports.id]
  aspek_sikap_perilaku_id bigint [not null, ref: > aspek_sikap_perilakus.id]
  predikat predikat_nilai [null]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (raport_id, aspek_sikap_perilaku_id) [unique]
  }
}

Table raport_prestasis {
  id bigint [pk, increment]
  raport_id bigint [not null, ref: > raports.id]
  jenis_kegiatan varchar(200) [not null]
  keterangan_nilai varchar(200) [not null]
  urutan tinyint [not null, default: 1]
  updated_by bigint [null, ref: > users.id]
  created_at timestamp [null]
  updated_at timestamp [null]
}

// ==========================================
// TABLE GROUPS (VISUAL LAYOUT)
// ==========================================
TableGroup auth_and_settings {
  users
  pengaturan_lembagas
  tahun_ajarans
  semesters
}

TableGroup master_kelas_and_santri {
  kelas
  santris
  santri_orang_tuas
  kelas_santris
}

TableGroup kurikulum_and_indikator {
  mata_pelajarans
  kelas_mata_pelajarans
  ekstrakurikulers
  aspek_sikap_perilakus
}

TableGroup transaksi_raport {
  raports
  raport_nilais
  raport_ekstrakurikulers
  raport_sikap_perilakus
  raport_prestasis
}
```

---

## 3. Rincian Skema Database (17 Tabel Total Termasuk `users`)

### Kelompok A: Pengaturan, Akun Internal (`users` + Asatidz) & Periode

#### 1. `users` (Gabungan Akun Internal & Profil Asatidz — Tanpa `email`)
Menampung seluruh SDM pesantren (`super_admin`, `mudir`, `wali_kelas`, `ustadz`, `musyrif`). Wali santri tidak masuk tabel ini karena login menggunakan `nis` + `password` pada tabel `santris` di `kasa_apps`.

| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `username` | `VARCHAR(50)` | `UNIQUE, NULL` | Pengganti `email`; boleh `NULL` jika belum diberi akses login |
| `password` | `VARCHAR(255)` | `NULL` | Boleh `NULL` di Tahap 1 sebelum akses login diaktifkan |
| `niy` | `VARCHAR(30)` | `UNIQUE, NULL` | Nomor Induk Yayasan/Pegawai |
| `nama_lengkap` | `VARCHAR(150)` | `NOT NULL` | Lengkap dengan gelar (mis. `Alvy Rizqy Pramata, A.Md.`) |
| `no_hp` | `VARCHAR(20)` | `NULL` | |
| `jabatan` | `ENUM('mudir','wali_kelas','pengajar','musyrif','staff_tu')` | `DEFAULT 'pengajar'` | Jabatan struktural SDM |
| `role` | `ENUM('super_admin','mudir','wali_kelas','ustadz','musyrif')` | `DEFAULT 'ustadz'` | Peran otorisasi aplikasi |
| `is_pengajar` | `BOOLEAN` | `DEFAULT TRUE` | Menentukan apakah tampil di pilihan guru pengampu/wali kelas |
| `is_active` | `BOOLEAN` | `DEFAULT TRUE` | Nonaktifkan untuk mencabut akses login |
| `remember_token` | `VARCHAR(100)` | `NULL` | |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |

#### 2. `pengaturan_lembagas`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `nama_mahad` | `VARCHAR(150)` | `NOT NULL` | Contoh: `Mafatih Purwakarta` |
| `kota` | `VARCHAR(100)` | `NOT NULL` | Contoh: `Purwakarta` |
| `alamat` | `TEXT` | `NULL` | |
| `logo_path` | `VARCHAR(255)` | `NULL` | Logo untuk kop cetak raport |
| `mudir_aktif_id` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | Mudir aktif saat ini |
| `bobot_uh_default` | `TINYINT UNSIGNED` | `DEFAULT 40` | Bobot default total 4 UH (`10% × 4 = 40%`) |
| `bobot_pts_default` | `TINYINT UNSIGNED` | `DEFAULT 30` | Bobot default PTS (`30%`) |
| `bobot_pas_default` | `TINYINT UNSIGNED` | `DEFAULT 30` | Bobot default PAS (`30%`) — total 100% |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |

#### 3. `tahun_ajarans`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `tahun_mulai` | `SMALLINT UNSIGNED` | `NOT NULL` | Contoh: `2025` |
| `tahun_selesai` | `SMALLINT UNSIGNED` | `NOT NULL` | Contoh: `2026` |
| `nama` | `VARCHAR(20)` | `UNIQUE, NOT NULL` | Contoh: `2025 - 2026` |
| `is_active` | `BOOLEAN` | `DEFAULT FALSE` | |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |

#### 4. `semesters`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `tahun_ajaran_id` | `BIGINT UNSIGNED` | `FK -> tahun_ajarans.id` | |
| `nama` | `ENUM('Ganjil','Genap')` | `NOT NULL` | |
| `kode_angka` | `TINYINT UNSIGNED` | `NOT NULL` | `1` (Ganjil) atau `2` (Genap) |
| `titimangsa_raport` | `DATE` | `NULL` | Contoh: `2025-12-21` |
| `kota_titimangsa` | `VARCHAR(100)` | `DEFAULT 'Purwakarta'` | |
| `mudir_nama_snapshot` | `VARCHAR(150)` | `NULL` | Snapshot nama Mudir saat raport diterbitkan |
| `is_active` | `BOOLEAN` | `DEFAULT FALSE` | |
| `is_locked` | `BOOLEAN` | `DEFAULT FALSE` | Kunci seluruh input nilai periode ini |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |
| *Unique* | `UNIQUE(tahun_ajaran_id, kode_angka)` | | |

---

### Kelompok B: Master Kelas & Santri

#### 5. `kelas`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `tahun_ajaran_id` | `BIGINT UNSIGNED` | `FK -> tahun_ajarans.id` | |
| `jenjang` | `ENUM('wustha','ulya')` | `NOT NULL` | `wustha` (7–9), `ulya` (10–12) |
| `tingkat_kelas` | `TINYINT UNSIGNED` | `NOT NULL` | `7, 8, 9, 10, 11, 12` (kompatibel `kasa_apps`) |
| `nama_kelas` | `VARCHAR(50)` | `NOT NULL` | Contoh: `12 Ulya` |
| `wali_kelas_id` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | Wali kelas rombel |
| `kkm_default` | `DECIMAL(5,2)` | `DEFAULT 60.00` | KKM bawaan kelas |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |
| *Unique* | `UNIQUE(tahun_ajaran_id, nama_kelas)` | | |

#### 6. `santris`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `nis` | `VARCHAR(30)` | `UNIQUE, NOT NULL` | **Wajib** — Nomor Induk Santri (mudah dihafal & kunci sync `kasa_apps`) |
| `nisn` | `VARCHAR(20)` | `UNIQUE, NULL` | 10 digit string (`0077052556`) |
| `nama_lengkap` | `VARCHAR(150)` | `NOT NULL` | |
| `tempat_lahir` | `VARCHAR(100)` | `NULL` | |
| `tanggal_lahir` | `DATE` | `NULL` | |
| `jenis_kelamin` | `ENUM('L','P')` | `DEFAULT 'L'` | |
| `agama` | `VARCHAR(30)` | `DEFAULT 'Islam'` | |
| `pendidikan_sebelumnya` | `VARCHAR(150)` | `NULL` | |
| `alamat` | `TEXT` | `NULL` | |
| `jenjang_aktif` | `ENUM('wustha','ulya')` | `NULL` | |
| `tingkat_kelas_aktif` | `TINYINT UNSIGNED` | `NULL` | `7..12` (sync ke `kasa_apps`) |
| `status_santri` | `ENUM('aktif','cuti','lulus','pindah','keluar')` | `DEFAULT 'aktif'` | |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP` | `NULL` | Soft deletes |

#### 7. `santri_orang_tuas`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `santri_id` | `BIGINT UNSIGNED` | `FK -> santris.id, UNIQUE` | Cascade on delete |
| `nama_ayah`, `profesi_ayah`, `alamat_ayah` | `VARCHAR(150)`, `VARCHAR(100)`, `TEXT` | `NULL` | |
| `nama_ibu`, `profesi_ibu`, `alamat_ibu` | `VARCHAR(150)`, `VARCHAR(100)`, `TEXT` | `NULL` | |
| `nama_wali`, `profesi_wali`, `alamat_wali` | `VARCHAR(150)`, `VARCHAR(100)`, `TEXT` | `NULL` | |
| `no_hp_orang_tua` | `VARCHAR(20)` | `NULL` | |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |

#### 8. `kelas_santris`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `kelas_id` | `BIGINT UNSIGNED` | `FK -> kelas.id` | |
| `santri_id` | `BIGINT UNSIGNED` | `FK -> santris.id` | |
| `no_urut` | `SMALLINT UNSIGNED` | `NULL` | Urutan absen/leger (`1..N`) |
| `status` | `ENUM('aktif','naik_kelas','tinggal_kelas','lulus','mutasi')` | `DEFAULT 'aktif'` | |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |
| *Unique* | `UNIQUE(kelas_id, santri_id)` | | |

---

### Kelompok C: Master Kurikulum, Bobot & Status Input Mapel

#### 9. `mata_pelajarans`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `kode` | `VARCHAR(20)` | `UNIQUE, NULL` | |
| `nama` | `VARCHAR(100)` | `NOT NULL` | |
| `kategori` | `ENUM('pokok','tambahan')` | `NOT NULL` | `pokok` (Pondok) / `tambahan` |
| `is_active` | `BOOLEAN` | `DEFAULT TRUE` | |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |

#### 10. `kelas_mata_pelajarans`
Mengatur mapel per kelas & semester, override KKM, bobot penilaian, guru pengampu, dan **status progress input nilai mapel**.

| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `kelas_id` | `BIGINT UNSIGNED` | `FK -> kelas.id` | |
| `semester_id` | `BIGINT UNSIGNED` | `FK -> semesters.id` | |
| `mata_pelajaran_id` | `BIGINT UNSIGNED` | `FK -> mata_pelajarans.id` | |
| `guru_pengampu_id` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | Ustadz pengampu mapel (wajib di Tahap 2) |
| `kkm` | `DECIMAL(5,2)` | `NOT NULL` | Diisi dari `kelas.kkm_default`, **bisa di-override per mapel** |
| `bobot_uh` | `TINYINT UNSIGNED` | `DEFAULT 40` | Override bobot total 4 UH (%) per mapel (masing-masing `bobot_uh / 4`) |
| `bobot_pts` | `TINYINT UNSIGNED` | `DEFAULT 30` | Override bobot PTS (%) per mapel |
| `bobot_pas` | `TINYINT UNSIGNED` | `DEFAULT 30` | Override bobot PAS (%) per mapel |
| `urutan` | `TINYINT UNSIGNED` | `DEFAULT 1` | Urutan tampil di Leger & Raport |
| `status_input` | `ENUM('belum_mulai','proses','selesai','terkunci')` | `DEFAULT 'belum_mulai'` | Status progress input nilai mapel |
| `submitted_at` | `TIMESTAMP` | `NULL` | Waktu ditandai selesai oleh Admin/Ustadz |
| `submitted_by` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | User yang menandai selesai |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |
| *Unique* | `UNIQUE(kelas_id, semester_id, mata_pelajaran_id)` | | |

#### 11. `ekstrakurikulers`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `nama` | `VARCHAR(100)` | `NOT NULL` | Contoh: `Pencak Silat Perisai Diri` |
| `pembina_id` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | |
| `is_active` | `BOOLEAN` | `DEFAULT TRUE` | |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |

#### 12. `aspek_sikap_perilakus`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `kategori` | `ENUM('sikap','perilaku')` | `NOT NULL` | 11 Sikap + 11 Perilaku |
| `nama` | `VARCHAR(150)` | `NOT NULL` | |
| `urutan` | `TINYINT UNSIGNED` | `DEFAULT 1` | |
| `is_active` | `BOOLEAN` | `DEFAULT TRUE` | |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |

---

### Kelompok D: Transaksi Entry Data Raport

#### 13. `raports`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `semester_id` | `BIGINT UNSIGNED` | `FK -> semesters.id` | |
| `kelas_id` | `BIGINT UNSIGNED` | `FK -> kelas.id` | |
| `santri_id` | `BIGINT UNSIGNED` | `FK -> santris.id` | |
| `sakit` | `TINYINT UNSIGNED` | `DEFAULT 0` | |
| `izin` | `TINYINT UNSIGNED` | `DEFAULT 0` | |
| `tanpa_keterangan` | `TINYINT UNSIGNED` | `DEFAULT 0` | |
| `catatan_asatidz` | `TEXT` | `NULL` | |
| `tanggapan_orang_tua` | `TEXT` | `NULL` | |
| `jumlah_nilai` | `DECIMAL(8,2)` | `NULL` | Sum `raport_nilais.nilai_akademik` |
| `rata_rata_nilai` | `DECIMAL(5,2)` | `NULL` | Avg `raport_nilais.nilai_akademik` |
| `peringkat` | `SMALLINT UNSIGNED` | `NULL` | Rank per `kelas_id` & `semester_id` |
| `status` | `ENUM('draft','final','published')` | `DEFAULT 'draft'` | |
| `wali_kelas_nama_snapshot` | `VARCHAR(150)` | `NULL` | |
| `finalized_at` | `TIMESTAMP` | `NULL` | |
| `updated_by` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | Audit trail pengubah terakhir |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |
| *Unique* | `UNIQUE(semester_id, santri_id)` | | |

#### 14. `raport_nilais` (Locked: PTS + UH 1–4 + PAS + Remedial)
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `raport_id` | `BIGINT UNSIGNED` | `FK -> raports.id` | Cascade on delete |
| `kelas_mata_pelajaran_id` | `BIGINT UNSIGNED` | `FK -> kelas_mata_pelajarans.id` | |
| `nilai_pts` | `DECIMAL(5,2)` | `NULL` | Nilai PTS (`0.00`–`100.00`, bobot default `30%`) |
| `uh_1` | `DECIMAL(5,2)` | `NULL` | Ulangan Harian 1 (bobot default `10%`) |
| `uh_2` | `DECIMAL(5,2)` | `NULL` | Ulangan Harian 2 (bobot default `10%`) |
| `uh_3` | `DECIMAL(5,2)` | `NULL` | Ulangan Harian 3 (bobot default `10%`) |
| `uh_4` | `DECIMAL(5,2)` | `NULL` | Ulangan Harian 4 (bobot default `10%`) |
| `nilai_pas` | `DECIMAL(5,2)` | `NULL` | Nilai PAS (bobot default `30%`) |
| `nilai_murni` | `DECIMAL(5,2)` | `NULL` | NA murni sebelum remedial |
| `nilai_remedial` | `DECIMAL(5,2)` | `NULL` | Nilai remedial setelah PAS (menimpa NA bila diisi) |
| `is_remedial` | `BOOLEAN` | `DEFAULT FALSE` | Penanda otomatis santri menjalani remedial |
| `nilai_akademik` | `DECIMAL(5,2)` | `NULL` | **NA Final Raport** (hasil aturan cap KKM bila remedial) |
| `predikat_minat` | `ENUM('A','B','C','D')` | `NULL` | `NULL` tampil `-` |
| `kkm_snapshot` | `DECIMAL(5,2)` | `NOT NULL` | Salinan `kelas_mata_pelajarans.kkm` saat simpan |
| `updated_by` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | Audit trail (Super Admin / Ustadz pengampu) |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |
| *Unique* | `UNIQUE(raport_id, kelas_mata_pelajaran_id)` | | |

##### Rumus Kalkulasi Otomatis pada `raport_nilais`
```text
// Default bobot: bobot_pts = 30, bobot_uh = 40 (10% per UH), bobot_pas = 30
// Komponen yang belum terisi (NULL) dihitung 0, identik dengan formula Excel:
// =C17*30% + D17*10% + E17*10% + F17*10% + G17*10% + H17*30%

bobot_per_uh = bobot_uh / 4
nilai_murni  = ROUND(
    (COALESCE(nilai_pts, 0) * bobot_pts
    + (COALESCE(uh_1, 0) + COALESCE(uh_2, 0) + COALESCE(uh_3, 0) + COALESCE(uh_4, 0)) * bobot_per_uh
    + COALESCE(nilai_pas, 0) * bobot_pas) / 100,
    2
)

Jika nilai_remedial IS NULL:
    is_remedial    = FALSE
    nilai_akademik = nilai_murni
Jika nilai_remedial IS NOT NULL (menimpa nilai akhir mapel):
    is_remedial = TRUE
    Jika nilai_remedial >= kkm_snapshot:
        nilai_akademik = kkm_snapshot                     // Otomatis di-cap pada KKM
    Else:
        nilai_akademik = MAX(nilai_murni, nilai_remedial) // Tidak menurunkan nilai awal
```

#### 15. `raport_ekstrakurikulers`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `raport_id` | `BIGINT UNSIGNED` | `FK -> raports.id` | Cascade on delete |
| `ekstrakurikuler_id` | `BIGINT UNSIGNED` | `FK -> ekstrakurikulers.id` | |
| `nilai_minat` | `ENUM('A','B','C','D')` | `NULL` | |
| `nilai_kesungguhan` | `ENUM('A','B','C','D')` | `NULL` | |
| `nilai_inovasi` | `ENUM('A','B','C','D')` | `NULL` | Label cetak: `Kreativitas/ Inovasi` |
| `updated_by` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |
| *Unique* | `UNIQUE(raport_id, ekstrakurikuler_id)` | | |

#### 16. `raport_sikap_perilakus`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `raport_id` | `BIGINT UNSIGNED` | `FK -> raports.id` | Cascade on delete |
| `aspek_sikap_perilaku_id` | `BIGINT UNSIGNED` | `FK -> aspek_sikap_perilakus.id` | |
| `predikat` | `ENUM('A','B','C','D')` | `NULL` | `NULL` dirender `-` |
| `updated_by` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |
| *Unique* | `UNIQUE(raport_id, aspek_sikap_perilaku_id)` | | |

#### 17. `raport_prestasis`
| Kolom | Tipe MySQL | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AI` | |
| `raport_id` | `BIGINT UNSIGNED` | `FK -> raports.id` | Cascade on delete |
| `jenis_kegiatan` | `VARCHAR(200)` | `NOT NULL` | |
| `keterangan_nilai` | `VARCHAR(200)` | `NOT NULL` | |
| `urutan` | `TINYINT UNSIGNED` | `DEFAULT 1` | |
| `updated_by` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULL` | |

---

## 4. Rancangan Akses Bertahap & Monitoring Progress Input Nilai

### Matriks Otorisasi (Laravel Policy)
| Fitur / Modul | Tahap 1 (Awal) | Tahap 2 (Distribusi ke Asatidz) |
| :--- | :--- | :--- |
| Input Nilai Mapel (PTS, UH 1–4, PAS, Remedial, Minat) | `super_admin` (semua mapel) | `super_admin` (semua) + `ustadz` (khusus mapel dengan `kelas_mata_pelajarans.guru_pengampu_id === $user->id`) |
| Input Ekskul, Sikap & Perilaku, Absensi, Prestasi, Catatan | `super_admin` + `wali_kelas` | `super_admin` + `wali_kelas` (khusus kelas binaan) + `pembina` ekskul (`pembina_id === $user->id`) |
| Monitoring Progress Input Nilai | `super_admin` (semua kelas) + `wali_kelas` (kelas binaan) | `super_admin` (semua kelas) + `wali_kelas` (kelas binaan) + `mudir` (read-only) |
| Finalisasi & Kunci Raport (`is_locked` / `status = final`) | `super_admin` | `super_admin` + `wali_kelas` (pengajuan finalisasi) |

### Metrik Monitoring Progress Input Nilai (Real-Time Query)
Untuk setiap kelas pada semester aktif, dashboard menampilkan:
1. **Progress per Mata Pelajaran**:
   - Nama Mapel, Kategori, Nama Ustadz Pengampu (`guru_pengampu_id`), `status_input` (`Belum Mulai` / `Proses` / `Selesai` / `Terkunci`).
   - Rasio kelengkapan per komponen: `PTS (x/N)`, `UH 1–4 (x/N)`, `PAS (x/N)`, `Minat (x/N)`, serta jumlah santri **Perlu Remedial** (`nilai_murni < kkm` & `nilai_remedial IS NULL`).
2. **Progress Non-Akademik Kelas**:
   - Kelengkapan Ekskul (`x/N` santri), Sikap & Perilaku (`x/N` santri), Absensi (`x/N` santri), Catatan Asatidz (`x/N` santri).
3. **Ringkasan Kesiapan Cetak**:
   - Persentase total kesiapan kelas + daftar santri yang komponen nilainya masih kosong (*drill-down* langsung ke form input).

---

## 5. Status & Langkah Selanjutnya

Seluruh spesifikasi skema database telah dikunci (**17 tabel total termasuk `users`**). Langkah berikutnya:
1. Migrasi koneksi `.env` ke MySQL (`db_akademik_mafatih`).
2. Generate seluruh Laravel Migrations (termasuk penyesuaian tabel `users` berbasis `username`), Eloquent Models (beserta relasi & service kalkulasi NA/remedial/ranking), dan Seeders awal (Akun Super Admin, 11 Sikap, 11 Perilaku, sampel Tahun Ajaran & Mapel).
3. Implementasi modul entry data raport (Leger PTS/UH 1–4/PAS/Remedial/Minat, Ekskul, Sikap & Perilaku, Absensi, Prestasi, Catatan) dan Dashboard Progress Input Nilai untuk Admin & Wali Kelas berbasiskan tema **Zenith UI**.
