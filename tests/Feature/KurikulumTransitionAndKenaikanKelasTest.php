<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\MataPelajaran;
use App\Models\Raport;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Raport\RaportWorkspaceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class KurikulumTransitionAndKenaikanKelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_activating_or_creating_semester_genap_auto_clones_mapel_from_ganjil_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $guru = User::factory()->create(['role' => 'ustadz', 'is_pengajar' => true, 'is_active' => true]);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $ganjil = Semester::where('tahun_ajaran_id', $ta->id)->where('kode_angka', 1)->firstOrFail();

        $kelas = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7A Uji Clone',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);

        $mapel1 = MataPelajaran::where('is_active', true)->orderBy('id')->firstOrFail();
        $mapel2 = MataPelajaran::where('is_active', true)->where('id', '!=', $mapel1->id)->orderBy('id')->firstOrFail();

        $kmGanjil1 = KelasMataPelajaran::create([
            'kelas_id' => $kelas->id,
            'semester_id' => $ganjil->id,
            'mata_pelajaran_id' => $mapel1->id,
            'guru_pengampu_id' => $guru->id,
            'kkm' => 75,
            'bobot_uh' => 30,
            'bobot_pts' => 30,
            'bobot_pas' => 40,
            'urutan' => 1,
            'status_input' => 'selesai',
        ]);
        KelasMataPelajaran::create([
            'kelas_id' => $kelas->id,
            'semester_id' => $ganjil->id,
            'mata_pelajaran_id' => $mapel2->id,
            'guru_pengampu_id' => $guru->id,
            'kkm' => 72,
            'bobot_uh' => 40,
            'bobot_pts' => 30,
            'bobot_pas' => 30,
            'urutan' => 2,
            'status_input' => 'proses',
        ]);

        // 1. Create Genap without auto_clone first, then activate -> auto-clones on activate
        $this->actingAs($admin, 'web')
            ->post('/kurikulum/periode', [
                'tahun_mulai' => $ta->tahun_mulai,
                'tahun_selesai' => $ta->tahun_selesai,
                'semester_nama' => 'Genap',
                'kota_titimangsa' => 'Purwakarta',
                'set_active' => false,
                'auto_clone_from_ganjil' => false,
            ])
            ->assertRedirect();

        $genap = Semester::where('tahun_ajaran_id', $ta->id)->where('kode_angka', 2)->firstOrFail();
        $this->assertSame(0, KelasMataPelajaran::where('semester_id', $genap->id)->where('kelas_id', $kelas->id)->count());

        $this->actingAs($admin, 'web')
            ->patch("/kurikulum/semester/{$genap->id}/activate")
            ->assertRedirect();

        $this->assertTrue($genap->fresh()->is_active);
        $cloned1 = KelasMataPelajaran::where('semester_id', $genap->id)
            ->where('kelas_id', $kelas->id)
            ->where('mata_pelajaran_id', $mapel1->id)
            ->firstOrFail();

        $this->assertSame($guru->id, $cloned1->guru_pengampu_id);
        $this->assertSame(75.0, (float) $cloned1->kkm);
        $this->assertSame(30, $cloned1->bobot_uh);
        $this->assertSame(40, $cloned1->bobot_pas);
        $this->assertSame('belum_mulai', $cloned1->status_input);

        // 2. Manual clone again is idempotent; updating Ganjil KKM and syncing unstarted updates Genap
        $kmGanjil1->update(['kkm' => 78]);
        $this->actingAs($admin, 'web')
            ->post("/kurikulum/semester/{$genap->id}/clone-mapel", [
                'source_semester_id' => $ganjil->id,
                'kelas_id' => $kelas->id,
                'sync_unstarted' => true,
            ])
            ->assertRedirect();

        $this->assertSame(2, KelasMataPelajaran::where('semester_id', $genap->id)->where('kelas_id', $kelas->id)->count());
        $this->assertSame(78.0, (float) $cloned1->fresh()->kkm);
    }

    public function test_clone_rombel_and_mapel_to_new_tahun_ajaran_and_store_kelas_syncs_unlocked_semesters(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $ta1 = TahunAjaran::where('is_active', true)->firstOrFail();
        $sem1 = Semester::where('tahun_ajaran_id', $ta1->id)->where('kode_angka', 1)->firstOrFail();
        $sem2 = Semester::create([
            'tahun_ajaran_id' => $ta1->id,
            'nama' => 'Genap',
            'kode_angka' => 2,
            'is_active' => false,
            'is_locked' => false,
            'kota_titimangsa' => 'Purwakarta',
        ]);

        // Creating a class with auto_sync_mapel syncs to both unlocked semesters
        $this->actingAs($admin, 'web')
            ->post('/kurikulum/kelas', [
                'tahun_ajaran_id' => $ta1->id,
                'jenjang' => 'wustha',
                'tingkat_kelas' => 7,
                'nama_kelas' => '7B Sync All',
                'jenis_kelamin' => 'L',
                'kkm_default' => 70,
                'auto_sync_mapel' => true,
            ])
            ->assertRedirect();

        $kelas = Kelas::where('tahun_ajaran_id', $ta1->id)->where('nama_kelas', '7B Sync All')->firstOrFail();
        $activeMapelCount = MataPelajaran::where('is_active', true)->count();
        $this->assertSame($activeMapelCount, KelasMataPelajaran::where('kelas_id', $kelas->id)->where('semester_id', $sem1->id)->count());
        $this->assertSame($activeMapelCount, KelasMataPelajaran::where('kelas_id', $kelas->id)->where('semester_id', $sem2->id)->count());

        // Create new Tahun Ajaran with clone_rombel = true
        $this->actingAs($admin, 'web')
            ->post('/kurikulum/periode', [
                'tahun_mulai' => $ta1->tahun_mulai + 1,
                'tahun_selesai' => $ta1->tahun_selesai + 1,
                'semester_nama' => 'Ganjil',
                'kota_titimangsa' => 'Purwakarta',
                'set_active' => false,
                'clone_rombel' => true,
                'source_tahun_ajaran_id' => $ta1->id,
            ])
            ->assertRedirect();

        $ta2 = TahunAjaran::where('tahun_mulai', $ta1->tahun_mulai + 1)->firstOrFail();
        $ta2Sem1 = Semester::where('tahun_ajaran_id', $ta2->id)->where('kode_angka', 1)->firstOrFail();
        $clonedKelas = Kelas::where('tahun_ajaran_id', $ta2->id)->where('nama_kelas', '7B Sync All')->firstOrFail();
        $this->assertSame($activeMapelCount, KelasMataPelajaran::where('kelas_id', $clonedKelas->id)->where('semester_id', $ta2Sem1->id)->count());
    }

    public function test_kenaikan_kelas_massal_handles_promotion_retention_graduation_pengabdian_and_raport_history(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        $ta1 = TahunAjaran::where('is_active', true)->firstOrFail();
        $sem1 = Semester::where('tahun_ajaran_id', $ta1->id)->where('kode_angka', 1)->firstOrFail();
        $ta2 = TahunAjaran::create([
            'tahun_mulai' => $ta1->tahun_mulai + 1,
            'tahun_selesai' => $ta1->tahun_selesai + 1,
            'nama' => ($ta1->tahun_mulai + 1).' - '.($ta1->tahun_selesai + 1),
            'is_active' => false,
        ]);

        $kelas7A = Kelas::create([
            'tahun_ajaran_id' => $ta1->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7A Ikhwan',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);
        $kelas12A = Kelas::create([
            'tahun_ajaran_id' => $ta1->id,
            'jenjang' => 'ulya',
            'tingkat_kelas' => 12,
            'nama_kelas' => '12A Ikhwan',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);

        $target8A = Kelas::create([
            'tahun_ajaran_id' => $ta2->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8A Ikhwan',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);
        $target7ARetain = Kelas::create([
            'tahun_ajaran_id' => $ta2->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7A Ikhwan',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);
        $target8BAkhwat = Kelas::create([
            'tahun_ajaran_id' => $ta2->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8B Akhwat',
            'jenis_kelamin' => 'P',
            'kkm_default' => 70,
        ]);

        $sNaik = Santri::create(['nis' => '2620001', 'nama_lengkap' => 'Santri Naik', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'wustha', 'tingkat_kelas_aktif' => 7, 'status_santri' => 'aktif']);
        $sTinggal = Santri::create(['nis' => '2620002', 'nama_lengkap' => 'Santri Tinggal', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'wustha', 'tingkat_kelas_aktif' => 7, 'status_santri' => 'aktif']);
        $sLulus = Santri::create(['nis' => '2620003', 'nama_lengkap' => 'Santri Lulus', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'ulya', 'tingkat_kelas_aktif' => 12, 'status_santri' => 'aktif']);
        $sPengabdian = Santri::create(['nis' => '2620004', 'nama_lengkap' => 'Santri Pengabdian', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'ulya', 'tingkat_kelas_aktif' => 12, 'status_santri' => 'aktif']);

        KelasSantri::create(['kelas_id' => $kelas7A->id, 'santri_id' => $sNaik->id, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelas7A->id, 'santri_id' => $sTinggal->id, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelas12A->id, 'santri_id' => $sLulus->id, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelas12A->id, 'santri_id' => $sPengabdian->id, 'status' => 'aktif']);

        $histRaport = Raport::create([
            'semester_id' => $sem1->id,
            'kelas_id' => $kelas7A->id,
            'santri_id' => $sNaik->id,
            'status' => 'published',
        ]);

        // Page loads with auto-suggested target class 8A
        $this->actingAs($admin, 'web')
            ->get("/kenaikan-kelas?source_tahun_ajaran_id={$ta1->id}&source_kelas_id={$kelas7A->id}&target_tahun_ajaran_id={$ta2->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Master/KenaikanKelas/Index')
                ->where('suggestedTargetKelasId', $target8A->id)
                ->has('santriRows', 2)
            );

        // Gender mismatch rejected
        $this->actingAs($admin, 'web')
            ->post('/kenaikan-kelas/execute', [
                'source_kelas_id' => $kelas7A->id,
                'target_tahun_ajaran_id' => $ta2->id,
                'items' => [
                    ['santri_id' => $sNaik->id, 'aksi' => 'naik_kelas', 'target_kelas_id' => $target8BAkhwat->id],
                ],
            ])
            ->assertSessionHasErrors('items.0.target_kelas_id');

        // Execute bulk promotion & retention for 7A
        $this->actingAs($admin, 'web')
            ->post('/kenaikan-kelas/execute', [
                'source_kelas_id' => $kelas7A->id,
                'target_tahun_ajaran_id' => $ta2->id,
                'items' => [
                    ['santri_id' => $sNaik->id, 'aksi' => 'naik_kelas', 'target_kelas_id' => $target8A->id],
                    ['santri_id' => $sTinggal->id, 'aksi' => 'tinggal_kelas', 'target_kelas_id' => $target7ARetain->id],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('kelas_santris', ['kelas_id' => $kelas7A->id, 'santri_id' => $sNaik->id, 'status' => 'naik_kelas']);
        $this->assertDatabaseHas('kelas_santris', ['kelas_id' => $target8A->id, 'santri_id' => $sNaik->id, 'status' => 'aktif']);
        $this->assertSame(8, $sNaik->fresh()->tingkat_kelas_aktif);

        $this->assertDatabaseHas('kelas_santris', ['kelas_id' => $kelas7A->id, 'santri_id' => $sTinggal->id, 'status' => 'tinggal_kelas']);
        $this->assertDatabaseHas('kelas_santris', ['kelas_id' => $target7ARetain->id, 'santri_id' => $sTinggal->id, 'status' => 'aktif']);
        $this->assertSame(7, $sTinggal->fresh()->tingkat_kelas_aktif);

        // Execute graduation & pengabdian for 12A
        $this->actingAs($admin, 'web')
            ->post('/kenaikan-kelas/execute', [
                'source_kelas_id' => $kelas12A->id,
                'target_tahun_ajaran_id' => $ta2->id,
                'items' => [
                    ['santri_id' => $sLulus->id, 'aksi' => 'lulus', 'target_kelas_id' => null],
                    ['santri_id' => $sPengabdian->id, 'aksi' => 'pengabdian', 'target_kelas_id' => null],
                ],
            ])
            ->assertRedirect();

        $this->assertSame('lulus', $sLulus->fresh()->status_santri);
        $this->assertSame('pengabdian', $sPengabdian->fresh()->jenjang_aktif);
        $this->assertSame(13, $sPengabdian->fresh()->tingkat_kelas_aktif);
        $this->assertSame('aktif', $sPengabdian->fresh()->status_santri);

        // Historical raport roster in TA 1 still preserves promoted santri
        $historicalRoster = app(RaportWorkspaceService::class)->ensureKelasRosterWithRaports($kelas7A, $sem1);
        $this->assertCount(1, $historicalRoster);
        $this->assertSame($histRaport->id, $historicalRoster->first()['raport']->id);
    }
}
