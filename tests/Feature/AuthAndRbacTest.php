<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Santri;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_user_can_login_with_username_and_access_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create([
            'username' => 'ustadz_bima',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'username' => 'ustadz_bima',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user, 'web');

        $this->get('/dashboard')->assertOk();
    }

    public function test_inactive_or_credential_less_user_cannot_login(): void
    {
        User::factory()->create([
            'username' => 'nonaktif',
            'password' => Hash::make('secret123'),
            'is_active' => false,
        ]);

        User::factory()->withoutCredentials()->create([
            'nama_lengkap' => 'Tanpa Akun',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'username' => 'nonaktif',
            'password' => 'secret123',
        ])->assertSessionHasErrors('username');

        $this->post('/login', [
            'username' => '',
            'password' => 'secret123',
        ])->assertSessionHasErrors('username');

        $this->assertGuest('web');
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'username' => 'admin_test',
            'password' => Hash::make('correct-password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'username' => 'admin_test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('username');
        }

        $this->post('/login', [
            'username' => 'admin_test',
            'password' => 'correct-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest('web');
    }

    public function test_rbac_middleware_restricts_access_by_role(): void
    {
        Route::middleware(['web', 'auth:web', 'role:super_admin'])->get('/test-admin-only', fn () => response('ok'));

        $ustadz = User::factory()->create(['role' => 'ustadz', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);

        $this->actingAs($ustadz, 'web')
            ->get('/test-admin-only')
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->get('/test-admin-only')
            ->assertOk();
    }

    public function test_tahfidz_routes_are_restricted_to_tahfidz_roles_and_mudir_cetak_only(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ustadz = User::factory()->create(['role' => 'ustadz', 'is_active' => true]);
        $musyrif = User::factory()->create(['role' => 'musyrif', 'is_active' => true]);
        $wali = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);
        $mudir = User::factory()->create(['role' => 'mudir', 'is_active' => true]);
        $pj = User::factory()->create(['role' => 'pj_tahfidz', 'is_active' => true]);
        $pengampu = User::factory()->create(['role' => 'pengampu_tahfidz', 'is_active' => true]);

        $tahfidzRoutes = [
            '/tahfidz/halaqah',
            '/tahfidz/pengaturan',
            '/tahfidz/setoran',
            '/tahfidz/absensi',
            '/tahfidz/penilaian',
            '/tahfidz/sertifikasi',
            '/tahfidz/cetak',
        ];

        foreach ([$ustadz, $musyrif, $wali] as $nonTahfidzUser) {
            foreach ($tahfidzRoutes as $url) {
                $this->actingAs($nonTahfidzUser, 'web')->get($url)->assertForbidden();
            }
        }

        // Mudir hanya boleh lihat & cetak raport tahfidz (baca-saja), ditolak pada operasional tahfidz lainnya
        $this->actingAs($mudir, 'web')->get('/tahfidz/cetak')->assertOk();
        foreach (['/tahfidz/halaqah', '/tahfidz/pengaturan', '/tahfidz/setoran', '/tahfidz/absensi', '/tahfidz/penilaian', '/tahfidz/sertifikasi'] as $url) {
            $this->actingAs($mudir, 'web')->get($url)->assertForbidden();
        }

        // PJ Tahfidz & Pengampu Tahfidz memiliki akses sesuai perannya
        $this->actingAs($pj, 'web')->get('/tahfidz/halaqah')->assertOk();
        $this->actingAs($pj, 'web')->get('/tahfidz/pengaturan')->assertOk();
        $this->actingAs($pj, 'web')->get('/tahfidz/cetak')->assertOk();
        $this->actingAs($pengampu, 'web')->get('/tahfidz/setoran')->assertOk();
        $this->actingAs($pengampu, 'web')->get('/tahfidz/absensi')->assertOk();
        $this->actingAs($pengampu, 'web')->get('/tahfidz/penilaian')->assertOk();
        $this->actingAs($pengampu, 'web')->get('/tahfidz/sertifikasi')->assertOk();
        $this->actingAs($pengampu, 'web')->get('/tahfidz/cetak')->assertOk();
        $this->actingAs($pengampu, 'web')->get('/tahfidz/halaqah')->assertForbidden();
    }

    public function test_pengampu_tahfidz_santri_scope_and_strict_kenaikan_and_jabatan_routes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();

        $pengampuA = User::factory()->create(['role' => 'pengampu_tahfidz', 'is_active' => true]);
        $pengampuB = User::factory()->create(['role' => 'pengampu_tahfidz', 'is_active' => true]);

        $santriA = Santri::create(['nis' => '2699001', 'nama_lengkap' => 'Santri Binaan A', 'jenis_kelamin' => 'L']);
        $santriB = Santri::create(['nis' => '2699002', 'nama_lengkap' => 'Santri Binaan B', 'jenis_kelamin' => 'L']);

        $hqA = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah Scope A',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampuA->id,
        ]);
        $hqB = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah Scope B',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampuB->id,
        ]);
        TahfidzHalaqahSantri::create(['tahun_ajaran_id' => $ta->id, 'halaqah_id' => $hqA->id, 'santri_id' => $santriA->id]);
        TahfidzHalaqahSantri::create(['tahun_ajaran_id' => $ta->id, 'halaqah_id' => $hqB->id, 'santri_id' => $santriB->id]);

        // Pengampu A hanya melihat santri di halaqahnya sendiri pada /santri
        $this->actingAs($pengampuA, 'web')
            ->get('/santri')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Master/Santri/Index')
                ->has('santris.data', 1)
                ->where('santris.data.0.nis', '2699001')
            );

        // Pengampu Tahfidz tidak menerima rombel & mapel akademik pada /dashboard
        $this->actingAs($pengampuA, 'web')
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('stats.total_santri_aktif', 1)
                ->has('kelasList', 0)
                ->has('mapelProgress', 0)
            );

        // Role kustom hanya dengan santri.manage & asatidz.manage tetap tidak boleh membuka kenaikan-kelas & jabatan-akses
        Role::create([
            'kode' => 'operator_santri',
            'nama' => 'Operator Santri',
            'permissions' => ['dashboard.view', 'santri.view', 'santri.manage', 'asatidz.manage'],
            'is_system' => false,
            'is_active' => true,
            'urutan' => 99,
        ]);
        $operator = User::factory()->create(['role' => 'operator_santri', 'is_active' => true]);

        $this->actingAs($operator, 'web')->get('/kenaikan-kelas')->assertForbidden();
        $this->actingAs($operator, 'web')->get('/jabatan-akses')->assertForbidden();
        $this->actingAs($operator, 'web')->get('/asatidz')->assertOk();
    }
}
