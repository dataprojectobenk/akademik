<?php

namespace Tests\Feature;

use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzAbsensiSesi;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzPengaturan;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportKehadiran;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TahfidzRegressionAndRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private function signHeaders(string $method, string $path, string $key = 'test-portal-key', string $secret = 'test-portal-secret'): array
    {
        $ts = (string) time();
        $payload = sprintf('%s.%s.%s', $ts, strtoupper($method), $path);

        return [
            'X-API-KEY' => $key,
            'X-TIMESTAMP' => $ts,
            'X-SIGNATURE' => hash_hmac('sha256', $payload, $secret),
        ];
    }

    public function test_excel_penilaian_import_recalculates_preexisting_raports_accurately(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $pengampu = User::factory()->create(['jabatan' => 'pengampu_tahfidz', 'role' => 'pengampu_tahfidz']);
        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $santriM1 = Santri::create([
            'nis' => '2612001',
            'nama_lengkap' => 'Santri Preexisting Tahsin',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
        ]);
        $santriM2 = Santri::create([
            'nis' => '2612002',
            'nama_lengkap' => 'Santri Preexisting Tahfizh',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $hq1 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah Pre M1',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampu->id,
        ]);
        $hq2 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Pre M2',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampu->id,
        ]);

        TahfidzHalaqahSantri::create(['tahun_ajaran_id' => $ta->id, 'halaqah_id' => $hq1->id, 'santri_id' => $santriM1->id]);
        TahfidzHalaqahSantri::create(['tahun_ajaran_id' => $ta->id, 'halaqah_id' => $hq2->id, 'santri_id' => $santriM2->id]);

        // Pre-existing draft raports (e.g. already initialized from setoran/absensi)
        $raportM1 = TahfidzRaport::create([
            'semester_id' => $semester->id,
            'santri_id' => $santriM1->id,
            'mustawa_id' => $m1->id,
            'halaqah_id' => $hq1->id,
            'status' => 'draft',
        ]);
        $raportM2 = TahfidzRaport::create([
            'semester_id' => $semester->id,
            'santri_id' => $santriM2->id,
            'mustawa_id' => $m2->id,
            'halaqah_id' => $hq2->id,
            'status' => 'draft',
        ]);

        $csvTahsin = "NIS,Nama Santri,Halaqah,Nilai Bacaan Halaman Acak,Nilai Halaman Talaqqi,Nilai Lainnya,Naik Mustawa 2 (Ya/Tidak),Catatan\n"
            ."2612001,Santri Preexisting Tahsin,Halaqah Pre M1,85,91,88,Ya,Mantap\n";

        $previewTahsin = $this->actingAs($admin, 'web')
            ->postJson('/tahfidz/penilaian/impor/preview', [
                'file' => UploadedFile::fake()->createWithContent('pre_tahsin.csv', $csvTahsin),
                'semester_id' => $semester->id,
                'mode' => 'tahsin',
                'halaqah_id' => $hq1->id,
            ])
            ->assertOk();

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/penilaian/impor/commit', [
                'semester_id' => $semester->id,
                'mode' => 'tahsin',
                'rows' => $previewTahsin->json('data.rows'),
            ])
            ->assertRedirect();

        $raportM1->refresh();
        $this->assertSame(88.0, (float) $raportM1->nilai_akhir);
        $this->assertSame('Jayyid Jiddan', $raportM1->predikat_akhir);

        $csvTahfizh = "NIS,Nama Santri,Halaqah,Juz Ke-,Nilai Tasmi',Nilai Munaqosyah,Penguji,Tanggal Ujian (YYYY-MM-DD),Remedial (Ya/Tidak),Total Hafalan (Juz),Rincian Hafalan,Naik Mustawa (Ya/Tidak),Catatan\n"
            ."2612002,Santri Preexisting Tahfizh,Halaqah Pre M2,1,92,88,Ust. Penguji,2025-11-18,Tidak,3.0,\"1-3\",Ya,Bagus\n";

        $previewTahfizh = $this->actingAs($admin, 'web')
            ->postJson('/tahfidz/penilaian/impor/preview', [
                'file' => UploadedFile::fake()->createWithContent('pre_tahfizh.csv', $csvTahfizh),
                'semester_id' => $semester->id,
                'mode' => 'tahfizh',
                'halaqah_id' => $hq2->id,
            ])
            ->assertOk();

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/penilaian/impor/commit', [
                'semester_id' => $semester->id,
                'mode' => 'tahfizh',
                'rows' => $previewTahfizh->json('data.rows'),
            ])
            ->assertRedirect();

        $raportM2->refresh();
        $this->assertSame(90.0, (float) $raportM2->nilai_akhir);
        $this->assertSame('Mumtaz', $raportM2->predikat_akhir);
    }

    public function test_halaqah_transfer_syncs_draft_raport_and_locked_raport_resists_absensi_sync_and_import(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $musyrifA = User::factory()->create(['jabatan' => 'musyrif', 'role' => 'musyrif', 'nama_lengkap' => 'Ust. Awal']);
        $musyrifB = User::factory()->create(['jabatan' => 'musyrif', 'role' => 'musyrif', 'nama_lengkap' => 'Ust. Baru']);
        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $santri = Santri::create([
            'nis' => '2612003',
            'nama_lengkap' => 'Santri Pindah Halaqah',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $hqA = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah A',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $musyrifA->id,
        ]);
        $hqB = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah B',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $musyrifB->id,
        ]);

        $raport = TahfidzRaport::create([
            'semester_id' => $semester->id,
            'santri_id' => $santri->id,
            'mustawa_id' => $m1->id,
            'halaqah_id' => $hqA->id,
            'muhaffizh_id' => $musyrifA->id,
            'muhaffizh_nama_snapshot' => 'Ust. Awal',
            'status' => 'draft',
        ]);

        // Transfer santri to Halaqah B
        $this->actingAs($admin, 'web')
            ->post("/tahfidz/halaqah/{$hqB->id}/santri", [
                'santri_ids' => [$santri->id],
            ])
            ->assertRedirect();

        // Musyrif B opens Cetak index -> draft raport syncs to Halaqah B & Mustawa 2, allowing printRaport
        $this->actingAs($musyrifB, 'web')
            ->get("/tahfidz/cetak?semester_id={$semester->id}&halaqah_id={$hqB->id}")
            ->assertOk();

        $raport->refresh();
        $this->assertSame($hqB->id, $raport->halaqah_id);
        $this->assertSame($m2->id, $raport->mustawa_id);
        $this->assertSame('Ust. Baru', $raport->muhaffizh_nama_snapshot);

        $this->actingAs($musyrifB, 'web')
            ->get("/tahfidz/cetak/santri/{$raport->id}")
            ->assertOk();

        // Save note via Tahsin on hqA vs clearing note works; test locked raport resists absensi sync & import
        TahfidzRaportKehadiran::create([
            'tahfidz_raport_id' => $raport->id,
            'tahun' => (int) $ta->tahun_mulai,
            'bulan' => 10,
            'predikat' => 'A',
            'sumber_data' => 'manual',
        ]);
        $raport->update(['status' => 'final']);

        // Record daily attendance session with alpa in month 10 -> locked raport must NOT be overwritten
        $this->actingAs($musyrifB, 'web')
            ->post('/tahfidz/absensi/sesi', [
                'semester_id' => $semester->id,
                'halaqah_id' => $hqB->id,
                'tanggal' => "{$ta->tahun_mulai}-10-05",
                'waktu_sesi' => 'subuh',
                'exceptions' => [
                    ['santri_id' => $santri->id, 'status' => 'alpa', 'keterangan' => 'Bolos'],
                ],
            ])
            ->assertRedirect();

        $kh = TahfidzRaportKehadiran::where('tahfidz_raport_id', $raport->id)->where('bulan', 10)->firstOrFail();
        $this->assertSame('A', $kh->predikat?->value);
        $this->assertSame('manual', $kh->sumber_data);

        // Excel absensi import preview marks locked raport invalid
        $csvAbsensi = "NIS,Nama Santri,Halaqah,Bulan,Tahun,Total Sesi,Hadir,Sakit,Izin,Alpa,Terlambat,Predikat (A/B/C/D),Catatan\n"
            ."2612003,Santri Pindah Halaqah,Halaqah B,10,{$ta->tahun_mulai},20,10,0,0,10,0,D,Test\n";

        $this->actingAs($admin, 'web')
            ->postJson('/tahfidz/absensi/impor/preview', [
                'file' => UploadedFile::fake()->createWithContent('absensi_locked.csv', $csvAbsensi),
                'semester_id' => $semester->id,
                'bulan' => 10,
                'tahun' => (int) $ta->tahun_mulai,
            ])
            ->assertOk()
            ->assertJsonPath('data.summary.valid', 0)
            ->assertJsonPath('data.summary.invalid', 1);

        // Halaqah with absensi sessions cannot be deleted
        $this->assertTrue(TahfidzAbsensiSesi::where('halaqah_id', $hqB->id)->exists());
        $this->actingAs($admin, 'web')
            ->delete("/tahfidz/halaqah/{$hqB->id}")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('tahfidz_halaqahs', ['id' => $hqB->id]);
    }

    public function test_tahsin_note_can_be_cleared_and_cetak_kehadiran_counts_only_active_months(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $pengampu = User::factory()->create(['jabatan' => 'pengampu_tahfidz', 'role' => 'pengampu_tahfidz']);
        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();

        $santri = Santri::create([
            'nis' => '2612004',
            'nama_lengkap' => 'Santri Clear Note',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
        ]);

        $hq1 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah Note M1',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampu->id,
        ]);
        TahfidzHalaqahSantri::create(['tahun_ajaran_id' => $ta->id, 'halaqah_id' => $hq1->id, 'santri_id' => $santri->id]);

        // Save note then clear it
        $this->actingAs($pengampu, 'web')
            ->put("/tahfidz/penilaian/{$hq1->id}/tahsin", [
                'semester_id' => $semester->id,
                'entries' => [
                    ['santri_id' => $santri->id, 'nilai_bacaan_halaman_acak' => 85, 'catatan' => 'Catatan awal'],
                ],
            ])
            ->assertRedirect();

        $raport = TahfidzRaport::where('semester_id', $semester->id)->where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame('Catatan awal', $raport->catatan_muhaffizh);

        $this->actingAs($pengampu, 'web')
            ->put("/tahfidz/penilaian/{$hq1->id}/tahsin", [
                'semester_id' => $semester->id,
                'entries' => [
                    ['santri_id' => $santri->id, 'nilai_bacaan_halaman_acak' => 85, 'catatan' => ''],
                ],
            ])
            ->assertRedirect();

        $this->assertNull($raport->fresh()->catatan_muhaffizh);

        // Create 4 kehadiran months then switch setting to triwulan (3 months) -> cetak shows 3/3 not 4/3
        foreach ([7, 8, 9, 10] as $bulan) {
            TahfidzRaportKehadiran::create([
                'tahfidz_raport_id' => $raport->id,
                'tahun' => (int) $ta->tahun_mulai,
                'bulan' => $bulan,
                'predikat' => 'A',
            ]);
        }

        TahfidzPengaturan::firstOrFail()->update([
            'mode_periode_kehadiran' => 'triwulan',
            'bulan_kehadiran_aktif' => null,
        ]);

        $this->actingAs($admin, 'web')
            ->get("/tahfidz/cetak?semester_id={$semester->id}&halaqah_id={$hq1->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('raportRows.0.kehadiran_total', 3)
                ->where('raportRows.0.kehadiran_filled', 3)
            );
    }

    public function test_tahfidz_web_heavy_and_portal_wali_api_endpoints_enforce_rate_limiting(): void
    {
        $this->seed(DatabaseSeeder::class);

        config([
            'services.portal_wali.api_key' => 'test-portal-key',
            'services.portal_wali.api_secret' => 'test-portal-secret',
        ]);

        $admin = User::where('username', 'admin')->firstOrFail();
        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $santri = Santri::create([
            'nis' => '2612099',
            'nama_lengkap' => 'Santri Rate Limit',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);
        TahfidzProfil::create([
            'santri_id' => $santri->id,
            'mustawa_aktif_id' => $m2->id,
            'total_hafalan_juz' => 2.0,
        ]);
        TahfidzRaport::create([
            'semester_id' => $semester->id,
            'santri_id' => $santri->id,
            'mustawa_id' => $m2->id,
            'status' => 'published',
        ]);

        // 1. tahfidz-heavy rate limiter (20/min) on web import preview
        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($admin, 'web')
                ->postJson('/tahfidz/impor/preview', [])
                ->assertStatus(422);
        }

        $this->actingAs($admin, 'web')
            ->postJson('/tahfidz/impor/preview', [])
            ->assertStatus(429)
            ->assertJsonStructure(['message']);

        // 2. api-sensitive rate limiter (20/min) on Portal Wali Tahfidz API
        $path = "/api/v1/portal-wali/santri/{$santri->nis}/raport-tahfidz";
        for ($i = 0; $i < 20; $i++) {
            $this->withHeaders($this->signHeaders('GET', $path))
                ->getJson($path)
                ->assertOk();
        }

        $this->withHeaders($this->signHeaders('GET', $path))
            ->getJson($path)
            ->assertStatus(429)
            ->assertJsonStructure(['message']);
    }
}
