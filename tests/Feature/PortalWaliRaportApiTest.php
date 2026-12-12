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
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalWaliRaportApiTest extends TestCase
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

    public function test_portal_wali_api_rejects_unauthenticated_and_invalid_hmac_requests(): void
    {
        config([
            'services.portal_wali.api_key' => 'test-portal-key',
            'services.portal_wali.api_secret' => 'test-portal-secret',
        ]);

        // Tanpa header & tanpa bearer token
        $this->getJson('/api/v1/portal-wali/santri/261001/semesters')->assertUnauthorized();

        // API Key salah
        $this->withHeaders($this->signHeaders('GET', '/api/v1/portal-wali/santri/261001/semesters', 'wrong-key'))
            ->getJson('/api/v1/portal-wali/santri/261001/semesters')
            ->assertUnauthorized();

        // Timestamp kedaluwarsa (> 300 detik)
        $this->withHeaders($this->signHeaders('GET', '/api/v1/portal-wali/santri/261001/semesters', timestamp: time() - 600))
            ->getJson('/api/v1/portal-wali/santri/261001/semesters')
            ->assertUnauthorized();

        // Signature dimodifikasi
        $headers = $this->signHeaders('GET', '/api/v1/portal-wali/santri/261001/semesters');
        $headers['X-SIGNATURE'] = 'tampered';
        $this->withHeaders($headers)
            ->getJson('/api/v1/portal-wali/santri/261001/semesters')
            ->assertUnauthorized();
    }

    public function test_portal_wali_api_returns_only_published_raports_via_hmac_or_sanctum(): void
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

        $wali = User::where('username', 'alvy')->firstOrFail();
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'ulya',
            'tingkat_kelas' => 11,
            'nama_kelas' => '11 Ulya Portal Test',
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $wali->id,
            'kkm_default' => 60,
        ]);

        $santri = Santri::create([
            'nis' => '267701',
            'nisn' => '0088991100',
            'nama_lengkap' => 'Abdullah Portal',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 11,
            'status_santri' => 'aktif',
        ]);
        KelasSantri::create([
            'kelas_id' => $kelas->id,
            'santri_id' => $santri->id,
            'no_urut' => 1,
            'status' => 'aktif',
        ]);

        $mapel = MataPelajaran::where('kode', 'TRK')->firstOrFail();
        $km = KelasMataPelajaran::create([
            'kelas_id' => $kelas->id,
            'semester_id' => $semester1->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_pengampu_id' => $wali->id,
            'kkm' => 60,
            'bobot_uh' => 30,
            'bobot_pts' => 30,
            'bobot_pas' => 40,
            'urutan' => 1,
            'status_input' => 'terkunci',
        ]);

        // Raport semester 1 masih "final" (BELUM published -> tidak boleh tampil!)
        $raportS1 = Raport::create([
            'santri_id' => $santri->id,
            'semester_id' => $semester1->id,
            'kelas_id' => $kelas->id,
            'status' => 'final',
            'jumlah_nilai' => 88,
            'rata_rata_nilai' => 88,
            'peringkat' => 1,
            'catatan_asatidz' => 'Belum boleh terlihat wali',
        ]);
        RaportNilai::create([
            'raport_id' => $raportS1->id,
            'kelas_mata_pelajaran_id' => $km->id,
            'nilai_akademik' => 88,
            'predikat_minat' => 'A',
            'kkm_snapshot' => 60,
        ]);

        // Saat masih final -> daftar semester kosong & detail raport 404
        $this->withHeaders($this->signHeaders('GET', '/api/v1/portal-wali/santri/267701/semesters'))
            ->getJson('/api/v1/portal-wali/santri/267701/semesters')
            ->assertOk()
            ->assertJsonPath('data.santri.nama_lengkap', 'Abdullah Portal')
            ->assertJsonCount(0, 'data.semesters');

        $this->withHeaders($this->signHeaders('GET', '/api/v1/portal-wali/santri/267701/raport'))
            ->getJson('/api/v1/portal-wali/santri/267701/raport')
            ->assertNotFound();

        // Publikasikan raport semester 1; tambahkan raport semester 2 masih draft
        $raportS1->update(['status' => 'published', 'finalized_at' => now()]);
        Raport::create([
            'santri_id' => $santri->id,
            'semester_id' => $semester2->id,
            'kelas_id' => $kelas->id,
            'status' => 'draft',
            'catatan_asatidz' => 'Draft tidak boleh tampil',
        ]);

        // Semesters endpoint hanya mengembalikan 1 semester (published)
        $this->withHeaders($this->signHeaders('GET', '/api/v1/portal-wali/santri/267701/semesters'))
            ->getJson('/api/v1/portal-wali/santri/267701/semesters')
            ->assertOk()
            ->assertJsonCount(1, 'data.semesters')
            ->assertJsonPath('data.semesters.0.semester_id', $semester1->id);

        // Raport endpoint mengembalikan detail lengkap raport semester 1
        $this->withHeaders($this->signHeaders('GET', '/api/v1/portal-wali/santri/267701/raport'))
            ->getJson("/api/v1/portal-wali/santri/267701/raport?semester_id={$semester1->id}")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.raport.santri.nama_lengkap', 'Abdullah Portal')
            ->assertJsonPath('data.raport.mapel_pokok.0.nilai_akademik', 88)
            ->assertJsonPath('data.raport.rekap.peringkat', 1)
            ->assertJsonCount(1, 'data.available_semesters');

        // Meminta semester 2 yang masih draft -> 404
        $this->withHeaders($this->signHeaders('GET', '/api/v1/portal-wali/santri/267701/raport'))
            ->getJson("/api/v1/portal-wali/santri/267701/raport?semester_id={$semester2->id}")
            ->assertNotFound();

        // Jalur 2: Token Sanctum milik admin aktif juga diizinkan
        $admin = User::factory()->create([
            'username' => 'admin_api_rapor',
            'password' => Hash::make('secret123'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $token = $admin->createToken('portal-client', ['*'], now()->addDay())->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/portal-wali/santri/267701/raport')
            ->assertOk()
            ->assertJsonPath('data.raport.santri.nis', '267701');
    }
}
