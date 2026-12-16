<?php

namespace Database\Seeders;

use App\Models\AspekSikapPerilaku;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\MataPelajaran;
use App\Models\Raport;
use App\Models\RaportEkstrakurikuler;
use App\Models\RaportNilai;
use App\Models\RaportPrestasi;
use App\Models\RaportSikapPerilaku;
use App\Models\Santri;
use App\Models\SantriOrangTua;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Kantin\KasaAppsImportService;
use App\Services\Raport\RaportNilaiCalculator;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SampleRaportKelasXISeeder extends Seeder
{
    /**
     * Fallback data 13 santri kelas XI Ulya Ikhwan jika database kantin tidak terhubung.
     *
     * @var list<array{nis: string, nama_lengkap: string}>
     */
    private const FALLBACK_SANTRI_XI = [
        ['nis' => '220001', 'nama_lengkap' => 'Afwu Purwanto'],
        ['nis' => '220002', 'nama_lengkap' => 'Amhar Nashruddin Mukhtar'],
        ['nis' => '220003', 'nama_lengkap' => 'Awaluddin Al Ayubi'],
        ['nis' => '220004', 'nama_lengkap' => 'Iftikar Asyam Jasir Setiaji'],
        ['nis' => '220005', 'nama_lengkap' => 'Jalaluddin'],
        ['nis' => '220006', 'nama_lengkap' => 'Muhamad Febyo Arya Winangun'],
        ['nis' => '220007', 'nama_lengkap' => 'Muhammad Al Fath Jihadi'],
        ['nis' => '220008', 'nama_lengkap' => 'Muhammad Faza Royatul Islam'],
        ['nis' => '220009', 'nama_lengkap' => 'Muhammad Rifki Taqiyuddin'],
        ['nis' => '220010', 'nama_lengkap' => "Muhammad Wijdan Rifa'i"],
        ['nis' => '220011', 'nama_lengkap' => 'Radhwa Shidqi Yusufi'],
        ['nis' => '220012', 'nama_lengkap' => 'Zaid Hasan Al Haris'],
        ['nis' => '220013', 'nama_lengkap' => 'Muhammad Kaffa Nur Irham'],
    ];

    public function run(): void
    {
        if (MataPelajaran::query()->count() === 0
            || AspekSikapPerilaku::query()->count() === 0
            || Semester::query()->count() === 0
            || User::query()->where('role', 'super_admin')->doesntExist()) {
            $this->call(DatabaseSeeder::class);
        }

        $admin = User::query()->where('role', 'super_admin')->firstOrFail();
        $mudir = User::query()->where('role', 'mudir')->first() ?? $admin;
        $waliKelas = User::query()->where('username', 'alvy')->first()
            ?? User::query()->where('role', 'wali_kelas')->first()
            ?? $admin;

        $hashedPassword = Hash::make((string) env('SEED_DEFAULT_PASSWORD', 'password'));

        $ustadzDiniyah = User::query()->updateOrCreate(
            ['niy' => 'UST-002'],
            [
                'username' => 'fauzi',
                'password' => $hashedPassword,
                'nama_lengkap' => 'Ustadz Ahmad Fauzi, Lc.',
                'jabatan' => 'pengajar',
                'role' => 'ustadz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $ustadzUmum = User::query()->updateOrCreate(
            ['niy' => 'UST-003'],
            [
                'username' => 'zaki',
                'password' => $hashedPassword,
                'nama_lengkap' => 'Ustadz Zaki Mubarak, S.Pd.I.',
                'jabatan' => 'pengajar',
                'role' => 'ustadz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $semester = Semester::query()->with('tahunAjaran')->where('is_active', true)->first()
            ?? Semester::query()->with('tahunAjaran')->orderByDesc('id')->firstOrFail();
        $tahunAjaran = $semester->tahunAjaran ?? TahunAjaran::query()->findOrFail($semester->tahun_ajaran_id);

        // 1. Impor 13 santri tingkat 11 dari kantin_mafatih (jika tersedia), atau fallback
        $nisList = array_column(self::FALLBACK_SANTRI_XI, 'nis');
        $kantinImporter = app(KasaAppsImportService::class);
        $preview = $kantinImporter->preview();

        if ($preview['connected']) {
            $kantinNis11 = collect($preview['items'])
                ->where('tingkat_kelas', 11)
                ->pluck('nis')
                ->values()
                ->all();

            if ($kantinNis11 !== []) {
                $nisList = $kantinNis11;
                $kantinImporter->import(
                    onlyNisList: $nisList,
                    tahunAjaranId: $tahunAjaran->id,
                );
            }
        }

        // Pastikan rombel 11 Ulya Ikhwan tersedia dengan wali kelas & KKM default
        $kelas = Kelas::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('tingkat_kelas', 11)
            ->where('jenis_kelamin', 'L')
            ->first();

        if (! $kelas) {
            $kelas = Kelas::query()->create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'jenjang' => 'ulya',
                'tingkat_kelas' => 11,
                'nama_kelas' => '11 Ulya Ikhwan',
                'jenis_kelamin' => 'L',
                'wali_kelas_id' => $waliKelas->id,
                'kkm_default' => 60.00,
            ]);
        } else {
            $kelas->update([
                'jenjang' => 'ulya',
                'tingkat_kelas' => 11,
                'jenis_kelamin' => 'L',
                'wali_kelas_id' => $kelas->wali_kelas_id ?: $waliKelas->id,
                'kkm_default' => 60.00,
            ]);
        }

        $kelas->load('waliKelas');
        $waliSnapshot = $kelas->waliKelas?->nama_lengkap ?? $waliKelas->nama_lengkap;

        // Pastikan seluruh santri XI tersedia (fallback bila kantin tidak aktif) dan lengkapi biodata + orang tua
        $kotas = ['Purwakarta', 'Bandung', 'Bekasi', 'Karawang', 'Subang', 'Bogor', 'Jakarta', 'Cirebon', 'Depok', 'Tangerang', 'Cimahi', 'Garut', 'Tasikmalaya'];
        $profesiAyah = ['Wiraswasta', 'Guru', 'Pegawai Swasta', 'PNS', 'Pedagang', 'Teknisi', 'Dosen', 'Petani', 'Karyawan BUMN', 'Pengusaha', 'Dokter', 'Arsitek', 'Akuntan'];
        $profesiIbu = ['Ibu Rumah Tangga', 'Guru', 'Penjahit', 'Ibu Rumah Tangga', 'Perawat', 'Ibu Rumah Tangga', 'Pedagang', 'Ibu Rumah Tangga', 'Bidan', 'Ibu Rumah Tangga', 'Pegawai Swasta', 'Guru', 'Ibu Rumah Tangga'];
        $sekolahAsal = ['MTs Mafatih Purwakarta', 'SMPIT Al-Hikmah', 'MTs Negeri 1 Purwakarta', 'SMPN 1 Karawang', 'MTs Al-Muhajirin', 'SMPIT Insan Kamil', 'MTs Mafatih Purwakarta', 'SMPIT Ummul Quro', 'MTs Darussalam', 'SMPN 2 Bekasi', 'MTs Mafatih Purwakarta', 'SMPIT Nurul Fikri', 'MTs Negeri 2 Bandung'];

        $santris = collect();
        foreach ($nisList as $idx => $nis) {
            $fallback = collect(self::FALLBACK_SANTRI_XI)->firstWhere('nis', $nis);
            $santri = Santri::withTrashed()->where('nis', $nis)->first();

            $nisn = sprintf('00911%05d', $idx + 1);
            $kota = $kotas[$idx % count($kotas)];
            $bulan = str_pad((string) (($idx % 12) + 1), 2, '0', STR_PAD_LEFT);
            $hari = str_pad((string) (($idx % 25) + 2), 2, '0', STR_PAD_LEFT);

            $biodata = [
                'nisn' => $santri?->nisn ?: $nisn,
                'nama_lengkap' => $santri?->nama_lengkap ?: ($fallback['nama_lengkap'] ?? "Santri {$nis}"),
                'tempat_lahir' => $santri?->tempat_lahir ?: $kota,
                'tanggal_lahir' => $santri?->tanggal_lahir ?: "2009-{$bulan}-{$hari}",
                'jenis_kelamin' => 'L',
                'agama' => 'Islam',
                'pendidikan_sebelumnya' => $santri?->pendidikan_sebelumnya ?: $sekolahAsal[$idx % count($sekolahAsal)],
                'alamat' => $santri?->alamat ?: 'Jl. Pesantren No. '.($idx + 10).", {$kota}, Jawa Barat",
                'jenjang_aktif' => 'ulya',
                'tingkat_kelas_aktif' => 11,
                'status_santri' => 'aktif',
            ];

            if ($santri) {
                if ($santri->trashed()) {
                    $santri->restore();
                }
                $santri->update($biodata);
            } else {
                $santri = Santri::query()->create(['nis' => $nis, ...$biodata]);
            }

            KelasSantri::query()->updateOrCreate(
                ['kelas_id' => $kelas->id, 'santri_id' => $santri->id],
                ['no_urut' => $idx + 1, 'status' => 'aktif']
            );

            $namaParts = explode(' ', $santri->nama_lengkap);
            $namaBelakang = count($namaParts) > 1 ? end($namaParts) : 'Hidayat';

            SantriOrangTua::query()->updateOrCreate(
                ['santri_id' => $santri->id],
                [
                    'nama_ayah' => "Bapak {$namaBelakang}",
                    'profesi_ayah' => $profesiAyah[$idx % count($profesiAyah)],
                    'alamat_ayah' => $biodata['alamat'],
                    'nama_ibu' => 'Ibu Siti '.($idx + 1),
                    'profesi_ibu' => $profesiIbu[$idx % count($profesiIbu)],
                    'alamat_ibu' => $biodata['alamat'],
                    'no_hp_orang_tua' => sprintf('08128811%04d', $idx + 1),
                ]
            );

            $santris->push($santri);
        }

        // 2. Plotting seluruh mapel aktif ke kelas 11 Ulya Ikhwan
        $mapels = MataPelajaran::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN kategori = 'pokok' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get();

        $urutanPokok = 1;
        $urutanTambahan = 1;
        $kelasMapels = collect();

        foreach ($mapels as $mapel) {
            $urutan = $mapel->kategori === 'pokok' ? $urutanPokok++ : $urutanTambahan++;
            $pengampu = match (true) {
                in_array($mapel->kode, ['TFS', 'ULQ', 'HDT'], true) => $mudir->id,
                in_array($mapel->kode, ['TRK', 'NHW', 'ARB', 'SRF', 'BLG', 'FKH'], true) => $ustadzDiniyah->id,
                default => $ustadzUmum->id,
            };

            $km = KelasMataPelajaran::query()->updateOrCreate(
                [
                    'kelas_id' => $kelas->id,
                    'semester_id' => $semester->id,
                    'mata_pelajaran_id' => $mapel->id,
                ],
                [
                    'guru_pengampu_id' => $pengampu,
                    'kkm' => 60.00,
                    'bobot_uh' => 40,
                    'bobot_pts' => 30,
                    'bobot_pas' => 30,
                    'urutan' => $urutan,
                    'status_input' => 'selesai',
                    'submitted_at' => now(),
                    'submitted_by' => $pengampu,
                ]
            );
            $kelasMapels->push($km);
        }

        $ekskul = Ekstrakurikuler::query()->where('is_active', true)->first();
        if ($ekskul && ! $ekskul->pembina_id) {
            $ekskul->update(['pembina_id' => $waliKelas->id]);
        }

        $aspeks = AspekSikapPerilaku::query()
            ->where('is_active', true)
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->get();

        /** @var RaportWorkspaceService $workspace */
        $workspace = app(RaportWorkspaceService::class);
        /** @var RaportNilaiCalculator $calculator */
        $calculator = app(RaportNilaiCalculator::class);

        $workspace->ensureKelasRosterWithRaports($kelas, $semester, $admin->id);

        // Profil kemampuan dasar per santri (agar peringkat 1..13 bervariasi realistis, dan ada contoh remedial tuntas)
        $baseScores = [82, 89, 77, 84, 72, 68, 91, 86, 80, 85, 66, 79, 88];
        $absensiSamples = [
            [0, 0, 0],
            [0, 1, 0],
            [1, 1, 0],
            [1, 0, 0],
            [2, 1, 0],
            [2, 2, 1],
            [0, 0, 0],
            [1, 0, 0],
            [1, 1, 0],
            [0, 1, 0],
            [2, 1, 1],
            [1, 1, 0],
            [0, 0, 0],
        ];
        $prestasiMap = [
            '220007' => [
                ['jenis_kegiatan' => "Musabaqah Hifdzil Qur'an (MHQ) 5 Juz", 'keterangan_nilai' => 'Juara 1 Tingkat Kabupaten'],
                ['jenis_kegiatan' => 'Pidato Bahasa Arab (Muhadharah)', 'keterangan_nilai' => 'Terbaik Putra Ulya'],
            ],
            '220002' => [
                ['jenis_kegiatan' => "Musabaqah Qira'atil Kutub (MQK)", 'keterangan_nilai' => 'Juara 2 Kitab Fathul Qarib'],
            ],
            '220013' => [
                ['jenis_kegiatan' => 'Olimpiade Sains & Matematika Pesantren', 'keterangan_nilai' => 'Medali Perak'],
            ],
            '220008' => [
                ['jenis_kegiatan' => 'Lomba Kaligrafi Arab Kontemporer', 'keterangan_nilai' => 'Juara 1 Pekan Muharram'],
            ],
            '220010' => [
                ['jenis_kegiatan' => 'Kejuaraan Pencak Silat Perisai Diri', 'keterangan_nilai' => 'Juara 3 Kelas Remaja Putra'],
            ],
        ];

        $catatanList = [
            'Ananda menunjukkan semangat belajar yang baik dan konsisten dalam menjaga adab. Pertahankan ketekunan murojaah.',
            'Prestasi akademik dan hafalan sangat membanggakan. Terus jaga kerendahan hati dan jadilah teladan bagi rekan sekelas.',
            'Perkembangan pemahaman kitab kuning cukup baik. Tingkatkan fokus saat pembelajaran dan ketepatan waktu pengumpulan tugas.',
            'Ananda aktif dalam diskusi kelas serta berakhlak santun kepada asatidz. Pertahankan kedisiplinan ibadah dan belajar.',
            'Perlu peningkatan kesungguhan dalam mengulang pelajaran diniyah dan menjaga kehadiran kelas tepat waktu.',
            'Menunjukkan usaha perbaikan melalui program remedial hingga tuntas KKM. Terus tingkatkan disiplin belajar mandiri.',
            'Capaian akademik sangat unggul di seluruh mata pelajaran pokok maupun tambahan. Pertahankan istiqamah dalam menuntut ilmu.',
            'Memiliki bakat seni dan ketekunan yang baik. Terus seimbangkan prestasi non-akademik dengan penguatan pelajaran pondok.',
            'Ananda tekun, amanah, dan mudah bekerja sama dengan teman. Tingkatkan keberanian bertanya di dalam kelas.',
            'Konsisten menjaga kedisiplinan dan aktif dalam kegiatan ekstrakurikuler. Pertahankan semangat berprestasi.',
            'Perlu pendampingan lebih intensif pada penguatan dasar kaidah Nahwu-Sharaf serta kedisiplinan jadwal belajar malam.',
            'Perkembangan akademik stabil dan sikap keseharian santun. Terus tingkatkan target capaian semester berikutnya.',
            'Sangat menonjol pada penguasaan sains dan bahasa. Pertahankan ketekunan serta akhlak mulia di lingkungan ma\'had.',
        ];

        DB::transaction(function () use (
            $santris,
            $kelas,
            $semester,
            $kelasMapels,
            $ekskul,
            $aspeks,
            $baseScores,
            $absensiSamples,
            $prestasiMap,
            $catatanList,
            $calculator,
            $waliSnapshot,
            $admin
        ): void {
            foreach ($santris as $sIdx => $santri) {
                $raport = Raport::query()
                    ->where('semester_id', $semester->id)
                    ->where('santri_id', $santri->id)
                    ->firstOrFail();

                // Pastikan status draft terlebih dahulu saat pengisian ulang agar idempotent
                $raport->update([
                    'kelas_id' => $kelas->id,
                    'status' => 'draft',
                    'sakit' => $absensiSamples[$sIdx][0] ?? 0,
                    'izin' => $absensiSamples[$sIdx][1] ?? 0,
                    'tanpa_keterangan' => $absensiSamples[$sIdx][2] ?? 0,
                    'catatan_asatidz' => $catatanList[$sIdx % count($catatanList)],
                    'tanggapan_orang_tua' => null,
                    'wali_kelas_nama_snapshot' => $waliSnapshot,
                    'updated_by' => $admin->id,
                ]);

                $base = $baseScores[$sIdx % count($baseScores)];

                // 3. Nilai akademik seluruh 13 mapel
                foreach ($kelasMapels as $mIdx => $km) {
                    $offset = (($sIdx * 3 + $mIdx * 5) % 9) - 4; // -4 .. +4

                    // Simulasi 2 santri memiliki 1-2 mapel yang sempat di bawah KKM lalu remedial tuntas (cap KKM 60.00)
                    $isRemedialCase = ($santri->nis === '220006' && in_array($mIdx, [1, 4], true))
                        || ($santri->nis === '220011' && $mIdx === 5);

                    if ($isRemedialCase) {
                        $pts = 52.0;
                        $uh1 = 55.0;
                        $uh2 = 54.0;
                        $uh3 = 56.0;
                        $uh4 = 55.0;
                        $pas = 54.0;
                        $remedial = 78.0;
                        $minat = 'C';
                    } else {
                        $clamp = static fn (float $v): float => max(62.0, min(98.0, $v));
                        $pts = $clamp($base + $offset - 1);
                        $uh1 = $clamp($base + $offset + 1);
                        $uh2 = $clamp($base + $offset);
                        $uh3 = $clamp($base + $offset + 2);
                        $uh4 = $clamp($base + $offset - 1);
                        $pas = $clamp($base + $offset + 1);
                        $remedial = null;
                        $avgEstimate = ($pts * 0.3) + (($uh1 + $uh2 + $uh3 + $uh4) / 4 * 0.4) + ($pas * 0.3);
                        $minat = $avgEstimate >= 85 ? 'A' : ($avgEstimate >= 72 ? 'B' : 'C');
                    }

                    $nilai = RaportNilai::query()->firstOrNew([
                        'raport_id' => $raport->id,
                        'kelas_mata_pelajaran_id' => $km->id,
                    ]);

                    $nilai->nilai_pts = $pts;
                    $nilai->uh_1 = $uh1;
                    $nilai->uh_2 = $uh2;
                    $nilai->uh_3 = $uh3;
                    $nilai->uh_4 = $uh4;
                    $nilai->nilai_pas = $pas;
                    $nilai->nilai_remedial = $remedial;
                    $nilai->predikat_minat = $minat;
                    $nilai->updated_by = $admin->id;

                    $calculator->populateComputedFields($nilai, $km)->save();
                }

                // 4. Sikap & Perilaku (22 indikator lengkap)
                foreach ($aspeks as $aIdx => $aspek) {
                    if ($base >= 85) {
                        $predikat = ($aIdx % 5 === 0) ? 'B' : 'A';
                    } elseif ($base >= 75) {
                        $predikat = ($aIdx % 3 === 0) ? 'A' : 'B';
                    } else {
                        $predikat = ($aIdx % 7 === 0) ? 'C' : (($aIdx % 4 === 0) ? 'A' : 'B');
                    }

                    RaportSikapPerilaku::query()->updateOrCreate(
                        ['raport_id' => $raport->id, 'aspek_sikap_perilaku_id' => $aspek->id],
                        ['predikat' => $predikat, 'updated_by' => $admin->id]
                    );
                }

                // 5. Ekstrakurikuler (10 dari 13 santri aktif di Pencak Silat)
                if ($ekskul) {
                    if (! in_array($sIdx, [4, 5, 10], true)) {
                        RaportEkstrakurikuler::query()->updateOrCreate(
                            ['raport_id' => $raport->id, 'ekstrakurikuler_id' => $ekskul->id],
                            [
                                'nilai_minat' => $base >= 82 ? 'A' : 'B',
                                'nilai_kesungguhan' => $base >= 85 ? 'A' : 'B',
                                'nilai_inovasi' => ($sIdx % 2 === 0 && $base >= 80) ? 'A' : 'B',
                                'updated_by' => $admin->id,
                            ]
                        );
                    } else {
                        RaportEkstrakurikuler::query()
                            ->where('raport_id', $raport->id)
                            ->where('ekstrakurikuler_id', $ekskul->id)
                            ->delete();
                    }
                }

                // 6. Prestasi (idempotent)
                RaportPrestasi::query()->where('raport_id', $raport->id)->delete();
                foreach ($prestasiMap[$santri->nis] ?? [] as $pIdx => $prestasi) {
                    RaportPrestasi::query()->create([
                        'raport_id' => $raport->id,
                        'jenis_kegiatan' => $prestasi['jenis_kegiatan'],
                        'keterangan_nilai' => $prestasi['keterangan_nilai'],
                        'urutan' => $pIdx + 1,
                        'updated_by' => $admin->id,
                    ]);
                }
            }
        });

        // 7. Hitung ulang jumlah nilai, rata-rata, dan peringkat kelas
        $calculator->recalculateKelasRanking($kelas->id, $semester->id);

        // 8. Publikasikan seluruh raport kelas XI
        Raport::query()
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->update([
                'status' => 'published',
                'wali_kelas_nama_snapshot' => $waliSnapshot,
                'finalized_at' => now(),
                'updated_by' => $admin->id,
            ]);
    }
}
