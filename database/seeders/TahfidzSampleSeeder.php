<?php

namespace Database\Seeders;

use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaportJuz;
use App\Models\TahfidzRaportKehadiran;
use App\Models\TahfidzRaportTahsin;
use App\Models\TahfidzSertifikat;
use App\Models\TahfidzSertifikatJuz;
use App\Models\TahfidzSetoran;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Tahfidz\TahfidzAbsensiService;
use App\Services\Tahfidz\TahfidzNilaiCalculator;
use App\Services\Tahfidz\TahfidzWorkspaceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TahfidzSampleSeeder extends Seeder
{
    /**
     * Isi data contoh Mustawa, Muhaffizh/Musyrifah, Halaqah Banin/Banat,
     * Santri Pengabdian (Kelas 13), dan Profil Hafalan untuk evaluasi UI.
     */
    public function run(): void
    {
        (new TahfidzMustawaSeeder)->run();
        (new TahfidzPengaturanSeeder)->run();

        $tahunAjaran = TahunAjaran::query()->where('is_active', true)->first()
            ?? TahunAjaran::query()->latest('id')->first();

        if (! $tahunAjaran) {
            return;
        }

        $hashedPassword = Hash::make((string) env('SEED_DEFAULT_PASSWORD', 'password'));

        $ustPutra = User::query()->updateOrCreate(
            ['username' => 'putra'],
            [
                'password' => $hashedPassword,
                'niy' => 'THF-001',
                'nama_lengkap' => 'Ust. Putra',
                'jabatan' => 'pengampu_tahfidz',
                'role' => 'pengampu_tahfidz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $ustHadad = User::query()->updateOrCreate(
            ['username' => 'hadad'],
            [
                'password' => $hashedPassword,
                'niy' => 'THF-002',
                'nama_lengkap' => 'Ust. Hadad',
                'jabatan' => 'pengampu_tahfidz',
                'role' => 'pengampu_tahfidz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $ustSyukron = User::query()->updateOrCreate(
            ['username' => 'syukron'],
            [
                'password' => $hashedPassword,
                'niy' => 'THF-003',
                'nama_lengkap' => 'Ust. Syukron',
                'jabatan' => 'pengampu_tahfidz',
                'role' => 'pengampu_tahfidz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $ustzhRifda = User::query()->updateOrCreate(
            ['username' => 'rifda'],
            [
                'password' => $hashedPassword,
                'niy' => 'THF-004',
                'nama_lengkap' => 'Ustadzah Rifda Alfia Salam, Lc.',
                'jabatan' => 'pengampu_tahfidz',
                'role' => 'pengampu_tahfidz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'pj_tahfidz'],
            [
                'password' => $hashedPassword,
                'niy' => 'THF-000',
                'nama_lengkap' => 'Ust. Koordinator Tahfidz',
                'jabatan' => 'pj_tahfidz',
                'role' => 'pj_tahfidz',
                'is_pengajar' => false,
                'is_active' => true,
            ]
        );

        // Tambah contoh santri Tahsin (Mustawa 1), Banat, Pengabdian (Kelas 13), & belum terplotting
        $extraSantris = [
            [
                'nis' => '2507001',
                'nisn' => '0110001001',
                'nama_lengkap' => 'Muhammad Rayyan Al-Fatih',
                'jenis_kelamin' => 'L',
                'jenjang_aktif' => 'wustha',
                'tingkat_kelas_aktif' => 7,
            ],
            [
                'nis' => '2507002',
                'nisn' => '0110001002',
                'nama_lengkap' => 'Zayd Abdillah Ramadhan',
                'jenis_kelamin' => 'L',
                'jenjang_aktif' => 'wustha',
                'tingkat_kelas_aktif' => 7,
            ],
            [
                'nis' => '2508001',
                'nisn' => '0100002001',
                'nama_lengkap' => 'Annisa Lathiful Jannah',
                'jenis_kelamin' => 'P',
                'jenjang_aktif' => 'wustha',
                'tingkat_kelas_aktif' => 8,
            ],
            [
                'nis' => '2509001',
                'nisn' => '0090003001',
                'nama_lengkap' => 'Asma Syukriyyah',
                'jenis_kelamin' => 'P',
                'jenjang_aktif' => 'wustha',
                'tingkat_kelas_aktif' => 9,
            ],
            [
                'nis' => '2509002',
                'nisn' => '0090003002',
                'nama_lengkap' => 'Daanisha Ashri Nadillah',
                'jenis_kelamin' => 'P',
                'jenjang_aktif' => 'wustha',
                'tingkat_kelas_aktif' => 9,
            ],
            [
                'nis' => '2313001',
                'nisn' => '0050013001',
                'nama_lengkap' => 'Ahmad Salman Dzahaby',
                'jenis_kelamin' => 'L',
                'jenjang_aktif' => 'pengabdian',
                'tingkat_kelas_aktif' => 13,
            ],
            [
                'nis' => '2313002',
                'nisn' => '0050013002',
                'nama_lengkap' => 'Faishal Ibrahim',
                'jenis_kelamin' => 'L',
                'jenjang_aktif' => 'pengabdian',
                'tingkat_kelas_aktif' => 13,
            ],
        ];

        foreach ($extraSantris as $data) {
            Santri::query()->updateOrCreate(
                ['nis' => $data['nis']],
                [
                    ...$data,
                    'status_santri' => 'aktif',
                ]
            );
        }

        $mustawas = TahfidzMustawa::query()->get()->keyBy('kode');

        $halaqahDefs = [
            'M1_L' => [
                'mustawa' => 'M1',
                'nama' => 'Halaqah Tahsin Banin — Ust. Syukron',
                'jk' => 'L',
                'muhaffizh' => $ustSyukron,
            ],
            'M2_L' => [
                'mustawa' => 'M2',
                'nama' => 'Halaqah Mustawa II Banin — Ust. Hadad',
                'jk' => 'L',
                'muhaffizh' => $ustHadad,
            ],
            'M3_L' => [
                'mustawa' => 'M3',
                'nama' => 'Halaqah Mustawa III Banin — Ust. Hadad',
                'jk' => 'L',
                'muhaffizh' => $ustHadad,
            ],
            'M4_L' => [
                'mustawa' => 'M4',
                'nama' => 'Halaqah Mustawa IV Banin — Ust. Putra',
                'jk' => 'L',
                'muhaffizh' => $ustPutra,
            ],
            'M5_L' => [
                'mustawa' => 'M5',
                'nama' => 'Halaqah Mustawa V Banin — Ust. Putra',
                'jk' => 'L',
                'muhaffizh' => $ustPutra,
            ],
            'M2_P' => [
                'mustawa' => 'M2',
                'nama' => 'Halaqah Mustawa II Banat — Ustzh. Rifda',
                'jk' => 'P',
                'muhaffizh' => $ustzhRifda,
            ],
            'M3_P' => [
                'mustawa' => 'M3',
                'nama' => 'Halaqah Mustawa III Banat — Ustzh. Rifda',
                'jk' => 'P',
                'muhaffizh' => $ustzhRifda,
            ],
            'KHATAM_L' => [
                'mustawa' => 'KHATAM',
                'nama' => 'Halaqah Pengabdian (30 Juz) — Ust. Putra',
                'jk' => 'L',
                'muhaffizh' => $ustPutra,
            ],
        ];

        $halaqahs = [];
        foreach ($halaqahDefs as $key => $def) {
            $mustawa = $mustawas->get($def['mustawa']);
            if (! $mustawa) {
                continue;
            }
            $halaqahs[$key] = TahfidzHalaqah::query()->updateOrCreate(
                [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'nama_halaqah' => $def['nama'],
                ],
                [
                    'mustawa_id' => $mustawa->id,
                    'jenis_kelamin' => $def['jk'],
                    'muhaffizh_id' => $def['muhaffizh']->id,
                    'is_active' => true,
                ]
            );
        }

        // Pemetaan santri -> halaqah & profil hafalan (sengaja sisakan 2 santri belum terplotting untuk uji modal penempatan)
        $placements = [
            ['nis' => '2507001', 'hq' => 'M1_L', 'juz' => 0.0, 'rincian' => 'Tahsin Jilid / Pra-Tahfizh', 'juz_kini' => null, 'hal_kini' => 18],
            ['nis' => '2507002', 'hq' => 'M1_L', 'juz' => 0.0, 'rincian' => 'Tahsin Pra-Tahfizh', 'juz_kini' => null, 'hal_kini' => 11],
            ['nis' => '220001', 'hq' => 'M2_L', 'juz' => 5.0, 'rincian' => '1-5', 'juz_kini' => 5, 'hal_kini' => 93],
            ['nis' => '220004', 'hq' => 'M2_L', 'juz' => 6.0, 'rincian' => '1-6', 'juz_kini' => 6, 'hal_kini' => 114],
            ['nis' => '220006', 'hq' => 'M2_L', 'juz' => 4.0, 'rincian' => '1-4', 'juz_kini' => 4, 'hal_kini' => 73],
            ['nis' => '220007', 'hq' => 'M2_L', 'juz' => 5.0, 'rincian' => '1-5', 'juz_kini' => 5, 'hal_kini' => 93],
            ['nis' => '220002', 'hq' => 'M3_L', 'juz' => 8.0, 'rincian' => '1-8', 'juz_kini' => 8, 'hal_kini' => 152],
            ['nis' => '220003', 'hq' => 'M3_L', 'juz' => 9.0, 'rincian' => '1-9', 'juz_kini' => 9, 'hal_kini' => 171],
            ['nis' => '220009', 'hq' => 'M3_L', 'juz' => 10.0, 'rincian' => '1-10', 'juz_kini' => 10, 'hal_kini' => 189],
            ['nis' => '220010', 'hq' => 'M3_L', 'juz' => 9.0, 'rincian' => '1-9', 'juz_kini' => 9, 'hal_kini' => 178],
            ['nis' => '220012', 'hq' => 'M3_L', 'juz' => 7.0, 'rincian' => '1-7', 'juz_kini' => 7, 'hal_kini' => 122],
            ['nis' => '220005', 'hq' => 'M4_L', 'juz' => 17.0, 'rincian' => '1-12, 26-30', 'juz_kini' => 13, 'hal_kini' => 245],
            ['nis' => '220008', 'hq' => 'M5_L', 'juz' => 21.0, 'rincian' => '1-17, 27-30', 'juz_kini' => 18, 'hal_kini' => 342],
            ['nis' => '220011', 'hq' => 'M5_L', 'juz' => 23.0, 'rincian' => '1-5, 13-30', 'juz_kini' => 6, 'hal_kini' => 112],
            ['nis' => '2508001', 'hq' => 'M2_P', 'juz' => 1.5, 'rincian' => '30, 18 halaman juz 29', 'juz_kini' => 29, 'hal_kini' => 581],
            ['nis' => '2509001', 'hq' => 'M2_P', 'juz' => 6.0, 'rincian' => '30-27, 1, 2', 'juz_kini' => 3, 'hal_kini' => 42],
            ['nis' => '2509002', 'hq' => 'M3_P', 'juz' => 7.0, 'rincian' => '30-27, 1, 2, 3', 'juz_kini' => 4, 'hal_kini' => 62],
            ['nis' => '2313001', 'hq' => 'KHATAM_L', 'juz' => 30.0, 'rincian' => '1-30 (Khatam)', 'juz_kini' => 30, 'hal_kini' => 604],
            ['nis' => '2313002', 'hq' => 'KHATAM_L', 'juz' => 30.0, 'rincian' => '1-30 (Khatam)', 'juz_kini' => 30, 'hal_kini' => 604],
        ];

        $adminId = User::query()->where('role', 'super_admin')->value('id');

        foreach ($placements as $p) {
            $santri = Santri::query()->where('nis', $p['nis'])->first();
            $halaqah = $halaqahs[$p['hq']] ?? null;
            if (! $santri || ! $halaqah) {
                continue;
            }

            TahfidzHalaqahSantri::query()
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->where('santri_id', $santri->id)
                ->where('halaqah_id', '!=', $halaqah->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            TahfidzHalaqahSantri::query()->updateOrCreate(
                [
                    'halaqah_id' => $halaqah->id,
                    'santri_id' => $santri->id,
                ],
                [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'tanggal_gabung' => '2025-07-14',
                    'tanggal_keluar' => null,
                    'is_active' => true,
                ]
            );

            TahfidzProfil::query()->updateOrCreate(
                ['santri_id' => $santri->id],
                [
                    'mustawa_aktif_id' => $halaqah->mustawa_id,
                    'muhaffizh_aktif_id' => $halaqah->muhaffizh_id,
                    'total_hafalan_juz' => $p['juz'],
                    'rincian_hafalan' => $p['rincian'],
                    'juz_saat_ini' => $p['juz_kini'],
                    'halaman_saat_ini' => $p['hal_kini'],
                    'is_khatam' => $p['juz'] >= 30.0,
                    'updated_by' => $adminId,
                ]
            );
        }

        $semester = Semester::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('is_active', true)
            ->first()
            ?? Semester::query()->where('tahun_ajaran_id', $tahunAjaran->id)->first();

        if (! $semester) {
            return;
        }

        $workspace = app(TahfidzWorkspaceService::class);
        $sampleSetorans = [
            ['nis' => '220001', 'hq' => 'M2_L', 'tgl' => '2025-08-19', 'jenis' => 'ziyadah', 'jm' => 3, 'js' => 3, 'hm' => 55, 'hs' => 55, 'jml' => 1, 'pred' => 'Jayyid', 'ket' => null],
            ['nis' => '220001', 'hq' => 'M2_L', 'tgl' => '2025-08-20', 'jenis' => 'dauriyyah', 'jm' => 1, 'js' => 1, 'hm' => 1, 'hs' => 21, 'jml' => 21, 'pred' => 'Jayyid Jiddan', 'ket' => null],
            ['nis' => '220004', 'hq' => 'M2_L', 'tgl' => '2025-08-19', 'jenis' => 'ziyadah', 'jm' => 6, 'js' => 6, 'hm' => 114, 'hs' => 114, 'jml' => 1, 'pred' => 'Jayyid', 'ket' => null],
            ['nis' => '220004', 'hq' => 'M2_L', 'tgl' => '2025-08-21', 'jenis' => 'itqoniyyah', 'jm' => 5, 'js' => 5, 'hm' => 82, 'hs' => 91, 'jml' => 10, 'pred' => 'Mumtaz', 'ket' => 'Makhraj baik'],
            ['nis' => '220006', 'hq' => 'M2_L', 'tgl' => '2025-08-19', 'jenis' => 'ziyadah', 'jm' => 4, 'js' => 4, 'hm' => 73, 'hs' => 73, 'jml' => 1, 'pred' => 'Jayyid', 'ket' => null],
            ['nis' => '220007', 'hq' => 'M2_L', 'tgl' => '2025-08-19', 'jenis' => 'ziyadah', 'jm' => 5, 'js' => 5, 'hm' => 93, 'hs' => 93, 'jml' => 1, 'pred' => 'Jayyid', 'ket' => null],
            ['nis' => '220008', 'hq' => 'M5_L', 'tgl' => '2025-08-19', 'jenis' => 'ziyadah', 'jm' => 18, 'js' => 18, 'hm' => 342, 'hs' => 343, 'jml' => 2, 'pred' => 'Mumtaz', 'ket' => null],
            ['nis' => '220011', 'hq' => 'M5_L', 'tgl' => '2025-08-20', 'jenis' => 'dauriyyah', 'jm' => 1, 'js' => 2, 'hm' => 1, 'hs' => 40, 'jml' => 40, 'pred' => 'Jayyid Jiddan', 'ket' => null],
            ['nis' => '2508001', 'hq' => 'M2_P', 'tgl' => '2025-08-19', 'jenis' => 'ziyadah', 'jm' => 29, 'js' => 29, 'hm' => 581, 'hs' => 581, 'jml' => 1, 'pred' => 'Jayyid Jiddan', 'ket' => null],
            ['nis' => '2507001', 'hq' => 'M1_L', 'tgl' => '2025-08-19', 'jenis' => 'itqoniyyah', 'jm' => null, 'js' => null, 'hm' => 17, 'hs' => 18, 'jml' => 2, 'pred' => 'Jayyid Jiddan', 'ket' => 'Perhatikan panjang mad wajib'],
        ];

        foreach ($sampleSetorans as $item) {
            $santri = Santri::query()->where('nis', $item['nis'])->first();
            $halaqah = $halaqahs[$item['hq']] ?? null;
            if (! $santri || ! $halaqah) {
                continue;
            }

            $juzLabel = $item['jm'] !== null
                ? ($item['js'] !== null && $item['js'] !== $item['jm'] ? "{$item['jm']} - {$item['js']}" : (string) $item['jm'])
                : null;
            $halLabel = $item['hm'] !== null
                ? ($item['hs'] !== null && $item['hs'] !== $item['hm'] ? "{$item['hm']} - {$item['hs']}" : (string) $item['hm'])
                : null;

            TahfidzSetoran::query()->firstOrCreate(
                [
                    'semester_id' => $semester->id,
                    'santri_id' => $santri->id,
                    'tanggal_setor' => $item['tgl'],
                    'jenis_setoran' => $item['jenis'],
                    'no_halaman' => $halLabel,
                ],
                [
                    'halaqah_id' => $halaqah->id,
                    'muhaffizh_id' => $halaqah->muhaffizh_id,
                    'juz_mulai' => $item['jm'],
                    'juz_sampai' => $item['js'],
                    'juz' => $juzLabel,
                    'halaman_mulai' => $item['hm'],
                    'halaman_sampai' => $item['hs'],
                    'jumlah_halaman' => $item['jml'],
                    'predikat' => $item['pred'],
                    'catatan_kendala' => $item['ket'],
                    'input_by' => $adminId,
                ]
            );

            $workspace->syncSetoranAggregates($semester->id, $santri->id, $adminId);
        }

        foreach ($halaqahs as $halaqah) {
            $roster = $workspace->ensureHalaqahRosterWithRaports($halaqah, $semester, $adminId);
            foreach ($roster as $idx => $entry) {
                $raport = $entry['raport'];
                foreach ([7 => 'A', 8 => 'A', 9 => ($idx % 3 === 0 ? 'B' : 'A')] as $bulan => $pred) {
                    TahfidzRaportKehadiran::query()->firstOrCreate(
                        [
                            'tahfidz_raport_id' => $raport->id,
                            'tahun' => (int) $tahunAjaran->tahun_mulai,
                            'bulan' => $bulan,
                        ],
                        [
                            'predikat' => $pred,
                            'updated_by' => $adminId,
                        ]
                    );
                }
            }
        }

        // Contoh sesi absensi harian Negative Attendance (Multi-sesi Subuh & Ashar)
        $absensiService = app(TahfidzAbsensiService::class);
        $sampleAbsensiYear = (int) $tahunAjaran->tahun_mulai;
        $sampleAbsensiDate = sprintf('%04d-08-19', $sampleAbsensiYear);
        $sampleAbsensiDate2 = sprintf('%04d-08-20', $sampleAbsensiYear);

        if (isset($halaqahs['M1_L'])) {
            $hq1 = $halaqahs['M1_L'];
            $absensiService->recordSession(
                $hq1,
                $semester,
                $sampleAbsensiDate,
                'subuh',
                [],
                'Semua santri Tahsin hadir.',
                $hq1->muhaffizh_id ?? $adminId,
            );
            $absensiService->recordSession(
                $hq1,
                $semester,
                $sampleAbsensiDate2,
                'ashar',
                [],
                null,
                $hq1->muhaffizh_id ?? $adminId,
            );
        }

        if (isset($halaqahs['M2_L'])) {
            $hq2 = $halaqahs['M2_L'];
            $s220001 = Santri::query()->where('nis', '220001')->first();
            $s220006 = Santri::query()->where('nis', '220006')->first();

            $absensiService->recordSession(
                $hq2,
                $semester,
                $sampleAbsensiDate,
                'subuh',
                array_values(array_filter([
                    $s220006 ? ['santri_id' => $s220006->id, 'status' => 'sakit', 'keterangan' => 'Demam ringan'] : null,
                ])),
                'Semua santri lainnya hadir tepat waktu.',
                $hq2->muhaffizh_id ?? $adminId,
            );

            $absensiService->recordSession(
                $hq2,
                $semester,
                $sampleAbsensiDate,
                'ashar',
                array_values(array_filter([
                    $s220001 ? ['santri_id' => $s220001->id, 'status' => 'terlambat', 'keterangan' => 'Terlambat 10 menit'] : null,
                ])),
                null,
                $hq2->muhaffizh_id ?? $adminId,
            );

            $absensiService->recordSession(
                $hq2,
                $semester,
                $sampleAbsensiDate2,
                'subuh',
                [],
                'Semua anggota hadir penuh.',
                $hq2->muhaffizh_id ?? $adminId,
            );
        }

        if (isset($halaqahs['M3_L'])) {
            $hq3 = $halaqahs['M3_L'];
            $s220003 = Santri::query()->where('nis', '220003')->first();
            $absensiService->recordSession(
                $hq3,
                $semester,
                $sampleAbsensiDate,
                'subuh',
                array_values(array_filter([
                    $s220003 ? ['santri_id' => $s220003->id, 'status' => 'izin', 'keterangan' => 'Pulang kampung'] : null,
                ])),
                null,
                $hq3->muhaffizh_id ?? $adminId,
            );
        }

        // Fase 4 Sample Data: Penilaian Mustawa 1 (Tahsin), Mustawa 2-6 (Ujian Kenaikan Juz), dan Sertifikat PTM/PAM
        $calculator = app(TahfidzNilaiCalculator::class);
        $pengaturan = $workspace->resolvePengaturan();

        $sampleTahsin = [
            ['nis' => '2507001', 'acak' => 86, 'talaqqi' => 88, 'lainnya' => 84, 'naik' => true, 'catatan' => 'Makhraj dan ghunnah sangat baik, siap naik ke Mustawa 2.'],
            ['nis' => '2507002', 'acak' => 68, 'talaqqi' => 70, 'lainnya' => 66, 'naik' => false, 'catatan' => "Perlu pemantapan mad thabi'i & kelancaran bacaan."],
        ];

        if (isset($halaqahs['M1_L'])) {
            $rosterM1 = $workspace->ensureHalaqahRosterWithRaports($halaqahs['M1_L'], $semester, $adminId)
                ->keyBy(fn (array $item) => $item['santri']->nis);

            foreach ($sampleTahsin as $row) {
                $item = $rosterM1->get($row['nis']);
                if (! $item) {
                    continue;
                }
                $raport = $item['raport'];
                $nilaiRata = $calculator->calculateTahsinNilai((float) $row['acak'], (float) $row['talaqqi'], (float) $row['lainnya'], $pengaturan);

                TahfidzRaportTahsin::query()->updateOrCreate(
                    ['tahfidz_raport_id' => $raport->id],
                    [
                        'nilai_bacaan_halaman_acak' => $row['acak'],
                        'nilai_halaman_talaqqi' => $row['talaqqi'],
                        'nilai_lainnya' => $row['lainnya'],
                        'catatan' => $row['catatan'],
                        'nilai_rata_rata' => $nilaiRata,
                        'updated_by' => $halaqahs['M1_L']->muhaffizh_id ?? $adminId,
                    ]
                );

                $raport->update([
                    'rekomendasi_kenaikan_mustawa' => $row['naik'],
                    'catatan_muhaffizh' => $row['catatan'],
                ]);
                $calculator->recalculateRaport($raport, $pengaturan, $adminId);
            }
        }

        $sampleJuzExams = [
            'M2_L' => [
                '220001' => [
                    'catatan' => 'Hafalan lancar, tajwid dan waqaf ibtida terjaga.',
                    'naik' => true,
                    'juzs' => [
                        ['juz' => 4, 'tasmi' => 88, 'mun' => 86, 'penguji' => $ustPutra, 'tgl' => '2025-09-12', 'rem' => false],
                        ['juz' => 5, 'tasmi' => 92, 'mun' => 90, 'penguji' => $ustPutra, 'tgl' => '2025-11-04', 'rem' => false],
                    ],
                ],
                '220004' => [
                    'catatan' => 'Capaian melampaui target semester.',
                    'naik' => true,
                    'juzs' => [
                        ['juz' => 5, 'tasmi' => 90, 'mun' => 92, 'penguji' => $ustPutra, 'tgl' => '2025-09-18', 'rem' => false],
                        ['juz' => 6, 'tasmi' => 88, 'mun' => 86, 'penguji' => $ustPutra, 'tgl' => '2025-11-12', 'rem' => false],
                    ],
                ],
                '220006' => [
                    'catatan' => 'Lulus batas KKM setelah ujian remedial.',
                    'naik' => false,
                    'juzs' => [
                        ['juz' => 4, 'tasmi' => 68, 'mun' => 74, 'penguji' => $ustSyukron, 'tgl' => '2025-10-25', 'rem' => true],
                    ],
                ],
                '220007' => [
                    'catatan' => 'Mutqin dan konsisten menyetor harian.',
                    'naik' => true,
                    'juzs' => [
                        ['juz' => 5, 'tasmi' => 84, 'mun' => 82, 'penguji' => $ustPutra, 'tgl' => '2025-10-15', 'rem' => false],
                    ],
                ],
            ],
            'M3_L' => [
                '220002' => [
                    'catatan' => 'Peningkatan kelancaran murajaah sangat baik.',
                    'naik' => true,
                    'juzs' => [
                        ['juz' => 7, 'tasmi' => 86, 'mun' => 84, 'penguji' => $ustPutra, 'tgl' => '2025-09-20', 'rem' => false],
                        ['juz' => 8, 'tasmi' => 88, 'mun' => 86, 'penguji' => $ustPutra, 'tgl' => '2025-11-08', 'rem' => false],
                    ],
                ],
            ],
            'M4_L' => [
                '220005' => [
                    'catatan' => 'Siap melanjutkan ujian sertifikasi PAM.',
                    'naik' => true,
                    'juzs' => [
                        ['juz' => 16, 'tasmi' => 94, 'mun' => 92, 'penguji' => $ustHadad, 'tgl' => '2025-09-25', 'rem' => false],
                        ['juz' => 17, 'tasmi' => 90, 'mun' => 92, 'penguji' => $ustHadad, 'tgl' => '2025-11-10', 'rem' => false],
                    ],
                ],
            ],
            'M2_P' => [
                '2508001' => [
                    'catatan' => 'Juz 30 tuntas dengan predikat Mumtaz.',
                    'naik' => false,
                    'juzs' => [
                        ['juz' => 30, 'tasmi' => 91, 'mun' => 89, 'penguji' => $ustzhRifda, 'tgl' => '2025-10-18', 'rem' => false],
                    ],
                ],
            ],
        ];

        foreach ($sampleJuzExams as $hqKey => $byNis) {
            if (! isset($halaqahs[$hqKey])) {
                continue;
            }
            $hq = $halaqahs[$hqKey];
            $roster = $workspace->ensureHalaqahRosterWithRaports($hq, $semester, $adminId)
                ->keyBy(fn (array $item) => $item['santri']->nis);

            foreach ($byNis as $nis => $data) {
                $item = $roster->get($nis);
                if (! $item) {
                    continue;
                }
                $raport = $item['raport'];
                $raport->update([
                    'catatan_muhaffizh' => $data['catatan'],
                    'rekomendasi_kenaikan_mustawa' => $data['naik'],
                ]);

                foreach ($data['juzs'] as $idx => $jRow) {
                    TahfidzRaportJuz::query()->updateOrCreate(
                        [
                            'tahfidz_raport_id' => $raport->id,
                            'juz_ke' => $jRow['juz'],
                        ],
                        [
                            'urutan' => $idx + 1,
                            'nilai_tasmi' => $jRow['tasmi'],
                            'nilai_munaqosyah' => $jRow['mun'],
                            'nilai_akhir_juz' => $calculator->calculateJuzNilaiAkhir((float) $jRow['tasmi'], (float) $jRow['mun'], $pengaturan),
                            'penguji_id' => $jRow['penguji']->id,
                            'penguji_nama_snapshot' => $jRow['penguji']->nama_lengkap,
                            'tanggal_ujian' => $jRow['tgl'],
                            'is_remedial' => $jRow['rem'],
                            'updated_by' => $hq->muhaffizh_id ?? $adminId,
                        ]
                    );
                }

                $calculator->recalculateRaport($raport, $pengaturan, $adminId);
            }
        }

        // Contoh Sertifikat PTM (3 Juz) & PAM (6 Juz)
        $sampleSertifikats = [
            [
                'nis' => '220001',
                'mustawa' => 'M2',
                'jenis' => 'PTM',
                'no_sertifikat' => '001/PTM/THF/2025',
                'no_bulan' => 'IX / 2025',
                'tanggal' => '2025-09-25',
                'status' => 'terbit',
                'catatan' => 'Tuntas ujian paket 3 juz awal dengan predikat Jayyid Jiddan.',
                'juzs' => [
                    ['juz' => 1, 'tasmi' => 88, 'mun' => 84, 'penguji' => $ustPutra, 'tgl' => '2025-09-10'],
                    ['juz' => 2, 'tasmi' => 90, 'mun' => 86, 'penguji' => $ustPutra, 'tgl' => '2025-09-15'],
                    ['juz' => 3, 'tasmi' => 86, 'mun' => 88, 'penguji' => $ustSyukron, 'tgl' => '2025-09-20'],
                ],
            ],
            [
                'nis' => '220004',
                'mustawa' => 'M2',
                'jenis' => 'PAM',
                'no_sertifikat' => '002/PAM/THF/2025',
                'no_bulan' => 'XI / 2025',
                'tanggal' => '2025-11-18',
                'status' => 'terbit',
                'catatan' => 'Lulus Penilaian Akhir Mustawa II (6 Juz).',
                'juzs' => [
                    ['juz' => 1, 'tasmi' => 92, 'mun' => 90, 'penguji' => $ustPutra, 'tgl' => '2025-10-20'],
                    ['juz' => 2, 'tasmi' => 90, 'mun' => 88, 'penguji' => $ustPutra, 'tgl' => '2025-10-24'],
                    ['juz' => 3, 'tasmi' => 88, 'mun' => 86, 'penguji' => $ustSyukron, 'tgl' => '2025-10-29'],
                    ['juz' => 4, 'tasmi' => 90, 'mun' => 90, 'penguji' => $ustSyukron, 'tgl' => '2025-11-04'],
                    ['juz' => 5, 'tasmi' => 91, 'mun' => 89, 'penguji' => $ustPutra, 'tgl' => '2025-11-09'],
                    ['juz' => 6, 'tasmi' => 89, 'mun' => 87, 'penguji' => $ustPutra, 'tgl' => '2025-11-14'],
                ],
            ],
            [
                'nis' => '220006',
                'mustawa' => 'M2',
                'jenis' => 'PTM',
                'no_sertifikat' => null,
                'no_bulan' => null,
                'tanggal' => null,
                'status' => 'remedial',
                'catatan' => 'Perlu mengulang munaqosyah Juz 3.',
                'juzs' => [
                    ['juz' => 1, 'tasmi' => 76, 'mun' => 72, 'penguji' => $ustHadad, 'tgl' => '2025-10-05'],
                    ['juz' => 2, 'tasmi' => 74, 'mun' => 70, 'penguji' => $ustHadad, 'tgl' => '2025-10-08'],
                    ['juz' => 3, 'tasmi' => 68, 'mun' => 62, 'penguji' => $ustHadad, 'tgl' => '2025-10-12'],
                ],
            ],
            [
                'nis' => '220008',
                'mustawa' => 'M5',
                'jenis' => 'PAM',
                'no_sertifikat' => null,
                'no_bulan' => null,
                'tanggal' => null,
                'status' => 'draft',
                'catatan' => 'Sedang berjalan, Juz 17–18 menunggu jadwal munaqosyah.',
                'juzs' => [
                    ['juz' => 13, 'tasmi' => 90, 'mun' => 88, 'penguji' => $ustHadad, 'tgl' => '2025-11-01'],
                    ['juz' => 14, 'tasmi' => 88, 'mun' => 86, 'penguji' => $ustHadad, 'tgl' => '2025-11-03'],
                    ['juz' => 15, 'tasmi' => 91, 'mun' => 89, 'penguji' => $ustSyukron, 'tgl' => '2025-11-06'],
                    ['juz' => 16, 'tasmi' => 89, 'mun' => 85, 'penguji' => $ustSyukron, 'tgl' => '2025-11-09'],
                    ['juz' => 17, 'tasmi' => 87, 'mun' => null, 'penguji' => $ustPutra, 'tgl' => '2025-11-12'],
                    ['juz' => 18, 'tasmi' => null, 'mun' => null, 'penguji' => $ustPutra, 'tgl' => null],
                ],
            ],
            [
                'nis' => '2509001',
                'mustawa' => 'M2',
                'jenis' => 'PAM',
                'no_sertifikat' => '003/PAM/THF/2025',
                'no_bulan' => 'XI / 2025',
                'tanggal' => '2025-11-22',
                'status' => 'terbit',
                'catatan' => 'Lulus PAM Banat dengan nilai sangat baik.',
                'juzs' => [
                    ['juz' => 30, 'tasmi' => 94, 'mun' => 92, 'penguji' => $ustzhRifda, 'tgl' => '2025-10-15'],
                    ['juz' => 29, 'tasmi' => 92, 'mun' => 90, 'penguji' => $ustzhRifda, 'tgl' => '2025-10-22'],
                    ['juz' => 28, 'tasmi' => 90, 'mun' => 88, 'penguji' => $ustzhRifda, 'tgl' => '2025-10-29'],
                    ['juz' => 27, 'tasmi' => 88, 'mun' => 86, 'penguji' => $ustzhRifda, 'tgl' => '2025-11-05'],
                    ['juz' => 1, 'tasmi' => 91, 'mun' => 89, 'penguji' => $ustzhRifda, 'tgl' => '2025-11-12'],
                    ['juz' => 2, 'tasmi' => 89, 'mun' => 87, 'penguji' => $ustzhRifda, 'tgl' => '2025-11-18'],
                ],
            ],
        ];

        foreach ($sampleSertifikats as $sData) {
            $santri = Santri::query()->where('nis', $sData['nis'])->first();
            $mustawa = $mustawas->get($sData['mustawa']);
            if (! $santri || ! $mustawa) {
                continue;
            }

            $paketJuz = implode(',', array_column($sData['juzs'], 'juz'));

            $sertifikat = TahfidzSertifikat::query()->updateOrCreate(
                [
                    'santri_id' => $santri->id,
                    'semester_id' => $semester->id,
                    'jenis_ujian' => $sData['jenis'],
                    'paket_juz' => $paketJuz,
                ],
                [
                    'mustawa_id' => $mustawa->id,
                    'no_sertifikat' => $sData['no_sertifikat'],
                    'no_bulan_keluar' => $sData['no_bulan'],
                    'tanggal_sertifikat' => $sData['tanggal'],
                    'status' => $sData['status'],
                    'catatan' => $sData['catatan'],
                    'updated_by' => $adminId,
                ]
            );

            $sertifikat->juzs()->delete();
            foreach ($sData['juzs'] as $idx => $slot) {
                TahfidzSertifikatJuz::query()->create([
                    'tahfidz_sertifikat_id' => $sertifikat->id,
                    'juz_ke' => $slot['juz'],
                    'urutan' => $idx + 1,
                    'nilai_tasmi' => $slot['tasmi'],
                    'nilai_munaqosyah' => $slot['mun'],
                    'penguji_id' => $slot['penguji']->id,
                    'penguji_nama_snapshot' => $slot['penguji']->nama_lengkap,
                    'tanggal_ujian' => $slot['tgl'],
                ]);
            }

            $calculator->recalculateSertifikat($sertifikat, $pengaturan, $adminId);
        }
    }
}
