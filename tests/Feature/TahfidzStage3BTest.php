<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Role;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzAbsensiKetidakhadiran;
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

class TahfidzStage3BTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengaturan_supports_multi_sesi_terlambat_rule_and_ambang_predikat(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->put('/tahfidz/pengaturan', [
                'kkm_tahsin_default' => 70,
                'kkm_tahfizh_default' => 70,
                'tahsin_mode_hitung' => 'rata_rata',
                'tahsin_bobot_acak' => 34,
                'tahsin_bobot_talaqqi' => 33,
                'tahsin_bobot_lainnya' => 33,
                'tahfizh_bobot_tasmi' => 50,
                'tahfizh_bobot_munaqosyah' => 50,
                'pembulatan_nilai' => 'round_integer',
                'mode_periode_kehadiran' => 'semester',
                'sesi_absensi_halaqah' => [
                    ['kode' => 'subuh', 'label' => "Ba'da Subuh"],
                    ['kode' => 'ashar', 'label' => "Ba'da Ashar"],
                    ['kode' => 'maghrib', 'label' => "Ba'da Maghrib"],
                ],
                'terlambat_dihitung_hadir' => false,
                'ambang_predikat_kehadiran' => [
                    'A' => ['min_persen' => 98, 'max_alpa' => 0],
                    'B' => ['min_persen' => 88, 'max_alpa' => 1],
                    'C' => ['min_persen' => 75, 'max_alpa' => null],
                ],
                'judul_raport_tahsin' => 'RAPORT TAHSIN',
                'judul_raport_tahfidz' => 'RAPORT TAHFIDZ',
            ])
            ->assertRedirect();

        $pengaturan = TahfidzPengaturan::firstOrFail();
        $this->assertFalse($pengaturan->terlambat_dihitung_hadir);
        $this->assertCount(3, $pengaturan->resolvedSesiAbsensi());
        $this->assertSame('B', $pengaturan->tentukanPredikatKehadiran(95, 0)->value);
        $this->assertSame('A', $pengaturan->tentukanPredikatKehadiran(99, 0)->value);
        $this->assertSame('D', $pengaturan->tentukanPredikatKehadiran(70, 0)->value);
    }

    public function test_pengampu_negative_attendance_saves_zero_exception_rows_when_all_present_and_syncs_raport(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $ustHadad = User::factory()->create([
            'jabatan' => 'pengampu_tahfidz',
            'role' => 'pengampu_tahfidz',
            'nama_lengkap' => 'Ust. Hadad Test',
        ]);

        $santri1 = Santri::create([
            'nis' => '2609001',
            'nama_lengkap' => 'Ahmad Santri Satu',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $santri2 = Santri::create([
            'nis' => '2609002',
            'nama_lengkap' => 'Zaid Santri Dua',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $hq2 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Mustawa II Uji',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $ustHadad->id,
        ]);

        foreach ([$santri1, $santri2] as $s) {
            TahfidzHalaqahSantri::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'halaqah_id' => $hq2->id,
                'santri_id' => $s->id,
                'tanggal_gabung' => '2025-07-14',
            ]);
            TahfidzProfil::create([
                'santri_id' => $s->id,
                'mustawa_aktif_id' => $m2->id,
                'muhaffizh_aktif_id' => $ustHadad->id,
                'total_hafalan_juz' => 2.0,
            ]);
        }

        // Pengampu melihat mode input harian dengan tanggal otomatis hari ini & hanya halaqah binaannya
        $this->actingAs($ustHadad, 'web')
            ->get("/tahfidz/absensi?semester_id={$semester->id}&halaqah_id={$hq2->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Tahfidz/Absensi/Index')
                ->where('tanggal', now()->toDateString())
                ->has('waktuSesi')
                ->has('halaqahOptions', 1)
                ->where('isAdminView', false)
                ->where('canImportExcel', false)
            );

        // 1. Sesi "Semua Hadir": 0 baris di tahfidz_absensi_ketidakhadirans
        $this->actingAs($ustHadad, 'web')
            ->post('/tahfidz/absensi/sesi', [
                'semester_id' => $semester->id,
                'halaqah_id' => $hq2->id,
                'tanggal' => '2025-10-01',
                'waktu_sesi' => 'subuh',
                'catatan_sesi' => 'Hadir lengkap',
                'exceptions' => [],
            ])
            ->assertRedirect();

        $sesiAllHadir = TahfidzAbsensiSesi::where('halaqah_id', $hq2->id)
            ->whereDate('tanggal', '2025-10-01')
            ->where('waktu_sesi', 'subuh')
            ->firstOrFail();

        $this->assertSame(2, $sesiAllHadir->total_santri_aktif);
        $this->assertSame(2, $sesiAllHadir->jumlah_hadir);
        $this->assertSame(0, $sesiAllHadir->jumlah_tidak_hadir);
        $this->assertSame(0, $sesiAllHadir->ketidakhadirans()->count());

        // 2. Sesi Ba'da Ashar dengan pengecualian Alpa & Terlambat
        $this->actingAs($ustHadad, 'web')
            ->post('/tahfidz/absensi/sesi', [
                'semester_id' => $semester->id,
                'halaqah_id' => $hq2->id,
                'tanggal' => '2025-10-01',
                'waktu_sesi' => 'ashar',
                'exceptions' => [
                    ['santri_id' => $santri1->id, 'status' => 'alpa', 'keterangan' => 'Tanpa keterangan'],
                    ['santri_id' => $santri2->id, 'status' => 'terlambat', 'keterangan' => 'Masuk menit ke-15'],
                ],
            ])
            ->assertRedirect();

        $sesiAshar = TahfidzAbsensiSesi::where('halaqah_id', $hq2->id)
            ->whereDate('tanggal', '2025-10-01')
            ->where('waktu_sesi', 'ashar')
            ->firstOrFail();

        $this->assertSame(1, $sesiAshar->jumlah_tidak_hadir);
        $this->assertSame(1, $sesiAshar->jumlah_terlambat);
        $this->assertSame(1, $sesiAshar->jumlah_hadir);
        $this->assertSame(2, TahfidzAbsensiKetidakhadiran::where('tahfidz_absensi_sesi_id', $sesiAshar->id)->count());

        // 3. Tanpa perlu tombol sinkron manual, tahfidz_raport_kehadirans otomatis terisi saat sesi disimpan
        $raport1 = TahfidzRaport::where('semester_id', $semester->id)
            ->where('santri_id', $santri1->id)
            ->firstOrFail();

        $kh1 = TahfidzRaportKehadiran::where('tahfidz_raport_id', $raport1->id)
            ->where('bulan', 10)
            ->where('tahun', 2025)
            ->firstOrFail();

        $this->assertSame('negative_attendance', $kh1->sumber_data);
        $this->assertSame(2, $kh1->total_sesi);
        $this->assertSame(1, $kh1->jumlah_hadir);
        $this->assertSame(1, $kh1->jumlah_alpa);
        $this->assertSame('D', $kh1->predikat?->value);

        $raport2 = TahfidzRaport::where('semester_id', $semester->id)
            ->where('santri_id', $santri2->id)
            ->firstOrFail();
        $kh2 = TahfidzRaportKehadiran::where('tahfidz_raport_id', $raport2->id)
            ->where('bulan', 10)
            ->where('tahun', 2025)
            ->firstOrFail();
        $this->assertSame(2, $kh2->jumlah_hadir);
        $this->assertSame(1, $kh2->jumlah_terlambat);
        $this->assertSame('A', $kh2->predikat?->value);
    }

    public function test_admin_sees_recap_only_and_can_download_template_and_import_excel_rekap(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $ustHadad = User::factory()->create([
            'jabatan' => 'pengampu_tahfidz',
            'role' => 'pengampu_tahfidz',
            'nama_lengkap' => 'Ust. Hadad AdminTest',
        ]);

        $santri = Santri::create([
            'nis' => '2609009',
            'nama_lengkap' => 'Santri Impor Absensi',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $hq2 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Mustawa II Impor',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $ustHadad->id,
        ]);

        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'halaqah_id' => $hq2->id,
            'santri_id' => $santri->id,
            'tanggal_gabung' => '2025-07-14',
        ]);

        // Admin diarahkan dari /tahfidz/absensi ke Rekap Kehadiran Halaqah di /tahfidz/setoran?tab=kehadiran
        $this->actingAs($admin, 'web')
            ->get("/tahfidz/absensi?semester_id={$semester->id}")
            ->assertRedirect("/tahfidz/setoran?tab=kehadiran&semester_id={$semester->id}");

        $this->actingAs($admin, 'web')
            ->get("/tahfidz/setoran?tab=kehadiran&semester_id={$semester->id}&halaqah_id={$hq2->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Tahfidz/Setoran/Index')
                ->where('initialTab', 'kehadiran')
                ->where('canImportExcel', true)
                ->where('isPengampu', false)
                ->has('kehadiranRows', 1)
            );

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/absensi/sesi', [
                'semester_id' => $semester->id,
                'halaqah_id' => $hq2->id,
                'tanggal' => '2025-11-02',
                'waktu_sesi' => 'subuh',
                'exceptions' => [],
            ])
            ->assertForbidden();

        // Admin dapat unduh template Excel (.xlsx)
        $this->actingAs($admin, 'web')
            ->get("/tahfidz/absensi/impor/template?semester_id={$semester->id}&bulan=11&tahun=2025")
            ->assertOk();

        // Preview & commit CSV rekap kehadiran bulan 11/2025
        $csv = "NIS,Nama Santri,Halaqah,Bulan,Tahun,Total Sesi,Hadir,Sakit,Izin,Alpa,Terlambat,Predikat (A/B/C/D),Catatan\n"
            ."2609009,Santri Impor Absensi,Halaqah Mustawa II Impor,11,2025,40,39,1,0,0,1,,Rekap manual lapangan\n";

        $file = UploadedFile::fake()->createWithContent('rekap_november.csv', $csv);

        $previewResponse = $this->actingAs($admin, 'web')
            ->postJson('/tahfidz/absensi/impor/preview', [
                'file' => $file,
                'semester_id' => $semester->id,
                'bulan' => 11,
                'tahun' => 2025,
            ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.summary.valid', 1)
            ->assertJsonPath('data.rows.0.predikat', 'A');

        $rows = $previewResponse->json('data.rows');

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/absensi/impor/commit', [
                'semester_id' => $semester->id,
                'rows' => $rows,
            ])
            ->assertRedirect();

        $raport = TahfidzRaport::where('semester_id', $semester->id)
            ->where('santri_id', $santri->id)
            ->firstOrFail();

        $kh = TahfidzRaportKehadiran::where('tahfidz_raport_id', $raport->id)
            ->where('bulan', 11)
            ->where('tahun', 2025)
            ->firstOrFail();

        $this->assertSame('import_excel', $kh->sumber_data);
        $this->assertSame(40, $kh->total_sesi);
        $this->assertSame(39, $kh->jumlah_hadir);
        $this->assertSame(1, $kh->jumlah_sakit);
        $this->assertSame('A', $kh->predikat?->value);
    }

    public function test_pengampu_tahfidz_and_pj_tahfidz_roles_and_jabatans_work_correctly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertNotNull(Role::where('kode', 'pengampu_tahfidz')->first());
        $this->assertNotNull(Role::where('kode', 'pj_tahfidz')->first());
        $this->assertNotNull(Jabatan::where('kode', 'pengampu_tahfidz')->first());
        $this->assertNotNull(Jabatan::where('kode', 'pj_tahfidz')->first());

        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $pengampu = User::factory()->create([
            'jabatan' => 'pengampu_tahfidz',
            'role' => 'pengampu_tahfidz',
            'nama_lengkap' => 'Ust. Pengampu Khusus',
        ]);

        $pjTahfidz = User::factory()->create([
            'jabatan' => 'pj_tahfidz',
            'role' => 'pj_tahfidz',
            'nama_lengkap' => 'Ust. PJ Tahfidz',
        ]);

        $hq = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Role Baru',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $pengampu->id,
        ]);

        // PJ Tahfidz bisa akses Master Halaqah, Pengaturan, dan Rekap Kehadiran (dialihkan dari /tahfidz/absensi)
        $this->actingAs($pjTahfidz, 'web')->get('/tahfidz/halaqah')->assertOk();
        $this->actingAs($pjTahfidz, 'web')->get('/tahfidz/pengaturan')->assertOk();
        $this->actingAs($pjTahfidz, 'web')
            ->get("/tahfidz/absensi?semester_id={$semester->id}")
            ->assertRedirect("/tahfidz/setoran?tab=kehadiran&semester_id={$semester->id}");
        $this->actingAs($pjTahfidz, 'web')
            ->get("/tahfidz/setoran?tab=kehadiran&semester_id={$semester->id}&halaqah_id={$hq->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('canImportExcel', true)
                ->where('isPengampu', false)
            );

        // Pengampu Tahfidz hanya melihat halaqah binaannya di /tahfidz/absensi dan tidak bisa akses Master Halaqah
        $this->actingAs($pengampu, 'web')->get('/tahfidz/halaqah')->assertForbidden();
        $this->actingAs($pengampu, 'web')
            ->get("/tahfidz/absensi?semester_id={$semester->id}&halaqah_id={$hq->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Tahfidz/Absensi/Index')
                ->where('isAdminView', false)
                ->has('halaqahOptions', 1)
            );
    }
}
