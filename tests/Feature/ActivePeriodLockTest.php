<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\MataPelajaran;
use App\Models\PesantrenAbsensiKegiatan;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ActivePeriodLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_operational_and_setup_pages_ignore_inactive_semester_and_tahun_ajaran_overrides(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $activeSemester = Semester::with('tahunAjaran')->where('is_active', true)->firstOrFail();

        $inactiveTa = TahunAjaran::create([
            'tahun_mulai' => $activeSemester->tahunAjaran->tahun_mulai - 1,
            'tahun_selesai' => $activeSemester->tahunAjaran->tahun_selesai - 1,
            'nama' => ($activeSemester->tahunAjaran->tahun_mulai - 1).' - '.($activeSemester->tahunAjaran->tahun_selesai - 1),
            'is_active' => false,
        ]);

        $inactiveSemester = Semester::create([
            'tahun_ajaran_id' => $inactiveTa->id,
            'nama' => 'Genap',
            'kode_angka' => 2,
            'is_active' => false,
            'is_locked' => false,
            'kota_titimangsa' => 'Purwakarta',
        ]);

        $periodLockedUrls = [
            "/kbm/jurnal?semester_id={$inactiveSemester->id}",
            "/kbm/rekap?semester_id={$inactiveSemester->id}",
            "/rapor/nilai?semester_id={$inactiveSemester->id}",
            "/rapor/cetak?semester_id={$inactiveSemester->id}",
            "/kesehatan?semester_id={$inactiveSemester->id}",
            "/pelanggaran?semester_id={$inactiveSemester->id}",
            "/absensi-harian?semester_id={$inactiveSemester->id}",
            "/tahfidz/setoran?semester_id={$inactiveSemester->id}",
            "/tahfidz/penilaian?semester_id={$inactiveSemester->id}",
            "/tahfidz/sertifikasi?semester_id={$inactiveSemester->id}",
            "/tahfidz/cetak?semester_id={$inactiveSemester->id}",
            "/kurikulum?semester_id={$inactiveSemester->id}",
        ];

        foreach ($periodLockedUrls as $url) {
            $this->actingAs($admin, 'web')
                ->get($url)
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->where('selectedSemester.id', $activeSemester->id)
                );
        }

        $this->actingAs($admin, 'web')
            ->get("/manajemen-kelas?tahun_ajaran_id={$inactiveTa->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('selectedTa.id', $activeSemester->tahun_ajaran_id)
                ->where('selectedTa.is_active', true)
            );

        $this->actingAs($admin, 'web')
            ->get("/rombel?tahun_ajaran_id={$inactiveTa->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('selectedTahunAjaranId', $activeSemester->tahun_ajaran_id)
            );

        $this->actingAs($admin, 'web')
            ->get("/tahfidz/halaqah?tahun_ajaran_id={$inactiveTa->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('selectedTahunAjaranId', $activeSemester->tahun_ajaran_id)
            );
    }

    public function test_mutations_for_inactive_semester_are_rejected_and_follow_admin_activation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $activeSemester = Semester::where('is_active', true)->firstOrFail();
        $activeTa = TahunAjaran::findOrFail($activeSemester->tahun_ajaran_id);

        $genapSemester = Semester::create([
            'tahun_ajaran_id' => $activeTa->id,
            'nama' => 'Genap',
            'kode_angka' => 2,
            'is_active' => false,
            'is_locked' => false,
            'kota_titimangsa' => 'Purwakarta',
        ]);

        $inactiveTa = TahunAjaran::create([
            'tahun_mulai' => $activeTa->tahun_mulai + 1,
            'tahun_selesai' => $activeTa->tahun_selesai + 1,
            'nama' => ($activeTa->tahun_mulai + 1).' - '.($activeTa->tahun_selesai + 1),
            'is_active' => false,
        ]);

        $santri = Santri::create([
            'nis' => '2699001',
            'nama_lengkap' => 'Santri Uji Lock Periode',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
            'status_santri' => 'aktif',
        ]);
        $kelas = Kelas::where('tahun_ajaran_id', $activeTa->id)->firstOrFail();
        $kegiatan = PesantrenAbsensiKegiatan::firstOrFail();
        $mapel = MataPelajaran::where('is_active', true)->firstOrFail();
        $mustawa = TahfidzMustawa::firstOrFail();

        $inactiveKm = KelasMataPelajaran::create([
            'kelas_id' => $kelas->id,
            'semester_id' => $genapSemester->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_pengampu_id' => $admin->id,
            'kkm' => 70,
            'bobot_uh' => 40,
            'bobot_pts' => 30,
            'bobot_pas' => 30,
            'urutan' => 99,
            'status_input' => 'belum_mulai',
        ]);

        $halaqah = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $activeTa->id,
            'mustawa_id' => $mustawa->id,
            'nama_halaqah' => 'Halaqah Uji Lock',
            'jenis_kelamin' => $santri->jenis_kelamin,
            'muhaffizh_id' => $admin->id,
            'is_active' => true,
        ]);
        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $activeTa->id,
            'halaqah_id' => $halaqah->id,
            'santri_id' => $santri->id,
            'is_active' => true,
        ]);

        // Attempt to write to non-active semester must fail validation
        $this->actingAs($admin, 'web')
            ->post('/kesehatan', [
                'semester_id' => $genapSemester->id,
                'santri_id' => $santri->id,
                'tanggal_mulai' => now()->toDateString(),
                'status_perawatan' => 'dirawat_uks',
                'keluhan_awal' => 'Demam',
            ])
            ->assertSessionHasErrors('semester_id');

        $this->actingAs($admin, 'web')
            ->post('/pelanggaran/kasus', [
                'semester_id' => $genapSemester->id,
                'santri_id' => $santri->id,
                'tanggal' => now()->toDateString(),
                'tingkat' => 'ringan',
                'poin' => 5,
                'uraian' => 'Pelanggaran uji periode',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('semester_id');

        $this->actingAs($admin, 'web')
            ->post('/absensi-harian', [
                'semester_id' => $genapSemester->id,
                'kelas_id' => $kelas->id,
                'kegiatan_id' => $kegiatan->id,
                'tanggal' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('semester_id');

        $this->actingAs($admin, 'web')
            ->post('/kbm/jurnal', [
                'kelas_mata_pelajaran_id' => $inactiveKm->id,
                'tanggal' => now()->toDateString(),
                'pertemuan_ke' => 1,
                'jam_ke_mulai' => 1,
                'jam_ke_selesai' => 2,
                'status_pertemuan' => 'terlaksana',
                'materi_diajarkan' => 'Materi tidak aktif',
            ])
            ->assertSessionHasErrors('semester_id');

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/setoran', [
                'semester_id' => $genapSemester->id,
                'halaqah_id' => $halaqah->id,
                'santri_id' => $santri->id,
                'tanggal_setor' => now()->toDateString(),
                'jenis_setoran' => 'ziyadah',
            ])
            ->assertSessionHasErrors('semester_id');

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/halaqah', [
                'tahun_ajaran_id' => $inactiveTa->id,
                'mustawa_id' => $mustawa->id,
                'nama_halaqah' => 'Halaqah TA Nonaktif',
                'jenis_kelamin' => 'L',
            ])
            ->assertSessionHasErrors('tahun_ajaran_id');

        // Admin activates Genap -> operational app automatically switches and locks to Genap
        $this->actingAs($admin, 'web')
            ->patch("/kurikulum/semester/{$genapSemester->id}/activate")
            ->assertRedirect();

        $this->actingAs($admin, 'web')
            ->get('/kbm/jurnal')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('selectedSemester.id', $genapSemester->id)
                ->where('selectedSemester.is_active', true)
            );

        // Old Ganjil semester is now inactive and blocked for writes
        $this->actingAs($admin, 'web')
            ->post('/pelanggaran/kasus', [
                'semester_id' => $activeSemester->id,
                'santri_id' => $santri->id,
                'tanggal' => now()->toDateString(),
                'tingkat' => 'ringan',
                'poin' => 5,
                'uraian' => 'Tertolak karena Ganjil sudah nonaktif',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('semester_id');

        // Writing to newly activated Genap succeeds
        $this->actingAs($admin, 'web')
            ->post('/pelanggaran/kasus', [
                'semester_id' => $genapSemester->id,
                'santri_id' => $santri->id,
                'tanggal' => now()->toDateString(),
                'tingkat' => 'ringan',
                'poin' => 5,
                'uraian' => 'Sukses pada Genap aktif',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pesantren_pelanggarans', [
            'semester_id' => $genapSemester->id,
            'santri_id' => $santri->id,
            'uraian' => 'Sukses pada Genap aktif',
        ]);
    }
}
