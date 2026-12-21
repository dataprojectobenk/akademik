<?php

namespace Tests\Feature;

use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportJuz;
use App\Models\TahfidzRaportTahsin;
use App\Models\TahfidzSertifikat;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TahfidzStage4Test extends TestCase
{
    use RefreshDatabase;

    public function test_mustawa_1_tahsin_adaptive_grading_and_validation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();

        $pengampu = User::factory()->create([
            'jabatan' => 'pengampu_tahfidz',
            'role' => 'pengampu_tahfidz',
            'nama_lengkap' => 'Ust. Pengampu M1',
        ]);

        $santri = Santri::create([
            'nis' => '2610001',
            'nama_lengkap' => 'Santri Tahsin Satu',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
        ]);

        $halaqahM1 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah Tahsin M1',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampu->id,
        ]);

        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'halaqah_id' => $halaqahM1->id,
            'santri_id' => $santri->id,
        ]);

        $this->actingAs($pengampu, 'web')
            ->get("/tahfidz/penilaian?semester_id={$semester->id}&halaqah_id={$halaqahM1->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Tahfidz/Penilaian/Index')
                ->where('mode', 'tahsin')
                ->where('canEdit', true)
                ->has('rows', 1)
            );

        // Saving Tahsin scores calculates nilai_rata_rata, nilai_akhir, predikat_akhir & rekomendasi
        $this->actingAs($pengampu, 'web')
            ->put("/tahfidz/penilaian/{$halaqahM1->id}/tahsin", [
                'semester_id' => $semester->id,
                'entries' => [
                    [
                        'santri_id' => $santri->id,
                        'nilai_bacaan_halaman_acak' => 84,
                        'nilai_halaman_talaqqi' => 88,
                        'nilai_lainnya' => 80,
                        'catatan' => 'Makhraj baik, lanjutkan ke Mustawa 2',
                    ],
                ],
            ])
            ->assertRedirect();

        $raport = TahfidzRaport::where('semester_id', $semester->id)
            ->where('santri_id', $santri->id)
            ->firstOrFail();
        $tahsin = TahfidzRaportTahsin::where('tahfidz_raport_id', $raport->id)->firstOrFail();

        $this->assertSame(84.0, (float) $tahsin->nilai_rata_rata);
        $this->assertSame(84.0, (float) $raport->nilai_akhir);
        $this->assertSame('Jayyid Jiddan', $raport->predikat_akhir);
        $this->assertTrue($raport->rekomendasi_kenaikan_mustawa);

        // Mustawa 1 cannot store juz ujian (Tahfizh-only)
        $this->actingAs($pengampu, 'web')
            ->post("/tahfidz/penilaian/{$halaqahM1->id}/juz", [
                'semester_id' => $semester->id,
                'santri_id' => $santri->id,
                'juz_ke' => 1,
                'nilai_tasmi' => 80,
                'nilai_munaqosyah' => 80,
            ])
            ->assertSessionHasErrors('halaqah_id');
    }

    public function test_mustawa_2_tahfizh_juz_ujian_crud_rekap_and_authorization(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $pengampu = User::factory()->create([
            'jabatan' => 'pengampu_tahfidz',
            'role' => 'pengampu_tahfidz',
            'nama_lengkap' => 'Ust. Muhaffizh M2',
        ]);
        $otherMusyrif = User::factory()->create([
            'jabatan' => 'pengampu_tahfidz',
            'role' => 'pengampu_tahfidz',
        ]);
        $penguji = User::factory()->create([
            'jabatan' => 'pengampu_tahfidz',
            'role' => 'pengampu_tahfidz',
            'nama_lengkap' => 'Ust. Penguji Resmi',
        ]);

        $santri = Santri::create([
            'nis' => '2610002',
            'nama_lengkap' => 'Santri Tahfizh Dua',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $halaqahM2 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Tahfizh M2',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampu->id,
        ]);

        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'halaqah_id' => $halaqahM2->id,
            'santri_id' => $santri->id,
        ]);

        // Unauthorized musyrif gets 403
        $this->actingAs($otherMusyrif, 'web')
            ->post("/tahfidz/penilaian/{$halaqahM2->id}/juz", [
                'semester_id' => $semester->id,
                'santri_id' => $santri->id,
                'juz_ke' => 1,
                'nilai_tasmi' => 80,
                'nilai_munaqosyah' => 80,
            ])
            ->assertForbidden();

        // Add Juz 1 & Juz 2
        $this->actingAs($pengampu, 'web')
            ->post("/tahfidz/penilaian/{$halaqahM2->id}/juz", [
                'semester_id' => $semester->id,
                'santri_id' => $santri->id,
                'juz_ke' => 1,
                'nilai_tasmi' => 90,
                'nilai_munaqosyah' => 80,
                'penguji_id' => $penguji->id,
                'tanggal_ujian' => '2025-10-10',
            ])
            ->assertRedirect();

        $this->actingAs($pengampu, 'web')
            ->post("/tahfidz/penilaian/{$halaqahM2->id}/juz", [
                'semester_id' => $semester->id,
                'santri_id' => $santri->id,
                'juz_ke' => 2,
                'nilai_tasmi' => 80,
                'nilai_munaqosyah' => 90,
                'penguji_id' => $penguji->id,
                'tanggal_ujian' => '2025-11-10',
            ])
            ->assertRedirect();

        // Duplicate Juz 1 is rejected
        $this->actingAs($pengampu, 'web')
            ->post("/tahfidz/penilaian/{$halaqahM2->id}/juz", [
                'semester_id' => $semester->id,
                'santri_id' => $santri->id,
                'juz_ke' => 1,
                'nilai_tasmi' => 70,
                'nilai_munaqosyah' => 70,
            ])
            ->assertSessionHasErrors('juz_ke');

        $raport = TahfidzRaport::where('semester_id', $semester->id)
            ->where('santri_id', $santri->id)
            ->firstOrFail();

        $this->assertSame(85.0, (float) $raport->rata_rata_tasmi);
        $this->assertSame(85.0, (float) $raport->rata_rata_munaqosyah);
        $this->assertSame(85.0, (float) $raport->nilai_akhir);
        $this->assertSame('Jayyid Jiddan', $raport->predikat_akhir);

        $juz1 = TahfidzRaportJuz::where('tahfidz_raport_id', $raport->id)->where('juz_ke', 1)->firstOrFail();
        $this->assertSame('Ust. Penguji Resmi', $juz1->penguji_nama_snapshot);
        $this->assertSame(85.0, (float) $juz1->nilai_akhir_juz);

        // Save Tahfizh summary updates raport & profil
        $this->actingAs($pengampu, 'web')
            ->put("/tahfidz/penilaian/{$halaqahM2->id}/tahfizh", [
                'semester_id' => $semester->id,
                'entries' => [
                    [
                        'santri_id' => $santri->id,
                        'total_juz_akhir' => 5.0,
                        'rincian_hafalan_snapshot' => '30, 1-4',
                        'catatan_muhaffizh' => 'Stabil dan mutqin',
                        'rekomendasi_kenaikan_mustawa' => true,
                    ],
                ],
            ])
            ->assertRedirect();

        $profil = TahfidzProfil::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame(5.0, (float) $profil->total_hafalan_juz);
        $this->assertSame('30, 1-4', $profil->rincian_hafalan);

        // Update Juz 2 and delete Juz 1 recalculates raport
        $juz2 = TahfidzRaportJuz::where('tahfidz_raport_id', $raport->id)->where('juz_ke', 2)->firstOrFail();
        $this->actingAs($pengampu, 'web')
            ->put("/tahfidz/penilaian/juz/{$juz2->id}", [
                'juz_ke' => 2,
                'nilai_tasmi' => 92,
                'nilai_munaqosyah' => 94,
                'penguji_id' => $penguji->id,
                'is_remedial' => false,
            ])
            ->assertRedirect();

        $this->actingAs($pengampu, 'web')
            ->delete("/tahfidz/penilaian/juz/{$juz1->id}")
            ->assertRedirect();

        $raport->refresh();
        $this->assertSame(92.0, (float) $raport->rata_rata_tasmi);
        $this->assertSame(94.0, (float) $raport->rata_rata_munaqosyah);
        $this->assertSame(93.0, (float) $raport->nilai_akhir);
        $this->assertSame('Mumtaz', $raport->predikat_akhir);

        // Finalized raport blocks mutations
        $raport->update(['status' => 'final']);
        $this->actingAs($pengampu, 'web')
            ->put("/tahfidz/penilaian/juz/{$juz2->id}", [
                'juz_ke' => 2,
                'nilai_tasmi' => 70,
                'nilai_munaqosyah' => 70,
            ])
            ->assertSessionHasErrors('santri_id');
    }

    public function test_ptm_and_pam_sertifikasi_crud_and_authorization(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $pengampu = User::factory()->create(['jabatan' => 'pengampu_tahfidz', 'role' => 'pengampu_tahfidz']);
        $otherPengampu = User::factory()->create(['jabatan' => 'pengampu_tahfidz', 'role' => 'pengampu_tahfidz']);

        $santri = Santri::create([
            'nis' => '2610003',
            'nama_lengkap' => 'Santri Sertifikat PAM',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 9,
        ]);

        $halaqah = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Sertifikasi',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampu->id,
        ]);

        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'halaqah_id' => $halaqah->id,
            'santri_id' => $santri->id,
        ]);

        // Unrelated pengampu gets 403
        $this->actingAs($otherPengampu, 'web')
            ->post('/tahfidz/sertifikasi', [
                'semester_id' => $semester->id,
                'santri_id' => $santri->id,
                'mustawa_id' => $m2->id,
                'jenis_ujian' => 'PTM',
                'status' => 'draft',
                'juzs' => [
                    ['juz_ke' => 1, 'nilai_tasmi' => 80, 'nilai_munaqosyah' => 80],
                ],
            ])
            ->assertForbidden();

        // PTM with > 3 juz is rejected
        $this->actingAs($pengampu, 'web')
            ->post('/tahfidz/sertifikasi', [
                'semester_id' => $semester->id,
                'santri_id' => $santri->id,
                'mustawa_id' => $m2->id,
                'jenis_ujian' => 'PTM',
                'status' => 'draft',
                'juzs' => [
                    ['juz_ke' => 1, 'nilai_tasmi' => 80, 'nilai_munaqosyah' => 80],
                    ['juz_ke' => 2, 'nilai_tasmi' => 80, 'nilai_munaqosyah' => 80],
                    ['juz_ke' => 3, 'nilai_tasmi' => 80, 'nilai_munaqosyah' => 80],
                    ['juz_ke' => 4, 'nilai_tasmi' => 80, 'nilai_munaqosyah' => 80],
                ],
            ])
            ->assertSessionHasErrors('juzs');

        // Create PAM 6 Juz
        $this->actingAs($pengampu, 'web')
            ->post('/tahfidz/sertifikasi', [
                'semester_id' => $semester->id,
                'santri_id' => $santri->id,
                'mustawa_id' => $m2->id,
                'jenis_ujian' => 'PAM',
                'no_sertifikat' => '001/PAM/2025',
                'no_bulan_keluar' => 'XI / 2025',
                'tanggal_sertifikat' => '2025-11-20',
                'status' => 'terbit',
                'juzs' => [
                    ['juz_ke' => 1, 'nilai_tasmi' => 90, 'nilai_munaqosyah' => 80, 'penguji_id' => $admin->id],
                    ['juz_ke' => 2, 'nilai_tasmi' => 90, 'nilai_munaqosyah' => 80, 'penguji_id' => $admin->id],
                    ['juz_ke' => 3, 'nilai_tasmi' => 90, 'nilai_munaqosyah' => 80, 'penguji_id' => $admin->id],
                    ['juz_ke' => 4, 'nilai_tasmi' => 70, 'nilai_munaqosyah' => 60, 'penguji_id' => $admin->id],
                    ['juz_ke' => 5, 'nilai_tasmi' => 70, 'nilai_munaqosyah' => 60, 'penguji_id' => $admin->id],
                    ['juz_ke' => 6, 'nilai_tasmi' => 70, 'nilai_munaqosyah' => 60, 'penguji_id' => $admin->id],
                ],
            ])
            ->assertRedirect();

        $sertifikat = TahfidzSertifikat::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame('1,2,3,4,5,6', $sertifikat->paket_juz);
        $this->assertSame(80.0, (float) $sertifikat->rata_rata_tasmi);
        $this->assertSame(70.0, (float) $sertifikat->rata_rata_munaqosyah);
        $this->assertSame(75.0, (float) $sertifikat->nilai_akhir);
        $this->assertSame(6, $sertifikat->juzs()->count());

        $this->actingAs($admin, 'web')
            ->get("/tahfidz/sertifikasi?semester_id={$semester->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Tahfidz/Sertifikasi/Index')
                ->where('stats.pam_count', 1)
                ->where('stats.terbit_count', 1)
            );

        // Delete sertifikat
        $this->actingAs($pengampu, 'web')
            ->delete("/tahfidz/sertifikasi/{$sertifikat->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('tahfidz_sertifikats', ['id' => $sertifikat->id]);
    }

    public function test_admin_and_pj_tahfidz_are_view_and_excel_import_only_on_penilaian(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $pjTahfidz = User::factory()->create([
            'jabatan' => 'pj_tahfidz',
            'role' => 'pj_tahfidz',
            'nama_lengkap' => 'Ust. PJ Tahfidz',
        ]);
        $pengampu = User::factory()->create([
            'jabatan' => 'pengampu_tahfidz',
            'role' => 'pengampu_tahfidz',
            'nama_lengkap' => 'Ust. Pengampu',
        ]);

        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $santriM1 = Santri::create([
            'nis' => '2610011',
            'nama_lengkap' => 'Santri Impor Tahsin',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
        ]);
        $santriM2 = Santri::create([
            'nis' => '2610012',
            'nama_lengkap' => 'Santri Impor Tahfizh',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $hq1 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah M1 Impor',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampu->id,
        ]);
        $hq2 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah M2 Impor',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampu->id,
        ]);

        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'halaqah_id' => $hq1->id,
            'santri_id' => $santriM1->id,
        ]);
        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'halaqah_id' => $hq2->id,
            'santri_id' => $santriM2->id,
        ]);

        // Admin & PJ Tahfidz see read-only + canImportExcel = true
        foreach ([$admin, $pjTahfidz] as $monitorUser) {
            $this->actingAs($monitorUser, 'web')
                ->get("/tahfidz/penilaian?semester_id={$semester->id}&halaqah_id={$hq1->id}")
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->component('Tahfidz/Penilaian/Index')
                    ->where('canEdit', false)
                    ->where('canImportExcel', true)
                    ->where('isMonitorOnly', true)
                );

            $this->actingAs($monitorUser, 'web')
                ->put("/tahfidz/penilaian/{$hq1->id}/tahsin", [
                    'semester_id' => $semester->id,
                    'entries' => [['santri_id' => $santriM1->id, 'nilai_bacaan_halaman_acak' => 80]],
                ])
                ->assertForbidden();

            $this->actingAs($monitorUser, 'web')
                ->put("/tahfidz/penilaian/{$hq2->id}/tahfizh", [
                    'semester_id' => $semester->id,
                    'entries' => [['santri_id' => $santriM2->id, 'total_juz_akhir' => 3]],
                ])
                ->assertForbidden();

            $this->actingAs($monitorUser, 'web')
                ->post("/tahfidz/penilaian/{$hq2->id}/juz", [
                    'semester_id' => $semester->id,
                    'santri_id' => $santriM2->id,
                    'juz_ke' => 1,
                    'nilai_tasmi' => 80,
                    'nilai_munaqosyah' => 80,
                ])
                ->assertForbidden();
        }

        // Pengampu sees canEdit = true & canImportExcel = false, and gets 403 on import endpoints
        $this->actingAs($pengampu, 'web')
            ->get("/tahfidz/penilaian?semester_id={$semester->id}&halaqah_id={$hq1->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('canEdit', true)
                ->where('canImportExcel', false)
                ->where('isMonitorOnly', false)
            );

        $this->actingAs($pengampu, 'web')
            ->get("/tahfidz/penilaian/impor/template?semester_id={$semester->id}&mode=tahsin")
            ->assertForbidden();

        // Admin & PJ can download templates and import Tahsin & Tahfizh via Excel/CSV
        $this->actingAs($pjTahfidz, 'web')
            ->get("/tahfidz/penilaian/impor/template?semester_id={$semester->id}&mode=tahsin&halaqah_id={$hq1->id}")
            ->assertOk();

        $csvTahsin = "NIS,Nama Santri,Halaqah,Nilai Bacaan Halaman Acak,Nilai Halaman Talaqqi,Nilai Lainnya,Naik Mustawa 2 (Ya/Tidak),Catatan\n"
            ."2610011,Santri Impor Tahsin,Halaqah M1 Impor,88,90,86,Ya,Baik sekali\n";

        $previewTahsin = $this->actingAs($pjTahfidz, 'web')
            ->postJson('/tahfidz/penilaian/impor/preview', [
                'file' => UploadedFile::fake()->createWithContent('nilai_tahsin.csv', $csvTahsin),
                'semester_id' => $semester->id,
                'mode' => 'tahsin',
                'halaqah_id' => $hq1->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.summary.valid', 1)
            ->assertJsonPath('data.rows.0.nilai_akhir_preview', 88);

        $this->actingAs($pjTahfidz, 'web')
            ->post('/tahfidz/penilaian/impor/commit', [
                'semester_id' => $semester->id,
                'mode' => 'tahsin',
                'rows' => $previewTahsin->json('data.rows'),
            ])
            ->assertRedirect();

        $raportM1 = TahfidzRaport::where('semester_id', $semester->id)
            ->where('santri_id', $santriM1->id)
            ->firstOrFail();
        $this->assertSame(88.0, (float) $raportM1->nilai_akhir);
        $this->assertTrue($raportM1->rekomendasi_kenaikan_mustawa);

        // Admin imports Tahfizh
        $csvTahfizh = "NIS,Nama Santri,Halaqah,Juz Ke-,Nilai Tasmi',Nilai Munaqosyah,Penguji,Tanggal Ujian (YYYY-MM-DD),Remedial (Ya/Tidak),Total Hafalan (Juz),Rincian Hafalan,Naik Mustawa (Ya/Tidak),Catatan\n"
            ."2610012,Santri Impor Tahfizh,Halaqah M2 Impor,1,90,84,Ust. Pengampu,2025-11-15,Tidak,4.5,\"30, 1-3\",Ya,Lancar\n";

        $previewTahfizh = $this->actingAs($admin, 'web')
            ->postJson('/tahfidz/penilaian/impor/preview', [
                'file' => UploadedFile::fake()->createWithContent('nilai_tahfizh.csv', $csvTahfizh),
                'semester_id' => $semester->id,
                'mode' => 'tahfizh',
                'halaqah_id' => $hq2->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.summary.valid', 1);

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/penilaian/impor/commit', [
                'semester_id' => $semester->id,
                'mode' => 'tahfizh',
                'rows' => $previewTahfizh->json('data.rows'),
            ])
            ->assertRedirect();

        $raportM2 = TahfidzRaport::where('semester_id', $semester->id)
            ->where('santri_id', $santriM2->id)
            ->firstOrFail();
        $this->assertSame(87.0, (float) $raportM2->nilai_akhir);
        $this->assertSame(4.5, (float) $raportM2->total_juz_akhir);
        $this->assertSame('30, 1-3', $raportM2->rincian_hafalan_snapshot);
        $this->assertTrue($raportM2->rekomendasi_kenaikan_mustawa);
    }
}
