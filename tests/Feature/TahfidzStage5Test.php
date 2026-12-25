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
use App\Models\TahfidzRaportKehadiran;
use App\Models\TahfidzRaportTahsin;
use App\Models\TahfidzSertifikat;
use App\Models\TahfidzSertifikatJuz;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TahfidzStage5Test extends TestCase
{
    use RefreshDatabase;

    private function signHeaders(string $method, string $path, string $key = 'test-portal-key', string $secret = 'test-portal-secret', ?int $timestamp = null): array
    {
        $ts = (string) ($timestamp ?? time());
        $payload = sprintf('%s.%s.%s', $ts, strtoupper($method), $path);

        return [
            'X-API-KEY' => $key,
            'X-TIMESTAMP' => $ts,
            'X-SIGNATURE' => hash_hmac('sha256', $payload, $secret),
        ];
    }

    public function test_cetak_tahfidz_status_lifecycle_rbac_and_a4_print_variants(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $pj = User::factory()->create(['jabatan' => 'pj_tahfidz', 'role' => 'pj_tahfidz']);
        $mudir = User::factory()->create(['jabatan' => 'mudir', 'role' => 'mudir']);
        $musyrif = User::factory()->create(['jabatan' => 'pengampu_tahfidz', 'role' => 'pengampu_tahfidz', 'nama_lengkap' => 'Ust. Muhaffizh Cetak']);
        $otherMusyrif = User::factory()->create(['jabatan' => 'pengampu_tahfidz', 'role' => 'pengampu_tahfidz']);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $santriM1 = Santri::create([
            'nis' => '2611001',
            'nama_lengkap' => 'Santri Cetak Tahsin',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
        ]);
        $santriM2 = Santri::create([
            'nis' => '2611002',
            'nama_lengkap' => 'Santri Cetak Tahfizh',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $hq1 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah Cetak M1',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $musyrif->id,
        ]);
        $hq2 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Cetak M2',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $musyrif->id,
        ]);

        TahfidzHalaqahSantri::create(['tahun_ajaran_id' => $ta->id, 'halaqah_id' => $hq1->id, 'santri_id' => $santriM1->id]);
        TahfidzHalaqahSantri::create(['tahun_ajaran_id' => $ta->id, 'halaqah_id' => $hq2->id, 'santri_id' => $santriM2->id]);
        TahfidzProfil::create(['santri_id' => $santriM2->id, 'mustawa_aktif_id' => $m2->id, 'total_hafalan_juz' => 4.0, 'rincian_hafalan' => '1-4']);

        $raportM1 = TahfidzRaport::create([
            'semester_id' => $semester->id,
            'santri_id' => $santriM1->id,
            'mustawa_id' => $m1->id,
            'halaqah_id' => $hq1->id,
            'muhaffizh_id' => $musyrif->id,
            'status' => 'draft',
        ]);
        TahfidzRaportTahsin::create([
            'tahfidz_raport_id' => $raportM1->id,
            'nilai_bacaan_halaman_acak' => 86,
            'nilai_halaman_talaqqi' => 88,
            'nilai_lainnya' => 84,
            'catatan' => 'Siap naik M2',
        ]);
        TahfidzRaportKehadiran::create([
            'tahfidz_raport_id' => $raportM1->id,
            'tahun' => (int) $ta->tahun_mulai,
            'bulan' => 7,
            'predikat' => 'A',
        ]);

        $raportM2 = TahfidzRaport::create([
            'semester_id' => $semester->id,
            'santri_id' => $santriM2->id,
            'mustawa_id' => $m2->id,
            'halaqah_id' => $hq2->id,
            'muhaffizh_id' => $musyrif->id,
            'total_juz_akhir' => 4.0,
            'rincian_hafalan_snapshot' => '1-4',
            'status' => 'draft',
        ]);
        TahfidzRaportKehadiran::create([
            'tahfidz_raport_id' => $raportM2->id,
            'tahun' => (int) $ta->tahun_mulai,
            'bulan' => 7,
            'total_sesi' => 20,
            'jumlah_hadir' => 17,
            'jumlah_sakit' => 1,
            'jumlah_izin' => 2,
            'jumlah_alpa' => 0,
            'predikat' => 'B',
        ]);
        TahfidzRaportJuz::create([
            'tahfidz_raport_id' => $raportM2->id,
            'juz_ke' => 4,
            'urutan' => 1,
            'nilai_tasmi' => 90,
            'nilai_munaqosyah' => 86,
            'penguji_id' => $admin->id,
            'penguji_nama_snapshot' => 'Ust. Admin',
        ]);

        $sertifikat = TahfidzSertifikat::create([
            'santri_id' => $santriM2->id,
            'semester_id' => $semester->id,
            'mustawa_id' => $m2->id,
            'jenis_ujian' => 'PTM',
            'paket_juz' => '1,2,3',
            'rata_rata_tasmi' => 88,
            'rata_rata_munaqosyah' => 86,
            'nilai_akhir' => 87,
            'no_sertifikat' => '010/PTM/2025',
            'no_bulan_keluar' => 'X / 2025',
            'status' => 'terbit',
        ]);
        TahfidzSertifikatJuz::create([
            'tahfidz_sertifikat_id' => $sertifikat->id,
            'juz_ke' => 1,
            'urutan' => 1,
            'nilai_tasmi' => 88,
            'nilai_munaqosyah' => 86,
            'penguji_id' => $admin->id,
            'penguji_nama_snapshot' => 'Ust. Admin',
        ]);

        // Musyrif can view index & finalize own halaqah, CANNOT publish or touch other halaqah
        $this->actingAs($musyrif, 'web')
            ->get("/tahfidz/cetak?semester_id={$semester->id}&halaqah_id={$hq1->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Tahfidz/Cetak/Index')
                ->where('canManageHalaqah', true)
                ->where('canPublishOrReopen', false)
            );

        $this->actingAs($musyrif, 'web')
            ->patch("/tahfidz/cetak/{$hq1->id}/status", [
                'semester_id' => $semester->id,
                'status' => 'final',
            ])
            ->assertRedirect();
        $this->assertSame('final', $raportM1->fresh()->status->value);
        $this->assertSame(86.0, (float) $raportM1->fresh()->nilai_akhir);

        $this->actingAs($musyrif, 'web')
            ->patch("/tahfidz/cetak/{$hq1->id}/status", [
                'semester_id' => $semester->id,
                'status' => 'published',
            ])
            ->assertForbidden();

        $this->actingAs($otherMusyrif, 'web')
            ->get("/tahfidz/cetak/santri/{$raportM1->id}")
            ->assertForbidden();

        // Mudir is read-only: can print, cannot change status
        $this->actingAs($mudir, 'web')
            ->patch("/tahfidz/cetak/{$hq2->id}/status", [
                'semester_id' => $semester->id,
                'status' => 'final',
            ])
            ->assertForbidden();

        $this->actingAs($mudir, 'web')
            ->get("/tahfidz/cetak/santri/{$raportM1->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Tahfidz/Cetak/PrintRaport')
                ->where('documents.0.mode', 'tahsin')
                ->where('documents.0.tahsin.nilai_bacaan_halaman_acak', 86)
            );

        // PJ Tahfidz can publish M2 and print batch & certificate
        $this->actingAs($pj, 'web')
            ->patch("/tahfidz/cetak/{$hq2->id}/status", [
                'semester_id' => $semester->id,
                'status' => 'published',
            ])
            ->assertRedirect();
        $this->assertSame('published', $raportM2->fresh()->status->value);
        $this->assertSame(88.0, (float) $raportM2->fresh()->nilai_akhir);

        $this->actingAs($pj, 'web')
            ->get("/tahfidz/cetak/halaqah/{$hq2->id}?semester_id={$semester->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Tahfidz/Cetak/PrintRaport')
                ->where('documents.0.mode', 'tahfizh')
                ->where('documents.0.santri.tingkat_kelas', '8')
                ->where('documents.0.kehadiran_ringkasan.total_sesi', 20)
                ->where('documents.0.kehadiran_ringkasan.jumlah_hadir', 17)
                ->where('documents.0.kehadiran_ringkasan.jumlah_sakit', 1)
                ->where('documents.0.kehadiran_ringkasan.jumlah_izin', 2)
                ->where('documents.0.kehadiran_ringkasan.jumlah_alpa', 0)
                ->where('documents.0.kehadiran_ringkasan.persentase_hadir', 85)
                ->has('documents.0.juz_ujians', 1)
                ->has('documents.0.sertifikats', 1)
            );

        $this->actingAs($pj, 'web')
            ->get("/tahfidz/cetak/sertifikat/{$sertifikat->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Tahfidz/Cetak/PrintSertifikat')
                ->where('sertifikats.0.no_sertifikat', '010/PTM/2025')
                ->has('sertifikats.0.juzs', 1)
            );
    }

    public function test_portal_wali_tahfidz_api_returns_only_published_raports_with_hmac_and_sanctum(): void
    {
        $this->seed(DatabaseSeeder::class);

        config([
            'services.portal_wali.api_key' => 'test-portal-key',
            'services.portal_wali.api_secret' => 'test-portal-secret',
        ]);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester1 = Semester::where('is_active', true)->firstOrFail();
        $semester2 = Semester::create([
            'tahun_ajaran_id' => $ta->id,
            'nama' => 'Genap',
            'kode_angka' => 2,
            'is_active' => false,
            'is_locked' => false,
            'titimangsa_raport' => now(),
            'kota_titimangsa' => 'Purwakarta',
        ]);

        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();
        $santri = Santri::create([
            'nis' => '2611999',
            'nama_lengkap' => 'Santri API Tahfidz',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);
        TahfidzProfil::create([
            'santri_id' => $santri->id,
            'mustawa_aktif_id' => $m2->id,
            'total_hafalan_juz' => 6.0,
            'rincian_hafalan' => '1-6',
        ]);

        // Unauthenticated request rejected
        $this->getJson("/api/v1/portal-wali/santri/{$santri->nis}/raport-tahfidz")->assertUnauthorized();

        // Final (not published) raport is hidden
        TahfidzRaport::create([
            'semester_id' => $semester1->id,
            'santri_id' => $santri->id,
            'mustawa_id' => $m2->id,
            'nilai_akhir' => 85,
            'predikat_akhir' => 'Jayyid Jiddan',
            'status' => 'final',
        ]);

        $this->withHeaders($this->signHeaders('GET', "/api/v1/portal-wali/santri/{$santri->nis}/raport-tahfidz"))
            ->getJson("/api/v1/portal-wali/santri/{$santri->nis}/raport-tahfidz")
            ->assertNotFound();

        // Published raport on semester 2 is accessible via HMAC and Sanctum
        $published = TahfidzRaport::create([
            'semester_id' => $semester2->id,
            'santri_id' => $santri->id,
            'mustawa_id' => $m2->id,
            'total_juz_akhir' => 6.0,
            'rincian_hafalan_snapshot' => '1-6',
            'rata_rata_tasmi' => 90,
            'rata_rata_munaqosyah' => 88,
            'nilai_akhir' => 89,
            'predikat_akhir' => 'Jayyid Jiddan',
            'status' => 'published',
        ]);

        TahfidzSertifikat::create([
            'santri_id' => $santri->id,
            'semester_id' => $semester2->id,
            'mustawa_id' => $m2->id,
            'jenis_ujian' => 'PAM',
            'paket_juz' => '1,2,3,4,5,6',
            'nilai_akhir' => 89,
            'no_sertifikat' => '099/PAM/2025',
            'status' => 'terbit',
        ]);

        $this->withHeaders($this->signHeaders('GET', "/api/v1/portal-wali/santri/{$santri->nis}/tahfidz/semesters"))
            ->getJson("/api/v1/portal-wali/santri/{$santri->nis}/tahfidz/semesters")
            ->assertOk()
            ->assertJsonCount(1, 'data.semesters')
            ->assertJsonPath('data.semesters.0.raport_id', $published->id);

        $this->withHeaders($this->signHeaders('GET', "/api/v1/portal-wali/santri/{$santri->nis}/raport-tahfidz"))
            ->getJson("/api/v1/portal-wali/santri/{$santri->nis}/raport-tahfidz")
            ->assertOk()
            ->assertJsonPath('data.raport.id', $published->id)
            ->assertJsonPath('data.raport.ringkasan_nilai.nilai_akhir', 89)
            ->assertJsonCount(1, 'data.sertifikats');

        // Requesting unpublished semester 1 explicitly -> 404
        $this->withHeaders($this->signHeaders('GET', "/api/v1/portal-wali/santri/{$santri->nis}/raport-tahfidz"))
            ->getJson("/api/v1/portal-wali/santri/{$santri->nis}/raport-tahfidz?semester_id={$semester1->id}")
            ->assertNotFound();

        // Sanctum Bearer token also works
        $admin = User::where('username', 'admin')->firstOrFail();
        $token = $admin->createToken('test-client')->plainTextToken;
        $this->withToken($token)
            ->getJson("/api/v1/portal-wali/santri/{$santri->nis}/raport-tahfidz")
            ->assertOk()
            ->assertJsonPath('data.raport.status', 'published');
    }
}
