<?php

namespace Tests\Feature;

use App\Models\AspekSikapPerilaku;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\MataPelajaran;
use App\Models\PengaturanLembaga;
use App\Models\Raport;
use App\Models\RaportEkstrakurikuler;
use App\Models\RaportNilai;
use App\Models\RaportPrestasi;
use App\Models\RaportSikapPerilaku;
use App\Models\Santri;
use App\Models\SantriOrangTua;
use App\Models\Semester;
use App\Models\User;
use App\Services\Raport\RaportNilaiCalculator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RaportSchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_idempotent_and_populates_master_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(1, PengaturanLembaga::count());
        $this->assertSame(11, AspekSikapPerilaku::where('kategori', 'sikap')->count());
        $this->assertSame(11, AspekSikapPerilaku::where('kategori', 'perilaku')->count());
        $this->assertSame(9, MataPelajaran::where('kategori', 'pokok')->count());
        $this->assertSame(4, MataPelajaran::where('kategori', 'tambahan')->count());
        $this->assertSame(1, Ekstrakurikuler::count());

        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $this->assertSame(12, $kelas->tingkat_kelas);
        $this->assertSame(13, KelasMataPelajaran::where('kelas_id', $kelas->id)->count());
    }

    public function test_users_support_nullable_credentials_for_stage_one_master_data(): void
    {
        $ustadzA = User::factory()->withoutCredentials()->create(['nama_lengkap' => 'Ustadz A']);
        $ustadzB = User::factory()->withoutCredentials()->create(['nama_lengkap' => 'Ustadz B']);

        $this->assertNull($ustadzA->username);
        $this->assertNull($ustadzA->password);
        $this->assertNull($ustadzB->username);
        $this->assertSame(2, User::pengajar()->count());
    }

    public function test_full_raport_flow_and_kelas_ranking_calculation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $kelasMapel = KelasMataPelajaran::where('kelas_id', $kelas->id)->firstOrFail();
        $ekskul = Ekstrakurikuler::firstOrFail();
        $sikap = AspekSikapPerilaku::where('kategori', 'sikap')->firstOrFail();

        $santri1 = Santri::create([
            'nis' => '2512001',
            'nisn' => '0077052556',
            'nama_lengkap' => 'Ahmad Salman Dzahaby',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
        ]);

        SantriOrangTua::create([
            'santri_id' => $santri1->id,
            'nama_ayah' => 'Muchtar Nashier',
            'nama_ibu' => 'Nunung Nuraeni',
        ]);

        $santri2 = Santri::create([
            'nis' => '2512002',
            'nisn' => '0074177378',
            'nama_lengkap' => 'Faishal Ibrahim',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
        ]);

        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santri1->id, 'no_urut' => 1]);
        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santri2->id, 'no_urut' => 2]);

        $raport1 = Raport::create([
            'semester_id' => $semester->id,
            'kelas_id' => $kelas->id,
            'santri_id' => $santri1->id,
            'sakit' => 2,
            'catatan_asatidz' => 'Tingkatkan ketekunan.',
            'updated_by' => $admin->id,
        ]);

        $raport2 = Raport::create([
            'semester_id' => $semester->id,
            'kelas_id' => $kelas->id,
            'santri_id' => $santri2->id,
            'updated_by' => $admin->id,
        ]);

        $calculator = app(RaportNilaiCalculator::class);

        $nilai1 = new RaportNilai([
            'raport_id' => $raport1->id,
            'kelas_mata_pelajaran_id' => $kelasMapel->id,
            'nilai_pts' => 80,
            'uh_1' => 80,
            'uh_2' => 80,
            'uh_3' => 80,
            'uh_4' => 80,
            'nilai_pas' => 80,
            'predikat_minat' => 'A',
            'updated_by' => $admin->id,
        ]);
        $calculator->populateComputedFields($nilai1, $kelasMapel)->save();

        // Santri 2 tidak tuntas (45.00), remedial 78.00 -> otomatis di-cap di KKM 60.00
        $nilai2 = new RaportNilai([
            'raport_id' => $raport2->id,
            'kelas_mata_pelajaran_id' => $kelasMapel->id,
            'nilai_pts' => 45,
            'uh_1' => 45,
            'uh_2' => 45,
            'uh_3' => 45,
            'uh_4' => 45,
            'nilai_pas' => 45,
            'nilai_remedial' => 78,
            'predikat_minat' => 'B',
            'updated_by' => $admin->id,
        ]);
        $calculator->populateComputedFields($nilai2, $kelasMapel)->save();

        RaportEkstrakurikuler::create([
            'raport_id' => $raport1->id,
            'ekstrakurikuler_id' => $ekskul->id,
            'nilai_minat' => 'A',
            'nilai_kesungguhan' => 'B',
            'nilai_inovasi' => 'B',
            'updated_by' => $admin->id,
        ]);

        RaportSikapPerilaku::create([
            'raport_id' => $raport1->id,
            'aspek_sikap_perilaku_id' => $sikap->id,
            'predikat' => 'A',
            'updated_by' => $admin->id,
        ]);

        RaportPrestasi::create([
            'raport_id' => $raport1->id,
            'jenis_kegiatan' => 'MHQ 5 Juz',
            'keterangan_nilai' => 'Juara 1',
            'urutan' => 1,
            'updated_by' => $admin->id,
        ]);

        $calculator->recalculateKelasRanking($kelas->id, $semester->id);

        $raport1->refresh();
        $raport2->refresh();
        $nilai2->refresh();

        $this->assertTrue($nilai2->is_remedial);
        $this->assertSame('60.00', $nilai2->nilai_akademik);
        $this->assertSame(1, $raport1->peringkat);
        $this->assertSame(2, $raport2->peringkat);
        $this->assertSame('Muchtar Nashier', $santri1->orangTua->nama_ayah);
    }
}
