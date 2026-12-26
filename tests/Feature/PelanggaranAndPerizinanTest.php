<?php

namespace Tests\Feature;

use App\Enums\Pesantren\StatusPelanggaran;
use App\Enums\Pesantren\StatusPerizinan;
use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\PesantrenPelanggaran;
use App\Models\PesantrenPelanggaranKategori;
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

class PelanggaranAndPerizinanTest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_for_pelanggaran_and_perizinan_module(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $mudir = User::where('username', 'mudir')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();

        $musyrif = User::factory()->create([
            'username' => 'musyrif_asrama',
            'password' => Hash::make('secret123'),
            'jabatan' => 'musyrif',
            'role' => 'musyrif',
            'is_active' => true,
        ]);

        $ustadz = User::factory()->create([
            'username' => 'ustadz_biasa',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_active' => true,
        ]);

        $kesehatan = User::factory()->create([
            'username' => 'uks_only',
            'password' => Hash::make('secret123'),
            'jabatan' => 'kesehatan',
            'role' => 'kesehatan',
            'is_active' => true,
        ]);

        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas12 = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $semester->tahun_ajaran_id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7A Lain',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);

        $santriKelas12 = Santri::create([
            'nis' => '269201',
            'nama_lengkap' => 'Santri Binaan Wali',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        $santriKelasLain = Santri::create([
            'nis' => '269202',
            'nama_lengkap' => 'Santri Kelas Lain',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
            'status_santri' => 'aktif',
        ]);

        KelasSantri::create(['kelas_id' => $kelas12->id, 'santri_id' => $santriKelas12->id, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelasLain->id, 'santri_id' => $santriKelasLain->id, 'status' => 'aktif']);

        // Ustadz & Kesehatan tidak memiliki izin pesantren.pelanggaran -> 403
        $this->actingAs($ustadz, 'web')->get('/pelanggaran')->assertForbidden();
        $this->actingAs($kesehatan, 'web')->get('/pelanggaran')->assertForbidden();

        // Mudir hanya read-only: boleh GET /pelanggaran, ditolak POST
        $this->actingAs($mudir, 'web')
            ->get('/pelanggaran')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Pesantren/Pelanggaran/Index')
                ->where('canManage', false)
            );
        $this->actingAs($mudir, 'web')->post('/pelanggaran/kasus', [])->assertForbidden();

        // Wali Kelas hanya bisa mencatat santri kelas binaannya sendiri, ditolak untuk kelas lain & master kategori
        $this->actingAs($wali, 'web')->post('/pelanggaran/kasus', [
            'semester_id' => $semester->id,
            'santri_id' => $santriKelas12->id,
            'tanggal' => '2026-09-01',
            'tingkat' => 'ringan',
            'poin' => 5,
            'uraian' => 'Terlambat apel pagi',
        ])->assertRedirect();

        $this->actingAs($wali, 'web')->post('/pelanggaran/kasus', [
            'semester_id' => $semester->id,
            'santri_id' => $santriKelasLain->id,
            'tanggal' => '2026-09-01',
            'tingkat' => 'ringan',
            'poin' => 5,
            'uraian' => 'Bukan binaan wali',
        ])->assertForbidden();

        $this->actingAs($wali, 'web')->post('/pelanggaran/kategori', [
            'kode' => 'TT-99',
            'nama' => 'Test',
            'tingkat' => 'ringan',
            'poin' => 5,
        ])->assertForbidden();

        // Musyrif & Admin punya akses penuh lintas kelas & master kategori
        $this->actingAs($musyrif, 'web')->get('/pelanggaran')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('canManage', true)
                ->where('canManageKategori', true)
            );
        $this->actingAs($musyrif, 'web')->post('/pelanggaran/kasus', [
            'semester_id' => $semester->id,
            'santri_id' => $santriKelasLain->id,
            'tanggal' => '2026-09-02',
            'tingkat' => 'sedang',
            'poin' => 15,
            'uraian' => 'Tidak piket asrama',
        ])->assertRedirect();

        $this->actingAs($admin, 'web')->get('/pelanggaran')->assertOk();
    }

    public function test_pelanggaran_poin_workflow_perizinan_overdue_and_excel_export(): void
    {
        $this->seed(DatabaseSeeder::class);

        $musyrif = User::factory()->create([
            'username' => 'musyrif_full',
            'password' => Hash::make('secret123'),
            'jabatan' => 'musyrif',
            'role' => 'musyrif',
            'is_active' => true,
        ]);

        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas12 = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $santri = Santri::create([
            'nis' => '269203',
            'nama_lengkap' => 'Santri Uji Pelanggaran',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        KelasSantri::create(['kelas_id' => $kelas12->id, 'santri_id' => $santri->id, 'status' => 'aktif']);

        $kategoriBerat = PesantrenPelanggaranKategori::where('kode', 'TT-07')->firstOrFail();

        // 1. Musyrif tambah kategori baru & catat pelanggaran berdasarkan kategori
        $this->actingAs($musyrif, 'web')->post('/pelanggaran/kategori', [
            'kode' => 'TT-10',
            'nama' => 'Membuat kegaduhan malam hari',
            'tingkat' => 'sedang',
            'poin' => 12,
            'tindakan_bawaan' => 'Teguran & mengaji 1 juz',
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($musyrif, 'web')->post('/pelanggaran/kasus', [
            'semester_id' => $semester->id,
            'santri_id' => $santri->id,
            'kategori_id' => $kategoriBerat->id,
            'tanggal' => '2026-09-10',
            'uraian' => 'Keluar gerbang saat jam istirahat malam tanpa surat izin',
        ])->assertRedirect()->assertSessionHas('success');

        $kasus = PesantrenPelanggaran::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame(40, $kasus->poin);
        $this->assertSame(StatusPelanggaran::Tercatat, $kasus->status);

        // Update pembinaan -> selesai
        $this->actingAs($musyrif, 'web')->patch("/pelanggaran/kasus/{$kasus->id}/status", [
            'status' => 'selesai',
            'tindakan_pembinaan' => 'Sudah dipanggil orang tua',
            'catatan_penyelesaian' => 'Santri membuat surat perjanjian',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(StatusPelanggaran::Selesai, $kasus->fresh()->status);

        // 2. Perizinan: tanggal estimasi lebih awal ditolak
        $this->actingAs($musyrif, 'web')->post('/pelanggaran/izin', [
            'semester_id' => $semester->id,
            'santri_id' => $santri->id,
            'jenis_izin' => 'pulang',
            'keperluan' => 'Acara keluarga',
            'tanggal_keluar' => '2026-09-15',
            'estimasi_kembali' => '2026-09-14',
        ])->assertSessionHasErrors('estimasi_kembali');

        // Ajukan menunggu -> setujui keluar -> catat kembali melewati estimasi (otomatis terlambat)
        $this->actingAs($musyrif, 'web')->post('/pelanggaran/izin', [
            'semester_id' => $semester->id,
            'santri_id' => $santri->id,
            'jenis_izin' => 'keluar_pondok',
            'keperluan' => 'Periksa gigi',
            'penjemput' => 'Bapak Ahmad',
            'no_hp_penjemput' => '081234567890',
            'tanggal_keluar' => '2026-09-15',
            'jam_keluar' => '08:00',
            'estimasi_kembali' => '2026-09-15',
            'jam_estimasi_kembali' => '17:00',
            'status' => 'menunggu',
        ])->assertRedirect()->assertSessionHas('success');

        $izin = PesantrenPerizinan::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame(StatusPerizinan::Menunggu, $izin->status);

        $this->actingAs($musyrif, 'web')->patch("/pelanggaran/izin/{$izin->id}/verify", [
            'status' => 'keluar',
            'catatan' => 'Disetujui musyrif',
        ])->assertRedirect();
        $this->assertSame(StatusPerizinan::Keluar, $izin->fresh()->status);

        $this->actingAs($musyrif, 'web')->patch("/pelanggaran/izin/{$izin->id}/kembali", [
            'waktu_kembali_aktual' => '2026-09-15 19:30',
            'catatan' => 'Terjebak macet',
        ])->assertRedirect();
        $this->assertSame(StatusPerizinan::Terlambat, $izin->fresh()->status);

        // 3. Cek ringkasan poin di halaman index & ekspor Excel OpenSpout
        $this->actingAs($musyrif, 'web')
            ->get("/pelanggaran?semester_id={$semester->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('poinRows.0.santri_id', $santri->id)
                ->where('poinRows.0.total_poin', 40)
                ->where('summary.total_kasus', 1)
                ->where('summary.terlambat_count', 1)
            );

        $exportResp = $this->actingAs($musyrif, 'web')
            ->get("/pelanggaran/export?semester_id={$semester->id}")
            ->assertOk();

        $reader = new Reader;
        $reader->open($exportResp->getFile()->getPathname());
        $sheetNames = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $sheetNames[] = $sheet->getName();
        }
        $reader->close();

        $this->assertSame(['Catatan Pelanggaran', 'Akumulasi Poin', 'Perizinan Santri', 'Info Periode'], $sheetNames);
    }
}
