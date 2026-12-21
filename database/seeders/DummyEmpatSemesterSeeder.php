<?php

namespace Database\Seeders;

use App\Enums\Tahfidz\JenisSetoranTahfidz;
use App\Enums\Tahfidz\PredikatKehadiranHalaqah;
use App\Enums\Tahfidz\PredikatSetoran;
use App\Enums\Tahfidz\StatusAbsensiHalaqah;
use App\Enums\Tahfidz\StatusRaportTahfidz;
use App\Enums\Tahfidz\StatusSertifikatTahfidz;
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
use App\Models\TahfidzAbsensiKetidakhadiran;
use App\Models\TahfidzAbsensiSesi;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportJuz;
use App\Models\TahfidzRaportKehadiran;
use App\Models\TahfidzRaportTahsin;
use App\Models\TahfidzSertifikat;
use App\Models\TahfidzSertifikatJuz;
use App\Models\TahfidzSetoran;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Raport\RaportNilaiCalculator;
use App\Services\Tahfidz\TahfidzNilaiCalculator;
use App\Services\Tahfidz\TahfidzWorkspaceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DummyEmpatSemesterSeeder extends Seeder
{
    /**
     * Seed data dummy Akademik dan Tahfidz lintas 4 semester (TA 2024-2025 & 2025-2026) secara idempoten.
     */
    public function run(
        RaportNilaiCalculator $raportCalculator,
        TahfidzNilaiCalculator $tahfidzCalculator,
        TahfidzWorkspaceService $tahfidzWorkspace,
    ): void {
        $this->ensureMasterDataExists();

        DB::transaction(function () use ($raportCalculator, $tahfidzCalculator, $tahfidzWorkspace): void {
            $users = $this->seedSupportingUsers();
            $adminId = $users['admin']->id;
            $mudirNama = $users['mudir']->nama_lengkap;

            $periodes = $this->ensureEmpatSemester($mudirNama);
            $mustawas = TahfidzMustawa::query()->get()->keyBy('kode');
            $pengaturan = $tahfidzWorkspace->resolvePengaturan();
            $mapels = MataPelajaran::query()->where('is_active', true)->orderBy('id')->get()->keyBy('kode');
            $aspekSikaps = AspekSikapPerilaku::query()->where('is_active', true)->orderBy('urutan')->get();
            $ekskul = Ekstrakurikuler::query()->where('is_active', true)->orderBy('id')->first();

            $kelasMap = $this->seedKelasPerTahunAjaran($periodes, $users);
            $halaqahMap = $this->seedHalaqahPerTahunAjaran($periodes, $mustawas, $users);
            $santris = $this->seedSantris($kelasMap, $halaqahMap, $mustawas, $adminId);

            $this->seedAkademikEmpatSemester(
                $periodes,
                $kelasMap,
                $santris,
                $mapels,
                $aspekSikaps,
                $ekskul,
                $users,
                $raportCalculator,
            );

            $this->seedTahfidzEmpatSemester(
                $periodes,
                $halaqahMap,
                $mustawas,
                $santris,
                $users,
                $pengaturan,
                $tahfidzCalculator,
                $tahfidzWorkspace,
            );
        });
    }

    /**
     * Pastikan master data dasar sudah tersedia sebelum mengisi transaksi 4 semester.
     */
    protected function ensureMasterDataExists(): void
    {
        if (MataPelajaran::query()->count() === 0) {
            $this->call(MataPelajaranSeeder::class);
        }

        if (AspekSikapPerilaku::query()->count() === 0) {
            $this->call(AspekSikapPerilakuSeeder::class);
        }

        if (TahunAjaran::query()->count() === 0) {
            $this->call(KurikulumAwalSeeder::class);
        }

        if (TahfidzMustawa::query()->count() === 0) {
            $this->call(TahfidzMustawaSeeder::class);
        }

        $this->call(TahfidzPengaturanSeeder::class);
    }

    /**
     * Siapkan akun pendukung tanpa menimpa akun existing yang tidak perlu diubah.
     *
     * @return array<string, User>
     */
    protected function seedSupportingUsers(): array
    {
        $hashedPassword = Hash::make((string) env('SEED_DEFAULT_PASSWORD', 'password'));

        $admin = User::query()->firstOrCreate(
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

        $mudir = User::query()->firstOrCreate(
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

        $alvy = User::query()->firstOrCreate(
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

        $fauzi = User::query()->firstOrCreate(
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

        $zaki = User::query()->firstOrCreate(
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

        $putra = User::query()->firstOrCreate(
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

        $hadad = User::query()->firstOrCreate(
            ['username' => 'hadad'],
            [
                'password' => $hashedPassword,
                'niy' => 'MSF-002',
                'nama_lengkap' => 'Ust. Hadad',
                'jabatan' => 'pengampu_tahfidz',
                'role' => 'pengampu_tahfidz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $syukron = User::query()->firstOrCreate(
            ['username' => 'syukron'],
            [
                'password' => $hashedPassword,
                'niy' => 'MSF-003',
                'nama_lengkap' => 'Ust. Syukron',
                'jabatan' => 'pengampu_tahfidz',
                'role' => 'pengampu_tahfidz',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $rifda = User::query()->firstOrCreate(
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

        $hamzah = User::query()->firstOrCreate(
            ['username' => 'hamzah_dummy'],
            [
                'password' => $hashedPassword,
                'niy' => 'UST-014',
                'nama_lengkap' => 'Ustadz Hamzah Al-Farisi, S.Pd.',
                'jabatan' => 'wali_kelas',
                'role' => 'wali_kelas',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $hana = User::query()->firstOrCreate(
            ['username' => 'hana_dummy'],
            [
                'password' => $hashedPassword,
                'niy' => 'UST-015',
                'nama_lengkap' => 'Ustadzah Hana Mardhiyah, Lc.',
                'jabatan' => 'wali_kelas',
                'role' => 'wali_kelas',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $pjTahfidz = User::query()->firstOrCreate(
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

        return compact(
            'admin',
            'mudir',
            'alvy',
            'fauzi',
            'zaki',
            'putra',
            'hadad',
            'syukron',
            'rifda',
            'hamzah',
            'hana',
            'pjTahfidz',
        );
    }

    /**
     * Siapkan 2 Tahun Ajaran dan 4 Semester berurutan (2024-2025 Ganjil/Genap dan 2025-2026 Ganjil/Genap).
     *
     * @return array{
     *   ta_2425: TahunAjaran,
     *   ta_2526: TahunAjaran,
     *   sem_2425_1: Semester,
     *   sem_2425_2: Semester,
     *   sem_2526_1: Semester,
     *   sem_2526_2: Semester,
     *   timeline: list<array{
     *     key: string,
     *     ta_key: string,
     *     semester: Semester,
     *     status_raport: string,
     *     status_input_mapel: string,
     *     months: list<array{tahun: int, bulan: int}>,
     *     exam_date: string,
     *   }>
     * }
     */
    protected function ensureEmpatSemester(string $mudirNama): array
    {
        $ta2425 = TahunAjaran::query()->firstOrCreate(
            ['nama' => '2024 - 2025'],
            [
                'tahun_mulai' => 2024,
                'tahun_selesai' => 2025,
                'is_active' => false,
            ]
        );

        $hasActiveTa = TahunAjaran::query()->where('is_active', true)->exists();
        $ta2526 = TahunAjaran::query()->firstOrCreate(
            ['nama' => '2025 - 2026'],
            [
                'tahun_mulai' => 2025,
                'tahun_selesai' => 2026,
                'is_active' => ! $hasActiveTa,
            ]
        );

        $sem2425Ganjil = Semester::query()->firstOrCreate(
            ['tahun_ajaran_id' => $ta2425->id, 'kode_angka' => 1],
            [
                'nama' => 'Ganjil',
                'titimangsa_raport' => '2024-12-20',
                'kota_titimangsa' => 'Purwakarta',
                'mudir_nama_snapshot' => $mudirNama,
                'is_active' => false,
                'is_locked' => true,
            ]
        );

        $sem2425Genap = Semester::query()->firstOrCreate(
            ['tahun_ajaran_id' => $ta2425->id, 'kode_angka' => 2],
            [
                'nama' => 'Genap',
                'titimangsa_raport' => '2025-06-20',
                'kota_titimangsa' => 'Purwakarta',
                'mudir_nama_snapshot' => $mudirNama,
                'is_active' => false,
                'is_locked' => true,
            ]
        );

        $hasActiveSem = Semester::query()->where('is_active', true)->exists();
        $sem2526Ganjil = Semester::query()->firstOrCreate(
            ['tahun_ajaran_id' => $ta2526->id, 'kode_angka' => 1],
            [
                'nama' => 'Ganjil',
                'titimangsa_raport' => '2025-12-21',
                'kota_titimangsa' => 'Purwakarta',
                'mudir_nama_snapshot' => $mudirNama,
                'is_active' => false,
                'is_locked' => false,
            ]
        );

        $sem2526Genap = Semester::query()->firstOrCreate(
            ['tahun_ajaran_id' => $ta2526->id, 'kode_angka' => 2],
            [
                'nama' => 'Genap',
                'titimangsa_raport' => '2026-06-19',
                'kota_titimangsa' => 'Purwakarta',
                'mudir_nama_snapshot' => $mudirNama,
                'is_active' => ! $hasActiveSem,
                'is_locked' => false,
            ]
        );

        return [
            'ta_2425' => $ta2425,
            'ta_2526' => $ta2526,
            'sem_2425_1' => $sem2425Ganjil,
            'sem_2425_2' => $sem2425Genap,
            'sem_2526_1' => $sem2526Ganjil,
            'sem_2526_2' => $sem2526Genap,
            'timeline' => [
                [
                    'key' => 'sem_1',
                    'ta_key' => 'ta_2425',
                    'semester' => $sem2425Ganjil,
                    'status_raport' => 'published',
                    'status_input_mapel' => 'terkunci',
                    'months' => [
                        ['tahun' => 2024, 'bulan' => 8],
                        ['tahun' => 2024, 'bulan' => 9],
                        ['tahun' => 2024, 'bulan' => 10],
                        ['tahun' => 2024, 'bulan' => 11],
                        ['tahun' => 2024, 'bulan' => 12],
                    ],
                    'exam_date' => '2024-12-10',
                ],
                [
                    'key' => 'sem_2',
                    'ta_key' => 'ta_2425',
                    'semester' => $sem2425Genap,
                    'status_raport' => 'published',
                    'status_input_mapel' => 'terkunci',
                    'months' => [
                        ['tahun' => 2025, 'bulan' => 2],
                        ['tahun' => 2025, 'bulan' => 3],
                        ['tahun' => 2025, 'bulan' => 4],
                        ['tahun' => 2025, 'bulan' => 5],
                        ['tahun' => 2025, 'bulan' => 6],
                    ],
                    'exam_date' => '2025-06-10',
                ],
                [
                    'key' => 'sem_3',
                    'ta_key' => 'ta_2526',
                    'semester' => $sem2526Ganjil,
                    'status_raport' => 'published',
                    'status_input_mapel' => 'terkunci',
                    'months' => [
                        ['tahun' => 2025, 'bulan' => 8],
                        ['tahun' => 2025, 'bulan' => 9],
                        ['tahun' => 2025, 'bulan' => 10],
                        ['tahun' => 2025, 'bulan' => 11],
                        ['tahun' => 2025, 'bulan' => 12],
                    ],
                    'exam_date' => '2025-12-10',
                ],
                [
                    'key' => 'sem_4',
                    'ta_key' => 'ta_2526',
                    'semester' => $sem2526Genap,
                    'status_raport' => 'final',
                    'status_input_mapel' => 'selesai',
                    'months' => [
                        ['tahun' => 2026, 'bulan' => 2],
                        ['tahun' => 2026, 'bulan' => 3],
                        ['tahun' => 2026, 'bulan' => 4],
                        ['tahun' => 2026, 'bulan' => 5],
                        ['tahun' => 2026, 'bulan' => 6],
                    ],
                    'exam_date' => '2026-06-08',
                ],
            ],
        ];
    }

    /**
     * Siapkan rombel kelas lintas TA 2024-2025 dan 2025-2026 tanpa mengganggu kelas existing.
     *
     * @param  array<string, mixed>  $periodes
     * @param  array<string, User>  $users
     * @return array<string, Kelas>
     */
    protected function seedKelasPerTahunAjaran(array $periodes, array $users): array
    {
        $definitions = [
            'ta2425_7a_l' => [
                'tahun_ajaran_id' => $periodes['ta_2425']->id,
                'nama_kelas' => '7A Ikhwan',
                'jenjang' => 'wustha',
                'tingkat_kelas' => 7,
                'jenis_kelamin' => 'L',
                'wali_kelas_id' => $users['hamzah']->id,
                'kkm_default' => 70.00,
            ],
            'ta2425_7a_p' => [
                'tahun_ajaran_id' => $periodes['ta_2425']->id,
                'nama_kelas' => '7A Akhwat',
                'jenjang' => 'wustha',
                'tingkat_kelas' => 7,
                'jenis_kelamin' => 'P',
                'wali_kelas_id' => $users['hana']->id,
                'kkm_default' => 70.00,
            ],
            'ta2425_9a_p' => [
                'tahun_ajaran_id' => $periodes['ta_2425']->id,
                'nama_kelas' => '9A Akhwat',
                'jenjang' => 'wustha',
                'tingkat_kelas' => 9,
                'jenis_kelamin' => 'P',
                'wali_kelas_id' => $users['rifda']->id,
                'kkm_default' => 72.00,
            ],
            'ta2425_10a_l' => [
                'tahun_ajaran_id' => $periodes['ta_2425']->id,
                'nama_kelas' => '10A Ikhwan',
                'jenjang' => 'ulya',
                'tingkat_kelas' => 10,
                'jenis_kelamin' => 'L',
                'wali_kelas_id' => $users['alvy']->id,
                'kkm_default' => 75.00,
            ],
            'ta2526_7a_l' => [
                'tahun_ajaran_id' => $periodes['ta_2526']->id,
                'nama_kelas' => '7A Ikhwan',
                'jenjang' => 'wustha',
                'tingkat_kelas' => 7,
                'jenis_kelamin' => 'L',
                'wali_kelas_id' => $users['hamzah']->id,
                'kkm_default' => 70.00,
            ],
            'ta2526_8a_l' => [
                'tahun_ajaran_id' => $periodes['ta_2526']->id,
                'nama_kelas' => '8A Ikhwan',
                'jenjang' => 'wustha',
                'tingkat_kelas' => 8,
                'jenis_kelamin' => 'L',
                'wali_kelas_id' => $users['hamzah']->id,
                'kkm_default' => 72.00,
            ],
            'ta2526_8a_p' => [
                'tahun_ajaran_id' => $periodes['ta_2526']->id,
                'nama_kelas' => '8A Akhwat',
                'jenjang' => 'wustha',
                'tingkat_kelas' => 8,
                'jenis_kelamin' => 'P',
                'wali_kelas_id' => $users['hana']->id,
                'kkm_default' => 72.00,
            ],
            'ta2526_10a_p' => [
                'tahun_ajaran_id' => $periodes['ta_2526']->id,
                'nama_kelas' => '10A Akhwat',
                'jenjang' => 'ulya',
                'tingkat_kelas' => 10,
                'jenis_kelamin' => 'P',
                'wali_kelas_id' => $users['rifda']->id,
                'kkm_default' => 75.00,
            ],
            'ta2526_11b_l' => [
                'tahun_ajaran_id' => $periodes['ta_2526']->id,
                'nama_kelas' => '11B Ikhwan',
                'jenjang' => 'ulya',
                'tingkat_kelas' => 11,
                'jenis_kelamin' => 'L',
                'wali_kelas_id' => $users['alvy']->id,
                'kkm_default' => 75.00,
            ],
        ];

        $kelasMap = [];
        foreach ($definitions as $key => $def) {
            $kelasMap[$key] = Kelas::query()->updateOrCreate(
                [
                    'tahun_ajaran_id' => $def['tahun_ajaran_id'],
                    'nama_kelas' => $def['nama_kelas'],
                ],
                [
                    'jenjang' => $def['jenjang'],
                    'tingkat_kelas' => $def['tingkat_kelas'],
                    'jenis_kelamin' => $def['jenis_kelamin'],
                    'wali_kelas_id' => $def['wali_kelas_id'],
                    'kkm_default' => $def['kkm_default'],
                ]
            );
        }

        return $kelasMap;
    }

    /**
     * Siapkan halaqah tahfidz pada kedua Tahun Ajaran untuk program Tahsin (M1) dan Tahfizh (M2-M4).
     *
     * @param  array<string, mixed>  $periodes
     * @param  Collection<string, TahfidzMustawa>  $mustawas
     * @param  array<string, User>  $users
     * @return array<string, TahfidzHalaqah>
     */
    protected function seedHalaqahPerTahunAjaran(array $periodes, Collection $mustawas, array $users): array
    {
        $definitions = [
            'ta2425_abu_bakar' => [
                'tahun_ajaran_id' => $periodes['ta_2425']->id,
                'mustawa_id' => $mustawas['M1']->id,
                'nama_halaqah' => 'Halaqah Tahsin Abu Bakar (24/25)',
                'jenis_kelamin' => 'L',
                'muhaffizh_id' => $users['putra']->id,
                'is_active' => false,
            ],
            'ta2425_umar' => [
                'tahun_ajaran_id' => $periodes['ta_2425']->id,
                'mustawa_id' => $mustawas['M3']->id,
                'nama_halaqah' => 'Halaqah Tahfizh Umar (24/25)',
                'jenis_kelamin' => 'L',
                'muhaffizh_id' => $users['hadad']->id,
                'is_active' => false,
            ],
            'ta2425_khadijah' => [
                'tahun_ajaran_id' => $periodes['ta_2425']->id,
                'mustawa_id' => $mustawas['M2']->id,
                'nama_halaqah' => 'Halaqah Tahfizh Khadijah (24/25)',
                'jenis_kelamin' => 'P',
                'muhaffizh_id' => $users['rifda']->id,
                'is_active' => false,
            ],
            'ta2526_abu_bakar' => [
                'tahun_ajaran_id' => $periodes['ta_2526']->id,
                'mustawa_id' => $mustawas['M2']->id,
                'nama_halaqah' => 'Halaqah Tahfizh Abu Bakar (25/26)',
                'jenis_kelamin' => 'L',
                'muhaffizh_id' => $users['putra']->id,
                'is_active' => true,
            ],
            'ta2526_umar' => [
                'tahun_ajaran_id' => $periodes['ta_2526']->id,
                'mustawa_id' => $mustawas['M4']->id,
                'nama_halaqah' => 'Halaqah Tahfizh Umar (25/26)',
                'jenis_kelamin' => 'L',
                'muhaffizh_id' => $users['hadad']->id,
                'is_active' => true,
            ],
            'ta2526_khadijah' => [
                'tahun_ajaran_id' => $periodes['ta_2526']->id,
                'mustawa_id' => $mustawas['M3']->id,
                'nama_halaqah' => 'Halaqah Tahfizh Khadijah (25/26)',
                'jenis_kelamin' => 'P',
                'muhaffizh_id' => $users['rifda']->id,
                'is_active' => true,
            ],
        ];

        $halaqahMap = [];
        foreach ($definitions as $key => $def) {
            $halaqahMap[$key] = TahfidzHalaqah::query()->updateOrCreate(
                [
                    'tahun_ajaran_id' => $def['tahun_ajaran_id'],
                    'nama_halaqah' => $def['nama_halaqah'],
                ],
                [
                    'mustawa_id' => $def['mustawa_id'],
                    'jenis_kelamin' => $def['jenis_kelamin'],
                    'muhaffizh_id' => $def['muhaffizh_id'],
                    'is_active' => $def['is_active'],
                ]
            );
        }

        return $halaqahMap;
    }

    /**
     * Seed 15 santri dummy lintas jenjang/gender dengan riwayat kenaikan kelas, tinggal kelas, lulus, dan halaqah.
     *
     * @param  array<string, Kelas>  $kelasMap
     * @param  array<string, TahfidzHalaqah>  $halaqahMap
     * @param  Collection<string, TahfidzMustawa>  $mustawas
     * @return list<array{
     *   santri: Santri,
     *   config: array<string, mixed>,
     * }>
     */
    protected function seedSantris(array $kelasMap, array $halaqahMap, Collection $mustawas, int $adminId): array
    {
        $profiles = $this->santriDefinitions();
        $result = [];

        foreach ($profiles as $index => $def) {
            $santri = Santri::query()->updateOrCreate(
                ['nis' => $def['nis']],
                [
                    'nisn' => $def['nisn'],
                    'nama_lengkap' => $def['nama_lengkap'],
                    'tempat_lahir' => $def['tempat_lahir'],
                    'tanggal_lahir' => $def['tanggal_lahir'],
                    'jenis_kelamin' => $def['jenis_kelamin'],
                    'agama' => 'Islam',
                    'pendidikan_sebelumnya' => $def['pendidikan_sebelumnya'],
                    'alamat' => $def['alamat'],
                    'jenjang_aktif' => $def['jenjang_aktif'],
                    'tingkat_kelas_aktif' => $def['tingkat_kelas_aktif'],
                    'status_santri' => $def['status_santri'],
                ]
            );

            SantriOrangTua::query()->updateOrCreate(
                ['santri_id' => $santri->id],
                [
                    'nama_ayah' => $def['nama_ayah'],
                    'profesi_ayah' => $def['profesi_ayah'],
                    'alamat_ayah' => $def['alamat'],
                    'nama_ibu' => $def['nama_ibu'],
                    'profesi_ibu' => 'Ibu Rumah Tangga',
                    'alamat_ibu' => $def['alamat'],
                    'no_hp_orang_tua' => '0813'.str_pad((string) (77001000 + $index), 8, '0', STR_PAD_LEFT),
                ]
            );

            // Riwayat penempatan kelas TA 2024-2025
            $kelas2425 = $kelasMap[$def['kelas_2425']];
            KelasSantri::query()->updateOrCreate(
                ['kelas_id' => $kelas2425->id, 'santri_id' => $santri->id],
                [
                    'no_urut' => $def['urut_2425'],
                    'status' => $def['status_kelas_2425'],
                ]
            );

            // Penempatan kelas TA 2025-2026 (jika tidak lulus)
            if ($def['kelas_2526'] !== null) {
                $kelas2526 = $kelasMap[$def['kelas_2526']];
                KelasSantri::query()->updateOrCreate(
                    ['kelas_id' => $kelas2526->id, 'santri_id' => $santri->id],
                    [
                        'no_urut' => $def['urut_2526'],
                        'status' => 'aktif',
                    ]
                );
            }

            // Riwayat halaqah TA 2024-2025
            $halaqah2425 = $halaqahMap[$def['halaqah_2425']];
            TahfidzHalaqahSantri::query()->updateOrCreate(
                [
                    'tahun_ajaran_id' => $halaqah2425->tahun_ajaran_id,
                    'santri_id' => $santri->id,
                ],
                [
                    'halaqah_id' => $halaqah2425->id,
                    'tanggal_gabung' => '2024-07-15',
                    'tanggal_keluar' => '2025-06-21',
                    'is_active' => false,
                ]
            );

            // Penempatan halaqah TA 2025-2026
            if ($def['halaqah_2526'] !== null) {
                $halaqah2526 = $halaqahMap[$def['halaqah_2526']];
                TahfidzHalaqahSantri::query()->updateOrCreate(
                    [
                        'tahun_ajaran_id' => $halaqah2526->tahun_ajaran_id,
                        'santri_id' => $santri->id,
                    ],
                    [
                        'halaqah_id' => $halaqah2526->id,
                        'tanggal_gabung' => '2025-07-14',
                        'tanggal_keluar' => null,
                        'is_active' => true,
                    ]
                );
            }

            $latestMustawaCode = $def['mustawa_by_sem']['sem_4'] ?? $def['mustawa_by_sem']['sem_2'];
            $latestHalaqah = $halaqahMap[$def['halaqah_2526'] ?? $def['halaqah_2425']];
            $latestHafalan = $def['juz_range_by_sem']['sem_4'] ?? $def['juz_range_by_sem']['sem_2'];

            TahfidzProfil::query()->updateOrCreate(
                ['santri_id' => $santri->id],
                [
                    'mustawa_aktif_id' => $mustawas[$latestMustawaCode]->id,
                    'muhaffizh_aktif_id' => $latestHalaqah->muhaffizh_id,
                    'total_hafalan_juz' => $latestHafalan['akhir'],
                    'rincian_hafalan' => $latestHafalan['rincian'],
                    'juz_saat_ini' => $latestHafalan['current_juz'],
                    'halaman_saat_ini' => $latestHafalan['current_page'],
                    'is_khatam' => $latestHafalan['akhir'] >= 30.0,
                    'catatan_umum' => $def['catatan_profil'],
                    'updated_by' => $adminId,
                ]
            );

            $result[] = [
                'santri' => $santri,
                'config' => $def,
            ];
        }

        return $result;
    }

    /**
     * Isi data Akademik (KelasMataPelajaran, Raport, Nilai, Sikap, Ekskul, Prestasi, Peringkat) lintas 4 semester.
     *
     * @param  array<string, mixed>  $periodes
     * @param  array<string, Kelas>  $kelasMap
     * @param  list<array{santri: Santri, config: array<string, mixed>}>  $santris
     * @param  Collection<string, MataPelajaran>  $mapels
     * @param  Collection<int, AspekSikapPerilaku>  $aspekSikaps
     * @param  array<string, User>  $users
     */
    protected function seedAkademikEmpatSemester(
        array $periodes,
        array $kelasMap,
        array $santris,
        Collection $mapels,
        Collection $aspekSikaps,
        ?Ekstrakurikuler $ekskul,
        array $users,
        RaportNilaiCalculator $raportCalculator,
    ): void {
        $adminId = $users['admin']->id;
        $mapelAssignments = [
            'wustha' => ['TRK', 'NHW', 'HDT', 'ARB', 'SRF', 'FKH', 'BIN', 'BIG', 'MTK', 'SNS'],
            'ulya' => ['TRK', 'NHW', 'HDT', 'ARB', 'SRF', 'BLG', 'FKH', 'TFS', 'ULQ', 'BIN', 'BIG', 'MTK', 'SNS'],
        ];
        $guruPool = [
            'TRK' => $users['fauzi']->id,
            'NHW' => $users['zaki']->id,
            'HDT' => $users['fauzi']->id,
            'ARB' => $users['alvy']->id,
            'SRF' => $users['zaki']->id,
            'BLG' => $users['fauzi']->id,
            'FKH' => $users['alvy']->id,
            'TFS' => $users['fauzi']->id,
            'ULQ' => $users['zaki']->id,
            'BIN' => $users['hamzah']->id,
            'BIG' => $users['hana']->id,
            'MTK' => $users['alvy']->id,
            'SNS' => $users['hamzah']->id,
        ];

        $kelasMapelsByKey = [];

        foreach ($periodes['timeline'] as $semMeta) {
            /** @var Semester $semester */
            $semester = $semMeta['semester'];
            $isTa2425 = $semMeta['ta_key'] === 'ta_2425';

            $activeKelasKeys = $isTa2425
                ? ['ta2425_7a_l', 'ta2425_7a_p', 'ta2425_9a_p', 'ta2425_10a_l']
                : ['ta2526_7a_l', 'ta2526_8a_l', 'ta2526_8a_p', 'ta2526_10a_p', 'ta2526_11b_l'];

            foreach ($activeKelasKeys as $kelasKey) {
                $kelas = $kelasMap[$kelasKey];
                $codes = $mapelAssignments[$kelas->jenjang];

                foreach ($codes as $idx => $kode) {
                    if (! isset($mapels[$kode])) {
                        continue;
                    }

                    $mapel = $mapels[$kode];
                    $kelasMapel = KelasMataPelajaran::query()->updateOrCreate(
                        [
                            'kelas_id' => $kelas->id,
                            'semester_id' => $semester->id,
                            'mata_pelajaran_id' => $mapel->id,
                        ],
                        [
                            'guru_pengampu_id' => $guruPool[$kode] ?? $kelas->wali_kelas_id,
                            'kkm' => (float) $kelas->kkm_default,
                            'bobot_uh' => 40,
                            'bobot_pts' => 30,
                            'bobot_pas' => 30,
                            'urutan' => $idx + 1,
                            'status_input' => $semMeta['status_input_mapel'],
                            'submitted_at' => Carbon::parse($semMeta['exam_date'])->addDays(4),
                            'submitted_by' => $guruPool[$kode] ?? $adminId,
                        ]
                    );

                    $kelasMapelsByKey[$semMeta['key']][$kelasKey][] = $kelasMapel;
                }
            }

            // Seed Raport tiap santri pada semester ini
            foreach ($santris as $sIdx => $entry) {
                $santri = $entry['santri'];
                $cfg = $entry['config'];
                $kelasKey = $isTa2425 ? $cfg['kelas_2425'] : $cfg['kelas_2526'];

                if ($kelasKey === null) {
                    continue;
                }

                $kelas = $kelasMap[$kelasKey];
                $waliKelas = User::query()->find($kelas->wali_kelas_id);
                $semNum = (int) substr($semMeta['key'], -1);

                // Pada semester 4 (Genap aktif), buat variasi status final dan draft
                $statusRaport = $semMeta['status_raport'];
                if ($semMeta['key'] === 'sem_4' && ($sIdx % 3 === 2)) {
                    $statusRaport = 'draft';
                }

                $raport = Raport::query()->updateOrCreate(
                    [
                        'semester_id' => $semester->id,
                        'santri_id' => $santri->id,
                    ],
                    [
                        'kelas_id' => $kelas->id,
                        'sakit' => ($sIdx + $semNum) % 3,
                        'izin' => ($sIdx * 2 + $semNum) % 2,
                        'tanpa_keterangan' => $cfg['base_score'] < 75 ? 1 : 0,
                        'catatan_asatidz' => $this->catatanAkademik($santri->nama_lengkap, $semNum, (float) $cfg['base_score']),
                        'tanggapan_orang_tua' => $statusRaport === 'published'
                            ? 'Alhamdulillah, ananda menunjukkan perkembangan yang baik. Mohon bimbingannya terus di ma\'had.'
                            : null,
                        'status' => $statusRaport,
                        'wali_kelas_nama_snapshot' => $waliKelas?->nama_lengkap,
                        'finalized_at' => $statusRaport === 'draft'
                            ? null
                            : Carbon::parse($semMeta['exam_date'])->addDays(7),
                        'updated_by' => $adminId,
                    ]
                );

                // Nilai per mata pelajaran
                foreach ($kelasMapelsByKey[$semMeta['key']][$kelasKey] ?? [] as $mIdx => $kelasMapel) {
                    $base = (float) $cfg['base_score'] + (($semNum - 1) * 1.4) + ((($sIdx + $mIdx) % 5) - 2) * 1.8;
                    $base = max(62.0, min(97.0, round($base, 2)));

                    $uh1 = min(99.0, round($base + 1.0, 2));
                    $uh2 = min(99.0, round($base - 1.5, 2));
                    $uh3 = min(99.0, round($base + 0.5, 2));
                    $uh4 = min(99.0, round($base + 1.5, 2));
                    $pts = min(98.0, round($base - 0.5, 2));
                    $pas = min(99.0, round($base + 1.0, 2));

                    // Contoh kasus remedial terukur untuk santri tinggal kelas pada sem_1/sem_2
                    $remedial = null;
                    if ($cfg['nis'] === '2407004' && $semNum <= 2 && $mIdx % 3 === 0) {
                        $uh1 = 62.0;
                        $uh2 = 60.0;
                        $pts = 63.0;
                        $pas = 64.0;
                        $remedial = 70.0;
                    }

                    $raportNilai = RaportNilai::query()->firstOrNew([
                        'raport_id' => $raport->id,
                        'kelas_mata_pelajaran_id' => $kelasMapel->id,
                    ]);
                    $raportNilai->fill([
                        'nilai_pts' => $pts,
                        'uh_1' => $uh1,
                        'uh_2' => $uh2,
                        'uh_3' => $uh3,
                        'uh_4' => $uh4,
                        'nilai_pas' => $pas,
                        'nilai_remedial' => $remedial,
                        'predikat_minat' => $this->predikatMinatFromScore($base),
                        'kkm_snapshot' => (float) $kelasMapel->kkm,
                        'updated_by' => $kelasMapel->guru_pengampu_id ?? $adminId,
                    ]);

                    $raportCalculator->populateComputedFields($raportNilai, $kelasMapel);
                    $raportNilai->save();
                }

                // Sikap perilaku (22 aspek)
                foreach ($aspekSikaps as $aIdx => $aspek) {
                    $predikat = match (true) {
                        $cfg['base_score'] >= 86 => ($aIdx % 4 === 0 ? 'B' : 'A'),
                        $cfg['base_score'] >= 77 => ($aIdx % 3 === 0 ? 'A' : 'B'),
                        default => ($aIdx % 5 === 0 ? 'C' : 'B'),
                    };

                    RaportSikapPerilaku::query()->updateOrCreate(
                        [
                            'raport_id' => $raport->id,
                            'aspek_sikap_perilaku_id' => $aspek->id,
                        ],
                        [
                            'predikat' => $predikat,
                            'updated_by' => $adminId,
                        ]
                    );
                }

                // Ekstrakurikuler
                if ($ekskul !== null) {
                    RaportEkstrakurikuler::query()->updateOrCreate(
                        [
                            'raport_id' => $raport->id,
                            'ekstrakurikuler_id' => $ekskul->id,
                        ],
                        [
                            'nilai_minat' => $cfg['base_score'] >= 83 ? 'A' : 'B',
                            'nilai_kesungguhan' => ($sIdx + $semNum) % 2 === 0 ? 'A' : 'B',
                            'nilai_inovasi' => $cfg['base_score'] >= 86 ? 'A' : 'B',
                            'updated_by' => $adminId,
                        ]
                    );
                }

                // Prestasi akademik/non-akademik
                if ($cfg['base_score'] >= 82 && $semNum % 2 === ($sIdx % 2)) {
                    RaportPrestasi::query()->updateOrCreate(
                        [
                            'raport_id' => $raport->id,
                            'urutan' => 1,
                        ],
                        [
                            'jenis_kegiatan' => $semNum % 2 === 1
                                ? 'Musabaqah Hifzhil Qur\'an Tingkat Ma\'had'
                                : 'Olimpiade Bahasa Arab & Qira\'atul Kutub',
                            'keterangan_nilai' => 'Juara '.(($sIdx % 3) + 1).' Kategori '.$kelas->jenjang,
                            'updated_by' => $adminId,
                        ]
                    );
                }
            }

            // Hitung jumlah_nilai, rata_rata_nilai, dan peringkat per rombel & semester
            foreach ($activeKelasKeys as $kelasKey) {
                $raportCalculator->recalculateKelasRanking($kelasMap[$kelasKey]->id, $semester->id);
            }
        }
    }

    /**
     * Isi data Tahfidz & Tahsin lintas 4 semester: setoran harian, absensi sesi, kehadiran bulanan,
     * nilai tahsin/juz, sertifikat PTM/PAM, dan kalkulasi nilai akhir raport.
     *
     * @param  array<string, mixed>  $periodes
     * @param  array<string, TahfidzHalaqah>  $halaqahMap
     * @param  Collection<string, TahfidzMustawa>  $mustawas
     * @param  list<array{santri: Santri, config: array<string, mixed>}>  $santris
     * @param  array<string, User>  $users
     */
    protected function seedTahfidzEmpatSemester(
        array $periodes,
        array $halaqahMap,
        Collection $mustawas,
        array $santris,
        array $users,
        mixed $pengaturan,
        TahfidzNilaiCalculator $tahfidzCalculator,
        TahfidzWorkspaceService $tahfidzWorkspace,
    ): void {
        $adminId = $users['admin']->id;
        $sertifikatCounter = 101;

        foreach ($periodes['timeline'] as $semMeta) {
            /** @var Semester $semester */
            $semester = $semMeta['semester'];
            $semKey = $semMeta['key'];
            $semNum = (int) substr($semKey, -1);
            $isTa2425 = $semMeta['ta_key'] === 'ta_2425';

            $activeHalaqahKeys = $isTa2425
                ? ['ta2425_abu_bakar', 'ta2425_umar', 'ta2425_khadijah']
                : ['ta2526_abu_bakar', 'ta2526_umar', 'ta2526_khadijah'];

            // Kelompokkan santri aktif di tiap halaqah pada semester ini
            $membersByHalaqah = [];
            foreach ($santris as $entry) {
                $cfg = $entry['config'];
                $hKey = $isTa2425 ? $cfg['halaqah_2425'] : $cfg['halaqah_2526'];
                if ($hKey !== null) {
                    $membersByHalaqah[$hKey][] = $entry;
                }
            }

            // Seed sesi absensi halaqah (2 sesi/bulan x 5 bulan per semester)
            $absensiSummary = [];
            foreach ($activeHalaqahKeys as $hKey) {
                $halaqah = $halaqahMap[$hKey];
                $members = $membersByHalaqah[$hKey] ?? [];
                $totalMembers = count($members);
                if ($totalMembers === 0) {
                    continue;
                }

                foreach ($semMeta['months'] as $mIdx => $mInfo) {
                    $tahun = $mInfo['tahun'];
                    $bulan = $mInfo['bulan'];

                    foreach ([5, 19] as $sesiIdx => $day) {
                        $tanggal = sprintf('%04d-%02d-%02d', $tahun, $bulan, $day);
                        $absentMember = null;
                        $lateMember = null;

                        if ($sesiIdx === 0 && $totalMembers > 0) {
                            $absentMember = $members[($mIdx + $semNum) % $totalMembers]['santri'];
                        }
                        if ($sesiIdx === 1 && $totalMembers > 1) {
                            $lateMember = $members[($mIdx + $semNum + 1) % $totalMembers]['santri'];
                        }

                        $sesi = TahfidzAbsensiSesi::query()->updateOrCreate(
                            [
                                'semester_id' => $semester->id,
                                'halaqah_id' => $halaqah->id,
                                'tanggal' => $tanggal,
                                'waktu_sesi' => 'subuh',
                            ],
                            [
                                'total_santri_aktif' => $totalMembers,
                                'jumlah_tidak_hadir' => $absentMember !== null ? 1 : 0,
                                'jumlah_terlambat' => $lateMember !== null ? 1 : 0,
                                'jumlah_hadir' => max(0, $totalMembers - ($absentMember !== null ? 1 : 0)),
                                'catatan_sesi' => 'Sesi setoran & murojaah halaqah '.$halaqah->nama_halaqah,
                                'dicatat_oleh' => $halaqah->muhaffizh_id ?? $adminId,
                            ]
                        );

                        if ($absentMember !== null) {
                            $statusAbsent = ($mIdx % 2 === 0)
                                ? StatusAbsensiHalaqah::Sakit
                                : StatusAbsensiHalaqah::Izin;

                            TahfidzAbsensiKetidakhadiran::query()->updateOrCreate(
                                [
                                    'tahfidz_absensi_sesi_id' => $sesi->id,
                                    'santri_id' => $absentMember->id,
                                ],
                                [
                                    'status' => $statusAbsent->value,
                                    'keterangan' => $statusAbsent === StatusAbsensiHalaqah::Sakit
                                        ? 'Istirahat di UKS ma\'had'
                                        : 'Izin keperluan keluarga',
                                    'updated_by' => $halaqah->muhaffizh_id ?? $adminId,
                                ]
                            );

                            $absensiSummary[$absentMember->id][$tahun][$bulan][$statusAbsent->value] = ($absensiSummary[$absentMember->id][$tahun][$bulan][$statusAbsent->value] ?? 0) + 1;
                        }

                        if ($lateMember !== null) {
                            TahfidzAbsensiKetidakhadiran::query()->updateOrCreate(
                                [
                                    'tahfidz_absensi_sesi_id' => $sesi->id,
                                    'santri_id' => $lateMember->id,
                                ],
                                [
                                    'status' => StatusAbsensiHalaqah::Terlambat->value,
                                    'keterangan' => 'Datang terlambat 10 menit',
                                    'updated_by' => $halaqah->muhaffizh_id ?? $adminId,
                                ]
                            );

                            $absensiSummary[$lateMember->id][$tahun][$bulan]['terlambat'] = ($absensiSummary[$lateMember->id][$tahun][$bulan]['terlambat'] ?? 0) + 1;
                        }

                        foreach ($members as $member) {
                            $sId = $member['santri']->id;
                            $absensiSummary[$sId][$tahun][$bulan]['total'] = ($absensiSummary[$sId][$tahun][$bulan]['total'] ?? 0) + 1;
                        }
                    }
                }
            }

            // Seed Setoran, TahfidzRaport, Nilai Tahsin / Juz, Kehadiran, & Sertifikat
            foreach ($santris as $sIdx => $entry) {
                $santri = $entry['santri'];
                $cfg = $entry['config'];

                if (! isset($cfg['mustawa_by_sem'][$semKey], $cfg['juz_range_by_sem'][$semKey])) {
                    continue;
                }

                $hKey = $isTa2425 ? $cfg['halaqah_2425'] : $cfg['halaqah_2526'];
                if ($hKey === null) {
                    continue;
                }

                $halaqah = $halaqahMap[$hKey];
                $mustawaCode = $cfg['mustawa_by_sem'][$semKey];
                $mustawa = $mustawas[$mustawaCode];
                $muhaffizh = User::query()->find($halaqah->muhaffizh_id);
                $juzInfo = $cfg['juz_range_by_sem'][$semKey];

                // 3 catatan setoran representatif per semester
                $firstMonth = $semMeta['months'][1];
                $secondMonth = $semMeta['months'][2];
                $thirdMonth = $semMeta['months'][3];

                $setoranEntries = [
                    [
                        'tanggal' => sprintf('%04d-%02d-10', $firstMonth['tahun'], $firstMonth['bulan']),
                        'jenis' => $mustawa->tipe === 'tahsin'
                            ? JenisSetoranTahfidz::Dauriyyah->value
                            : JenisSetoranTahfidz::Ziyadah->value,
                        'juz_mulai' => $juzInfo['current_juz'],
                        'juz_sampai' => $juzInfo['current_juz'],
                        'halaman_mulai' => 1,
                        'halaman_sampai' => 6,
                        'predikat' => PredikatSetoran::JayyidJiddan->value,
                        'nilai' => min(96.0, (float) $cfg['base_score'] + 1.5),
                        'catatan' => $mustawa->tipe === 'tahsin'
                            ? 'Perbaikan makharijul huruf dan mad thabi\'i.'
                            : 'Ziyadah lancar dengan tajwid terjaga.',
                    ],
                    [
                        'tanggal' => sprintf('%04d-%02d-14', $secondMonth['tahun'], $secondMonth['bulan']),
                        'jenis' => JenisSetoranTahfidz::Dauriyyah->value,
                        'juz_mulai' => max(1, $juzInfo['current_juz'] - 1),
                        'juz_sampai' => $juzInfo['current_juz'],
                        'halaman_mulai' => 7,
                        'halaman_sampai' => 14,
                        'predikat' => $cfg['base_score'] >= 85
                            ? PredikatSetoran::Mumtaz->value
                            : PredikatSetoran::Jayyid->value,
                        'nilai' => min(97.0, (float) $cfg['base_score'] + 2.5),
                        'catatan' => 'Murojaah hafalan lama stabil.',
                    ],
                    [
                        'tanggal' => sprintf('%04d-%02d-18', $thirdMonth['tahun'], $thirdMonth['bulan']),
                        'jenis' => $mustawa->tipe === 'tahsin'
                            ? JenisSetoranTahfidz::Ziyadah->value
                            : JenisSetoranTahfidz::Itqoniyyah->value,
                        'juz_mulai' => $juzInfo['current_juz'],
                        'juz_sampai' => $juzInfo['current_juz'],
                        'halaman_mulai' => 15,
                        'halaman_sampai' => 20,
                        'predikat' => PredikatSetoran::JayyidJiddan->value,
                        'nilai' => min(95.0, (float) $cfg['base_score'] + 2.0),
                        'catatan' => 'Penguatan kelancaran ayat mutasyabihat.',
                    ],
                ];

                foreach ($setoranEntries as $item) {
                    TahfidzSetoran::query()->updateOrCreate(
                        [
                            'semester_id' => $semester->id,
                            'santri_id' => $santri->id,
                            'tanggal_setor' => $item['tanggal'],
                            'jenis_setoran' => $item['jenis'],
                        ],
                        [
                            'halaqah_id' => $halaqah->id,
                            'muhaffizh_id' => $halaqah->muhaffizh_id,
                            'juz_mulai' => $item['juz_mulai'],
                            'juz_sampai' => $item['juz_sampai'],
                            'juz' => 'Juz '.$item['juz_mulai'],
                            'halaman_mulai' => $item['halaman_mulai'],
                            'halaman_sampai' => $item['halaman_sampai'],
                            'no_halaman' => $item['halaman_mulai'].'–'.$item['halaman_sampai'],
                            'jumlah_halaman' => ($item['halaman_sampai'] - $item['halaman_mulai']) + 1,
                            'predikat' => $item['predikat'],
                            'nilai_angka' => $item['nilai'],
                            'catatan_kendala' => $item['catatan'],
                            'input_by' => $halaqah->muhaffizh_id ?? $adminId,
                        ]
                    );
                }

                // Status raport tahfidz per semester
                $statusRaport = match ($semKey) {
                    'sem_4' => ($sIdx % 3 === 2 ? StatusRaportTahfidz::Draft->value : StatusRaportTahfidz::Final->value),
                    default => StatusRaportTahfidz::Published->value,
                };

                $tahfidzRaport = TahfidzRaport::query()->updateOrCreate(
                    [
                        'semester_id' => $semester->id,
                        'santri_id' => $santri->id,
                    ],
                    [
                        'mustawa_id' => $mustawa->id,
                        'halaqah_id' => $halaqah->id,
                        'muhaffizh_id' => $halaqah->muhaffizh_id,
                        'muhaffizh_nama_snapshot' => $muhaffizh?->nama_lengkap,
                        'total_juz_awal' => $juzInfo['awal'],
                        'total_juz_akhir' => $juzInfo['akhir'],
                        'rincian_hafalan_snapshot' => $juzInfo['rincian'],
                        'catatan_muhaffizh' => $mustawa->tipe === 'tahsin'
                            ? 'Ananda fokus memperbaiki makharijul huruf dan ghunnah. Siap melanjutkan ke Mustawa 2.'
                            : 'Capaian hafalan '.$juzInfo['rincian'].' terjaga baik. Tingkatkan murojaah harian.',
                        'rekomendasi_kenaikan_mustawa' => $juzInfo['rekomendasi_naik'],
                        'status' => $statusRaport,
                        'finalized_at' => $statusRaport === StatusRaportTahfidz::Draft->value
                            ? null
                            : Carbon::parse($semMeta['exam_date'])->addDays(8),
                        'updated_by' => $adminId,
                    ]
                );

                // Isi nilai Tahsin (M1) atau Rincian Juz (M2-M4)
                if ($mustawa->tipe === 'tahsin') {
                    $acak = min(96.0, round((float) $cfg['base_score'] + $semNum * 1.2, 2));
                    $talaqqi = min(97.0, round((float) $cfg['base_score'] + $semNum * 1.5, 2));
                    $lainnya = min(95.0, round((float) $cfg['base_score'] + $semNum * 0.8, 2));
                    $rataTahsin = $tahfidzCalculator->calculateTahsinNilai($acak, $talaqqi, $lainnya, $pengaturan);

                    TahfidzRaportTahsin::query()->updateOrCreate(
                        ['tahfidz_raport_id' => $tahfidzRaport->id],
                        [
                            'nilai_bacaan_halaman_acak' => $acak,
                            'nilai_halaman_talaqqi' => $talaqqi,
                            'nilai_lainnya' => $lainnya,
                            'catatan' => 'Kualitas bacaan mad, idgham, dan waqaf-ibtida semakin baik.',
                            'nilai_rata_rata' => $rataTahsin,
                            'updated_by' => $halaqah->muhaffizh_id ?? $adminId,
                        ]
                    );
                } else {
                    foreach ($juzInfo['juz_uji'] as $jIdx => $juzKe) {
                        $tasmi = min(97.0, round((float) $cfg['base_score'] + ($semNum * 0.9) + ($jIdx % 2), 2));
                        $munaqosyah = min(96.0, round((float) $cfg['base_score'] + ($semNum * 0.6) - ($jIdx % 2), 2));
                        $penguji = $users['pjTahfidz'];
                        $nilaiAkhirJuz = $tahfidzCalculator->calculateJuzNilaiAkhir($tasmi, $munaqosyah, $pengaturan);

                        TahfidzRaportJuz::query()->updateOrCreate(
                            [
                                'tahfidz_raport_id' => $tahfidzRaport->id,
                                'juz_ke' => $juzKe,
                            ],
                            [
                                'urutan' => $jIdx + 1,
                                'nilai_tasmi' => $tasmi,
                                'nilai_munaqosyah' => $munaqosyah,
                                'nilai_akhir_juz' => $nilaiAkhirJuz,
                                'penguji_id' => $penguji->id,
                                'penguji_nama_snapshot' => $penguji->nama_lengkap,
                                'tanggal_ujian' => $semMeta['exam_date'],
                                'is_remedial' => $nilaiAkhirJuz !== null && $nilaiAkhirJuz < (float) $mustawa->kkm_default,
                                'catatan' => 'Lulus ujian tasmi & munaqosyah Juz '.$juzKe,
                                'updated_by' => $penguji->id,
                            ]
                        );
                    }
                }

                // Kehadiran bulanan selaras dengan sesi absensi
                foreach ($semMeta['months'] as $mInfo) {
                    $tahun = $mInfo['tahun'];
                    $bulan = $mInfo['bulan'];
                    $stat = $absensiSummary[$santri->id][$tahun][$bulan] ?? ['total' => 2];

                    $totalSesi = (int) ($stat['total'] ?? 2);
                    $sakit = (int) ($stat['sakit'] ?? 0);
                    $izin = (int) ($stat['izin'] ?? 0);
                    $alpa = (int) ($stat['alpa'] ?? 0);
                    $terlambat = (int) ($stat['terlambat'] ?? 0);
                    $hadir = max(0, $totalSesi - ($sakit + $izin + $alpa));

                    $ratio = $totalSesi > 0 ? ($hadir / $totalSesi) : 1.0;
                    $predikatKehadiran = match (true) {
                        $ratio >= 0.90 && $alpa === 0 => PredikatKehadiranHalaqah::A->value,
                        $ratio >= 0.75 => PredikatKehadiranHalaqah::B->value,
                        default => PredikatKehadiranHalaqah::C->value,
                    };

                    TahfidzRaportKehadiran::query()->updateOrCreate(
                        [
                            'tahfidz_raport_id' => $tahfidzRaport->id,
                            'tahun' => $tahun,
                            'bulan' => $bulan,
                        ],
                        [
                            'total_sesi' => $totalSesi,
                            'jumlah_hadir' => $hadir,
                            'jumlah_sakit' => $sakit,
                            'jumlah_izin' => $izin,
                            'jumlah_alpa' => $alpa,
                            'jumlah_terlambat' => $terlambat,
                            'sumber_data' => 'sync_absensi',
                            'predikat' => $predikatKehadiran,
                            'catatan' => $sakit + $izin > 0 ? 'Ada izin/sakit tercatat.' : 'Hadir penuh seluruh sesi.',
                            'updated_by' => $halaqah->muhaffizh_id ?? $adminId,
                        ]
                    );
                }

                // Sinkronkan agregat setoran & hitung rata-rata akhir raport tahfidz
                $tahfidzWorkspace->syncSetoranAggregates($semester->id, $santri->id, $adminId);
                $tahfidzRaport->refresh();
                $tahfidzCalculator->recalculateRaport($tahfidzRaport, $pengaturan, $adminId);

                // Sertifikat PTM / PAM pada akhir semester Genap (sem_2) & Ganjil/Genap TA berikutnya
                if ($mustawa->tipe === 'tahfizh' && isset($juzInfo['sertifikat_jenis'])) {
                    $jenisSertifikat = $juzInfo['sertifikat_jenis'];
                    $noBulan = Carbon::parse($semMeta['exam_date'])->format('m/Y');
                    $tahunUjian = Carbon::parse($semMeta['exam_date'])->format('Y');
                    $noSertifikat = sprintf('%03d/%s/THF/%s', $sertifikatCounter++, $jenisSertifikat, $tahunUjian);

                    $sertifikat = TahfidzSertifikat::query()->updateOrCreate(
                        [
                            'santri_id' => $santri->id,
                            'semester_id' => $semester->id,
                            'jenis_ujian' => $jenisSertifikat,
                        ],
                        [
                            'mustawa_id' => $mustawa->id,
                            'paket_juz' => implode(', ', $juzInfo['juz_uji']),
                            'no_sertifikat' => $noSertifikat,
                            'no_bulan_keluar' => $noBulan,
                            'tanggal_sertifikat' => $semMeta['exam_date'],
                            'status' => $semKey === 'sem_4' && ($sIdx % 3 === 2)
                                ? StatusSertifikatTahfidz::Draft->value
                                : StatusSertifikatTahfidz::Terbit->value,
                            'catatan' => 'Sertifikat kelulusan '.$jenisSertifikat.' '.$mustawa->nama,
                            'updated_by' => $users['pjTahfidz']->id,
                        ]
                    );

                    foreach ($juzInfo['juz_uji'] as $jIdx => $juzKe) {
                        TahfidzSertifikatJuz::query()->updateOrCreate(
                            [
                                'tahfidz_sertifikat_id' => $sertifikat->id,
                                'juz_ke' => $juzKe,
                            ],
                            [
                                'urutan' => $jIdx + 1,
                                'nilai_tasmi' => min(97.0, round((float) $cfg['base_score'] + 1.2, 2)),
                                'nilai_munaqosyah' => min(96.0, round((float) $cfg['base_score'] + 0.8, 2)),
                                'penguji_id' => $users['pjTahfidz']->id,
                                'penguji_nama_snapshot' => $users['pjTahfidz']->nama_lengkap,
                                'tanggal_ujian' => $semMeta['exam_date'],
                            ]
                        );
                    }

                    $tahfidzCalculator->recalculateSertifikat($sertifikat->fresh(['juzs']), $pengaturan, $users['pjTahfidz']->id);
                }
            }
        }
    }

    /**
     * Daftar lengkap 15 santri dummy lintas kohort beserta progres 4 semester.
     *
     * @return list<array<string, mixed>>
     */
    protected function santriDefinitions(): array
    {
        return [
            // Kohort A: 7A Ikhwan (24/25) -> 8A Ikhwan (25/26), 1 santri tinggal kelas di 7A
            $this->buildSantriConfig('2407001', '0114070001', 'Rayyan Al-Fatih', 'Purwakarta', '2011-03-14', 'L', 'wustha', 8, 'aktif', 'ta2425_7a_l', 1, 'naik_kelas', 'ta2526_8a_l', 1, 'ta2425_abu_bakar', 'ta2526_abu_bakar', 'SDIT Al-Manar Purwakarta', 'Jl. Veteran No. 18 Purwakarta', 'Hendra Wijaya', 'Wiraswasta', 'Siti Aminah', 86.0, [
                'sem_1' => 'M1', 'sem_2' => 'M1', 'sem_3' => 'M2', 'sem_4' => 'M2',
            ], [
                'sem_1' => ['awal' => 0.0, 'akhir' => 0.0, 'rincian' => 'Tahsin Jilid 3', 'current_juz' => 30, 'current_page' => 8, 'juz_uji' => [], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 0.0, 'akhir' => 1.0, 'rincian' => 'Juz 30 (Lulus Tahsin)', 'current_juz' => 30, 'current_page' => 20, 'juz_uji' => [], 'rekomendasi_naik' => true],
                'sem_3' => ['awal' => 1.0, 'akhir' => 2.0, 'rincian' => 'Juz 30, 29', 'current_juz' => 29, 'current_page' => 20, 'juz_uji' => [30, 29], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 2.0, 'akhir' => 4.0, 'rincian' => 'Juz 30, 29, 28, 1', 'current_juz' => 1, 'current_page' => 20, 'juz_uji' => [28, 1], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PTM'],
            ]),
            $this->buildSantriConfig('2407002', '0114070002', 'Naufal Azka Ramadhan', 'Bandung', '2011-05-22', 'L', 'wustha', 8, 'aktif', 'ta2425_7a_l', 2, 'naik_kelas', 'ta2526_8a_l', 2, 'ta2425_abu_bakar', 'ta2526_abu_bakar', 'SDN 1 Nagri Kidul', 'Perum Bukit Panorama Blok B4', 'Dedi Kusuma', 'Karyawan Swasta', 'Rina Marlina', 82.5, [
                'sem_1' => 'M1', 'sem_2' => 'M1', 'sem_3' => 'M2', 'sem_4' => 'M2',
            ], [
                'sem_1' => ['awal' => 0.0, 'akhir' => 0.0, 'rincian' => 'Tahsin Jilid 2', 'current_juz' => 30, 'current_page' => 5, 'juz_uji' => [], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 0.0, 'akhir' => 0.5, 'rincian' => 'Tahsin Tamhid & Juz 30', 'current_juz' => 30, 'current_page' => 12, 'juz_uji' => [], 'rekomendasi_naik' => true],
                'sem_3' => ['awal' => 0.5, 'akhir' => 1.5, 'rincian' => 'Juz 30, Juz 29 (10 hal)', 'current_juz' => 29, 'current_page' => 10, 'juz_uji' => [30], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 1.5, 'akhir' => 3.0, 'rincian' => 'Juz 30, 29, 28', 'current_juz' => 28, 'current_page' => 20, 'juz_uji' => [29, 28], 'rekomendasi_naik' => false],
            ]),
            $this->buildSantriConfig('2407003', '0114070003', 'Salman Al-Baihaqi', 'Karawang', '2011-01-09', 'L', 'wustha', 8, 'aktif', 'ta2425_7a_l', 3, 'naik_kelas', 'ta2526_8a_l', 3, 'ta2425_abu_bakar', 'ta2526_abu_bakar', 'MI Al-Hidayah Karawang', 'Jl. Ahmad Yani No. 45 Karawang', 'Taufik Hidayat', 'Guru', 'Nurul Hayati', 79.0, [
                'sem_1' => 'M1', 'sem_2' => 'M1', 'sem_3' => 'M2', 'sem_4' => 'M2',
            ], [
                'sem_1' => ['awal' => 0.0, 'akhir' => 0.0, 'rincian' => 'Tahsin Jilid 1', 'current_juz' => 30, 'current_page' => 4, 'juz_uji' => [], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 0.0, 'akhir' => 0.5, 'rincian' => 'Tahsin Lanjutan', 'current_juz' => 30, 'current_page' => 10, 'juz_uji' => [], 'rekomendasi_naik' => true],
                'sem_3' => ['awal' => 0.5, 'akhir' => 1.0, 'rincian' => 'Juz 30', 'current_juz' => 30, 'current_page' => 20, 'juz_uji' => [30], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 1.0, 'akhir' => 2.0, 'rincian' => 'Juz 30, 29', 'current_juz' => 29, 'current_page' => 20, 'juz_uji' => [29], 'rekomendasi_naik' => false],
            ]),
            $this->buildSantriConfig('2407004', '0114070004', 'Daffa Pratama Putra', 'Subang', '2011-08-19', 'L', 'wustha', 7, 'aktif', 'ta2425_7a_l', 4, 'tinggal_kelas', 'ta2526_7a_l', 1, 'ta2425_abu_bakar', 'ta2526_abu_bakar', 'SDN 2 Subang', 'Jl. Otista Subang No. 72', 'Bambang Suryadi', 'Pedagang', 'Dewi Sartika', 71.0, [
                'sem_1' => 'M1', 'sem_2' => 'M1', 'sem_3' => 'M1', 'sem_4' => 'M2',
            ], [
                'sem_1' => ['awal' => 0.0, 'akhir' => 0.0, 'rincian' => 'Tahsin Dasar', 'current_juz' => 30, 'current_page' => 3, 'juz_uji' => [], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 0.0, 'akhir' => 0.0, 'rincian' => 'Tahsin Jilid 2 (Pembinaan)', 'current_juz' => 30, 'current_page' => 6, 'juz_uji' => [], 'rekomendasi_naik' => false],
                'sem_3' => ['awal' => 0.0, 'akhir' => 0.5, 'rincian' => 'Tahsin Tamhid', 'current_juz' => 30, 'current_page' => 11, 'juz_uji' => [], 'rekomendasi_naik' => true],
                'sem_4' => ['awal' => 0.5, 'akhir' => 1.0, 'rincian' => 'Juz 30', 'current_juz' => 30, 'current_page' => 20, 'juz_uji' => [30], 'rekomendasi_naik' => false],
            ]),

            // Kohort B: 7A Akhwat (24/25) -> 8A Akhwat (25/26)
            $this->buildSantriConfig('2407101', '0114071001', 'Aisyah Humaira Zahra', 'Purwakarta', '2011-04-11', 'P', 'wustha', 8, 'aktif', 'ta2425_7a_p', 1, 'naik_kelas', 'ta2526_8a_p', 1, 'ta2425_khadijah', 'ta2526_khadijah', 'SDIT Cendekia Purwakarta', 'Jl. Basuki Rahmat No. 12', 'Ahmad Ridwan', 'Dosen', 'Fatimah Az-Zahra', 89.0, [
                'sem_1' => 'M2', 'sem_2' => 'M2', 'sem_3' => 'M3', 'sem_4' => 'M3',
            ], [
                'sem_1' => ['awal' => 3.0, 'akhir' => 5.0, 'rincian' => 'Juz 30, 29, 28, 1, 2', 'current_juz' => 2, 'current_page' => 20, 'juz_uji' => [1, 2], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 5.0, 'akhir' => 6.0, 'rincian' => 'Juz 30, 29, 28, 1–3', 'current_juz' => 3, 'current_page' => 20, 'juz_uji' => [3], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PTM'],
                'sem_3' => ['awal' => 6.0, 'akhir' => 8.0, 'rincian' => 'Juz 30–28, 1–5', 'current_juz' => 5, 'current_page' => 20, 'juz_uji' => [4, 5], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 8.0, 'akhir' => 10.0, 'rincian' => 'Juz 30–28, 1–7', 'current_juz' => 7, 'current_page' => 20, 'juz_uji' => [6, 7], 'rekomendasi_naik' => false, 'sertifikat_jenis' => 'PAM'],
            ]),
            $this->buildSantriConfig('2407102', '0114071002', 'Nabila Khairunnisa', 'Bekasi', '2011-06-30', 'P', 'wustha', 8, 'aktif', 'ta2425_7a_p', 2, 'naik_kelas', 'ta2526_8a_p', 2, 'ta2425_khadijah', 'ta2526_khadijah', 'SDIT Thariq Bin Ziyad', 'Grand Wisata Bekasi Timur', 'Faisal Rahman', 'Insinyur', 'Amina Putri', 84.5, [
                'sem_1' => 'M2', 'sem_2' => 'M2', 'sem_3' => 'M3', 'sem_4' => 'M3',
            ], [
                'sem_1' => ['awal' => 2.0, 'akhir' => 3.5, 'rincian' => 'Juz 30, 29, 28', 'current_juz' => 1, 'current_page' => 10, 'juz_uji' => [28], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 3.5, 'akhir' => 6.0, 'rincian' => 'Juz 30–28, 1–3', 'current_juz' => 3, 'current_page' => 20, 'juz_uji' => [1, 2, 3], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PTM'],
                'sem_3' => ['awal' => 6.0, 'akhir' => 7.5, 'rincian' => 'Juz 30–28, 1–4', 'current_juz' => 5, 'current_page' => 10, 'juz_uji' => [4], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 7.5, 'akhir' => 9.0, 'rincian' => 'Juz 30–28, 1–6', 'current_juz' => 6, 'current_page' => 20, 'juz_uji' => [5, 6], 'rekomendasi_naik' => false],
            ]),
            $this->buildSantriConfig('2407103', '0114071003', 'Hafshah Muthmainnah', 'Bogor', '2011-09-05', 'P', 'wustha', 8, 'aktif', 'ta2425_7a_p', 3, 'naik_kelas', 'ta2526_8a_p', 3, 'ta2425_khadijah', 'ta2526_khadijah', 'MI Darul Ulum Bogor', 'Jl. Pajajaran Bogor No. 89', 'Lukman Hakim', 'Pegawai Negeri', 'Siti Rahmah', 81.0, [
                'sem_1' => 'M2', 'sem_2' => 'M2', 'sem_3' => 'M3', 'sem_4' => 'M3',
            ], [
                'sem_1' => ['awal' => 2.0, 'akhir' => 3.0, 'rincian' => 'Juz 30, 29, 28', 'current_juz' => 28, 'current_page' => 20, 'juz_uji' => [29, 28], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 3.0, 'akhir' => 5.0, 'rincian' => 'Juz 30–28, 1–2', 'current_juz' => 2, 'current_page' => 20, 'juz_uji' => [1, 2], 'rekomendasi_naik' => false],
                'sem_3' => ['awal' => 5.0, 'akhir' => 7.0, 'rincian' => 'Juz 30–28, 1–4', 'current_juz' => 4, 'current_page' => 20, 'juz_uji' => [3, 4], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 7.0, 'akhir' => 8.5, 'rincian' => 'Juz 30–28, 1–5', 'current_juz' => 6, 'current_page' => 10, 'juz_uji' => [5], 'rekomendasi_naik' => false],
            ]),
            $this->buildSantriConfig('2407104', '0114071004', 'Zahira Putri Salsabila', 'Cirebon', '2011-12-03', 'P', 'wustha', 8, 'aktif', 'ta2425_7a_p', 4, 'naik_kelas', 'ta2526_8a_p', 4, 'ta2425_khadijah', 'ta2526_khadijah', 'SDIT Ash-Shiddiq Cirebon', 'Jl. Siliwangi No. 31 Cirebon', 'Wahyu Hidayat', 'Wiraswasta', 'Lina Marliana', 78.5, [
                'sem_1' => 'M2', 'sem_2' => 'M2', 'sem_3' => 'M3', 'sem_4' => 'M3',
            ], [
                'sem_1' => ['awal' => 1.0, 'akhir' => 2.5, 'rincian' => 'Juz 30, 29', 'current_juz' => 28, 'current_page' => 10, 'juz_uji' => [29], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 2.5, 'akhir' => 4.0, 'rincian' => 'Juz 30–28, 1', 'current_juz' => 1, 'current_page' => 20, 'juz_uji' => [28, 1], 'rekomendasi_naik' => false],
                'sem_3' => ['awal' => 4.0, 'akhir' => 6.0, 'rincian' => 'Juz 30–28, 1–3', 'current_juz' => 3, 'current_page' => 20, 'juz_uji' => [2, 3], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PTM'],
                'sem_4' => ['awal' => 6.0, 'akhir' => 7.5, 'rincian' => 'Juz 30–28, 1–4', 'current_juz' => 5, 'current_page' => 10, 'juz_uji' => [4], 'rekomendasi_naik' => false],
            ]),

            // Kohort C: 10A Ikhwan (24/25) -> 11B Ikhwan (25/26)
            $this->buildSantriConfig('2410001', '0084100001', 'Fathi Abdurrahman', 'Jakarta', '2008-02-18', 'L', 'ulya', 11, 'aktif', 'ta2425_10a_l', 1, 'naik_kelas', 'ta2526_11b_l', 1, 'ta2425_umar', 'ta2526_umar', 'SMPIT Insan Kamil Jakarta', 'Jl. Tebet Barat Dalam No. 5', 'Rizki Ramadhan', 'Arsitek', 'Yulianti', 90.0, [
                'sem_1' => 'M3', 'sem_2' => 'M3', 'sem_3' => 'M4', 'sem_4' => 'M4',
            ], [
                'sem_1' => ['awal' => 9.0, 'akhir' => 11.0, 'rincian' => 'Juz 30–26, 1–6', 'current_juz' => 6, 'current_page' => 20, 'juz_uji' => [5, 6], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 11.0, 'akhir' => 13.0, 'rincian' => 'Juz 30–26, 1–8', 'current_juz' => 8, 'current_page' => 20, 'juz_uji' => [7, 8], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PTM'],
                'sem_3' => ['awal' => 13.0, 'akhir' => 15.0, 'rincian' => 'Juz 30–26, 1–10', 'current_juz' => 10, 'current_page' => 20, 'juz_uji' => [9, 10], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 15.0, 'akhir' => 18.0, 'rincian' => 'Juz 30–26, 1–13', 'current_juz' => 13, 'current_page' => 20, 'juz_uji' => [11, 12, 13], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PAM'],
            ]),
            $this->buildSantriConfig('2410002', '0084100002', 'Kareem Malik Ibrahim', 'Depok', '2008-07-24', 'L', 'ulya', 11, 'aktif', 'ta2425_10a_l', 2, 'naik_kelas', 'ta2526_11b_l', 2, 'ta2425_umar', 'ta2526_umar', 'MTs Al-Hamidiyah Depok', 'Jl. Margonda Raya Depok', 'Hadi Santoso', 'Dokter', 'Nadia Kusuma', 86.5, [
                'sem_1' => 'M3', 'sem_2' => 'M3', 'sem_3' => 'M4', 'sem_4' => 'M4',
            ], [
                'sem_1' => ['awal' => 8.0, 'akhir' => 10.0, 'rincian' => 'Juz 30–28, 1–7', 'current_juz' => 7, 'current_page' => 20, 'juz_uji' => [6, 7], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 10.0, 'akhir' => 12.0, 'rincian' => 'Juz 30–28, 1–9', 'current_juz' => 9, 'current_page' => 20, 'juz_uji' => [8, 9], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PTM'],
                'sem_3' => ['awal' => 12.0, 'akhir' => 14.0, 'rincian' => 'Juz 30–28, 1–11', 'current_juz' => 11, 'current_page' => 20, 'juz_uji' => [10, 11], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 14.0, 'akhir' => 16.0, 'rincian' => 'Juz 30–28, 1–13', 'current_juz' => 13, 'current_page' => 20, 'juz_uji' => [12, 13], 'rekomendasi_naik' => false],
            ]),
            $this->buildSantriConfig('2410003', '0084100003', 'Haritsah Al-Mubarok', 'Purwakarta', '2008-10-08', 'L', 'ulya', 11, 'aktif', 'ta2425_10a_l', 3, 'naik_kelas', 'ta2526_11b_l', 3, 'ta2425_umar', 'ta2526_umar', 'MTs Negeri 1 Purwakarta', 'Jl. Jend. Sudirman Purwakarta', 'Syahrul Gunawan', 'ASN', 'Farida Hanum', 83.0, [
                'sem_1' => 'M3', 'sem_2' => 'M3', 'sem_3' => 'M4', 'sem_4' => 'M4',
            ], [
                'sem_1' => ['awal' => 7.0, 'akhir' => 9.0, 'rincian' => 'Juz 30–28, 1–6', 'current_juz' => 6, 'current_page' => 20, 'juz_uji' => [5, 6], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 9.0, 'akhir' => 11.0, 'rincian' => 'Juz 30–28, 1–8', 'current_juz' => 8, 'current_page' => 20, 'juz_uji' => [7, 8], 'rekomendasi_naik' => false],
                'sem_3' => ['awal' => 11.0, 'akhir' => 13.0, 'rincian' => 'Juz 30–28, 1–10', 'current_juz' => 10, 'current_page' => 20, 'juz_uji' => [9, 10], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PTM'],
                'sem_4' => ['awal' => 13.0, 'akhir' => 15.0, 'rincian' => 'Juz 30–28, 1–12', 'current_juz' => 12, 'current_page' => 20, 'juz_uji' => [11, 12], 'rekomendasi_naik' => false],
            ]),
            $this->buildSantriConfig('2410004', '0084100004', 'Zuhair Ramadhan', 'Tangerang', '2008-11-27', 'L', 'ulya', 11, 'aktif', 'ta2425_10a_l', 4, 'naik_kelas', 'ta2526_11b_l', 4, 'ta2425_umar', 'ta2526_umar', 'SMPIT Cordova Tangerang', 'BSD City Sektor XIV', 'Imam Baihaqi', 'Pengusaha', 'Sri Wahyuni', 80.5, [
                'sem_1' => 'M3', 'sem_2' => 'M3', 'sem_3' => 'M4', 'sem_4' => 'M4',
            ], [
                'sem_1' => ['awal' => 7.0, 'akhir' => 8.0, 'rincian' => 'Juz 30–28, 1–5', 'current_juz' => 5, 'current_page' => 20, 'juz_uji' => [5], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 8.0, 'akhir' => 10.0, 'rincian' => 'Juz 30–28, 1–7', 'current_juz' => 7, 'current_page' => 20, 'juz_uji' => [6, 7], 'rekomendasi_naik' => false],
                'sem_3' => ['awal' => 10.0, 'akhir' => 12.0, 'rincian' => 'Juz 30–28, 1–9', 'current_juz' => 9, 'current_page' => 20, 'juz_uji' => [8, 9], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 12.0, 'akhir' => 14.0, 'rincian' => 'Juz 30–28, 1–11', 'current_juz' => 11, 'current_page' => 20, 'juz_uji' => [10, 11], 'rekomendasi_naik' => false],
            ]),

            // Kohort D: 9A Akhwat (24/25) -> 2 naik ke 10A Akhwat (25/26), 1 lulus di akhir 24/25
            $this->buildSantriConfig('2409101', '0094091001', 'Maryam Azzahra', 'Purwakarta', '2009-05-15', 'P', 'ulya', 10, 'aktif', 'ta2425_9a_p', 1, 'naik_kelas', 'ta2526_10a_p', 1, 'ta2425_khadijah', 'ta2526_khadijah', 'SDIT Bina Insani', 'Jl. RE Martadinata Purwakarta', 'Agus Salim', 'Guru', 'Khodijah', 88.0, [
                'sem_1' => 'M2', 'sem_2' => 'M2', 'sem_3' => 'M3', 'sem_4' => 'M3',
            ], [
                'sem_1' => ['awal' => 4.0, 'akhir' => 5.5, 'rincian' => 'Juz 30–28, 1–2', 'current_juz' => 3, 'current_page' => 10, 'juz_uji' => [1, 2], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 5.5, 'akhir' => 7.0, 'rincian' => 'Juz 30–28, 1–4', 'current_juz' => 4, 'current_page' => 20, 'juz_uji' => [3, 4], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PTM'],
                'sem_3' => ['awal' => 7.0, 'akhir' => 9.0, 'rincian' => 'Juz 30–28, 1–6', 'current_juz' => 6, 'current_page' => 20, 'juz_uji' => [5, 6], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 9.0, 'akhir' => 11.0, 'rincian' => 'Juz 30–28, 1–8', 'current_juz' => 8, 'current_page' => 20, 'juz_uji' => [7, 8], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PAM'],
            ]),
            $this->buildSantriConfig('2409102', '0094091002', 'Ruqayyah Al-Husna', 'Cimahi', '2009-08-02', 'P', 'ulya', 10, 'aktif', 'ta2425_9a_p', 2, 'naik_kelas', 'ta2526_10a_p', 2, 'ta2425_khadijah', 'ta2526_khadijah', 'SDIT Al-Ikhlas Cimahi', 'Jl. Amir Mahmud Cimahi', 'Ilham Akbar', 'Karyawan BUMN', 'Rahmawati', 84.0, [
                'sem_1' => 'M2', 'sem_2' => 'M2', 'sem_3' => 'M3', 'sem_4' => 'M3',
            ], [
                'sem_1' => ['awal' => 3.0, 'akhir' => 4.5, 'rincian' => 'Juz 30–28, 1', 'current_juz' => 2, 'current_page' => 10, 'juz_uji' => [28, 1], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 4.5, 'akhir' => 6.0, 'rincian' => 'Juz 30–28, 1–3', 'current_juz' => 3, 'current_page' => 20, 'juz_uji' => [2, 3], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PTM'],
                'sem_3' => ['awal' => 6.0, 'akhir' => 8.0, 'rincian' => 'Juz 30–28, 1–5', 'current_juz' => 5, 'current_page' => 20, 'juz_uji' => [4, 5], 'rekomendasi_naik' => false],
                'sem_4' => ['awal' => 8.0, 'akhir' => 9.5, 'rincian' => 'Juz 30–28, 1–6', 'current_juz' => 7, 'current_page' => 10, 'juz_uji' => [6], 'rekomendasi_naik' => false],
            ]),
            $this->buildSantriConfig('2409103', '0094091003', 'Ummu Kulsum', 'Garut', '2009-01-21', 'P', 'wustha', 9, 'lulus', 'ta2425_9a_p', 3, 'lulus', null, null, 'ta2425_khadijah', null, 'MI Persis Garut', 'Jl. Pembangunan Garut No. 40', 'Ujang Mulyana', 'Wiraswasta', 'Sumiati', 85.0, [
                'sem_1' => 'M2', 'sem_2' => 'M2',
            ], [
                'sem_1' => ['awal' => 4.0, 'akhir' => 5.0, 'rincian' => 'Juz 30–28, 1–2', 'current_juz' => 2, 'current_page' => 20, 'juz_uji' => [1, 2], 'rekomendasi_naik' => false],
                'sem_2' => ['awal' => 5.0, 'akhir' => 6.0, 'rincian' => 'Juz 30–28, 1–3 (Lulus Wustha)', 'current_juz' => 3, 'current_page' => 20, 'juz_uji' => [3], 'rekomendasi_naik' => true, 'sertifikat_jenis' => 'PTM'],
            ]),
        ];
    }

    /**
     * Susun konfigurasi profil santri agar seragam dan ringkas.
     *
     * @param  array<string, string>  $mustawaBySem
     * @param  array<string, array<string, mixed>>  $juzRangeBySem
     * @return array<string, mixed>
     */
    protected function buildSantriConfig(
        string $nis,
        string $nisn,
        string $namaLengkap,
        string $tempatLahir,
        string $tanggalLahir,
        string $jenisKelamin,
        string $jenjangAktif,
        int $tingkatKelasAktif,
        string $statusSantri,
        string $kelas2425,
        int $urut2425,
        string $statusKelas2425,
        ?string $kelas2526,
        ?int $urut2526,
        string $halaqah2425,
        ?string $halaqah2526,
        string $pendidikanSebelumnya,
        string $alamat,
        string $namaAyah,
        string $profesiAyah,
        string $namaIbu,
        float $baseScore,
        array $mustawaBySem,
        array $juzRangeBySem,
    ): array {
        return [
            'nis' => $nis,
            'nisn' => $nisn,
            'nama_lengkap' => $namaLengkap,
            'tempat_lahir' => $tempatLahir,
            'tanggal_lahir' => $tanggalLahir,
            'jenis_kelamin' => $jenisKelamin,
            'jenjang_aktif' => $jenjangAktif,
            'tingkat_kelas_aktif' => $tingkatKelasAktif,
            'status_santri' => $statusSantri,
            'kelas_2425' => $kelas2425,
            'urut_2425' => $urut2425,
            'status_kelas_2425' => $statusKelas2425,
            'kelas_2526' => $kelas2526,
            'urut_2526' => $urut2526,
            'halaqah_2425' => $halaqah2425,
            'halaqah_2526' => $halaqah2526,
            'pendidikan_sebelumnya' => $pendidikanSebelumnya,
            'alamat' => $alamat,
            'nama_ayah' => $namaAyah,
            'profesi_ayah' => $profesiAyah,
            'nama_ibu' => $namaIbu,
            'base_score' => $baseScore,
            'mustawa_by_sem' => $mustawaBySem,
            'juz_range_by_sem' => $juzRangeBySem,
            'catatan_profil' => $statusSantri === 'lulus'
                ? 'Alumni Wustha TA 2024/2025 dengan hafalan 6 juz mutqin.'
                : 'Progres tahfidz dan adab halaqah konsisten sepanjang 4 semester.',
        ];
    }

    /**
     * Tentukan predikat minat belajar berbasis nilai rata-rata mapel.
     */
    protected function predikatMinatFromScore(float $score): string
    {
        return match (true) {
            $score >= 85 => 'A',
            $score >= 74 => 'B',
            $score >= 65 => 'C',
            default => 'D',
        };
    }

    /**
     * Hasilkan catatan wali kelas realistis sesuai semester dan capaian nilai.
     */
    protected function catatanAkademik(string $nama, int $semesterKe, float $baseScore): string
    {
        if ($baseScore >= 85) {
            return "Ananda {$nama} menunjukkan kedisiplinan belajar dan capaian akademik yang sangat baik pada semester ke-{$semesterKe}. Pertahankan semangat thalabul ilmi.";
        }

        if ($baseScore >= 76) {
            return "Ananda {$nama} mengikuti pembelajaran semester ke-{$semesterKe} dengan baik. Tingkatkan ketelitian dan murajaah materi pokok di asrama.";
        }

        return "Ananda {$nama} perlu pendampingan lebih intensif pada mata pelajaran inti agar ketuntasan belajar di semester berikutnya lebih optimal.";
    }
}
