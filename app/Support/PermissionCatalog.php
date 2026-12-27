<?php

namespace App\Support;

class PermissionCatalog
{
    /**
     * Daftar modul dan hak akses yang dapat diatur secara fleksibel oleh Super Admin.
     *
     * @return array<int, array{group: string, items: array<int, array{key: string, label: string, description: string}>}>
     */
    public static function groups(): array
    {
        return [
            [
                'group' => 'Ringkasan & Beranda',
                'items' => [
                    [
                        'key' => 'dashboard.view',
                        'label' => 'Lihat Beranda',
                        'description' => 'Mengakses halaman beranda dan ringkasan statistik akademik.',
                    ],
                ],
            ],
            [
                'group' => 'Master Data Santri & Transfer',
                'items' => [
                    [
                        'key' => 'santri.view',
                        'label' => 'Lihat Data Santri',
                        'description' => 'Melihat daftar santri, biodata, dan penempatan kelas.',
                    ],
                    [
                        'key' => 'santri.manage',
                        'label' => 'Kelola Data Santri',
                        'description' => 'Menambah, mengubah, mengarsipkan, memulihkan, dan menghapus santri.',
                    ],
                    [
                        'key' => 'data_transfer.manage',
                        'label' => 'Impor & Ekspor Excel',
                        'description' => 'Mengunduh template, mengimpor, dan mengekspor data santri/asatidz.',
                    ],
                ],
            ],
            [
                'group' => 'Pengguna, Asatidz & Hak Akses',
                'items' => [
                    [
                        'key' => 'asatidz.view',
                        'label' => 'Lihat Pengguna & Asatidz',
                        'description' => 'Melihat daftar dewan asatidz, staf, dan status akun.',
                    ],
                    [
                        'key' => 'asatidz.manage',
                        'label' => 'Kelola Pengguna, Jabatan & Akses',
                        'description' => 'Mengelola akun pengguna/asatidz, master jabatan, peran, dan hak akses.',
                    ],
                ],
            ],
            [
                'group' => 'Kurikulum, Rombel & KKM',
                'items' => [
                    [
                        'key' => 'kurikulum.manage',
                        'label' => 'Kelola Kurikulum & Rombel',
                        'description' => 'Mengatur lembaga, tahun ajaran, semester, rombel, mapel, KKM, dan ekskul.',
                    ],
                ],
            ],
            [
                'group' => 'Akademik & E-Rapor',
                'items' => [
                    [
                        'key' => 'rapor.progress',
                        'label' => 'Progress E-Rapor',
                        'description' => 'Memantau kelengkapan entry nilai, komponen non-akademik, dan status finalisasi E-Rapor.',
                    ],
                    [
                        'key' => 'rapor.nilai',
                        'label' => 'Leger Nilai Akademik',
                        'description' => 'Mengisi dan mengelola nilai UH, PTS, PAS, dan remedial.',
                    ],
                    [
                        'key' => 'rapor.minat',
                        'label' => 'Minat & Ekskul',
                        'description' => 'Mengisi nilai keikutsertaan ekstrakurikuler santri.',
                    ],
                    [
                        'key' => 'rapor.sikap',
                        'label' => 'Sikap & Perilaku',
                        'description' => 'Menilai 11 aspek sikap dan 11 aspek perilaku santri.',
                    ],
                    [
                        'key' => 'rapor.absensi',
                        'label' => 'Absensi & Prestasi',
                        'description' => 'Mencatat rekap ketidakhadiran dan prestasi santri di raport.',
                    ],
                    [
                        'key' => 'rapor.catatan',
                        'label' => 'Catatan Asatidz',
                        'description' => 'Menulis catatan wali kelas / pembinaan untuk lembar raport.',
                    ],
                    [
                        'key' => 'rapor.cetak',
                        'label' => 'Cetak E-Rapor',
                        'description' => 'Memverifikasi kelengkapan dan mencetak E-Rapor resmi.',
                    ],
                    [
                        'key' => 'rapor.publish',
                        'label' => 'Publikasi & Buka Draft E-Rapor',
                        'description' => 'Mempublikasikan E-Rapor ke Portal Wali dan menahan/membuka draft per santri (mis. verifikasi infaq).',
                    ],
                    [
                        'key' => 'kbm.jurnal',
                        'label' => 'Jurnal & Absensi KBM',
                        'description' => 'Mengisi jurnal pembelajaran (materi & rencana) serta absensi pertemuan metode negative attendance.',
                    ],
                    [
                        'key' => 'kbm.rekap.pengampu',
                        'label' => 'Rekap Absensi (Pengampu Mapel)',
                        'description' => 'Melihat total absensi per pertemuan pada mata pelajaran yang diampu (semester aktif saat ini).',
                    ],
                    [
                        'key' => 'kbm.rekap.wali',
                        'label' => 'Rekap Absensi (Wali Kelas)',
                        'description' => 'Melihat rekap absensi kelas yang diwalikan per bulan/semester dan menyinkronkan ke raport.',
                    ],
                    [
                        'key' => 'kbm.rekap.admin',
                        'label' => 'Rekap Absensi (Admin / Semua Santri)',
                        'description' => 'Melihat rekap absensi seluruh santri lintas kelas dengan filter kelas dan periode.',
                    ],
                ],
            ],
            [
                'group' => 'Manajemen Pesantren & Kesehatan',
                'items' => [
                    [
                        'key' => 'kesehatan.view',
                        'label' => 'Lihat Status Kesehatan Santri',
                        'description' => 'Melihat daftar santri yang sedang sakit atau dirawat oleh Divisi Kesehatan.',
                    ],
                    [
                        'key' => 'kesehatan.manage',
                        'label' => 'Kelola Divisi Kesehatan (UKS)',
                        'description' => 'Mencatat santri sakit/dirawat serta menyetujui atau menolak laporan sakit dari kelas.',
                    ],
                    [
                        'key' => 'pesantren.absensi',
                        'label' => 'Absensi Santri Harian',
                        'description' => 'Mengakses modul presensi harian KBM, tahfidz, dan shalat.',
                    ],
                    [
                        'key' => 'pesantren.pelanggaran',
                        'label' => 'Catatan Pelanggaran',
                        'description' => 'Mengakses pencatatan kedisiplinan dan perizinan asrama.',
                    ],
                    [
                        'key' => 'pesantren.sarpras',
                        'label' => 'Koordinasi Sarpras (Pelapor & Monitoring)',
                        'description' => 'Melihat inventaris lokasi, melaporkan kerusakan fasilitas, dan mengajukan peminjaman/kebutuhan sarpras.',
                    ],
                    [
                        'key' => 'pesantren.sarpras.manage',
                        'label' => 'Kelola Divisi Sarpras',
                        'description' => 'Mengelola master lokasi & inventaris sarpras, menindaklanjuti tiket kerusakan, dan menyetujui peminjaman.',
                    ],
                ],
            ],
            [
                'group' => "Tahfidz, Tahsin & E-Rapor Qur'an",
                'items' => [
                    [
                        'key' => 'tahfidz.progress',
                        'label' => 'Progress Rapot Tahfidz',
                        'description' => 'Memantau ketuntasan setoran, penilaian mustawa, kehadiran, dan status raport tahfidz per halaqah.',
                    ],
                    [
                        'key' => 'tahfidz.halaqah.manage',
                        'label' => 'Kelola Master Mustawa & Halaqah',
                        'description' => 'Mengatur Mustawa, Halaqah Banin/Banat, Muhaffizh/Musyrifah, dan migrasi Excel.',
                    ],
                    [
                        'key' => 'tahfidz.setoran',
                        'label' => "Mutaba'ah Setoran Harian",
                        'description' => 'Mencatat dan mengelola setoran Ziyadah, Dauriyyah, dan Itqoniyyah.',
                    ],
                    [
                        'key' => 'tahfidz.nilai',
                        'label' => 'Penilaian Tahsin, Juz & PTM/PAM',
                        'description' => "Mengisi nilai Mustawa 1 (Tahsin), Tasmi'/Munaqosyah juz, PTM/PAM, dan kehadiran halaqah.",
                    ],
                    [
                        'key' => 'tahfidz.cetak',
                        'label' => 'Verifikasi & Cetak Raport Tahfidz',
                        'description' => 'Memfinalisasi, menerbitkan, dan mencetak E-Rapor Tahfidz/Tahsin.',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                $keys[] = $item['key'];
            }
        }

        return $keys;
    }

    /**
     * @return array<int, array{kode: string, nama: string, deskripsi: string, is_system: bool, urutan: int}>
     */
    public static function defaultJabatans(): array
    {
        return [
            ['kode' => 'mudir', 'nama' => "Mudir Ma'had", 'deskripsi' => "Pimpinan / Kepala Ma'had", 'is_system' => true, 'urutan' => 1],
            ['kode' => 'wali_kelas', 'nama' => 'Wali Kelas', 'deskripsi' => 'Penanggung jawab rombongan belajar', 'is_system' => true, 'urutan' => 2],
            ['kode' => 'pengajar', 'nama' => 'Asatidz Pengajar', 'deskripsi' => 'Pengampu mata pelajaran', 'is_system' => true, 'urutan' => 3],
            ['kode' => 'musyrif', 'nama' => 'Musyrif Asrama', 'deskripsi' => 'Pembina kepengasuhan asrama', 'is_system' => true, 'urutan' => 4],
            ['kode' => 'staff_tu', 'nama' => 'Staf Tata Usaha', 'deskripsi' => 'Pengelola administrasi akademik & data induk', 'is_system' => true, 'urutan' => 5],
            ['kode' => 'pengampu_tahfidz', 'nama' => 'Musyrif / Pengampu Tahfidz', 'deskripsi' => 'Muhaffizh / Musyrifah pembimbing halaqah tahfidz & tahsin', 'is_system' => true, 'urutan' => 6],
            ['kode' => 'pj_tahfidz', 'nama' => 'PJ Tahfidz', 'deskripsi' => 'Penanggung jawab / Koordinator program tahfidz & tahsin', 'is_system' => true, 'urutan' => 7],
            ['kode' => 'kesehatan', 'nama' => 'Divisi Kesehatan / UKS', 'deskripsi' => 'Petugas kesehatan ma\'had yang memeriksa dan memverifikasi kondisi sakit santri', 'is_system' => true, 'urutan' => 8],
            ['kode' => 'sarpras', 'nama' => 'Divisi / Koordinator Sarpras', 'deskripsi' => 'Pengelola inventaris, perbaikan fasilitas kelas/asrama, dan peminjaman sarpras ma\'had', 'is_system' => true, 'urutan' => 9],
        ];
    }

    /**
     * @return array<int, array{kode: string, nama: string, deskripsi: string, permissions: list<string>, is_system: bool, urutan: int}>
     */
    public static function defaultRoles(): array
    {
        return [
            [
                'kode' => 'super_admin',
                'nama' => 'Super Admin / TU',
                'deskripsi' => 'Akses penuh seluruh modul dan pengaturan sistem',
                'permissions' => self::allKeys(),
                'is_system' => true,
                'urutan' => 1,
            ],
            [
                'kode' => 'mudir',
                'nama' => "Mudir Ma'had",
                'deskripsi' => 'Monitoring akademik, data santri, dan pengesahan E-Rapor',
                'permissions' => [
                    'dashboard.view',
                    'santri.view',
                    'rapor.progress',
                    'rapor.cetak',
                    'kbm.rekap.admin',
                    'kesehatan.view',
                    'pesantren.absensi',
                    'pesantren.pelanggaran',
                    'pesantren.sarpras',
                    'tahfidz.progress',
                    'tahfidz.cetak',
                ],
                'is_system' => true,
                'urutan' => 2,
            ],
            [
                'kode' => 'wali_kelas',
                'nama' => 'Wali Kelas',
                'deskripsi' => 'Akses santri rombel binaan dan pengelolaan E-Rapor kelas',
                'permissions' => [
                    'dashboard.view',
                    'santri.view',
                    'rapor.progress',
                    'rapor.nilai',
                    'rapor.minat',
                    'rapor.sikap',
                    'rapor.absensi',
                    'rapor.catatan',
                    'rapor.cetak',
                    'kbm.jurnal',
                    'kbm.rekap.wali',
                    'pesantren.absensi',
                    'pesantren.pelanggaran',
                    'pesantren.sarpras',
                ],
                'is_system' => true,
                'urutan' => 3,
            ],
            [
                'kode' => 'ustadz',
                'nama' => 'Ustadz Pengajar',
                'deskripsi' => 'Input nilai akademik, jurnal pembelajaran, absensi KBM, dan minat mapel yang diampu',
                'permissions' => [
                    'dashboard.view',
                    'rapor.nilai',
                    'rapor.minat',
                    'kbm.jurnal',
                    'kbm.rekap.pengampu',
                    'pesantren.sarpras',
                ],
                'is_system' => true,
                'urutan' => 4,
            ],
            [
                'kode' => 'musyrif',
                'nama' => 'Musyrif Asrama',
                'deskripsi' => 'Operasional kepengasuhan harian, kedisiplinan, dan sarpras',
                'permissions' => [
                    'dashboard.view',
                    'santri.view',
                    'pesantren.absensi',
                    'pesantren.pelanggaran',
                    'pesantren.sarpras',
                ],
                'is_system' => true,
                'urutan' => 5,
            ],
            [
                'kode' => 'pengampu_tahfidz',
                'nama' => 'Musyrif Tahfidz',
                'deskripsi' => 'Muhaffizh/Musyrifah halaqah: input setoran harian, absensi negative attendance, nilai, dan cetak raport halaqah binaan',
                'permissions' => [
                    'dashboard.view',
                    'santri.view',
                    'tahfidz.setoran',
                    'tahfidz.nilai',
                    'tahfidz.cetak',
                ],
                'is_system' => true,
                'urutan' => 6,
            ],
            [
                'kode' => 'pj_tahfidz',
                'nama' => 'PJ Tahfidz',
                'deskripsi' => 'Koordinator Tahfidz: kelola mustawa & halaqah, monitoring rekap kehadiran, impor Excel, dan cetak raport',
                'permissions' => [
                    'dashboard.view',
                    'santri.view',
                    'tahfidz.progress',
                    'tahfidz.halaqah.manage',
                    'tahfidz.setoran',
                    'tahfidz.nilai',
                    'tahfidz.cetak',
                ],
                'is_system' => true,
                'urutan' => 7,
            ],
            [
                'kode' => 'kesehatan',
                'nama' => 'Divisi Kesehatan / UKS',
                'deskripsi' => 'Pencatatan santri sakit/dirawat dan verifikasi laporan sakit dari kelas KBM',
                'permissions' => [
                    'dashboard.view',
                    'santri.view',
                    'kesehatan.view',
                    'kesehatan.manage',
                ],
                'is_system' => true,
                'urutan' => 8,
            ],
            [
                'kode' => 'sarpras',
                'nama' => 'Divisi / Koordinator Sarpras',
                'deskripsi' => 'Mengelola inventaris ruangan/aset, tindak lanjut kerusakan fasilitas, dan persetujuan peminjaman alat',
                'permissions' => [
                    'dashboard.view',
                    'pesantren.sarpras',
                    'pesantren.sarpras.manage',
                ],
                'is_system' => true,
                'urutan' => 9,
            ],
        ];
    }

    /**
     * Petakan kode peran akses ke kode jabatan lembaga yang sepadan (untuk kompatibilitas metadata).
     */
    public static function roleToJabatanCode(string $roleKode): string
    {
        return match ($roleKode) {
            'super_admin' => 'staff_tu',
            'ustadz' => 'pengajar',
            default => $roleKode,
        };
    }
}
