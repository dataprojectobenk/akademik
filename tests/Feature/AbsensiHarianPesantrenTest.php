<?php

namespace Tests\Feature;

use App\Enums\Pesantren\StatusAbsensiHarian;
use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\KesehatanPerawatan;
use App\Models\PesantrenAbsensiKegiatan;
use App\Models\PesantrenAbsensiSesi;
use App\Models\PesantrenPerizinan;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class AbsensiHarianPesantrenTest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_for_absensi_santri_harian(): void
    {
        $this->seed(DatabaseSeeder::class);

        $mudir = User::where('username', 'mudir')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();

        $musyrif = User::factory()->create([
            'username' => 'musyrif_abs',
            'password' => Hash::make('secret123'),
            'jabatan' => 'musyrif',
            'role' => 'musyrif',
            'is_active' => true,
        ]);

        $ustadz = User::factory()->create([
            'username' => 'ustadz_no_abs',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_active' => true,
        ]);

        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas12 = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $semester->tahun_ajaran_id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8B Asrama',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);
        $kegiatan = PesantrenAbsensiKegiatan::where('kode', 'SUBUH')->firstOrFail();

        // Ustadz murni tidak punya pesantren.absensi -> 403
        $this->actingAs($ustadz, 'web')->get('/absensi-harian')->assertForbidden();

        // Mudir read-only -> GET OK, POST 403
        $this->actingAs($mudir, 'web')
            ->get('/absensi-harian')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Pesantren/AbsensiHarian/Index')
                ->where('canManage', false)
            );
        $this->actingAs($mudir, 'web')->post('/absensi-harian', [])->assertForbidden();

        // Wali Kelas boleh input kelas binaannya sendiri, ditolak untuk kelas lain & master kegiatan
        $this->actingAs($wali, 'web')->post('/absensi-harian', [
            'semester_id' => $semester->id,
            'kelas_id' => $kelas12->id,
            'kegiatan_id' => $kegiatan->id,
            'tanggal' => '2026-09-20',
            'exceptions' => [],
        ])->assertRedirect();

        $this->actingAs($wali, 'web')->post('/absensi-harian', [
            'semester_id' => $semester->id,
            'kelas_id' => $kelasLain->id,
            'kegiatan_id' => $kegiatan->id,
            'tanggal' => '2026-09-20',
            'exceptions' => [],
        ])->assertForbidden();

        $this->actingAs($wali, 'web')->post('/absensi-harian/kegiatan', [
            'kode' => 'TAHAJJUD',
            'nama' => 'Qiyamul Lail',
            'kategori' => 'shalat',
        ])->assertForbidden();

        // Musyrif akses penuh termasuk master kegiatan & kelas lain
        $this->actingAs($musyrif, 'web')->post('/absensi-harian/kegiatan', [
            'kode' => 'TAHAJJUD',
            'nama' => 'Qiyamul Lail',
            'kategori' => 'shalat',
            'jam_target' => '03:30',
        ])->assertRedirect();

        $this->actingAs($musyrif, 'web')->post('/absensi-harian', [
            'semester_id' => $semester->id,
            'kelas_id' => $kelasLain->id,
            'kegiatan_id' => $kegiatan->id,
            'tanggal' => '2026-09-20',
            'exceptions' => [],
        ])->assertRedirect();
    }

    public function test_absensi_harian_auto_flags_uks_and_perizinan_recap_and_export(): void
    {
        $this->seed(DatabaseSeeder::class);

        $musyrif = User::factory()->create([
            'username' => 'musyrif_harian',
            'password' => Hash::make('secret123'),
            'jabatan' => 'musyrif',
            'role' => 'musyrif',
            'is_active' => true,
        ]);

        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $subuh = PesantrenAbsensiKegiatan::where('kode', 'SUBUH')->firstOrFail();
        $maghrib = PesantrenAbsensiKegiatan::where('kode', 'MAGHRIB')->firstOrFail();

        $sUks = Santri::create(['nis' => '269301', 'nama_lengkap' => 'Santri Sakit UKS', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'ulya', 'tingkat_kelas_aktif' => 12, 'status_santri' => 'aktif']);
        $sIzin = Santri::create(['nis' => '269302', 'nama_lengkap' => 'Santri Izin Pulang', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'ulya', 'tingkat_kelas_aktif' => 12, 'status_santri' => 'aktif']);
        $sHadir = Santri::create(['nis' => '269303', 'nama_lengkap' => 'Santri Hadir Rajin', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'ulya', 'tingkat_kelas_aktif' => 12, 'status_santri' => 'aktif']);

        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $sUks->id, 'no_urut' => 1, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $sIzin->id, 'no_urut' => 2, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $sHadir->id, 'no_urut' => 3, 'status' => 'aktif']);

        KesehatanPerawatan::create([
            'semester_id' => $semester->id,
            'santri_id' => $sUks->id,
            'tanggal_mulai' => '2026-09-21',
            'status_perawatan' => 'dirawat_uks',
            'keluhan_awal' => 'Demam',
            'sumber' => 'divisi_kesehatan',
            'status_verifikasi' => 'approved',
        ]);

        PesantrenPerizinan::create([
            'semester_id' => $semester->id,
            'santri_id' => $sIzin->id,
            'jenis_izin' => 'pulang',
            'keperluan' => 'Urusan keluarga',
            'tanggal_keluar' => '2026-09-20',
            'estimasi_kembali' => '2026-09-22',
            'status' => 'keluar',
        ]);

        // 1. Auto prefill status Sakit (UKS) & Izin (Perizinan) pada tanggal 2026-09-21
        $page = $this->actingAs($musyrif, 'web')
            ->get("/absensi-harian?semester_id={$semester->id}&kelas_id={$kelas->id}&kegiatan_id={$subuh->id}&tanggal=2026-09-21")
            ->assertOk()
            ->viewData('page');

        $rosterBySantri = collect($page['props']['rosterInput'])->keyBy('santri_id');
        $this->assertSame('sakit', $rosterBySantri->get($sUks->id)['status']);
        $this->assertSame('kesehatan', $rosterBySantri->get($sUks->id)['sumber_otomatis']);
        $this->assertSame('izin', $rosterBySantri->get($sIzin->id)['status']);
        $this->assertSame('perizinan', $rosterBySantri->get($sIzin->id)['sumber_otomatis']);
        $this->assertSame('hadir', $rosterBySantri->get($sHadir->id)['status']);
        $this->assertCount(2, $page['props']['autoAlerts']);

        // 2. Simpan Subuh & update ulang (idempoten) + simpan Maghrib
        $this->actingAs($musyrif, 'web')->post('/absensi-harian', [
            'semester_id' => $semester->id,
            'kelas_id' => $kelas->id,
            'kegiatan_id' => $subuh->id,
            'tanggal' => '2026-09-21',
            'exceptions' => [
                ['santri_id' => $sUks->id, 'status' => 'sakit', 'keterangan' => 'Demam', 'sumber_otomatis' => 'kesehatan'],
                ['santri_id' => $sIzin->id, 'status' => 'izin', 'keterangan' => 'Urusan keluarga', 'sumber_otomatis' => 'perizinan'],
            ],
        ])->assertRedirect();

        $this->actingAs($musyrif, 'web')->post('/absensi-harian', [
            'semester_id' => $semester->id,
            'kelas_id' => $kelas->id,
            'kegiatan_id' => $maghrib->id,
            'tanggal' => '2026-09-21',
            'exceptions' => [
                ['santri_id' => $sHadir->id, 'status' => StatusAbsensiHarian::Terlambat->value, 'keterangan' => 'Masuk di rakaat kedua'],
            ],
        ])->assertRedirect();

        $this->assertSame(2, PesantrenAbsensiSesi::where('kelas_id', $kelas->id)->count());

        // 3. Verifikasi rekap dan ekspor Excel OpenSpout
        $recapView = $this->actingAs($musyrif, 'web')
            ->get("/absensi-harian?semester_id={$semester->id}&kelas_id={$kelas->id}&mode=semester")
            ->assertOk()
            ->viewData('page');

        $rows = collect($recapView['props']['recapRows'])->keyBy('santri_id');
        $this->assertSame(2, $rows->get($sUks->id)['total_sesi']);
        $this->assertSame(1, $rows->get($sUks->id)['sakit']);
        $this->assertSame(1, $rows->get($sIzin->id)['izin']);
        $this->assertSame(2, $rows->get($sHadir->id)['hadir']);
        $this->assertSame(1, $rows->get($sHadir->id)['terlambat']);

        $exportResp = $this->actingAs($musyrif, 'web')
            ->get("/absensi-harian/export?semester_id={$semester->id}&kelas_id={$kelas->id}&mode=semester")
            ->assertOk();

        $reader = new Reader;
        $reader->open($exportResp->getFile()->getPathname());
        $sheetNames = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $sheetNames[] = $sheet->getName();
        }
        $reader->close();

        $this->assertSame(['Rekap Absensi Harian', 'Riwayat Sesi Kegiatan', 'Info'], $sheetNames);

        // 4. Pada tanggal setelah estimasi_kembali (2026-09-24), santri yang statusnya masih keluar & belum kembali tetap terdeteksi
        $overduePage = $this->actingAs($musyrif, 'web')
            ->get("/absensi-harian?semester_id={$semester->id}&kelas_id={$kelas->id}&kegiatan_id={$subuh->id}&tanggal=2026-09-24")
            ->assertOk()
            ->viewData('page');

        $overdueRoster = collect($overduePage['props']['rosterInput'])->keyBy('santri_id');
        $this->assertSame('izin', $overdueRoster->get($sIzin->id)['status']);
        $this->assertSame('perizinan', $overdueRoster->get($sIzin->id)['sumber_otomatis']);
        $this->assertSame('Belum Kembali (Lewat Estimasi)', $overdueRoster->get($sIzin->id)['izin_flag']['label']);
    }
}
