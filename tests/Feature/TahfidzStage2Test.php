<?php

namespace Tests\Feature;

use App\Models\Santri;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzPengaturan;
use App\Models\TahfidzProfil;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TahfidzStage2Test extends TestCase
{
    use RefreshDatabase;

    public function test_santri_pengabdian_kelas_13_can_be_created_and_updated(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->post('/santri', [
                'nis' => '2613001',
                'nisn' => '0061234567',
                'nama_lengkap' => 'Ahmad Salman Dzahaby',
                'jenis_kelamin' => 'L',
                'status_santri' => 'aktif',
                'jenjang_aktif' => 'pengabdian',
                'tingkat_kelas_aktif' => 13,
            ])
            ->assertRedirect();

        $santri = Santri::where('nis', '2613001')->firstOrFail();
        $this->assertSame('pengabdian', $santri->jenjang_aktif);
        $this->assertSame(13, $santri->tingkat_kelas_aktif);
    }

    public function test_pengaturan_tahfidz_and_mustawa_kkm_can_be_updated_with_weight_validation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $ustadz = User::factory()->create(['role' => 'ustadz', 'is_active' => true]);

        $this->actingAs($ustadz, 'web')
            ->get('/tahfidz/pengaturan')
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->get('/tahfidz/pengaturan')
            ->assertOk();

        // Invalid Tahsin bobot sum (!= 100) when bobot_persen mode
        $this->actingAs($admin, 'web')
            ->put('/tahfidz/pengaturan', [
                'kkm_tahsin_default' => 75,
                'kkm_tahfizh_default' => 75,
                'tahsin_mode_hitung' => 'bobot_persen',
                'tahsin_bobot_acak' => 50,
                'tahsin_bobot_talaqqi' => 30,
                'tahsin_bobot_lainnya' => 10,
                'tahfizh_bobot_tasmi' => 50,
                'tahfizh_bobot_munaqosyah' => 50,
                'pembulatan_nilai' => 'round_integer',
                'mode_periode_kehadiran' => 'semester',
                'judul_raport_tahsin' => 'RAPORT TAHSIN',
                'judul_raport_tahfidz' => 'RAPORT TAHFIDZ',
            ])
            ->assertSessionHasErrors('tahsin_bobot_acak');

        // Valid update
        $this->actingAs($admin, 'web')
            ->put('/tahfidz/pengaturan', [
                'kkm_tahsin_default' => 75,
                'kkm_tahfizh_default' => 78,
                'tahsin_mode_hitung' => 'bobot_persen',
                'tahsin_bobot_acak' => 40,
                'tahsin_bobot_talaqqi' => 40,
                'tahsin_bobot_lainnya' => 20,
                'tahfizh_bobot_tasmi' => 40,
                'tahfizh_bobot_munaqosyah' => 60,
                'pembulatan_nilai' => 'decimal_2',
                'mode_periode_kehadiran' => 'triwulan',
                'bulan_kehadiran_aktif' => [7, 8, 9],
                'sertakan_kelas_13_dan_khatam' => true,
                'judul_raport_tahsin' => 'LAPORAN TAHSIN MAFATIH',
                'judul_raport_tahfidz' => 'LAPORAN TAHFIDZ MAFATIH',
                'tampilkan_rekap_setoran' => true,
                'tampilkan_riwayat_sertifikat' => true,
                'tampilkan_kehadiran_halaqah' => true,
                'tampilkan_ttd_mudir' => true,
                'tampilkan_ttd_koordinator' => false,
            ])
            ->assertRedirect();

        $pengaturan = TahfidzPengaturan::firstOrFail();
        $this->assertSame('bobot_persen', $pengaturan->tahsin_mode_hitung);
        $this->assertSame([7, 8, 9], $pengaturan->bulan_kehadiran_aktif);
        $this->assertSame([7, 8, 9], $pengaturan->resolvedBulanAktif(1));
        $this->assertSame(60, $pengaturan->tahfizh_bobot_munaqosyah);

        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();
        $this->actingAs($admin, 'web')
            ->put('/tahfidz/pengaturan/mustawa', [
                'items' => [
                    [
                        'id' => $m1->id,
                        'nama' => 'Mustawa 1 (Tahsin Dasar)',
                        'kkm_default' => 75.00,
                        'is_active' => true,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame('75.00', $m1->fresh()->kkm_default);
    }

    public function test_halaqah_crud_santri_transfer_and_profil_update(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $muhaffizh = User::factory()->create([
            'jabatan' => 'musyrif',
            'role' => 'musyrif',
            'nama_lengkap' => 'Ust. Syukron',
        ]);

        $banin = Santri::create([
            'nis' => '2608101',
            'nama_lengkap' => 'Salman Musyaffa',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $banat = Santri::create([
            'nis' => '2608102',
            'nama_lengkap' => 'Asma Syukriyyah',
            'jenis_kelamin' => 'P',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 9,
        ]);

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/halaqah', [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'mustawa_id' => $m1->id,
                'nama_halaqah' => 'Halaqah Tahsin Banin',
                'jenis_kelamin' => 'L',
                'muhaffizh_id' => $muhaffizh->id,
            ])
            ->assertRedirect();

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/halaqah', [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'mustawa_id' => $m2->id,
                'nama_halaqah' => 'Halaqah Mustawa II Banin',
                'jenis_kelamin' => 'L',
                'muhaffizh_id' => $muhaffizh->id,
            ])
            ->assertRedirect();

        $hq1 = TahfidzHalaqah::where('nama_halaqah', 'Halaqah Tahsin Banin')->firstOrFail();
        $hq2 = TahfidzHalaqah::where('nama_halaqah', 'Halaqah Mustawa II Banin')->firstOrFail();

        // Reject Banat placed into Banin halaqah
        $this->actingAs($admin, 'web')
            ->post("/tahfidz/halaqah/{$hq1->id}/santri", [
                'santri_ids' => [$banat->id],
            ])
            ->assertSessionHasErrors('santri_ids');

        // Assign Banin to Halaqah 1
        $this->actingAs($admin, 'web')
            ->post("/tahfidz/halaqah/{$hq1->id}/santri", [
                'santri_ids' => [$banin->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tahfidz_halaqah_santris', [
            'halaqah_id' => $hq1->id,
            'santri_id' => $banin->id,
            'is_active' => true,
        ]);

        // Transfer Banin to Halaqah 2 -> auto-deactivates Halaqah 1 membership
        $this->actingAs($admin, 'web')
            ->post("/tahfidz/halaqah/{$hq2->id}/santri", [
                'santri_ids' => [$banin->id],
            ])
            ->assertRedirect();

        $this->assertFalse(
            TahfidzHalaqahSantri::where('halaqah_id', $hq1->id)
                ->where('santri_id', $banin->id)
                ->firstOrFail()
                ->is_active
        );

        $this->assertTrue(
            TahfidzHalaqahSantri::where('halaqah_id', $hq2->id)
                ->where('santri_id', $banin->id)
                ->firstOrFail()
                ->is_active
        );

        $this->assertSame($m2->id, $banin->tahfidzProfil->mustawa_aktif_id);

        // Update Profil Hafalan
        $this->actingAs($admin, 'web')
            ->put("/tahfidz/profil/{$banin->id}", [
                'total_hafalan_juz' => 4.0,
                'rincian_hafalan' => '30, 1-3',
                'juz_saat_ini' => 4,
                'halaman_saat_ini' => 65,
                'is_khatam' => false,
                'catatan_umum' => 'Lancar murajaah.',
            ])
            ->assertRedirect();

        $this->assertSame('4.0', $banin->tahfidzProfil->fresh()->total_hafalan_juz);
    }

    public function test_google_sheet_csv_preview_and_commit_import(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();

        User::factory()->create([
            'jabatan' => 'musyrif',
            'role' => 'musyrif',
            'nama_lengkap' => 'Ust Syukron',
        ]);

        $santri = Santri::create([
            'nis' => '2608201',
            'nama_lengkap' => 'Muhammad Muhadzab Taqistaqif',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $csvContent = implode("\n", [
            'Nama Santri,Jenis Kelamin,Kelas,Mustawa,Pembimbing,Total Hafalan,Rincian Hafalan,Juz Saat ini',
            'Muhammad Muhadzab Taqitsaqif,BANIN,8,II,Ust Syukron,5 Juz,"30,1,2,3,4",4',
        ]);
        $file = UploadedFile::fake()->createWithContent('master_database.csv', $csvContent);

        $previewRes = $this->actingAs($admin, 'web')
            ->postJson('/tahfidz/impor/preview', ['file' => $file])
            ->assertOk()
            ->json();

        $row = $previewRes['data']['rows'][0];
        $this->assertSame($santri->id, $row['santri_id']);
        $this->assertSame('suggested', $row['match_status']);
        $this->assertSame(5.0, (float) $row['total_hafalan_juz']);

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/impor/commit', [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'rows' => [$row],
            ])
            ->assertRedirect();

        $profil = TahfidzProfil::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame('5.0', $profil->total_hafalan_juz);
        $this->assertSame(4, $profil->juz_saat_ini);
        $this->assertDatabaseHas('tahfidz_halaqah_santris', [
            'santri_id' => $santri->id,
            'is_active' => true,
        ]);
    }
}
