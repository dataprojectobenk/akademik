<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\MataPelajaran;
use App\Models\Raport;
use App\Models\RaportNilai;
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

    public function test_manajemen_kelas_tertaut_tahun_aktif_mass_assign_grade_migration_and_remove(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        $taAktif = TahunAjaran::where('is_active', true)->firstOrFail();
        $semAktif = Semester::where('tahun_ajaran_id', $taAktif->id)->where('is_active', true)->firstOrFail();

        $taLama = TahunAjaran::create([
            'tahun_mulai' => $taAktif->tahun_mulai - 1,
            'tahun_selesai' => $taAktif->tahun_selesai - 1,
            'nama' => ($taAktif->tahun_mulai - 1).' - '.($taAktif->tahun_selesai - 1),
            'is_active' => false,
        ]);
        $semLama = Semester::create([
            'tahun_ajaran_id' => $taLama->id,
            'nama' => 'Ganjil',
            'kode_angka' => 1,
            'is_active' => false,
            'is_locked' => true,
            'kota_titimangsa' => 'Purwakarta',
        ]);

        $kelasLama = Kelas::create([
            'tahun_ajaran_id' => $taLama->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7A Lama',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);

        $kelas8A = Kelas::create([
            'tahun_ajaran_id' => $taAktif->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8A Ikhwan',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);
        $kelas8B = Kelas::create([
            'tahun_ajaran_id' => $taAktif->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8B Ikhwan',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);
        $kelas8Akhwat = Kelas::create([
            'tahun_ajaran_id' => $taAktif->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8A Akhwat',
            'jenis_kelamin' => 'P',
            'kkm_default' => 70,
        ]);

        $mapel1 = MataPelajaran::where('is_active', true)->orderBy('id')->firstOrFail();
        $km8A = KelasMataPelajaran::create([
            'kelas_id' => $kelas8A->id,
            'semester_id' => $semAktif->id,
            'mata_pelajaran_id' => $mapel1->id,
            'kkm' => 75,
            'bobot_uh' => 40,
            'bobot_pts' => 30,
            'bobot_pas' => 30,
            'urutan' => 1,
            'status_input' => 'proses',
        ]);
        $km8B = KelasMataPelajaran::create([
            'kelas_id' => $kelas8B->id,
            'semester_id' => $semAktif->id,
            'mata_pelajaran_id' => $mapel1->id,
            'kkm' => 75,
            'bobot_uh' => 40,
            'bobot_pts' => 30,
            'bobot_pas' => 30,
            'urutan' => 1,
            'status_input' => 'belum_mulai',
        ]);

        $sUnplaced = Santri::create(['nis' => '2620001', 'nama_lengkap' => 'Santri Baru', 'jenis_kelamin' => 'L', 'status_santri' => 'aktif']);
        $sMutasiNilai = Santri::create(['nis' => '2620002', 'nama_lengkap' => 'Santri Pindah Bernilai', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'wustha', 'tingkat_kelas_aktif' => 8, 'status_santri' => 'aktif']);
        $sDariTaLama = Santri::create(['nis' => '2620003', 'nama_lengkap' => 'Santri Dari TA Lalu', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'wustha', 'tingkat_kelas_aktif' => 7, 'status_santri' => 'aktif']);
        $sAkhwat = Santri::create(['nis' => '2620004', 'nama_lengkap' => 'Santri Akhwat', 'jenis_kelamin' => 'P', 'status_santri' => 'aktif']);

        KelasSantri::create(['kelas_id' => $kelas8A->id, 'santri_id' => $sMutasiNilai->id, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelasLama->id, 'santri_id' => $sDariTaLama->id, 'status' => 'aktif']);

        $histRaport = Raport::create([
            'semester_id' => $semLama->id,
            'kelas_id' => $kelasLama->id,
            'santri_id' => $sDariTaLama->id,
            'status' => 'published',
        ]);

        $draftRaport = Raport::create([
            'semester_id' => $semAktif->id,
            'kelas_id' => $kelas8A->id,
            'santri_id' => $sMutasiNilai->id,
            'status' => 'draft',
            'jumlah_nilai' => 88,
            'rata_rata_nilai' => 88,
        ]);
        $raportNilai = RaportNilai::create([
            'raport_id' => $draftRaport->id,
            'kelas_mata_pelajaran_id' => $km8A->id,
            'nilai_pts' => 86,
            'uh_1' => 88,
            'nilai_pas' => 90,
            'nilai_murni' => 88,
            'nilai_akademik' => 88,
            'kkm_snapshot' => 75,
        ]);

        // 1. Default page loads linked to Tahun Ajaran Aktif without any 'keputusan_naik' column error
        $this->actingAs($admin, 'web')
            ->get("/manajemen-kelas?kelas_id={$kelas8A->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Master/ManajemenKelas/Index')
                ->where('selectedTa.id', $taAktif->id)
                ->where('selectedTa.is_active', true)
                ->where('selectedTa.kelas_count', Kelas::query()->where('tahun_ajaran_id', $taAktif->id)->count())
                ->where('activeTargetKelas.id', $kelas8A->id)
                ->has('currentMembers', 1)
                ->has('candidateSantris', 2)
            );

        // Legacy URL redirects cleanly
        $this->actingAs($admin, 'web')
            ->get('/kenaikan-kelas')
            ->assertRedirect(route('manajemen-kelas.index'));

        // 2. Gender mismatch is rejected
        $this->actingAs($admin, 'web')
            ->post('/manajemen-kelas/assign', [
                'target_kelas_id' => $kelas8Akhwat->id,
                'santri_ids' => [$sUnplaced->id],
                'confirm_migrate_grades' => false,
            ])
            ->assertSessionHasErrors('santri_ids');

        // 3. Bulk assign unplaced + from TA lama to kelas 8A
        $this->actingAs($admin, 'web')
            ->post('/manajemen-kelas/assign', [
                'target_kelas_id' => $kelas8A->id,
                'santri_ids' => [$sUnplaced->id, $sDariTaLama->id],
                'confirm_migrate_grades' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('kelas_santris', ['kelas_id' => $kelas8A->id, 'santri_id' => $sUnplaced->id, 'status' => 'aktif']);
        $this->assertDatabaseHas('kelas_santris', ['kelas_id' => $kelas8A->id, 'santri_id' => $sDariTaLama->id, 'status' => 'aktif']);
        $this->assertDatabaseHas('kelas_santris', ['kelas_id' => $kelasLama->id, 'santri_id' => $sDariTaLama->id, 'status' => 'naik_kelas']);
        $this->assertSame(8, $sUnplaced->fresh()->tingkat_kelas_aktif);

        // Historical raport in TA lama remains accessible
        $historicalRoster = app(RaportWorkspaceService::class)->ensureKelasRosterWithRaports($kelasLama, $semLama);
        $this->assertCount(1, $historicalRoster);
        $this->assertSame($histRaport->id, $historicalRoster->first()['raport']->id);

        // 4. Moving student with draft grades in same TA requires confirmation first
        $this->actingAs($admin, 'web')
            ->post('/manajemen-kelas/assign', [
                'target_kelas_id' => $kelas8B->id,
                'santri_ids' => [$sMutasiNilai->id],
                'confirm_migrate_grades' => false,
            ])
            ->assertSessionHasErrors('confirm_migrate_grades');

        // Confirmed move migrates kelas_santris, raport header, and matching mapel grades automatically
        $this->actingAs($admin, 'web')
            ->post('/manajemen-kelas/assign', [
                'target_kelas_id' => $kelas8B->id,
                'santri_ids' => [$sMutasiNilai->id],
                'confirm_migrate_grades' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('kelas_santris', ['kelas_id' => $kelas8A->id, 'santri_id' => $sMutasiNilai->id, 'status' => 'mutasi']);
        $this->assertDatabaseHas('kelas_santris', ['kelas_id' => $kelas8B->id, 'santri_id' => $sMutasiNilai->id, 'status' => 'aktif']);
        $this->assertSame($kelas8B->id, $draftRaport->fresh()->kelas_id);
        $this->assertSame($km8B->id, $raportNilai->fresh()->kelas_mata_pelajaran_id);
        $this->assertSame(88.0, (float) $raportNilai->fresh()->nilai_akademik);

        // 5. Removing members via mutasi / pengabdian updates status cleanly
        $this->actingAs($admin, 'web')
            ->post('/manajemen-kelas/remove', [
                'kelas_id' => $kelas8A->id,
                'santri_ids' => [$sUnplaced->id],
                'exit_status' => 'pengabdian',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('kelas_santris', ['kelas_id' => $kelas8A->id, 'santri_id' => $sUnplaced->id, 'status' => 'lulus']);
        $this->assertSame('pengabdian', $sUnplaced->fresh()->jenjang_aktif);
        $this->assertSame(13, $sUnplaced->fresh()->tingkat_kelas_aktif);
    }
}
