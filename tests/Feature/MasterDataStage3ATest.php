<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\MataPelajaran;
use App\Models\PengaturanLembaga;
use App\Models\Raport;
use App\Models\Role;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\TestCase;

class MasterDataStage3ATest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_restricts_master_data_mutations_and_data_transfer_to_super_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ustadz = User::factory()->create([
            'username' => 'ustadz_uji',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_active' => true,
        ]);

        $wali = User::where('username', 'alvy')->firstOrFail();

        $this->actingAs($ustadz, 'web')->get('/santri')->assertForbidden();
        $this->actingAs($ustadz, 'web')->get('/asatidz')->assertForbidden();
        $this->actingAs($ustadz, 'web')->get('/kurikulum')->assertForbidden();
        $this->actingAs($ustadz, 'web')->get('/impor-ekspor')->assertForbidden();

        // Wali kelas boleh melihat daftar santri kelasnya, tapi tidak boleh mutasi atau akses halaman impor/ekspor
        $this->actingAs($wali, 'web')->get('/santri')->assertOk();
        $this->actingAs($wali, 'web')->post('/santri', [
            'nis' => '99999',
            'nisn' => '0099999999',
            'nama_lengkap' => 'Santri Ilegal',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ])->assertForbidden();
        $this->actingAs($wali, 'web')->get('/kurikulum')->assertForbidden();
        $this->actingAs($wali, 'web')->get('/impor-ekspor')->assertForbidden();
    }

    public function test_super_admin_can_crud_santri_with_mandatory_nisn_and_pagination(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();

        // NISN wajib diisi
        $this->actingAs($admin, 'web')->post('/santri', [
            'nis' => '2512000',
            'nisn' => '',
            'nama_lengkap' => 'Tanpa NISN',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ])->assertSessionHasErrors('nisn');

        // Create Santri + Orang Tua + Kelas assignment
        $this->actingAs($admin, 'web')->post('/santri', [
            'nis' => '2512001',
            'nisn' => '0081234567',
            'nama_lengkap' => 'Ahmad Salman Dzahaby',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
            'kelas_id' => $kelas->id,
            'nama_ayah' => 'Budi Santoso',
            'no_hp_orang_tua' => '08123456789',
        ])->assertRedirect();

        $santri = Santri::where('nis', '2512001')->firstOrFail();
        $this->assertSame('0081234567', $santri->nisn);
        $this->assertSame('ulya', $santri->jenjang_aktif);
        $this->assertSame(12, $santri->tingkat_kelas_aktif);
        $this->assertDatabaseHas('santri_orang_tuas', [
            'santri_id' => $santri->id,
            'nama_ayah' => 'Budi Santoso',
        ]);
        $this->assertDatabaseHas('kelas_santris', [
            'santri_id' => $santri->id,
            'kelas_id' => $kelas->id,
            'status' => 'aktif',
        ]);

        // Seed extra santris to verify pagination (per_page=10 -> 2 pages)
        for ($i = 2; $i <= 12; $i++) {
            Santri::query()->create([
                'nis' => '2512'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'nisn' => '00812345'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'nama_lengkap' => 'Santri Uji '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'jenis_kelamin' => 'L',
                'status_santri' => 'aktif',
            ]);
        }

        $page2Response = $this->actingAs($admin, 'web')->get('/santri?per_page=10&page=2')->assertOk();
        $pageData = $page2Response->viewData('page');
        $this->assertSame(2, $pageData['props']['santris']['current_page']);
        $this->assertSame(2, $pageData['props']['santris']['last_page']);
        $this->assertCount(2, $pageData['props']['santris']['data']);

        // Soft delete santri
        $this->actingAs($admin, 'web')
            ->delete("/santri/{$santri->id}")
            ->assertRedirect();
        $this->assertSoftDeleted('santris', ['id' => $santri->id]);
    }

    public function test_data_transfer_page_supports_excel_template_import_and_export(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();

        $this->actingAs($admin, 'web')->get('/impor-ekspor')->assertOk();

        // Download Excel Template (.xlsx)
        $templateResp = $this->actingAs($admin, 'web')
            ->get('/impor-ekspor/santri/template')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $templatePath = $templateResp->getFile()->getPathname();
        $reader = new XlsxReader();
        $reader->open($templatePath);
        $sheetNames = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $sheetNames[] = $sheet->getName();
        }
        $reader->close();
        $this->assertSame(['Data Santri', 'Panduan Pengisian'], $sheetNames);

        // Build Excel (.xlsx) upload with 2 valid rows + 1 row missing NISN
        $uploadPath = sys_get_temp_dir().'/test_import_'.uniqid().'.xlsx';
        $writer = new XlsxWriter();
        $writer->openToFile($uploadPath);
        $writer->addRow(Row::fromValues(['nis', 'nisn', 'nama_lengkap', 'jenis_kelamin', 'nama_ayah']));
        $writer->addRow(Row::fromValues(['2512101', '0089000101', 'Faishal Ibrahim', 'L', 'Ibrahim']));
        $writer->addRow(Row::fromValues(['2512102', '0089000102', 'Faris Al-Faraby', 'L', 'Ahmad']));
        $writer->addRow(Row::fromValues(['2512103', '', 'Tanpa NISN Harus Dilewati', 'L', 'Wali']));
        $writer->close();

        $xlsxFile = new UploadedFile(
            $uploadPath,
            'santri-12-ulya.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($admin, 'web')->post('/impor-ekspor/santri/import', [
            'file' => $xlsxFile,
            'kelas_id' => $kelas->id,
        ])->assertRedirect()->assertSessionHas('success');

        @unlink($uploadPath);

        $this->assertDatabaseHas('santris', [
            'nis' => '2512101',
            'nisn' => '0089000101',
            'nama_lengkap' => 'Faishal Ibrahim',
        ]);
        $this->assertDatabaseHas('santris', [
            'nis' => '2512102',
            'nisn' => '0089000102',
            'nama_lengkap' => 'Faris Al-Faraby',
        ]);
        $this->assertDatabaseMissing('santris', ['nis' => '2512103']);
        $this->assertSame(2, KelasSantri::where('kelas_id', $kelas->id)->where('status', 'aktif')->count());

        // Export Excel (.xlsx) & CSV
        $this->actingAs($admin, 'web')
            ->get('/impor-ekspor/santri/export?format=xlsx&kelas_id='.$kelas->id)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin, 'web')
            ->get('/impor-ekspor/santri/export?format=csv')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->actingAs($admin, 'web')
            ->get('/impor-ekspor/asatidz/export')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_super_admin_can_manage_asatidz_without_or_with_login_credentials(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        // Create pengajar without login account
        $this->actingAs($admin, 'web')->post('/asatidz', [
            'nama_lengkap' => 'Ustadz Hasan Basri',
            'niy' => 'UST-010',
            'jabatan' => 'pengajar',
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
            'username' => '',
            'password' => '',
        ])->assertRedirect();

        $ustadz = User::where('niy', 'UST-010')->firstOrFail();
        $this->assertNull($ustadz->username);
        $this->assertNull($ustadz->password);

        // Give login credentials later
        $this->actingAs($admin, 'web')->put("/asatidz/{$ustadz->id}", [
            'nama_lengkap' => 'Ustadz Hasan Basri, Lc.',
            'niy' => 'UST-010',
            'jabatan' => 'pengajar',
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
            'username' => 'hasan_basri',
            'password' => 'rahasia123',
        ])->assertRedirect();

        $ustadz->refresh();
        $this->assertSame('hasan_basri', $ustadz->username);
        $this->assertTrue(Hash::check('rahasia123', $ustadz->password));

        // Self-deactivation is blocked
        $this->actingAs($admin, 'web')
            ->patch("/asatidz/{$admin->id}/toggle-active")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);

        // Index exposes defaultCredentials config for modal prefill
        $page = $this->actingAs($admin, 'web')->get('/asatidz')->assertOk()->viewData('page');
        $this->assertNotEmpty($page['props']['defaultCredentials']['password']);
        $this->assertContains('hasan_basri', $page['props']['defaultCredentials']['existing_usernames']);
    }

    public function test_super_admin_can_manage_kurikulum_kelas_and_bulk_plotting(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();
        $ta = TahunAjaran::where('is_active', true)->firstOrFail();

        // Update Lembaga (valid bobot = 100)
        $this->actingAs($admin, 'web')->put('/kurikulum/lembaga', [
            'nama_mahad' => 'Mafatih Purwakarta',
            'kota' => 'Purwakarta',
            'mudir_aktif_id' => $wali->id,
            'bobot_uh_default' => 40,
            'bobot_pts_default' => 30,
            'bobot_pas_default' => 30,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame($wali->id, PengaturanLembaga::first()->mudir_aktif_id);

        // Reject invalid bobot sum on lembaga
        $this->actingAs($admin, 'web')->put('/kurikulum/lembaga', [
            'nama_mahad' => 'Mafatih Purwakarta',
            'kota' => 'Purwakarta',
            'bobot_uh_default' => 50,
            'bobot_pts_default' => 30,
            'bobot_pas_default' => 30,
        ])->assertSessionHasErrors('bobot_uh_default');

        // Store new Kelas with auto_sync_mapel
        $this->actingAs($admin, 'web')->post('/kurikulum/kelas', [
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 9,
            'nama_kelas' => '9 Wustha',
            'wali_kelas_id' => $wali->id,
            'kkm_default' => 65,
            'auto_sync_mapel' => true,
        ])->assertRedirect();

        $kelasBaru = Kelas::where('nama_kelas', '9 Wustha')->firstOrFail();
        $activeSemester = Semester::where('is_active', true)->firstOrFail();
        $activeMapelCount = MataPelajaran::where('is_active', true)->count();

        $this->assertSame(
            $activeMapelCount,
            KelasMataPelajaran::where('kelas_id', $kelasBaru->id)->where('semester_id', $activeSemester->id)->count()
        );

        // Bulk assign pengampu & override KKM
        $firstKm = KelasMataPelajaran::where('kelas_id', $kelasBaru->id)->firstOrFail();
        $this->actingAs($admin, 'web')->put("/kurikulum/kelas/{$kelasBaru->id}/mapel", [
            'items' => [
                [
                    'id' => $firstKm->id,
                    'guru_pengampu_id' => $wali->id,
                    'kkm' => 70,
                    'bobot_uh' => 40,
                    'bobot_pts' => 30,
                    'bobot_pas' => 30,
                    'urutan' => 1,
                ],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $firstKm->refresh();
        $this->assertSame($wali->id, $firstKm->guru_pengampu_id);
        $this->assertSame('70.00', (string) $firstKm->kkm);
    }

    public function test_validation_errors_are_standardized_in_indonesian(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        Santri::query()->create([
            'nis' => '26001',
            'nisn' => '0091112223',
            'nama_lengkap' => 'Santri Terdaftar',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ]);

        $resp = $this->actingAs($admin, 'web')->post('/santri', [
            'nis' => '26001',
            'nisn' => '',
            'nama_lengkap' => '',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ]);

        $resp->assertSessionHasErrors([
            'nis' => 'NIS sudah terdaftar.',
            'nisn' => 'NISN wajib diisi.',
            'nama_lengkap' => 'Nama lengkap wajib diisi.',
        ]);
    }

    public function test_santri_archive_restore_and_force_delete_lifecycle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();
        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();

        $santriSalah = Santri::query()->create([
            'nis' => '26901',
            'nisn' => '0099900001',
            'nama_lengkap' => 'Santri Salah Input',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ]);

        // Soft delete -> masuk ke Arsip
        $this->actingAs($admin, 'web')->delete("/santri/{$santriSalah->id}")->assertRedirect();
        $this->assertSoftDeleted('santris', ['id' => $santriSalah->id]);

        // Daftar arsip menampilkan santri terhapus untuk super_admin, tidak untuk wali_kelas
        $archivePage = $this->actingAs($admin, 'web')->get('/santri?arsip=1')->assertOk()->viewData('page');
        $this->assertTrue($archivePage['props']['filters']['arsip']);
        $this->assertSame(1, $archivePage['props']['archivedCount']);
        $this->assertCount(1, $archivePage['props']['santris']['data']);

        $waliPage = $this->actingAs($wali, 'web')->get('/santri?arsip=1')->assertOk()->viewData('page');
        $this->assertFalse($waliPage['props']['filters']['arsip']);

        // Validasi NIS di arsip memberikan pesan yang menjelaskan lokasi arsip
        $this->actingAs($admin, 'web')->post('/santri', [
            'nis' => '26901',
            'nisn' => '0099900002',
            'nama_lengkap' => 'Santri Baru',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ])->assertSessionHasErrors([
            'nis' => 'NIS sudah terdaftar di Arsip Santri atas nama Santri Salah Input. Pulihkan atau hapus permanen dari tab Arsip jika ingin dipakai ulang.',
        ]);

        // Wali kelas tidak diizinkan restore atau force delete
        $this->actingAs($wali, 'web')->patch("/santri/{$santriSalah->id}/restore")->assertForbidden();
        $this->actingAs($wali, 'web')->delete("/santri/{$santriSalah->id}/force")->assertForbidden();

        // Restore berhasil mengembalikan ke daftar aktif
        $this->actingAs($admin, 'web')->patch("/santri/{$santriSalah->id}/restore")->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('santris', ['id' => $santriSalah->id, 'deleted_at' => null]);

        // Hapus permanen santri tanpa raport -> NIS dapat dipakai ulang
        $this->actingAs($admin, 'web')->delete("/santri/{$santriSalah->id}/force")->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('santris', ['id' => $santriSalah->id]);

        $this->actingAs($admin, 'web')->post('/santri', [
            'nis' => '26901',
            'nisn' => '0099900001',
            'nama_lengkap' => 'Santri Baru Pengganti',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ])->assertRedirect()->assertSessionHas('success');

        // Santri yang sudah memiliki raport tidak boleh dihapus permanen
        $santriBeraport = Santri::where('nis', '26901')->firstOrFail();
        Raport::query()->create([
            'semester_id' => $semester->id,
            'kelas_id' => $kelas->id,
            'santri_id' => $santriBeraport->id,
            'status' => 'draft',
        ]);

        $this->actingAs($admin, 'web')->delete("/santri/{$santriBeraport->id}/force")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('santris', ['id' => $santriBeraport->id]);
    }

    public function test_niy_is_uppercased_and_super_admin_can_manage_jabatan_and_flexible_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();

        // Non-super-admin cannot access /jabatan-akses
        $this->actingAs($wali, 'web')->get('/jabatan-akses')->assertForbidden();

        // Super admin accesses /jabatan-akses
        $this->actingAs($admin, 'web')->get('/jabatan-akses')->assertOk();

        // Create custom Jabatan
        $this->actingAs($admin, 'web')->post('/jabatan-akses/jabatan', [
            'kode' => 'kabag_kurikulum',
            'nama' => 'Kepala Bagian Kurikulum',
            'deskripsi' => 'Koordinator kurikulum harian',
            'is_active' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $jabatan = Jabatan::where('kode', 'kabag_kurikulum')->firstOrFail();

        // Create custom Role with flexible permissions (only dashboard + santri.view + santri.manage)
        $this->actingAs($admin, 'web')->post('/jabatan-akses/role', [
            'kode' => 'staf_kesantrian',
            'nama' => 'Staf Kesantrian',
            'deskripsi' => 'Pengelola data induk santri',
            'permissions' => ['dashboard.view', 'santri.view', 'santri.manage'],
            'is_active' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $customRole = Role::where('kode', 'staf_kesantrian')->firstOrFail();

        // Create user with lowercase NIY -> automatically stored uppercase, using custom Jabatan & Role
        $this->actingAs($admin, 'web')->post('/asatidz', [
            'nama_lengkap' => 'Ustadz Zaid',
            'niy' => 'ust-099',
            'jabatan' => 'kabag_kurikulum',
            'role' => 'staf_kesantrian',
            'is_pengajar' => false,
            'is_active' => true,
            'username' => 'zaid099',
            'password' => 'mafatih123',
        ])->assertRedirect()->assertSessionHas('success');

        $customUser = User::where('username', 'zaid099')->firstOrFail();
        $this->assertSame('UST-099', $customUser->niy);
        $this->assertSame('kabag_kurikulum', $customUser->jabatan);
        $this->assertSame('staf_kesantrian', $customUser->role);

        // Custom user can view & create santri, but is blocked from kurikulum & jabatan-akses
        $this->actingAs($customUser, 'web')->get('/santri')->assertOk();
        $this->actingAs($customUser, 'web')->post('/santri', [
            'nis' => '26999',
            'nisn' => '0099999998',
            'nama_lengkap' => 'Santri Input Staf',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ])->assertRedirect()->assertSessionHas('success');
        $this->actingAs($customUser, 'web')->get('/kurikulum')->assertForbidden();
        $this->actingAs($customUser, 'web')->get('/jabatan-akses')->assertForbidden();

        // Revoke santri.manage dynamically -> user loses POST /santri access immediately
        $this->actingAs($admin, 'web')->put("/jabatan-akses/role/{$customRole->id}", [
            'nama' => 'Staf Kesantrian',
            'permissions' => ['dashboard.view', 'santri.view'],
            'is_active' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $customUser->clearPermissionCache();
        $this->actingAs($customUser, 'web')->get('/santri')->assertOk();
        $this->actingAs($customUser, 'web')->post('/santri', [
            'nis' => '26998',
            'nisn' => '0099999997',
            'nama_lengkap' => 'Santri Ditolak',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ])->assertForbidden();

        // Deleting a role or jabatan still assigned to a user is blocked
        $this->actingAs($admin, 'web')->delete("/jabatan-akses/role/{$customRole->id}")->assertSessionHas('error');
        $this->actingAs($admin, 'web')->delete("/jabatan-akses/jabatan/{$jabatan->id}")->assertSessionHas('error');
    }

    public function test_rombel_page_and_selective_mapel_plotting_and_detach_guard(): void
    {
        $admin = \App\Models\User::create([
            'username' => 'admin_rombel_test',
            'password' => 'password123',
            'niy' => 'ADM-RMB-01',
            'nama_lengkap' => 'Admin Rombel Test',
            'jabatan' => 'Admin',
            'role' => 'super_admin',
            'is_pengajar' => false,
            'is_active' => true,
        ]);

        $ustadz = \App\Models\User::create([
            'username' => 'ustadz_rombel_test',
            'password' => 'password123',
            'niy' => 'UST-RMB-01',
            'nama_lengkap' => 'Ustadz Rombel Test',
            'jabatan' => 'Pengajar',
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);

        $ta = \App\Models\TahunAjaran::where('is_active', true)->first() ?? \App\Models\TahunAjaran::create([
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'nama' => '2026 - 2027',
            'is_active' => true,
        ]);

        $semester = \App\Models\Semester::where('is_active', true)->first() ?? \App\Models\Semester::create([
            'tahun_ajaran_id' => $ta->id,
            'nama' => 'Ganjil',
            'kode_angka' => 1,
            'is_active' => true,
            'is_locked' => false,
        ]);

        $mapelA = \App\Models\MataPelajaran::create([
            'kode' => 'SLK-A',
            'nama' => 'Mapel Selektif A',
            'kategori' => 'pokok',
            'is_active' => true,
        ]);

        $mapelB = \App\Models\MataPelajaran::create([
            'kode' => 'SLK-B',
            'nama' => 'Mapel Selektif B',
            'kategori' => 'tambahan',
            'is_active' => true,
        ]);

        // Dedicated Rombel & Wali Kelas page permission check
        $this->actingAs($ustadz, 'web')->get('/rombel')->assertForbidden();
        $this->actingAs($admin, 'web')->get('/rombel')->assertOk();

        // Store new Kelas WITHOUT auto_sync_mapel -> 0 mapel plotted automatically
        $this->actingAs($admin, 'web')->post('/kurikulum/kelas', [
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8 Wustha Selektif',
            'wali_kelas_id' => $ustadz->id,
            'kkm_default' => 65,
        ])->assertRedirect()->assertSessionHas('success');

        $kelas = \App\Models\Kelas::where('nama_kelas', '8 Wustha Selektif')->firstOrFail();

        $this->assertSame(
            0,
            \App\Models\KelasMataPelajaran::where('kelas_id', $kelas->id)
                ->where('semester_id', $semester->id)
                ->count()
        );

        // Sync mapel rejects empty selection
        $this->actingAs($admin, 'web')->post("/kurikulum/kelas/{$kelas->id}/sync-mapel", [
            'semester_id' => $semester->id,
            'mata_pelajaran_ids' => [],
        ])->assertSessionHasErrors('mata_pelajaran_ids');

        // Selective sync attaches only selected mapel
        $this->actingAs($admin, 'web')->post("/kurikulum/kelas/{$kelas->id}/sync-mapel", [
            'semester_id' => $semester->id,
            'mata_pelajaran_ids' => [$mapelA->id, $mapelB->id],
        ])->assertRedirect()->assertSessionHas('success');

        $plottedIds = \App\Models\KelasMataPelajaran::where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->pluck('mata_pelajaran_id')
            ->all();

        $this->assertCount(2, $plottedIds);
        $this->assertContains($mapelA->id, $plottedIds);
        $this->assertContains($mapelB->id, $plottedIds);

        $kmA = \App\Models\KelasMataPelajaran::where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->where('mata_pelajaran_id', $mapelA->id)
            ->firstOrFail();

        $kmB = \App\Models\KelasMataPelajaran::where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->where('mata_pelajaran_id', $mapelB->id)
            ->firstOrFail();

        // Unused subject can be detached from the class
        $this->actingAs($admin, 'web')
            ->delete("/kurikulum/kelas/{$kelas->id}/mapel/{$kmB->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kelas_mata_pelajarans', ['id' => $kmB->id]);

        // Subject with existing RaportNilai cannot be detached
        $santri = \App\Models\Santri::create([
            'nis' => '26991',
            'nisn' => '0099999991',
            'nama_lengkap' => 'Santri Uji Mapel',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ]);

        $raport = \App\Models\Raport::create([
            'semester_id' => $semester->id,
            'kelas_id' => $kelas->id,
            'santri_id' => $santri->id,
            'status' => 'draft',
        ]);

        \App\Models\RaportNilai::create([
            'raport_id' => $raport->id,
            'kelas_mata_pelajaran_id' => $kmA->id,
            'kkm_snapshot' => 65,
        ]);

        $this->actingAs($admin, 'web')
            ->delete("/kurikulum/kelas/{$kelas->id}/mapel/{$kmA->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kelas_mata_pelajarans', ['id' => $kmA->id]);
    }

    public function test_stage3a_security_guards_and_locked_semester_and_csv_sanitization(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('username', 'admin')->firstOrFail();

        Role::query()->create([
            'kode' => 'admin_asatidz',
            'nama' => 'Admin Asatidz',
            'permissions' => ['dashboard.view', 'asatidz.view', 'asatidz.manage'],
            'is_system' => false,
            'is_active' => true,
            'urutan' => 10,
        ]);

        Role::query()->create([
            'kode' => 'viewer_asatidz',
            'nama' => 'Viewer Asatidz',
            'permissions' => ['dashboard.view', 'asatidz.view'],
            'is_system' => false,
            'is_active' => true,
            'urutan' => 11,
        ]);

        $manager = User::query()->create([
            'username' => 'admin_asatidz_user',
            'password' => Hash::make('secret123'),
            'niy' => 'ADM-AS-01',
            'nama_lengkap' => 'Admin Asatidz Non Super',
            'jabatan' => 'staff_tu',
            'role' => 'admin_asatidz',
            'is_pengajar' => false,
            'is_active' => true,
        ]);

        $viewer = User::query()->create([
            'username' => 'viewer_asatidz_user',
            'password' => Hash::make('secret123'),
            'niy' => 'VW-AS-01',
            'nama_lengkap' => 'Viewer Asatidz',
            'jabatan' => 'pengajar',
            'role' => 'viewer_asatidz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);

        // 1. /jabatan-akses strictly reserved for super_admin
        $this->actingAs($manager, 'web')->get('/jabatan-akses')->assertForbidden();
        $this->actingAs($manager, 'web')->post('/jabatan-akses/role', [
            'kode' => 'rogue_role',
            'nama' => 'Rogue',
            'permissions' => ['kurikulum.manage'],
        ])->assertForbidden();

        // 2. Non-super_admin manager cannot assign super_admin or edit/toggle super_admin accounts
        $this->actingAs($manager, 'web')->post('/asatidz', [
            'nama_lengkap' => 'Escalation Attempt',
            'niy' => 'ESC-001',
            'jabatan' => 'staff_tu',
            'role' => 'super_admin',
            'is_pengajar' => false,
            'is_active' => true,
        ])->assertSessionHasErrors('role');

        $this->actingAs($manager, 'web')->put("/asatidz/{$superAdmin->id}", [
            'nama_lengkap' => 'Hacked Admin',
            'niy' => $superAdmin->niy,
            'jabatan' => $superAdmin->jabatan,
            'role' => 'super_admin',
            'is_pengajar' => false,
            'is_active' => true,
            'username' => $superAdmin->username,
        ])->assertForbidden();

        $this->actingAs($manager, 'web')
            ->patch("/asatidz/{$superAdmin->id}/toggle-active")
            ->assertForbidden();

        // 3. Non-super_admin manager CAN update their own profile while keeping their role
        $this->actingAs($manager, 'web')->put("/asatidz/{$manager->id}", [
            'nama_lengkap' => 'Admin Asatidz Updated',
            'niy' => 'ADM-AS-01',
            'jabatan' => 'staff_tu',
            'role' => 'admin_asatidz',
            'is_pengajar' => false,
            'is_active' => true,
            'username' => 'admin_asatidz_user',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame('Admin Asatidz Updated', $manager->fresh()->nama_lengkap);

        // 4. asatidz.view user does not receive defaultCredentials password or existing_usernames
        $viewerPage = $this->actingAs($viewer, 'web')->get('/asatidz')->assertOk()->viewData('page');
        $this->assertSame('', $viewerPage['props']['defaultCredentials']['password']);
        $this->assertSame([], $viewerPage['props']['defaultCredentials']['existing_usernames']);

        // 5. Locked semester blocks Kurikulum sync/bulk/detach mutations
        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $mapel = MataPelajaran::where('is_active', true)->firstOrFail();
        $km = KelasMataPelajaran::query()->where('kelas_id', $kelas->id)->where('semester_id', $semester->id)->first();
        if (! $km) {
            $km = KelasMataPelajaran::query()->create([
                'kelas_id' => $kelas->id,
                'semester_id' => $semester->id,
                'mata_pelajaran_id' => $mapel->id,
                'kkm' => 65,
                'bobot_uh' => 40,
                'bobot_pts' => 30,
                'bobot_pas' => 30,
                'urutan' => 1,
                'status_input' => 'belum_mulai',
            ]);
        }

        $semester->update(['is_locked' => true]);

        $this->actingAs($superAdmin, 'web')->post("/kurikulum/kelas/{$kelas->id}/sync-mapel", [
            'semester_id' => $semester->id,
            'mata_pelajaran_ids' => [$mapel->id],
        ])->assertRedirect()->assertSessionHas('error');

        $this->actingAs($superAdmin, 'web')->put("/kurikulum/kelas/{$kelas->id}/mapel", [
            'items' => [[
                'id' => $km->id,
                'guru_pengampu_id' => $viewer->id,
                'kkm' => 75,
                'bobot_uh' => 40,
                'bobot_pts' => 30,
                'bobot_pas' => 30,
                'urutan' => 1,
            ]],
        ])->assertRedirect()->assertSessionHas('error');

        $this->actingAs($superAdmin, 'web')
            ->delete("/kurikulum/kelas/{$kelas->id}/mapel/{$km->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        // 6. CSV export neutralizes spreadsheet formula injection and import skips oversized NIS safely
        Santri::query()->create([
            'nis' => '26999',
            'nisn' => '0099999999',
            'nama_lengkap' => '=CMD("calc")',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ]);

        $csvResp = $this->actingAs($superAdmin, 'web')
            ->get('/impor-ekspor/santri/export?format=csv')
            ->assertOk();
        $csvContent = file_get_contents($csvResp->getFile()->getPathname());
        $this->assertStringContainsString("'=CMD", (string) $csvContent);

        $badCsvPath = sys_get_temp_dir().'/test_bad_len_'.uniqid().'.csv';
        file_put_contents($badCsvPath, "nis,nisn,nama_lengkap\n".str_repeat('9', 35).",0099999988,Nama Terlalu Panjang NIS\n");
        $badCsvFile = new UploadedFile($badCsvPath, 'bad-len.csv', 'text/csv', null, true);

        $this->actingAs($superAdmin, 'web')->post('/impor-ekspor/santri/import', [
            'file' => $badCsvFile,
        ])->assertRedirect()->assertSessionHas('success');
        @unlink($badCsvPath);
        $this->assertDatabaseMissing('santris', ['nisn' => '0099999988']);
    }

    public function test_kantin_import_deduplication_and_ikhwan_akhwat_class_separation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $ta = TahunAjaran::where('is_active', true)->firstOrFail();

        // Create separated Ikhwan & Akhwat classes for Grade 7
        $this->actingAs($admin, 'web')->post('/kurikulum/kelas', [
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7 Wustha Ikhwan',
            'jenis_kelamin' => 'L',
            'kkm_default' => 60,
        ])->assertRedirect();

        $this->actingAs($admin, 'web')->post('/kurikulum/kelas', [
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7 Wustha Akhwat',
            'jenis_kelamin' => 'P',
            'kkm_default' => 60,
        ])->assertRedirect();

        $kelas7Ikhwan = Kelas::where('nama_kelas', '7 Wustha Ikhwan')->firstOrFail();
        $kelas7Akhwat = Kelas::where('nama_kelas', '7 Wustha Akhwat')->firstOrFail();

        // Gender mismatch blocked on manual Santri placement
        $this->actingAs($admin, 'web')->post('/santri', [
            'nis' => '26950',
            'nisn' => '0095000001',
            'nama_lengkap' => 'Santri Putra Salah Kelas',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
            'kelas_id' => $kelas7Akhwat->id,
        ])->assertSessionHasErrors('kelas_id');

        // Existing student with same normalized name but different NIS -> triggers name deduplication
        Santri::query()->create([
            'nis' => '26888',
            'nisn' => '0088800001',
            'nama_lengkap' => 'Ahmad Bagja',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
            'status_santri' => 'aktif',
        ]);

        // Existing student matching NIS 250001 -> triggers NIS deduplication
        Santri::query()->create([
            'nis' => '250001',
            'nisn' => '0088800002',
            'nama_lengkap' => 'Alfian Lama',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
            'status_santri' => 'aktif',
        ]);

        // Configure temporary in-memory SQLite connection simulating kasa_apps database
        \Illuminate\Support\Facades\Config::set('database.connections.kantin', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        \Illuminate\Support\Facades\DB::purge('kantin');
        \Illuminate\Support\Facades\Schema::connection('kantin')->create('santris', function ($table) {
            $table->id();
            $table->string('nis', 15)->nullable();
            $table->string('nama')->nullable();
            $table->tinyInteger('tingkat_kelas')->nullable();
            $table->softDeletes();
        });

        \Illuminate\Support\Facades\DB::connection('kantin')->table('santris')->insert([
            ['nis' => '01', 'nama' => 'Pembeli Tunai', 'tingkat_kelas' => 0, 'deleted_at' => null],
            ['nis' => '260002', 'nama' => 'Dihapus Kantin', 'tingkat_kelas' => 7, 'deleted_at' => '2026-11-01 00:00:00'],
            ['nis' => '260001', 'nama' => 'Ahmad Bagja', 'tingkat_kelas' => 7, 'deleted_at' => null], // duplicate name
            ['nis' => '250001', 'nama' => 'Alfian Padillah', 'tingkat_kelas' => 8, 'deleted_at' => null], // duplicate NIS
            ['nis' => '260011', 'nama' => 'Nabhan Muzhoffar', 'tingkat_kelas' => 7, 'deleted_at' => null], // new Ikhwan
            ['nis' => '260011', 'nama' => 'Nabhan Muzhoffar', 'tingkat_kelas' => 7, 'deleted_at' => null], // intra-source dup NIS
            ['nis' => '260015', 'nama' => 'Hanin Imani Haritsa', 'tingkat_kelas' => 7, 'deleted_at' => null], // new Akhwat
        ]);

        $previewJson = $this->actingAs($admin, 'web')
            ->getJson('/impor-ekspor/kantin/preview')
            ->assertOk()
            ->json();

        $this->assertTrue($previewJson['connected']);
        $this->assertSame(2, $previewJson['summary']['ready_new']);
        $this->assertSame(1, $previewJson['summary']['duplicate_nis']);
        $this->assertSame(1, $previewJson['summary']['duplicate_name']);

        // Import in safe skip mode -> only 2 genuinely new students imported, separated by Ikhwan/Akhwat
        $this->actingAs($admin, 'web')->post('/impor-ekspor/kantin/import', [
            'on_duplicate' => 'skip',
        ])->assertRedirect()->assertSessionHas('success');

        $nabhan = Santri::where('nis', '260011')->firstOrFail();
        $hanin = Santri::where('nis', '260015')->firstOrFail();
        $this->assertSame('L', $nabhan->jenis_kelamin);
        $this->assertSame('P', $hanin->jenis_kelamin);

        $this->assertDatabaseHas('kelas_santris', ['santri_id' => $nabhan->id, 'kelas_id' => $kelas7Ikhwan->id, 'status' => 'aktif']);
        $this->assertDatabaseHas('kelas_santris', ['santri_id' => $hanin->id, 'kelas_id' => $kelas7Akhwat->id, 'status' => 'aktif']);
        $this->assertDatabaseMissing('santris', ['nis' => '260001']);
        $this->assertDatabaseMissing('santris', ['nis' => '01']);
        $this->assertSame(4, Santri::withTrashed()->count());

        // Second run must create 0 duplicates
        $this->actingAs($admin, 'web')->post('/impor-ekspor/kantin/import', [
            'on_duplicate' => 'skip',
        ])->assertRedirect();
        $this->assertSame(4, Santri::withTrashed()->count());

        // Update mode updates existing NIS 250001 into 8 Wustha Ikhwan without duplicating rows
        $this->actingAs($admin, 'web')->post('/impor-ekspor/kantin/import', [
            'on_duplicate' => 'update',
        ])->assertRedirect();
        $this->assertSame(4, Santri::withTrashed()->count());
        $this->assertSame('Alfian Padillah', Santri::where('nis', '250001')->firstOrFail()->nama_lengkap);
        $this->assertDatabaseHas('kelas', ['nama_kelas' => '8 Wustha Ikhwan', 'jenis_kelamin' => 'L']);
    }
}
