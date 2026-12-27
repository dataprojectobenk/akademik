<?php

namespace Tests\Feature;

use App\Enums\Kesehatan\StatusPerawatanKesehatan;
use App\Enums\Kesehatan\StatusVerifikasiKesehatan;
use App\Enums\Pesantren\JenisPeminjamanSarpras;
use App\Enums\Pesantren\KategoriLokasiSarpras;
use App\Enums\Pesantren\StatusLaporanSarpras;
use App\Enums\Pesantren\StatusPeminjamanSarpras;
use App\Enums\Pesantren\UrgensiLaporanSarpras;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\KesehatanPerawatan;
use App\Models\MataPelajaran;
use App\Models\Santri;
use App\Models\SarprasLaporan;
use App\Models\SarprasLokasi;
use App\Models\SarprasPeminjaman;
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

class RoleDashboardAndProgressTest extends TestCase
{
    use RefreshDatabase;

    private function makeRoleUser(string $role, ?string $jabatan = null, bool $isPengajar = false): User
    {
        return User::factory()->create([
            'role' => $role,
            'jabatan' => $jabatan ?? $role,
            'is_pengajar' => $isPengajar,
            'is_active' => true,
        ]);
    }

    public function test_progress_erapor_is_accessible_only_by_admin_mudir_and_wali_kelas_with_proper_scope(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();

        $admin = $this->makeRoleUser('super_admin', 'staff_tu');
        $mudir = $this->makeRoleUser('mudir', 'mudir');
        $waliA = $this->makeRoleUser('wali_kelas', 'wali_kelas', true);
        $ustadz = $this->makeRoleUser('ustadz', 'pengajar', true);
        $pjTahfidz = $this->makeRoleUser('pj_tahfidz', 'pj_tahfidz', true);
        $kesehatan = $this->makeRoleUser('kesehatan', 'kesehatan');
        $sarpras = $this->makeRoleUser('sarpras', 'sarpras');
        $musyrif = $this->makeRoleUser('musyrif', 'musyrif');
        $pengampuTahfidz = $this->makeRoleUser('pengampu_tahfidz', 'pengampu_tahfidz', true);

        $kelasA = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'nama_kelas' => '7A Progress',
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $waliA->id,
        ]);
        $kelasB = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'nama_kelas' => '8B Progress',
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $admin->id,
        ]);

        $santri = Santri::create(['nis' => '2700101', 'nama_lengkap' => 'Santri Rombel A', 'jenis_kelamin' => 'L']);
        KelasSantri::create(['kelas_id' => $kelasA->id, 'santri_id' => $santri->id, 'status' => 'aktif']);

        $mapel = MataPelajaran::firstOrFail();
        KelasMataPelajaran::create([
            'kelas_id' => $kelasA->id,
            'semester_id' => $semester->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_pengampu_id' => $ustadz->id,
            'kkm' => 75,
            'status_input' => 'proses',
        ]);
        KelasMataPelajaran::create([
            'kelas_id' => $kelasB->id,
            'semester_id' => $semester->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_pengampu_id' => $ustadz->id,
            'kkm' => 75,
            'status_input' => 'belum_mulai',
        ]);

        // Peran yang tidak berhak membuka Progress E-Rapor harus mendapat 403
        foreach ([$ustadz, $pjTahfidz, $kesehatan, $sarpras, $musyrif, $pengampuTahfidz] as $deniedUser) {
            $this->actingAs($deniedUser, 'web')->get('/rapor/progress')->assertForbidden();
        }

        // Admin & Mudir dapat mengakses seluruh rombel
        foreach ([$admin, $mudir] as $globalUser) {
            $this->actingAs($globalUser, 'web')
                ->get('/rapor/progress')
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->component('Rapor/Progress/Index')
                    ->where('scopeLabel', "Seluruh Rombel Ma'had")
                    ->where('stats.total_kelas', Kelas::where('tahun_ajaran_id', $ta->id)->count())
                );
        }

        // Wali kelas hanya melihat rombel binaannya sendiri
        $this->actingAs($waliA, 'web')
            ->get('/rapor/progress')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Rapor/Progress/Index')
                ->where('scopeLabel', 'Rombel Binaan Wali Kelas')
                ->has('kelasList', 1)
                ->where('kelasList.0.nama_kelas', '7A Progress')
            );
    }

    public function test_progress_tahfidz_is_accessible_only_by_admin_mudir_and_pj_tahfidz(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();

        $admin = $this->makeRoleUser('super_admin', 'staff_tu');
        $mudir = $this->makeRoleUser('mudir', 'mudir');
        $pjTahfidz = $this->makeRoleUser('pj_tahfidz', 'pj_tahfidz', true);
        $wali = $this->makeRoleUser('wali_kelas', 'wali_kelas', true);
        $ustadz = $this->makeRoleUser('ustadz', 'pengajar', true);
        $pengampuTahfidz = $this->makeRoleUser('pengampu_tahfidz', 'pengampu_tahfidz', true);
        $kesehatan = $this->makeRoleUser('kesehatan', 'kesehatan');
        $sarpras = $this->makeRoleUser('sarpras', 'sarpras');

        $santri = Santri::create(['nis' => '2700201', 'nama_lengkap' => 'Santri Tahfidz Test', 'jenis_kelamin' => 'L']);
        $hq = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah Progress Test',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampuTahfidz->id,
        ]);
        TahfidzHalaqahSantri::create(['tahun_ajaran_id' => $ta->id, 'halaqah_id' => $hq->id, 'santri_id' => $santri->id]);

        foreach ([$wali, $ustadz, $pengampuTahfidz, $kesehatan, $sarpras] as $deniedUser) {
            $this->actingAs($deniedUser, 'web')->get('/tahfidz/progress')->assertForbidden();
        }

        foreach ([$admin, $mudir, $pjTahfidz] as $allowedUser) {
            $this->actingAs($allowedUser, 'web')
                ->get('/tahfidz/progress')
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->component('Tahfidz/Progress/Index')
                    ->has('mustawaSummary')
                    ->has('halaqahProgress')
                );
        }
    }

    public function test_role_specific_dashboards_render_relevant_sections_for_each_primary_role(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();

        $admin = $this->makeRoleUser('super_admin', 'staff_tu');
        $mudir = $this->makeRoleUser('mudir', 'mudir');
        $pjTahfidz = $this->makeRoleUser('pj_tahfidz', 'pj_tahfidz', true);
        $kesehatan = $this->makeRoleUser('kesehatan', 'kesehatan');
        $sarpras = $this->makeRoleUser('sarpras', 'sarpras');
        $ustadz = $this->makeRoleUser('ustadz', 'pengajar', true);
        $wali = $this->makeRoleUser('wali_kelas', 'wali_kelas', true);

        $kelas = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'nama_kelas' => '9A RoleDash',
            'jenjang' => 'wustha',
            'tingkat_kelas' => 9,
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $wali->id,
        ]);

        $mapel = MataPelajaran::firstOrFail();
        KelasMataPelajaran::create([
            'kelas_id' => $kelas->id,
            'semester_id' => $semester->id,
            'mata_pelajaran_id' => $mapel->id,
            'guru_pengampu_id' => $ustadz->id,
            'kkm' => 75,
            'status_input' => 'belum_mulai',
        ]);

        $santri = Santri::create(['nis' => '2700301', 'nama_lengkap' => 'Santri UKS Test', 'jenis_kelamin' => 'L']);
        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santri->id, 'status' => 'aktif']);

        KesehatanPerawatan::create([
            'semester_id' => $semester->id,
            'santri_id' => $santri->id,
            'tanggal_mulai' => now()->toDateString(),
            'status_perawatan' => StatusPerawatanKesehatan::DirawatUks,
            'keluhan_awal' => 'Pusing dan demam',
            'sumber' => 'kbm_jurnal',
            'status_verifikasi' => StatusVerifikasiKesehatan::Pending,
            'dilaporkan_oleh' => $ustadz->id,
        ]);

        $lokasi = SarprasLokasi::create([
            'kode' => 'KLS-9A-TEST',
            'nama' => 'Ruang Kelas 9A Test',
            'kategori' => KategoriLokasiSarpras::Kelas,
            'is_active' => true,
        ]);
        SarprasLaporan::create([
            'kode_tiket' => 'SRP-TEST-001',
            'semester_id' => $semester->id,
            'lokasi_id' => $lokasi->id,
            'pelapor_id' => $wali->id,
            'urgensi' => UrgensiLaporanSarpras::Tinggi,
            'judul' => 'Lampu Kelas Mati',
            'uraian' => 'Dua lampu neon tidak menyala.',
            'jumlah_terdampak' => 2,
            'status' => StatusLaporanSarpras::Dilaporkan,
            'tanggal_lapor' => now()->toDateString(),
        ]);
        SarprasPeminjaman::create([
            'kode_peminjaman' => 'PJM-TEST-001',
            'semester_id' => $semester->id,
            'lokasi_id' => $lokasi->id,
            'pemohon_id' => $ustadz->id,
            'jenis' => JenisPeminjamanSarpras::PeminjamanAset,
            'nama_kebutuhan' => 'Proyektor',
            'jumlah' => 1,
            'keperluan' => 'Presentasi materi',
            'tanggal_pakai' => now()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDay()->toDateString(),
            'status' => StatusPeminjamanSarpras::Menunggu,
        ]);

        // Admin / TU
        $this->actingAs($admin, 'web')->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
            ->where('roleDashboard.is_multi_role', false)
            ->has('roleDashboard.sections.super_admin.kpis')
            ->has('roleDashboard.sections.super_admin.raport_summary')
            ->where('roleDashboard.sections.super_admin.queues.uks_pending', fn ($v) => $v >= 1)
        );

        // Mudir
        $this->actingAs($mudir, 'web')->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
            ->has('roleDashboard.sections.mudir.kpis')
            ->has('roleDashboard.sections.mudir.sarpras_kritis')
        );

        // Pengampu Mapel
        $this->actingAs($ustadz, 'web')->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
            ->has('roleDashboard.sections.ustadz.mapels', 1)
            ->where('roleDashboard.sections.ustadz.kpis.total_mapel', 1)
        );

        // Wali Kelas
        $this->actingAs($wali, 'web')->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
            ->where('roleDashboard.sections.wali_kelas.has_kelas', true)
            ->has('roleDashboard.sections.wali_kelas.kelas_cards', 1)
            ->where('roleDashboard.sections.wali_kelas.kelas_cards.0.nama_kelas', '9A RoleDash')
        );

        // Sarpras
        $this->actingAs($sarpras, 'web')->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
            ->where('roleDashboard.sections.sarpras.kpis.tiket_baru', fn ($v) => $v >= 1)
            ->where('roleDashboard.sections.sarpras.kpis.pinjam_aktif', fn ($v) => $v >= 1)
        );

        // PJ Tahfidz
        $this->actingAs($pjTahfidz, 'web')->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
            ->has('roleDashboard.sections.pj_tahfidz.kpis')
            ->has('roleDashboard.sections.pj_tahfidz.mustawa_ringkas')
        );

        // PJ Kesehatan
        $this->actingAs($kesehatan, 'web')->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
            ->where('roleDashboard.sections.kesehatan.kpis.pending', fn ($v) => $v >= 1)
            ->has('roleDashboard.sections.kesehatan.antrean_pending')
        );
    }

    public function test_rangkap_peran_dashboard_combines_sections_and_maintains_strict_scopes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();

        // Skenario 1: Mudir merangkap Pengampu Mapel 1 mata pelajaran
        $mudirPengajar = $this->makeRoleUser('mudir', 'mudir', true);
        $mudirPengajar->syncRoles(['mudir', 'ustadz'], 'mudir');

        $otherGuru = $this->makeRoleUser('ustadz', 'pengajar', true);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'nama_kelas' => '12A Multi',
            'jenjang' => 'ulya',
            'tingkat_kelas' => 12,
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $otherGuru->id,
        ]);
        $mapelMudir = MataPelajaran::firstOrFail();
        $mapelLain = MataPelajaran::where('id', '!=', $mapelMudir->id)->firstOrFail();

        KelasMataPelajaran::create([
            'kelas_id' => $kelas->id,
            'semester_id' => $semester->id,
            'mata_pelajaran_id' => $mapelMudir->id,
            'guru_pengampu_id' => $mudirPengajar->id,
            'kkm' => 75,
            'status_input' => 'belum_mulai',
        ]);
        KelasMataPelajaran::create([
            'kelas_id' => $kelas->id,
            'semester_id' => $semester->id,
            'mata_pelajaran_id' => $mapelLain->id,
            'guru_pengampu_id' => $otherGuru->id,
            'kkm' => 75,
            'status_input' => 'belum_mulai',
        ]);

        $this->actingAs($mudirPengajar, 'web')
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('roleDashboard.is_multi_role', true)
                ->has('roleDashboard.sections.mudir')
                ->has('roleDashboard.sections.ustadz.mapels', 1)
                ->where('roleDashboard.sections.ustadz.mapels.0.guru_pengampu_id', $mudirPengajar->id)
            );

        // Skenario 2: Ustadzah pembina (pengampu_tahfidz + wali_kelas + ustadz)
        $pembina = $this->makeRoleUser('pengampu_tahfidz', 'pengampu_tahfidz', true);
        $pembina->syncRoles(['pengampu_tahfidz', 'wali_kelas', 'ustadz'], 'pengampu_tahfidz');

        $kelasPembina = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'nama_kelas' => '8A Banat Multi',
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'jenis_kelamin' => 'P',
            'wali_kelas_id' => $pembina->id,
        ]);
        KelasMataPelajaran::create([
            'kelas_id' => $kelasPembina->id,
            'semester_id' => $semester->id,
            'mata_pelajaran_id' => $mapelMudir->id,
            'guru_pengampu_id' => $pembina->id,
            'kkm' => 75,
            'status_input' => 'proses',
        ]);
        TahfidzHalaqah::create([
            'tahun_ajaran_id' => $ta->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah Banat Multi',
            'jenis_kelamin' => 'P',
            'muhaffizh_id' => $pembina->id,
        ]);

        $this->actingAs($pembina, 'web')
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('roleDashboard.is_multi_role', true)
                ->has('roleDashboard.sections.wali_kelas')
                ->has('roleDashboard.sections.ustadz')
                ->has('roleDashboard.sections.pengampu_tahfidz')
            );

        // Pembina berhak akses /rapor/progress (hanya kelasnya), tapi dilarang buka /tahfidz/progress (hanya PJ Tahfidz/Mudir/Admin)
        $this->actingAs($pembina, 'web')
            ->get('/rapor/progress')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('kelasList', 1)
                ->where('kelasList.0.nama_kelas', '8A Banat Multi')
            );
        $this->actingAs($pembina, 'web')->get('/tahfidz/progress')->assertForbidden();
    }
}
