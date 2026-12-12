<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\MataPelajaran;
use App\Models\PengaturanLembaga;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KurikulumAwalSeeder extends Seeder
{
    /**
     * Seed pengaturan lembaga, user awal (Super Admin, Mudir, Wali Kelas), periode aktif, dan rombel 12 Ulya.
     */
    public function run(): void
    {
        $hashedPassword = Hash::make((string) env('SEED_DEFAULT_PASSWORD', 'password'));

        User::query()->updateOrCreate(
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
            ['niy' => 'MDR-001'],
            [
                'username' => 'mudir',
                'password' => $hashedPassword,
                'nama_lengkap' => 'Abdurrahman Dihya R, S.T.',
                'jabatan' => 'mudir',
                'role' => 'mudir',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        $waliKelas = User::query()->updateOrCreate(
            ['niy' => 'UST-001'],
            [
                'username' => 'alvy',
                'password' => $hashedPassword,
                'nama_lengkap' => 'Alvy Rizqy Pramata, A.Md.',
                'jabatan' => 'wali_kelas',
                'role' => 'wali_kelas',
                'is_pengajar' => true,
                'is_active' => true,
            ]
        );

        PengaturanLembaga::query()->updateOrCreate(
            ['nama_mahad' => 'Mafatih Purwakarta'],
            [
                'kota' => 'Purwakarta',
                'mudir_aktif_id' => $mudir->id,
                'bobot_uh_default' => 40,
                'bobot_pts_default' => 30,
                'bobot_pas_default' => 30,
            ]
        );

        $tahunAjaran = TahunAjaran::query()->updateOrCreate(
            ['nama' => '2025 - 2026'],
            [
                'tahun_mulai' => 2025,
                'tahun_selesai' => 2026,
                'is_active' => true,
            ]
        );

        $semester = Semester::query()->updateOrCreate(
            ['tahun_ajaran_id' => $tahunAjaran->id, 'kode_angka' => 1],
            [
                'nama' => 'Ganjil',
                'titimangsa_raport' => '2025-12-21',
                'kota_titimangsa' => 'Purwakarta',
                'mudir_nama_snapshot' => $mudir->nama_lengkap,
                'is_active' => true,
                'is_locked' => false,
            ]
        );

        $kelas = Kelas::query()->updateOrCreate(
            ['tahun_ajaran_id' => $tahunAjaran->id, 'nama_kelas' => '12 Ulya'],
            [
                'jenjang' => 'ulya',
                'tingkat_kelas' => 12,
                'jenis_kelamin' => 'L',
                'wali_kelas_id' => $waliKelas->id,
                'kkm_default' => 60.00,
            ]
        );

        $mapels = MataPelajaran::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN kategori = 'pokok' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get();

        $urutanPokok = 1;
        $urutanTambahan = 1;
        foreach ($mapels as $mapel) {
            $urutan = $mapel->kategori === 'pokok' ? $urutanPokok++ : $urutanTambahan++;
            KelasMataPelajaran::query()->updateOrCreate(
                [
                    'kelas_id' => $kelas->id,
                    'semester_id' => $semester->id,
                    'mata_pelajaran_id' => $mapel->id,
                ],
                [
                    'kkm' => $kelas->kkm_default,
                    'bobot_uh' => 40,
                    'bobot_pts' => 30,
                    'bobot_pas' => 30,
                    'urutan' => $urutan,
                    'status_input' => 'belum_mulai',
                ]
            );
        }
    }
}
