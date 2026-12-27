<?php

namespace Database\Seeders;

use App\Enums\Kbm\StatusAbsensiKbm;
use App\Enums\Kbm\StatusPertemuanKbm;
use App\Enums\Kesehatan\StatusPerawatanKesehatan;
use App\Enums\Pesantren\JenisPeminjamanSarpras;
use App\Enums\Pesantren\JenisPerizinan;
use App\Enums\Pesantren\KategoriBarangSarpras;
use App\Enums\Pesantren\KategoriLokasiSarpras;
use App\Enums\Pesantren\KondisiSarpras;
use App\Enums\Pesantren\StatusAbsensiHarian;
use App\Enums\Pesantren\StatusLaporanSarpras;
use App\Enums\Pesantren\StatusPelanggaran;
use App\Enums\Pesantren\StatusPeminjamanSarpras;
use App\Enums\Pesantren\StatusPerizinan;
use App\Enums\Pesantren\TingkatPelanggaran;
use App\Enums\Pesantren\UrgensiLaporanSarpras;
use App\Models\KbmJurnalPertemuan;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KesehatanPerawatan;
use App\Models\PesantrenAbsensiKegiatan;
use App\Models\PesantrenAbsensiSesi;
use App\Models\PesantrenPelanggaran;
use App\Models\PesantrenPelanggaranKategori;
use App\Models\PesantrenPerizinan;
use App\Models\Role;
use App\Models\Santri;
use App\Models\SarprasInventaris;
use App\Models\SarprasLaporan;
use App\Models\SarprasLokasi;
use App\Models\SarprasPeminjaman;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Kbm\KbmAbsensiService;
use App\Services\Kesehatan\KesehatanService;
use App\Services\Pesantren\AbsensiHarianService;
use App\Services\Pesantren\PelanggaranPerizinanService;
use App\Services\Pesantren\SarprasService;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PesantrenDemoSeeder extends Seeder
{
    /**
     * Seed simulasi lengkap lingkungan pesantren untuk 2 semester aktif/berjalan (Ganjil & Genap)
     * meliputi seluruh 9 peran pengguna, Akademik & E-Rapor, Tahfidz, KBM & UKS, Pelanggaran & Perizinan,
     * Absensi Santri Harian, dan Koordinasi Sarpras.
     */
    public function run(): void
    {
        $this->call(JabatanRoleSeeder::class);

        foreach (PermissionCatalog::defaultRoles() as $defaultRole) {
            Role::query()
                ->where('kode', $defaultRole['kode'])
                ->update(['permissions' => $defaultRole['permissions']]);
        }

        if (Santri::query()->count() < 10) {
            $this->call(DummyEmpatSemesterSeeder::class);
        }

        $users = $this->seedAllRoleAccounts();

        $taAktif = TahunAjaran::query()
            ->where('nama', '2025 - 2026')
            ->first()
            ?? TahunAjaran::query()->where('is_active', true)->firstOrFail();

        $ganjil = Semester::query()
            ->where('tahun_ajaran_id', $taAktif->id)
            ->where('kode_angka', 1)
            ->firstOrFail();

        $genap = Semester::query()->firstOrCreate(
            ['tahun_ajaran_id' => $taAktif->id, 'kode_angka' => 2],
            [
                'nama' => 'Genap',
                'titimangsa_raport' => '2026-06-19',
                'kota_titimangsa' => 'Purwakarta',
                'mudir_nama_snapshot' => $users['mudir']->nama_lengkap,
                'is_active' => false,
                'is_locked' => false,
            ]
        );

        // Jadikan Ganjil 2025 - 2026 sebagai semester aktif awal demo (Genap tidak terkunci agar siap dicoba switch)
        TahunAjaran::query()->update(['is_active' => false]);
        $taAktif->update(['is_active' => true]);
        Semester::query()->update(['is_active' => false]);
        $ganjil->update(['is_active' => true, 'is_locked' => false]);
        $genap->update(['is_active' => false, 'is_locked' => false]);

        $this->call(KbmJurnalAndKesehatanSampleSeeder::class);

        $kelasAktifList = Kelas::query()
            ->with(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('santri')->orderBy('no_urut')])
            ->where('tahun_ajaran_id', $taAktif->id)
            ->whereHas('kelasSantris', fn ($q) => $q->where('status', 'aktif')->whereHas('santri'))
            ->orderBy('tingkat_kelas')
            ->get();

        if ($kelasAktifList->isEmpty()) {
            return;
        }

        // Pastikan setiap kelas & kedua semester memiliki data KBM, Kesehatan, Pelanggaran, Absensi Harian, & Sarpras
        $semesters = [
            ['sem' => $ganjil, 'offsetDays' => 0, 'label' => 'Ganjil'],
            ['sem' => $genap, 'offsetDays' => 30, 'label' => 'Genap'],
        ];

        DB::transaction(function () use ($semesters, $kelasAktifList, $users): void {
            $lokasis = $this->seedSarprasLokasisAndInventaris($kelasAktifList, $users);

            foreach ($semesters as $idx => $entry) {
                /** @var Semester $semester */
                $semester = $entry['sem'];
                $offsetDays = (int) $entry['offsetDays'];

                $this->seedExtraKbmAndKesehatan($semester, $kelasAktifList, $users, $offsetDays, $idx === 1);
                $this->seedPelanggaranAndPerizinan($semester, $kelasAktifList, $users, $offsetDays);
                $this->seedAbsensiHarian($semester, $kelasAktifList, $users, $offsetDays);
                $this->seedSarprasTransactions($semester, $lokasis, $users, $offsetDays, $idx === 0);
            }
        });
    }

    /**
     * Pastikan seluruh 9 peran pada PermissionCatalog memiliki akun demo dengan kata sandi standar.
     *
     * @return array<string, User>
     */
    protected function seedAllRoleAccounts(): array
    {
        $hashedPassword = Hash::make((string) env('SEED_DEFAULT_PASSWORD', 'password'));

        $admin = User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'password' => $hashedPassword,
                'niy' => 'TU-001',
                'nama_lengkap' => 'Administrator Akademik',
                'jabatan' => 'staff_tu',
                'role' => 'super_admin',
                'is_pengajar' => false,
                'is_active' => true,
            ]
        );

        $mudir = User::query()->updateOrCreate(
            ['username' => 'mudir'],
            [
                'password' => $hashedPassword,
                'niy' => 'MDR-001',
                'nama_lengkap' => 'Abdurrahman Dihya R, S.T.',
                'jabatan' => 'mudir',
                'role' => 'mudir',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $alvy = User::query()->updateOrCreate(
            ['username' => 'alvy'],
            [
                'password' => $hashedPassword,
                'niy' => 'UST-001',
                'nama_lengkap' => 'Alvy Rizqy Pramata, A.Md.',
                'jabatan' => 'wali_kelas',
                'role' => 'wali_kelas',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $fauzi = User::query()->updateOrCreate(
            ['username' => 'fauzi'],
            [
                'password' => $hashedPassword,
                'niy' => 'UST-002',
                'nama_lengkap' => 'Ustadz Ahmad Fauzi, Lc.',
                'jabatan' => 'pengajar',
                'role' => 'ustadz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $zaki = User::query()->updateOrCreate(
            ['username' => 'zaki'],
            [
                'password' => $hashedPassword,
                'niy' => 'UST-003',
                'nama_lengkap' => 'Ustadz Zaki Mubarak, S.Pd.I.',
                'jabatan' => 'pengajar',
                'role' => 'ustadz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $musyrif = User::query()->updateOrCreate(
            ['username' => 'musyrif'],
            [
                'password' => $hashedPassword,
                'niy' => 'MSR-001',
                'nama_lengkap' => 'Ustadz Salman Al-Hafizh, S.Pd.I.',
                'jabatan' => 'musyrif',
                'role' => 'musyrif',
                'is_pengajar' => false,
                'is_active' => true,
            ]
        );
        $musyrif->syncRoles(['musyrif'], 'musyrif');

        $putra = User::query()->updateOrCreate(
            ['username' => 'putra'],
            [
                'password' => $hashedPassword,
                'niy' => 'MSF-001',
                'nama_lengkap' => 'Ust. Putra',
                'jabatan' => 'pengampu_tahfidz',
                'role' => 'pengampu_tahfidz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $rifda = User::query()->updateOrCreate(
            ['username' => 'rifda'],
            [
                'password' => $hashedPassword,
                'niy' => 'MSF-004',
                'nama_lengkap' => 'Ustadzah Rifda Alfia Salam, Lc.',
                'jabatan' => 'pengampu_tahfidz',
                'role' => 'pengampu_tahfidz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );
        $rifda->syncRoles(['pengampu_tahfidz', 'wali_kelas'], 'pengampu_tahfidz');

        $pjTahfidz = User::query()->updateOrCreate(
            ['username' => 'pj_tahfidz'],
            [
                'password' => $hashedPassword,
                'niy' => 'PJT-001',
                'nama_lengkap' => 'Ust. Koordinator Tahfidz',
                'jabatan' => 'pj_tahfidz',
                'role' => 'pj_tahfidz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $uks = User::query()->updateOrCreate(
            ['username' => 'uks'],
            [
                'password' => $hashedPassword,
                'niy' => 'UKS-001',
                'nama_lengkap' => 'Ustadz Hakim (Tim Kesehatan UKS)',
                'jabatan' => 'kesehatan',
                'role' => 'kesehatan',
                'is_pengajar' => false,
                'is_active' => true,
            ]
        );

        $sarpras = User::query()->updateOrCreate(
            ['username' => 'sarpras'],
            [
                'password' => $hashedPassword,
                'niy' => 'SRP-001',
                'nama_lengkap' => 'Ustadz Ridwan (Koordinator Sarpras)',
                'jabatan' => 'sarpras',
                'role' => 'sarpras',
                'is_pengajar' => false,
                'is_active' => true,
            ]
        );
        $sarpras->syncRoles(['sarpras'], 'sarpras');

        return compact(
            'admin',
            'mudir',
            'alvy',
            'fauzi',
            'zaki',
            'musyrif',
            'putra',
            'rifda',
            'pjTahfidz',
            'uks',
            'sarpras',
        );
    }

    /**
     * Lengkapi jurnal KBM & status kesehatan agar Genap dan kelas lainnya juga penuh data realistis.
     *
     * @param  Collection<int, Kelas>  $kelasAktifList
     * @param  array<string, User>  $users
     */
    protected function seedExtraKbmAndKesehatan(
        Semester $semester,
        Collection $kelasAktifList,
        array $users,
        int $offsetDays,
        bool $seedPrimarySemesterData,
    ): void {
        $kbmService = app(KbmAbsensiService::class);
        $kesehatanService = app(KesehatanService::class);

        /** @var Kelas $kelas11 */
        $kelas11 = $kelasAktifList->firstWhere('nama_kelas', '11B Ikhwan') ?? $kelasAktifList->first();
        /** @var Kelas $kelas8Pa */
        $kelas8Pa = $kelasAktifList->firstWhere('nama_kelas', '8A Ikhwan') ?? $kelas11;
        /** @var Kelas $kelas8Pi */
        $kelas8Pi = $kelasAktifList->firstWhere('nama_kelas', '8A Akhwat') ?? $kelas8Pa;

        $kmMudir = KelasMataPelajaran::query()
            ->where('semester_id', $semester->id)
            ->where('kelas_id', $kelas11->id)
            ->orderBy('urutan')
            ->skip(2)
            ->first();

        if ($kmMudir && ! KelasMataPelajaran::query()->where('semester_id', $semester->id)->where('guru_pengampu_id', $users['mudir']->id)->exists()) {
            $kmMudir->update(['guru_pengampu_id' => $users['mudir']->id]);
        }

        // Pada semester Genap (offsetDays > 0), buat jurnal KBM & kasus UKS terpisah agar saat Admin switch ke Genap data juga hidup
        if ($seedPrimarySemesterData) {
            $baseDate = Carbon::parse('2026-02-10');
            $kmList11 = KelasMataPelajaran::query()
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $kelas11->id)
                ->orderBy('urutan')
                ->take(3)
                ->get();

            $santri11 = $kelas11->kelasSantris->pluck('santri')->filter()->values();
            if ($kmList11->count() >= 2 && $santri11->count() >= 2) {
                $existingGenapJurnal = KbmJurnalPertemuan::query()
                    ->where('semester_id', $semester->id)
                    ->where('kelas_id', $kelas11->id)
                    ->exists();

                if (! $existingGenapJurnal) {
                    $kbmService->recordJurnalAndAbsensi(
                        $kmList11[0],
                        $semester,
                        [
                            'tanggal' => $baseDate->toDateString(),
                            'pertemuan_ke' => 1,
                            'jam_ke_mulai' => 1,
                            'jam_ke_selesai' => 2,
                            'status_pertemuan' => StatusPertemuanKbm::Terlaksana->value,
                            'materi_diajarkan' => 'Pengantar Kurikulum Semester Genap & Evaluasi Target Mutabaah',
                            'rencana_pertemuan_berikutnya' => 'Praktik penerapan kaidah pada kitab turats',
                        ],
                        [
                            ['santri_id' => $santri11[1]->id, 'status' => StatusAbsensiKbm::Izin->value, 'keterangan' => 'Izin kontrol kesehatan'],
                        ],
                        $kmList11[0]->guru_pengampu_id ?? $users['fauzi']->id,
                    );

                    if ($kmList11->count() >= 3) {
                        $kbmService->recordJurnalAndAbsensi(
                            $kmList11[2],
                            $semester,
                            [
                                'tanggal' => $baseDate->copy()->addDays(1)->toDateString(),
                                'pertemuan_ke' => 1,
                                'jam_ke_mulai' => 5,
                                'jam_ke_selesai' => 6,
                                'status_pertemuan' => StatusPertemuanKbm::Terlaksana->value,
                                'materi_diajarkan' => 'Taujih Awal Semester Genap & Adab Penuntut Ilmu',
                                'rencana_pertemuan_berikutnya' => 'Halaqah diskusi kitab adab',
                            ],
                            [],
                            $users['mudir']->id,
                        );
                    }
                }
            }

            if ($santri11->isNotEmpty() && ! KesehatanPerawatan::query()->where('semester_id', $semester->id)->exists()) {
                $rec = $kesehatanService->createDirectRecord(
                    $santri11[0],
                    $semester,
                    [
                        'tanggal_mulai' => $baseDate->copy()->addDays(2)->toDateString(),
                        'tanggal_selesai' => $baseDate->copy()->addDays(3)->toDateString(),
                        'status_perawatan' => StatusPerawatanKesehatan::IstirahatAsrama->value,
                        'keluhan_awal' => 'Sakit tenggorokan dan kelelahan',
                        'tindakan_medis' => 'Obat hisap, madu hangat & istirahat kamar',
                    ],
                    $users['uks']->id,
                );
                $kesehatanService->markRecovered($rec, $baseDate->copy()->addDays(3)->toDateString(), 'Membaik dan kembali aktif KBM', $users['uks']->id);
            }
        }

        // Tambahkan jurnal contoh di kelas 8A Ikhwan & 8A Akhwat jika belum ada pada semester terkait
        foreach ([$kelas8Pa, $kelas8Pi] as $kelasSample) {
            $already = KbmJurnalPertemuan::query()
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $kelasSample->id)
                ->exists();

            if ($already) {
                continue;
            }

            $km = KelasMataPelajaran::query()
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $kelasSample->id)
                ->orderBy('urutan')
                ->first();

            $santris = $kelasSample->kelasSantris->pluck('santri')->filter()->values();
            if ($km && $santris->isNotEmpty()) {
                $tglSample = $seedPrimarySemesterData
                    ? '2026-02-12'
                    : now()->subDays(2)->toDateString();

                $kbmService->recordJurnalAndAbsensi(
                    $km,
                    $semester,
                    [
                        'tanggal' => $tglSample,
                        'pertemuan_ke' => 1,
                        'jam_ke_mulai' => 1,
                        'jam_ke_selesai' => 2,
                        'status_pertemuan' => StatusPertemuanKbm::Terlaksana->value,
                        'materi_diajarkan' => 'Murajaah Materi Inti & Latihan Terstruktur Bersama Kelas',
                        'rencana_pertemuan_berikutnya' => 'Kuis formatif bab lanjutan',
                    ],
                    [
                        ['santri_id' => $santris->last()->id, 'status' => StatusAbsensiKbm::Terlambat->value, 'keterangan' => 'Terlambat 5 menit'],
                    ],
                    $km->guru_pengampu_id ?? $users['fauzi']->id,
                );
            }
        }

        unset($offsetDays);
    }

    /**
     * Simulasikan catatan pelanggaran tata tertib dan perizinan keluar/pulang asrama pada 2 semester.
     *
     * @param  Collection<int, Kelas>  $kelasAktifList
     * @param  array<string, User>  $users
     */
    protected function seedPelanggaranAndPerizinan(
        Semester $semester,
        Collection $kelasAktifList,
        array $users,
        int $offsetDays,
    ): void {
        if (PesantrenPelanggaran::query()->where('semester_id', $semester->id)->exists()
            && PesantrenPerizinan::query()->where('semester_id', $semester->id)->exists()) {
            return;
        }

        $service = app(PelanggaranPerizinanService::class);
        $kategoris = PesantrenPelanggaranKategori::query()->orderBy('urutan')->get()->keyBy('kode');

        $allSantris = $kelasAktifList
            ->flatMap(fn (Kelas $k) => $k->kelasSantris->pluck('santri'))
            ->filter()
            ->unique('id')
            ->values();

        if ($allSantris->count() < 5) {
            return;
        }

        $baseDate = $offsetDays > 0 ? Carbon::parse('2026-02-15') : now();

        if (! PesantrenPelanggaran::query()->where('semester_id', $semester->id)->exists()) {
            // 1. Kasus selesai (pembinaan tuntas)
            $service->recordPelanggaran([
                'semester_id' => $semester->id,
                'santri_id' => $allSantris[0]->id,
                'kategori_id' => $kategoris->get('TT-01')?->id,
                'tanggal' => $baseDate->copy()->subDays(12)->toDateString(),
                'tingkat' => TingkatPelanggaran::Ringan->value,
                'poin' => 5,
                'uraian' => 'Terlambat tiba di masjid saat iqamah shalat Subuh berjamaah.',
                'tindakan_pembinaan' => 'Nasihat adab berjamaah & piket merapikan sandal masjid.',
                'status' => StatusPelanggaran::Selesai->value,
            ], $users['musyrif']->id);

            // 2. Kasus sedang dalam pembinaan musyrif
            $service->recordPelanggaran([
                'semester_id' => $semester->id,
                'santri_id' => $allSantris[1]->id,
                'kategori_id' => $kategoris->get('TT-04')?->id,
                'tanggal' => $baseDate->copy()->subDays(4)->toDateString(),
                'tingkat' => TingkatPelanggaran::Sedang->value,
                'poin' => 15,
                'uraian' => 'Terlambat kembali ke asrama selama 45 menit setelah izin menjenguk keluarga.',
                'tindakan_pembinaan' => 'Setoran hafalan murojaah 1 maqra bersama musyrif asrama.',
                'status' => StatusPelanggaran::Pembinaan->value,
            ], $users['musyrif']->id);

            // 3. Kasus tercatat baru
            $service->recordPelanggaran([
                'semester_id' => $semester->id,
                'santri_id' => $allSantris[2]->id,
                'kategori_id' => $kategoris->get('TT-02')?->id,
                'tanggal' => $baseDate->copy()->subDays(1)->toDateString(),
                'tingkat' => TingkatPelanggaran::Ringan->value,
                'poin' => 5,
                'uraian' => 'Melewatkan jadwal piket kebersihan kamar setelah jam Dhuha.',
                'status' => StatusPelanggaran::Tercatat->value,
            ], $users['alvy']->id);

            // 4. Kasus tambahan di asrama akhwat
            $santriAkhwat = $allSantris->first(fn (Santri $s) => $s->jenis_kelamin === 'P') ?? $allSantris[3];
            $service->recordPelanggaran([
                'semester_id' => $semester->id,
                'santri_id' => $santriAkhwat->id,
                'kategori_id' => $kategoris->get('TT-03')?->id,
                'tanggal' => $baseDate->copy()->subDays(6)->toDateString(),
                'tingkat' => TingkatPelanggaran::Ringan->value,
                'poin' => 5,
                'uraian' => 'Seragam kegiatan sore tidak lengkap sesuai tata tertib Banat.',
                'status' => StatusPelanggaran::Selesai->value,
            ], $users['musyrif']->id);
        }

        if (! PesantrenPerizinan::query()->where('semester_id', $semester->id)->exists()) {
            // 1. Izin sedang keluar pondok hari ini (masih dalam batas waktu -> terdeteksi otomatis di Absensi Harian)
            $service->recordPerizinan([
                'semester_id' => $semester->id,
                'santri_id' => $allSantris[2]->id,
                'jenis_izin' => JenisPerizinan::KeluarPondok->value,
                'keperluan' => 'Kontrol kawat gigi dan pemeriksaan rutin di klinik kota',
                'penjemput' => 'Bapak Hendra (Wali Santri)',
                'no_hp_penjemput' => '0812-8890-1122',
                'tanggal_keluar' => $baseDate->toDateString(),
                'jam_keluar' => '08:30',
                'estimasi_kembali' => $baseDate->toDateString(),
                'jam_estimasi_kembali' => '21:00',
                'status' => StatusPerizinan::Keluar->value,
            ], $users['musyrif']->id);

            // 2. Izin melewati batas estimasi kembali (Overdue / Terlambat Kembali pada KPI)
            $service->recordPerizinan([
                'semester_id' => $semester->id,
                'santri_id' => $allSantris[3]->id,
                'jenis_izin' => JenisPerizinan::Pulang->value,
                'keperluan' => 'Menghadiri walimah kakak kandung di Bekasi',
                'penjemput' => 'Kakak Kandung (Ahmad)',
                'no_hp_penjemput' => '0856-7712-4401',
                'tanggal_keluar' => $baseDate->copy()->subDays(3)->toDateString(),
                'jam_keluar' => '14:00',
                'estimasi_kembali' => $baseDate->copy()->subDays(1)->toDateString(),
                'jam_estimasi_kembali' => '17:00',
                'status' => StatusPerizinan::Keluar->value,
                'catatan' => 'Belum melapor kembali ke pos musyrif sesuai jadwal.',
            ], $users['musyrif']->id);

            // 3. Izin yang sudah kembali tepat waktu
            $izinKembali = $service->recordPerizinan([
                'semester_id' => $semester->id,
                'santri_id' => $allSantris[4]->id,
                'jenis_izin' => JenisPerizinan::KeluarPondok->value,
                'keperluan' => 'Mengurus perpanjangan kartu pelajar dan fotokopi kitab',
                'penjemput' => 'Ustadz Salman (Pendamping)',
                'tanggal_keluar' => $baseDate->copy()->subDays(5)->toDateString(),
                'jam_keluar' => '13:00',
                'estimasi_kembali' => $baseDate->copy()->subDays(5)->toDateString(),
                'jam_estimasi_kembali' => '17:30',
                'status' => StatusPerizinan::Keluar->value,
            ], $users['musyrif']->id);
            $service->markPerizinanReturned(
                $izinKembali,
                $baseDate->copy()->subDays(5)->format('Y-m-d').' 16:45:00',
                'Kembali tepat waktu dalam keadaan baik.',
                $users['musyrif']->id,
            );

            // 4. Pengajuan baru menunggu persetujuan
            $service->recordPerizinan([
                'semester_id' => $semester->id,
                'santri_id' => $allSantris[1]->id,
                'jenis_izin' => JenisPerizinan::KeluarPondok->value,
                'keperluan' => 'Mengantar nenek kontrol ke RSUD Purwakarta',
                'penjemput' => 'Ibu Siti Aminah',
                'no_hp_penjemput' => '0813-2201-9908',
                'tanggal_keluar' => $baseDate->copy()->addDays(2)->toDateString(),
                'jam_keluar' => '07:30',
                'estimasi_kembali' => $baseDate->copy()->addDays(2)->toDateString(),
                'jam_estimasi_kembali' => '17:00',
                'status' => StatusPerizinan::Menunggu->value,
            ], $users['alvy']->id);
        }
    }

    /**
     * Simulasikan Absensi Santri Harian (shalat wajib & apel/malam) untuk 2 semester.
     *
     * @param  Collection<int, Kelas>  $kelasAktifList
     * @param  array<string, User>  $users
     */
    protected function seedAbsensiHarian(
        Semester $semester,
        Collection $kelasAktifList,
        array $users,
        int $offsetDays,
    ): void {
        if (PesantrenAbsensiSesi::query()->where('semester_id', $semester->id)->exists()) {
            return;
        }

        $service = app(AbsensiHarianService::class);
        $kegiatans = PesantrenAbsensiKegiatan::query()->where('is_active', true)->get()->keyBy('kode');

        $subuh = $kegiatans->get('SUBUH');
        $maghrib = $kegiatans->get('MAGHRIB');
        $malam = $kegiatans->get('MALAM');

        if (! $subuh || ! $maghrib) {
            return;
        }

        $baseDate = $offsetDays > 0 ? Carbon::parse('2026-02-15') : now();

        foreach ($kelasAktifList->take(4) as $kIdx => $kelas) {
            $santris = $kelas->kelasSantris->pluck('santri')->filter()->values();
            if ($santris->isEmpty()) {
                continue;
            }

            // Hari kemarin: Shalat Subuh (dengan 1 terlambat / sakit bila terdeteksi)
            $tglKemarin = $baseDate->copy()->subDays(1)->toDateString();
            $flagsKemarin = $service->resolveAutoFlagsForKelas($kelas, $tglKemarin);
            $exceptionsKemarin = [];
            foreach ($flagsKemarin['health_by_santri'] as $sid => $flag) {
                $exceptionsKemarin[$sid] = [
                    'santri_id' => $sid,
                    'status' => $flag['default_status'],
                    'keterangan' => $flag['keterangan'],
                    'sumber_otomatis' => 'kesehatan',
                ];
            }
            if (! isset($exceptionsKemarin[$santris[0]->id])) {
                $exceptionsKemarin[$santris[0]->id] = [
                    'santri_id' => $santris[0]->id,
                    'status' => StatusAbsensiHarian::Terlambat->value,
                    'keterangan' => 'Masbuk 1 rakaat',
                    'sumber_otomatis' => 'manual',
                ];
            }

            $service->recordSesi(
                $kelas,
                $semester,
                $subuh,
                $tglKemarin,
                array_values($exceptionsKemarin),
                'Kehadiran shalat Subuh berjamaah baik.',
                $users['musyrif']->id,
            );

            // Hari ini: Shalat Maghrib / Belajar Malam
            $tglHariIni = $baseDate->toDateString();
            $flagsHariIni = $service->resolveAutoFlagsForKelas($kelas, $tglHariIni);
            $exceptionsToday = [];
            foreach ($flagsHariIni['health_by_santri'] as $sid => $flag) {
                $exceptionsToday[$sid] = [
                    'santri_id' => $sid,
                    'status' => $flag['default_status'],
                    'keterangan' => $flag['keterangan'],
                    'sumber_otomatis' => 'kesehatan',
                ];
            }
            foreach ($flagsHariIni['izin_by_santri'] as $sid => $flag) {
                if (! isset($exceptionsToday[$sid])) {
                    $exceptionsToday[$sid] = [
                        'santri_id' => $sid,
                        'status' => $flag['default_status'],
                        'keterangan' => $flag['keterangan'],
                        'sumber_otomatis' => 'perizinan',
                    ];
                }
            }
            if ($kIdx === 0 && $santris->count() > 1 && ! isset($exceptionsToday[$santris->last()->id])) {
                $exceptionsToday[$santris->last()->id] = [
                    'santri_id' => $santris->last()->id,
                    'status' => StatusAbsensiHarian::Alpa->value,
                    'keterangan' => 'Tidak hadir di shaf saat absen musyrif',
                    'sumber_otomatis' => 'manual',
                ];
            }

            $service->recordSesi(
                $kelas,
                $semester,
                $maghrib,
                $tglHariIni,
                array_values($exceptionsToday),
                'Shalat Maghrib berjamaah & dzikir petang.',
                $users['musyrif']->id,
            );

            if ($malam && $kIdx < 2) {
                $service->recordSesi(
                    $kelas,
                    $semester,
                    $malam,
                    $tglKemarin,
                    [],
                    'Mudzakarah malam berjalan kondusif bersama musyrif.',
                    $users['musyrif']->id,
                );
            }
        }
    }

    /**
     * Siapkan lokasi ruangan kelas + inventaris aset sarpras yang realistis.
     *
     * @param  Collection<int, Kelas>  $kelasAktifList
     * @param  array<string, User>  $users
     * @return array<string, SarprasLokasi>
     */
    protected function seedSarprasLokasisAndInventaris(Collection $kelasAktifList, array $users): array
    {
        $service = app(SarprasService::class);
        $lokasis = [];

        foreach ($kelasAktifList as $kelas) {
            $kode = 'KLS-'.strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $kelas->nama_kelas));
            $kode = substr($kode, 0, 20);

            $lokasis[$kode] = SarprasLokasi::query()->firstOrCreate(
                ['kode' => $kode],
                [
                    'nama' => "Ruang Kelas {$kelas->nama_kelas}",
                    'kategori' => KategoriLokasiSarpras::Kelas->value,
                    'kelas_id' => $kelas->id,
                    'penanggung_jawab_id' => $kelas->wali_kelas_id ?? $users['sarpras']->id,
                    'keterangan' => 'Ruang KBM aktif rombel',
                    'is_active' => true,
                ]
            );
        }

        $lokasis['MSJ-01'] = SarprasLokasi::query()->where('kode', 'MSJ-01')->firstOrFail();
        $lokasis['KTR-01'] = SarprasLokasi::query()->where('kode', 'KTR-01')->firstOrFail();
        $lokasis['UKS-01'] = SarprasLokasi::query()->where('kode', 'UKS-01')->firstOrFail();
        $lokasis['ASR-PA'] = SarprasLokasi::query()->where('kode', 'ASR-PA')->firstOrFail();
        $lokasis['ASR-PI'] = SarprasLokasi::query()->where('kode', 'ASR-PI')->firstOrFail();

        if (SarprasInventaris::query()->count() > 0) {
            return $lokasis;
        }

        $firstKelasLok = collect($lokasis)->first(fn (SarprasLokasi $l) => $l->kategori === KategoriLokasiSarpras::Kelas) ?? $lokasis['KTR-01'];

        $items = [
            [$firstKelasLok, 'Proyektor Epson EB-X500', KategoriBarangSarpras::Elektronik, 2, 'unit', KondisiSarpras::Baik, 'Digunakan bergantian kelas Ulya'],
            [$firstKelasLok, 'Meja & Kursi Santri Kayu Jati', KategoriBarangSarpras::MejaKursi, 24, 'set', KondisiSarpras::Baik, 'Lengkap dan kokoh'],
            [$firstKelasLok, 'Papan Tulis Whiteboard Kaca', KategoriBarangSarpras::Lainnya, 1, 'unit', KondisiSarpras::Baik, 'Ukuran 120x240 cm'],
            [$firstKelasLok, 'Kipas Angin Dinding Kelas', KategoriBarangSarpras::ListrikAir, 2, 'unit', KondisiSarpras::RusakRingan, '1 unit berbunyi saat berputar'],
            [$lokasis['MSJ-01'], 'Mic Wireless Shure + Receiver', KategoriBarangSarpras::Elektronik, 3, 'set', KondisiSarpras::Baik, 'Untuk khutbah, kajian & halaqah'],
            [$lokasis['MSJ-01'], 'Speaker Aktif & Mixer Audio Masjid', KategoriBarangSarpras::Elektronik, 2, 'unit', KondisiSarpras::Baik, 'Ditempatkan di ruang sound masjid'],
            [$lokasis['MSJ-01'], 'Rak Mushaf Al-Qur\'an & Rehal', KategoriBarangSarpras::Ibadah, 12, 'unit', KondisiSarpras::Baik, 'Area shaf halaqah tahfidz'],
            [$lokasis['ASR-PA'], 'Ranjang Tingkat Besi Asrama Banin', KategoriBarangSarpras::MejaKursi, 18, 'unit', KondisiSarpras::Baik, 'Kapasitas 36 santri'],
            [$lokasis['ASR-PA'], 'Keran & Instalasi Wudhu Asrama', KategoriBarangSarpras::ListrikAir, 12, 'buah', KondisiSarpras::RusakRingan, '2 keran butuh penggantian seal'],
            [$lokasis['ASR-PI'], 'Lemari Loker Santriwati', KategoriBarangSarpras::MejaKursi, 20, 'unit', KondisiSarpras::Baik, 'Dilengkapi kunci masing-masing'],
            [$lokasis['UKS-01'], 'Tempat Tidur Periksa UKS + Tandu', KategoriBarangSarpras::Lainnya, 3, 'unit', KondisiSarpras::Baik, 'Standar ruang perawatan UKS'],
            [$lokasis['KTR-01'], 'Printer Laser & Scanner E-Rapor', KategoriBarangSarpras::Elektronik, 2, 'unit', KondisiSarpras::Baik, 'Untuk cetak E-Rapor & dokumen TU'],
        ];

        foreach ($items as [$loc, $nama, $kat, $jumlah, $satuan, $kondisi, $catatan]) {
            SarprasInventaris::query()->create([
                'lokasi_id' => $loc->id,
                'kode_inventaris' => $service->generateKodeInventaris($loc),
                'nama_barang' => $nama,
                'kategori_barang' => $kat->value,
                'jumlah' => $jumlah,
                'satuan' => $satuan,
                'kondisi' => $kondisi->value,
                'catatan' => $catatan,
                'is_active' => true,
            ]);
        }

        return $lokasis;
    }

    /**
     * Simulasikan tiket laporan kerusakan & peminjaman alat sarpras pada 2 semester.
     *
     * @param  array<string, SarprasLokasi>  $lokasis
     * @param  array<string, User>  $users
     */
    protected function seedSarprasTransactions(
        Semester $semester,
        array $lokasis,
        array $users,
        int $offsetDays,
        bool $isCurrentSemester,
    ): void {
        if (SarprasLaporan::query()->where('semester_id', $semester->id)->exists()
            && SarprasPeminjaman::query()->where('semester_id', $semester->id)->exists()) {
            return;
        }

        $service = app(SarprasService::class);
        $baseDate = $offsetDays > 0 ? Carbon::parse('2026-02-14') : now();

        $kelasLok = collect($lokasis)->first(fn (SarprasLokasi $l) => $l->kategori === KategoriLokasiSarpras::Kelas) ?? $lokasis['KTR-01'];
        $kipas = SarprasInventaris::query()->where('nama_barang', 'like', '%Kipas%')->first();
        $keran = SarprasInventaris::query()->where('nama_barang', 'like', '%Keran%')->first();
        $proyektor = SarprasInventaris::query()->where('nama_barang', 'like', '%Proyektor%')->first();
        $mic = SarprasInventaris::query()->where('nama_barang', 'like', '%Mic Wireless%')->first();

        if (! SarprasLaporan::query()->where('semester_id', $semester->id)->exists()) {
            // 1. Laporan baru berstatus dilaporkan (urgensi tinggi)
            $service->recordLaporan([
                'semester_id' => $semester->id,
                'lokasi_id' => $lokasis['ASR-PA']->id,
                'inventaris_id' => $keran?->id,
                'urgensi' => UrgensiLaporanSarpras::Tinggi->value,
                'judul' => 'Dua keran tempat wudhu asrama banin bocor deras',
                'uraian' => 'Pipa penghubung keran nomor 3 dan 4 retak sehingga air mengalir terus saat malam hari.',
                'jumlah_terdampak' => 2,
                'tanggal_lapor' => $baseDate->toDateString(),
            ], $users['musyrif']->id);

            // 2. Laporan sedang diproses oleh Tim Sarpras
            $lapProses = $service->recordLaporan([
                'semester_id' => $semester->id,
                'lokasi_id' => $kelasLok->id,
                'inventaris_id' => $kipas?->id,
                'urgensi' => UrgensiLaporanSarpras::Sedang->value,
                'judul' => 'Kipas dinding sebelah kanan kelas bergetar keras',
                'uraian' => 'Baut penyangga longgar dan kapasitor lemah saat KBM siang hari.',
                'jumlah_terdampak' => 1,
                'tanggal_lapor' => $baseDate->copy()->subDays(2)->toDateString(),
            ], $users['alvy']->id);
            $service->handleLaporan($lapProses, [
                'status' => StatusLaporanSarpras::Diproses->value,
                'tindakan_perbaikan' => 'Teknisi sudah membongkar unit dan sedang membeli kapasitor pengganti.',
            ], $users['sarpras']->id);

            // 3. Laporan selesai diperbaiki
            $lapSelesai = $service->recordLaporan([
                'semester_id' => $semester->id,
                'lokasi_id' => $lokasis['MSJ-01']->id,
                'inventaris_id' => $mic?->id,
                'urgensi' => UrgensiLaporanSarpras::Tinggi->value,
                'judul' => 'Baterai receiver mic wireless mimbar masjid habis / putus sinyal',
                'uraian' => 'Suara imam putus-putus saat shalat Maghrib berjamaah.',
                'jumlah_terdampak' => 1,
                'tanggal_lapor' => $baseDate->copy()->subDays(7)->toDateString(),
            ], $users['fauzi']->id);
            $service->handleLaporan($lapSelesai, [
                'status' => StatusLaporanSarpras::Selesai->value,
                'tindakan_perbaikan' => 'Kabel antena receiver dikencangkan dan diganti baterai isi ulang baru.',
                'tanggal_selesai' => $baseDate->copy()->subDays(6)->toDateString(),
                'pulihkan_kondisi_aset' => false,
            ], $users['sarpras']->id);
        }

        if (! SarprasPeminjaman::query()->where('semester_id', $semester->id)->exists()) {
            // 1. Peminjaman sedang dipinjam & melewati batas kembali (muncul badge terlambat!)
            $pjmOverdue = $service->recordPeminjaman([
                'semester_id' => $semester->id,
                'jenis' => JenisPeminjamanSarpras::PeminjamanAset->value,
                'lokasi_id' => $proyektor?->lokasi_id ?? $kelasLok->id,
                'inventaris_id' => $proyektor?->id,
                'nama_kebutuhan' => $proyektor?->nama_barang ?? 'Proyektor Epson EB-X500',
                'jumlah' => 1,
                'keperluan' => 'Presentasi kajian kitab adab & bedah film sejarah Islam',
                'tanggal_pakai' => $baseDate->copy()->subDays(4)->toDateString(),
                'tanggal_kembali_rencana' => $isCurrentSemester
                    ? now()->subDay()->toDateString()
                    : $baseDate->copy()->subDays(2)->toDateString(),
            ], $users['fauzi']->id);
            $service->handlePeminjaman($pjmOverdue, [
                'status' => StatusPeminjamanSarpras::Dipinjam->value,
                'catatan_petugas' => 'Diserahkan beserta kabel HDMI 5 meter dan tas proyektor.',
            ], $users['sarpras']->id);

            // 2. Pengajuan menunggu persetujuan Sarpras
            $service->recordPeminjaman([
                'semester_id' => $semester->id,
                'jenis' => JenisPeminjamanSarpras::PermintaanBarang->value,
                'lokasi_id' => $kelasLok->id,
                'nama_kebutuhan' => 'Spidol Whiteboard Hitam & Biru + Penghapus',
                'jumlah' => 6,
                'keperluan' => 'Pengisian stok spidol kelas KBM pekan ini',
                'tanggal_pakai' => $baseDate->copy()->addDays(1)->toDateString(),
            ], $users['zaki']->id);

            // 3. Peminjaman selesai dikembalikan
            $pjmDone = $service->recordPeminjaman([
                'semester_id' => $semester->id,
                'jenis' => JenisPeminjamanSarpras::PeminjamanAset->value,
                'lokasi_id' => $lokasis['MSJ-01']->id,
                'inventaris_id' => $mic?->id,
                'nama_kebutuhan' => 'Mic Wireless Shure + Receiver',
                'jumlah' => 2,
                'keperluan' => 'Wisuda Juz & Musabaqah Hifzhil Qur\'an antar halaqah',
                'tanggal_pakai' => $baseDate->copy()->subDays(9)->toDateString(),
                'tanggal_kembali_rencana' => $baseDate->copy()->subDays(8)->toDateString(),
            ], $users['musyrif']->id);
            $service->handlePeminjaman($pjmDone, [
                'status' => StatusPeminjamanSarpras::Dikembalikan->value,
                'tanggal_kembali_aktual' => $baseDate->copy()->subDays(8)->toDateString(),
                'catatan_petugas' => 'Dikembalikan lengkap dan baterai dalam kondisi penuh.',
            ], $users['sarpras']->id);
        }
    }
}
