# Panduan Penggunaan Akademik Mafatih

Panduan ini mencakup administrasi, pembelajaran, penilaian, tahfidz, dan operasional pesantren. Pembagian tugas mengikuti peran aktif dan penugasan yang diperiksa pada database proyek. Tangkapan layar diambil dari salinan aplikasi dengan data contoh. Sebagian tampilan menggunakan akun administrator sehingga pilihan yang muncul dapat berbeda menurut hak akses Anda.

- [Masuk dan menggunakan Beranda](#masuk-dan-menggunakan-beranda)
- [Pembagian tugas menurut peran](#pembagian-tugas-menurut-peran)
- [Master dan kurikulum](#master-dan-kurikulum)
- [Jurnal dan absensi KBM](#jurnal-dan-absensi-kbm)
- [Penilaian dan E-Rapor](#penilaian-dan-e-rapor)
- [Tahfidz dan Tahsin](#tahfidz-dan-tahsin)
- [Manajemen pesantren](#manajemen-pesantren)
- [Mengatasi kendala umum](#mengatasi-kendala-umum)

## Masuk dan menggunakan Beranda

1. Buka alamat aplikasi yang diberikan oleh Tata Usaha (TU).
2. Masukkan **Username** dan **Kata Sandi**, lalu pilih **Masuk ke Sistem**.
3. Di **Beranda**, periksa periode aktif, ringkasan data, dan pintasan kerja yang tampil untuk akun Anda. Buka modul dari menu sebelah kiri.
4. Saat memakai perangkat bersama, keluar melalui menu akun setelah selesai bekerja.

Halaman operasional mengikuti **semester aktif** yang ditetapkan Super Admin melalui **Kurikulum & KKM → Periode & Lembaga**. Periksa label semester sebelum menyimpan jurnal, absensi, nilai, atau status rapor.

![Halaman masuk dengan kolom Username dan Kata Sandi](gambar/panduan-aplikasi/masuk.png)

![Beranda dengan menu modul di sebelah kiri](gambar/panduan-aplikasi/beranda.png)

## Pembagian tugas menurut peran

Gunakan alur berikut sesuai amanah utama dan amanah rangkap pada akun Anda. Menu muncul sesuai hak akses akun. Untuk menjalankan tindakan seperti mengubah biodata, mengisi nilai, atau menerbitkan rapor, aplikasi juga memeriksa penugasan, cakupan data, dan status periode.

| Peran | Alur kerja sehari-hari |
| --- | --- |
| **Super Admin / TU** | Siapkan [data induk dan periode](#master-dan-kurikulum), buat akun, atur izin, dan tempatkan santri. Pantau progres KBM dan nilai, bantu input bila diperlukan, lalu [finalisasi, publikasi, atau buka kembali rapor](#verifikasi-finalisasi-publikasi-dan-cetak). Super Admin juga mengelola pencadangan database. |
| **Mudir Ma'had** | Pantau lintas kelas melalui **Beranda**, **Riwayat Jurnal**, dan **Rekap Absensi Semua**. Baca **Data Santri & Biodata**, **Unit Kesehatan (UKS)**, **Absensi Santri Harian**, **Pelanggaran & Perizinan**, dan **Koordinasi Sarpras**. Tinjau dan cetak rapor akademik serta Tahfidz. Jika ditugaskan mengampu mapel, gunakan alur pengajar untuk mapel tersebut. |
| **Wali Kelas** | Periksa biodata kelas binaan, tinjau [rekap KBM wali](#jurnal-dan-absensi-kbm), dan lengkapi [ekskul, sikap, absensi, prestasi, serta catatan](#data-pendukung-rapor). Finalisasi rapor kelas dan koordinasikan publikasi dengan TU. Catat absensi harian serta pelanggaran/perizinan rombel sendiri dan laporkan kebutuhan sarpras. |
| **Ustadz Pengajar** | Pilih kelas dan mapel yang diampu di **Isi Jurnal & Absensi**, **Leger Nilai Akademik**, dan **Minat & Ekskul**. Catat pertemuan, isi nilai dan minat, tangani remedial, lalu tandai nilai selesai. Periksa **Rekap Absensi Pengampu**. Pada **Koordinasi Sarpras**, ajukan kebutuhan atau laporkan kerusakan. |
| **Musyrif Asrama** | Buka **Data Santri & Biodata** untuk mencari santri lintas kelas dalam mode lihat. Kelola sesi serta catat presensi di **Absensi Santri Harian**. Gunakan **Pelanggaran & Perizinan** untuk mencatat kasus, mengelola tata tertib, memverifikasi izin, dan mencatat kepulangan. Laporkan kerusakan atau ajukan kebutuhan sarpras. |
| **Musyrif Tahfidz / Pengampu Tahfidz** | Lihat biodata santri binaan, pilih halaqah, isi **Setoran & Kehadiran** dan **Absensi Halaqah**, lalu masukkan hasil **Penilaian Mustawa** serta **PTM, PAM & Sertifikat**. Di **Cetak Raport Tahfidz**, periksa, finalisasi, atau cetak rapor halaqah binaan sesuai penugasan. |
| **PJ Tahfidz** | Atur [mustawa, halaqah, parameter nilai, dan penandatangan](#tahfidz-dan-tahsin). Tempatkan santri dan tetapkan pembimbing, pantau setoran serta kehadiran, verifikasi penilaian, dan kelola penerbitan rapor Tahfidz sesuai izin. |
| **Divisi Kesehatan / UKS** | Cari identitas santri melalui **Data Santri & Biodata** atau pencarian UKS. Di [Unit Kesehatan](#unit-kesehatan-uks), catat pemeriksaan atau perawatan, tindak lanjuti laporan sakit dari KBM, dan tandai santri pulih. |
| **Divisi / Koordinator Sarpras** | Mulai dari **Beranda** atau [Koordinasi Sarpras](#koordinasi-sarpras). Siapkan lokasi dan aset, tangani tiket kerusakan, putuskan permohonan peminjaman, catat pengembalian, dan ekspor rekap bila perlu. |

![Beranda akun Mudir dengan menu pemantauan](gambar/panduan-aplikasi/beranda-mudir.png)

### Amanah rangkap dan penugasan

- **Pengampu Tahfidz + Wali Kelas** memakai menu **Tahfidz & Tahsin** untuk halaqahnya, lalu beralih ke **Rekap Absensi Wali** dan **Penilaian & E-Rapor** untuk rombel binaannya dari akun yang sama.
- **Mudir atau Pengampu Tahfidz yang ditugaskan mengajar mapel** juga dapat memperoleh akses jurnal KBM, rekap pengampu, leger, dan minat sesuai mapel yang diampu. Periksa nama pengampu di **Kurikulum & KKM → Plotting Mapel** jika kelas atau mapel belum muncul.
- **Pembina ekstrakurikuler** memperoleh akses **Minat & Ekskul** sesuai kegiatan aktif yang dibina. Penetapan sebagai **Wali Kelas** membuka alur rapor dan rekap KBM untuk kelas binaan.

![Beranda akun dengan amanah Pengampu Tahfidz dan Wali Kelas](gambar/panduan-aplikasi/beranda-multi-peran.png)

Orang tua/wali mengakses rapor yang sudah diterbitkan melalui aplikasi **Portal Wali** apabila integrasi aktif. Penerbitan dan penarikan rapor dari portal dikelola melalui status rapor pada aplikasi Akademik.

## Master dan kurikulum

### Periode, lembaga, mata pelajaran, dan KKM

1. Buka **Master & Kurikulum → Kurikulum & KKM → Periode & Lembaga**.
2. Periksa nama lembaga, Mudir aktif, bobot nilai bawaan, tahun ajaran, dan semester aktif. Isikan kota serta tanggal titimangsa untuk dokumen rapor.
3. Gunakan tab **Mapel & Ekskul** untuk mengelola daftar mata pelajaran dan ekstrakurikuler yang akan dipakai kelas.
4. Buka **Plotting Mapel**, pilih rombel, lalu tambahkan mata pelajaran yang diajarkan. Tetapkan pengampu, urutan, KKM, dan bobot UH, PTS, serta PAS. Jumlah bobot harus 100%. Simpan plotting.

![Tab Periode & Lembaga pada Kurikulum & KKM](gambar/panduan-aplikasi/periode-lembaga.png)

![Plotting mata pelajaran dan guru pengampu untuk satu rombel](gambar/panduan-aplikasi/plotting-mapel.png)

![Daftar master mata pelajaran dan kegiatan ekstrakurikuler](gambar/panduan-aplikasi/mapel-ekskul.png)

### Akun, jabatan, dan hak akses

1. Sebagai **Super Admin**, buka **Jabatan & Hak Akses**. Cari peran dan klik **Atur Hak Akses**. Centang izin modul yang dibutuhkan, pastikan status peran sesuai, lalu klik **Simpan Peran & Akses**.
2. Di **Pengguna & Asatidz**, tambah staf atau klik **Edit**. Pada **Amanah / Jabatan & Hak Akses**, centang semua peran yang dijalankan. Jika ada beberapa peran, pilih **Amanah Utama** yang akan tampil sebagai label ringkas profil.
3. Tetapkan username dan kata sandi bagi staf yang perlu masuk. Tandai staf sebagai pengajar jika akan dipilih sebagai pengampu mapel, lalu simpan dan periksa status aktif akun.
4. Lengkapi penugasan di rombel, plotting mapel, master ekskul, atau halaqah. Setelah itu, periksa menu dan cakupan kelas atau halaqah dari akun staf bersangkutan.

![Daftar akun pada Pengguna & Asatidz](gambar/panduan-aplikasi/asatidz.png)

![Halaman pengelolaan jabatan dan peran akses](gambar/panduan-aplikasi/hak-akses.png)

![Pilihan amanah rangkap dan amanah utama dalam formulir Edit Pengguna](gambar/panduan-aplikasi/akun-multi-peran.png)

![Pengaturan izin modul untuk Divisi Sarpras](gambar/panduan-aplikasi/izin-sarpras.png)

### Santri, rombel, dan penempatan kelas

1. Di **Rombel & Wali Kelas**, buat atau perbarui rombel. Pilih jenjang, tingkat, kelompok Ikhwan/Akhwat, wali kelas, dan KKM bawaan.
2. Di **Data Santri & Biodata**, cari santri berdasarkan nama atau NIS. Pengguna berizin kelola dapat menambah dan memperbarui biodata, penempatan, serta data orang tua/wali.
3. Gunakan **Manajemen Kelas** untuk menempatkan santri ke rombel atau melepas penempatan sesuai tahun ajaran. Periksa kelas tujuan dan kecocokan kelompok sebelum menyimpan.

![Daftar data santri dan biodata](gambar/panduan-aplikasi/santri.png)

![Tampilan Data Santri & Biodata pada akun Musyrif Asrama](gambar/panduan-aplikasi/biodata-musyrif.png)

![Daftar rombel, tingkat, dan wali kelas](gambar/panduan-aplikasi/rombel.png)

![Halaman Manajemen Kelas untuk penempatan santri](gambar/panduan-aplikasi/manajemen-kelas.png)

### Impor, ekspor, dan cadangan

1. Buka **Impor & Ekspor Data**. Pilih panel yang sesuai untuk santri, nilai multi-sheet, atau isian non-akademik.
2. Unduh template dari panel tersebut. Isi sesuai petunjuk, unggah file, dan periksa hasil atau baris yang ditolak. Setelah impor, cek data pada menu tujuan.
3. Bila koneksi `kasa_apps` sudah dikonfigurasi, periksa pratinjau NIS dan kelas tujuan sebelum mengimpor santri.
4. Gunakan ekspor yang sesuai untuk mengunduh daftar santri, asatidz, atau rekap modul. Untuk cadangan database, Super Admin memakai panel cadangan. Pemulihan database mengganti data sesuai cadangan yang dipilih dan membutuhkan konfirmasi.

![Panel impor dan ekspor data](gambar/panduan-aplikasi/impor-ekspor.png)

## Jurnal dan absensi KBM

1. Sebagai **Pengampu**, buka **Jurnal & Absensi KBM → Isi Jurnal & Absensi**. Pilih kelas, mata pelajaran, dan tanggal pertemuan. Isi materi, rencana pertemuan berikutnya, serta catatan bila diperlukan.
2. Periksa daftar santri. Status awal menggunakan pola hadir dengan pengecualian. Tandai santri yang sakit, izin, alpa, atau terlambat dan isi keterangan yang diminta. Simpan jurnal dan absensi.
3. Di **Riwayat Jurnal**, gunakan filter periode, kelas, mapel, atau pencarian materi untuk menemukan pertemuan. Buka kembali jurnal untuk koreksi bila diizinkan.
4. **Pengampu** membuka **Rekap Absensi Pengampu** untuk mapel yang diampu. **Wali Kelas** membuka **Rekap Absensi Wali** untuk rombel binaan. **Mudir/TU** membuka **Rekap Absensi Semua** untuk lintas kelas. Pilih rekap bulanan atau semesteran, lalu ekspor jika perlu.
5. Jika rekap akan dipakai untuk rapor, **Wali Kelas/TU** memilih kelas dan periode yang benar, meninjau jumlah ketidakhadiran, lalu menjalankan sinkronisasi ke rapor jika tombol tersedia. Periksa hasilnya di **Absensi & Prestasi**.

![Form jurnal pembelajaran dan absensi KBM](gambar/panduan-aplikasi/kbm-jurnal.png)

![Riwayat jurnal dengan filter periode dan kelas](gambar/panduan-aplikasi/kbm-riwayat.png)

![Rekap absensi mapel dari akun pengampu](gambar/panduan-aplikasi/kbm-rekap-pengampu.png)

![Rekap absensi untuk wali kelas](gambar/panduan-aplikasi/kbm-rekap.png)

![Rekap absensi lintas kelas dari akun Mudir](gambar/panduan-aplikasi/kbm-rekap-admin.png)

## Penilaian dan E-Rapor

Sebelum mengisi nilai, pastikan semester aktif, rombel berisi santri, dan pengampu mapel sudah ditetapkan. Lihat juga [panduan rinci Akademik dan E-Rapor](PANDUAN_AKADEMIK_DAN_ERAPOR.md) untuk pengisian nilai, ketuntasan, dan template Excel.

### Leger dan remedial

1. Buka **Penilaian & E-Rapor → Leger Nilai Akademik**. Periksa semester aktif, lalu pilih rombel dan mata pelajaran. Cek pengampu, KKM, serta bobot yang terlihat.
2. Isi **PTS**, **UH 1–4**, **PAS**, dan predikat minat bila tersedia. Nilai berkisar 0–100. Pilih **Simpan Leger Nilai**.
3. Tinjau **Daftar Remedial** dengan filter kelas dan kategori. Kembali ke Leger untuk memasukkan nilai ulang di kolom **Rem**. Nilai remedial yang memenuhi KKM menghasilkan nilai akhir sebesar KKM untuk santri yang semula belum tuntas.
4. Setelah isi dan koreksi selesai, gunakan **Tandai Selesai**. Pengguna yang berwenang dapat mengunci mapel. Template Excel pada Leger dapat digunakan untuk pengisian per mapel.

![Leger dengan filter kelas dan mapel serta kolom nilai](gambar/panduan-aplikasi/leger.png)

![Daftar remedial dan filter rekap](gambar/panduan-aplikasi/remedial.png)

### Data pendukung rapor

Sebelum mengisi masing-masing halaman, periksa semester aktif dan pilih rombel yang sesuai.

| Menu | Langkah |
| --- | --- |
| **Minat & Ekskul** | Pada tab ekskul, pilih kegiatan dan isi predikat minat, kesungguhan, serta kreativitas/inovasi untuk peserta. Biarkan kosong bagi yang tidak mengikuti. Gunakan tab minat mapel untuk meninjau atau mengisi predikat minat pada mapel sesuai akses. |
| **Sikap & Perilaku** | Pilih santri, isi 11 aspek sikap dan 11 aspek perilaku, lalu simpan. Gunakan tombol isi predikat kosong per kelas bila sesuai, kemudian periksa hasil dan sesuaikan per santri. |
| **Absensi & Prestasi** | Isi atau periksa jumlah sakit, izin, dan tanpa keterangan. Simpan absensi lalu tambahkan prestasi pada baris santri bersangkutan dengan jenis kegiatan dan keterangan. |
| **Catatan Asatidz** | Isi catatan wali kelas per santri dan simpan. Isian tanggapan orang tua dapat dibiarkan kosong untuk dilengkapi saat pembagian rapor. |

![Penilaian kegiatan ekstrakurikuler dan minat mapel](gambar/panduan-aplikasi/minat-ekskul.png)

![Form predikat sikap dan perilaku santri](gambar/panduan-aplikasi/sikap-perilaku.png)

![Tabel absensi dan prestasi per santri](gambar/panduan-aplikasi/absensi-prestasi.png)

![Form catatan wali kelas per santri](gambar/panduan-aplikasi/catatan-asatidz.png)

### Verifikasi, finalisasi, publikasi, dan cetak

1. Buka **Cetak E-Rapor**. Periksa periode aktif dan pilih kelas, lalu cek indikator kelengkapan, progres per mapel, remedial, dan rekap peringkat. Jalankan **Hitung Peringkat** bila diperlukan.
2. Wali kelas atau pengguna yang berwenang memilih **Finalisasi Kelas** atau memfinalisasi santri yang dipilih. Status **Final** mengunci pengisian rapor tersebut.
3. Pengguna berizin publikasi memilih **Publikasikan**. Periksa pilihan **Publikasikan Yang Final Saja** atau **Publikasikan Semua** sebelum mengonfirmasi. Untuk koreksi atau penarikan rapor, gunakan **Buka Draft** pada cakupan yang dimaksud, kemudian ulangi verifikasi dan publikasi setelah koreksi.
4. Pilih **Cetak Raport**, **Sampul**, atau **Biodata** pada baris santri. Untuk batch, gunakan tombol cetak seluruh kelas yang tersedia. Pada pratinjau pilih **Cetak / Simpan PDF (A4)**, gunakan ukuran A4, dan matikan header serta footer browser.

![Panel verifikasi dan finalisasi E-Rapor per kelas](gambar/panduan-aplikasi/cetak-rapor.png)

![Pratinjau hasil cetak rapor akademik dengan data contoh](gambar/panduan-aplikasi/pratinjau-rapor.png)

![Pratinjau sampul rapor](gambar/panduan-aplikasi/sampul-rapor.png)

![Pratinjau lembar biodata santri](gambar/panduan-aplikasi/biodata-cetak.png)

## Tahfidz dan Tahsin

### Pengaturan dan penempatan halaqah

1. **PJ Tahfidz/TU** membuka **Pengaturan Tahfidz**. Periksa pengaturan penilaian dan KKM, absensi dan sesi kehadiran, cetak dan penandatangan, serta Master Mustawa.
2. Di **Mustawa & Halaqah**, pilih tahun ajaran, buat halaqah Banin/Banat, pilih mustawa dan muhaffizh/musyrifah, lalu tambahkan santri.
3. Lengkapi profil awal santri dan data hafalan yang diperlukan. Untuk migrasi, gunakan template impor, periksa pratinjau, kemudian konfirmasi jika seluruh baris sudah sesuai.

![Pengaturan penilaian dan KKM Tahfidz](gambar/panduan-aplikasi/tahfidz-pengaturan.png)

![Daftar mustawa dan halaqah Tahfidz](gambar/panduan-aplikasi/tahfidz-halaqah.png)

### Setoran dan kehadiran

1. **Pengampu Tahfidz** membuka **Setoran & Kehadiran**. Periksa semester aktif, lalu pilih halaqah, tanggal, dan santri. Tambah setoran, pilih jenis **Ziyadah**, **Dauriyyah**, atau **Itqoniyyah**, lalu isi rincian yang diminta.
2. Periksa riwayat setoran untuk mencegah duplikasi atau untuk memperbaiki entri yang salah.
3. Di **Absensi Halaqah**, pilih halaqah, tanggal, dan sesi. Tandai pengecualian hadir seperti sakit, izin, alpa, atau terlambat, lalu simpan. Periksa rekap bulanan; pengguna yang memiliki akses sinkronisasi dapat meneruskan rekap ke isian rapor.

![Halaman Setoran & Kehadiran Tahfidz](gambar/panduan-aplikasi/tahfidz-setoran.png)

![Layar Absensi Halaqah dari akun pengampu Tahfidz](gambar/panduan-aplikasi/tahfidz-absensi.png)

### Penilaian, PTM/PAM, sertifikat, dan rapor

1. Buka **Penilaian Mustawa** pada semester aktif dan pilih halaqah. Gunakan formulir Tahsin atau Tahfidz sesuai mustawa. Isi nilai Tahsin atau hasil Tasmi’/Munaqosyah juz, serta catatan yang diperlukan, lalu simpan.
2. Di **PTM, PAM & Sertifikat**, pilih santri dan jenis ujian. Isi paket juz dan hasil penilaian untuk semester aktif. Periksa status, nomor, serta tanggal sertifikat sebelum mencetak.
3. Di **Cetak Raport Tahfidz**, pilih halaqah pada semester aktif. Periksa rekap nilai, kehadiran, dan catatan. Pengampu dapat memfinalisasi rapor halaqah binaannya sesuai penugasan. **PJ Tahfidz/TU** dapat menerbitkan atau membuka kembali status rapor. Buka cetak santri atau halaqah untuk mencetak atau menyimpan PDF.

![Layar Penilaian Mustawa Tahfidz dan Tahsin](gambar/panduan-aplikasi/tahfidz-penilaian.png)

![Layar PTM, PAM & Sertifikat](gambar/panduan-aplikasi/tahfidz-sertifikat.png)

![Layar verifikasi dan cetak rapor Tahfidz](gambar/panduan-aplikasi/tahfidz-cetak.png)

![Pratinjau cetak rapor Tahfidz](gambar/panduan-aplikasi/tahfidz-pratinjau.png)

![Pratinjau sertifikat ujian Tahfidz](gambar/panduan-aplikasi/tahfidz-sertifikat-cetak.png)

## Manajemen pesantren

### Unit Kesehatan (UKS)

1. Buka **Manajemen Pesantren → Unit Kesehatan (UKS)**. Pilih **Antrean** untuk melihat laporan sakit dari kelas.
2. Petugas UKS membuka laporan, memeriksa kondisi santri, lalu menerima atau menolak laporan sesuai hasil pemeriksaan. Untuk kasus yang datang langsung, buat catatan perawatan dari menu UKS.
3. Gunakan **Dirawat** untuk memantau kasus aktif dan tandai santri pulih saat selesai. Periksa **Riwayat** untuk meninjau kasus yang telah ditangani.

![Antrean laporan kelas dan status perawatan di UKS](gambar/panduan-aplikasi/uks.png)

### Absensi Santri Harian

1. Buka **Absensi Santri Harian**, lalu pilih tanggal dan kelas. Pada **Input Absensi Kegiatan**, pilih sesi kegiatan yang akan dicatat.
2. Periksa daftar santri, tandai hadir atau pengecualian (**S** sakit, **I** izin, **A** alpa, **T** terlambat), beri keterangan, lalu simpan.
3. Buka **Rekap Kehadiran** untuk meninjau catatan dan mengekspor data sesuai filter. Musyrif atau Super Admin dapat menyiapkan atau memperbarui sesi melalui **Sesi Kegiatan**.

![Form absensi santri untuk sesi kegiatan harian](gambar/panduan-aplikasi/pesantren-absensi.png)

### Pelanggaran & Perizinan

1. Pada **Catatan Pelanggaran**, tambahkan kasus dengan memilih santri, kategori tata tertib, tanggal, dan keterangan. Pantau perkembangan kasus dan tindak lanjutnya.
2. Gunakan **Akumulasi Poin** untuk melihat rekap per santri. Musyrif atau Super Admin mengelola kategori di **Tata Tertib & Poin**.
3. Pada **Perizinan Keluar & Pulang**, catat permohonan dan waktu keluar atau rencana kembali. Verifikasi izin sesuai kewenangan dan catat waktu kembali aktual ketika santri tiba.

![Tab pencatatan pelanggaran, poin, perizinan, dan tata tertib](gambar/panduan-aplikasi/pelanggaran-perizinan.png)

### Koordinasi Sarpras

Pengajar, wali kelas, dan musyrif menggunakan izin **Koordinasi Sarpras (Pelapor & Monitoring)** untuk laporan dan pengajuan. Mudir memakai modul ini untuk pemantauan. Koordinator Sarpras memiliki izin tambahan **Kelola Divisi Sarpras** untuk lokasi, aset, dan tindak lanjut.

![Beranda akun Koordinator Sarpras](gambar/panduan-aplikasi/beranda-sarpras.png)

1. Untuk melaporkan kerusakan, buka **Koordinasi Sarpras → Tiket Kerusakan**. Buat laporan, pilih lokasi dan aset jika terdaftar, isi judul, uraian, dan tingkat urgensi. Pantau balasan dan status tiket pada daftar.
2. Untuk mengajukan permohonan, buka **Peminjaman & Kebutuhan**. Pilih jenis permohonan, aset atau barang, jumlah, jadwal, dan keperluan, lalu kirim. Pantau status persetujuan dan pengembalian.
3. Sebagai petugas Sarpras, siapkan **Lokasi & Ruangan**, lalu daftarkan aset di **Inventaris Aset** dengan jumlah dan kondisi. Tindak lanjuti tiket serta permohonan, dan perbarui kondisi atau status sesuai hasil penanganan.

Pada tampilan Sarpras yang didokumentasikan, bilah samping menampilkan label bawaan **Super Admin** meskipun akun yang digunakan adalah **Koordinator Sarpras**. Aksi tetap mengikuti hak akses akun yang masuk.

![Koordinasi Sarpras dengan filter dan tab operasional](gambar/panduan-aplikasi/sarpras.png)

![Daftar peminjaman dan permintaan kebutuhan sarpras](gambar/panduan-aplikasi/sarpras-peminjaman.png)

![Daftar inventaris yang dapat dikelola oleh petugas sarpras](gambar/panduan-aplikasi/sarpras-inventaris.png)

## Mengatasi kendala umum

| Kendala | Periksa |
| --- | --- |
| Tidak bisa masuk | Periksa username, kata sandi, dan status akun aktif. Hubungi TU jika perlu pemulihan akses. |
| Menu atau tombol tidak muncul | Periksa peran dan izin akun. Untuk menu yang bergantung pada penugasan, minta TU/PJ memeriksa pengampu, wali kelas, atau pembimbing halaqah. |
| Filter kelas, mapel, atau halaqah kosong | Periksa semester aktif pada header. Jika periodenya sudah sesuai, verifikasi rombel dan daftar santri, plotting pengampu, atau penempatan halaqah. |
| Nilai atau rapor tidak dapat diedit | Periksa apakah mapel atau semester dikunci, atau rapor sudah Final/Terbit. Minta pengguna berwenang membuka kembali bagian yang perlu diperbaiki. |
| Rapor belum terlihat di Portal Wali | Periksa status penerbitan santri pada semester yang dimaksud, lalu periksa integrasi Portal Wali jika status sudah terbit. |
| Data impor tidak masuk | Gunakan template yang diunduh dari modul terkait, periksa format serta NIS, dan tinjau pesan baris yang ditolak sebelum mengunggah ulang. |

