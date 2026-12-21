<?php

namespace Tests\Feature;

use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportKehadiran;
use App\Models\TahfidzSetoran;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahfidzStage3Test extends TestCase
{
    use RefreshDatabase;

    public function test_setoran_crud_auto_calculates_pages_and_syncs_raport_and_profil_aggregates(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $muhaffizh = User::factory()->create([
            'jabatan' => 'pengampu_tahfidz',
            'role' => 'pengampu_tahfidz',
            'nama_lengkap' => 'Ust. Hadad',
        ]);

        $santri = Santri::create([
            'nis' => '2608501',
            'nama_lengkap' => 'Santri Uji Setoran',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $halaqah = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Uji Setoran',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $muhaffizh->id,
        ]);

        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'halaqah_id' => $halaqah->id,
            'santri_id' => $santri->id,
            'tanggal_gabung' => '2025-07-14',
        ]);

        // 1. Muhaffizh logs Ziyadah (pages 22-24 -> auto 3 pages)
        $this->actingAs($muhaffizh, 'web')
            ->post('/tahfidz/setoran', [
                'semester_id' => $semester->id,
                'halaqah_id' => $halaqah->id,
                'santri_id' => $santri->id,
                'tanggal_setor' => '2025-08-20',
                'jenis_setoran' => 'ziyadah',
                'juz_mulai' => 2,
                'halaman_mulai' => 22,
                'halaman_sampai' => 24,
                'predikat' => 'Mumtaz',
            ])
            ->assertRedirect();

        // 2. Muhaffizh logs Dauriyyah (20 pages)
        $this->actingAs($muhaffizh, 'web')
            ->post('/tahfidz/setoran', [
                'semester_id' => $semester->id,
                'halaqah_id' => $halaqah->id,
                'santri_id' => $santri->id,
                'tanggal_setor' => '2025-08-21',
                'jenis_setoran' => 'dauriyyah',
                'juz_mulai' => 1,
                'juz_sampai' => 1,
                'halaman_mulai' => 1,
                'halaman_sampai' => 20,
                'predikat' => 'Jayyid Jiddan',
            ])
            ->assertRedirect();

        $raport = TahfidzRaport::where('semester_id', $semester->id)
            ->where('santri_id', $santri->id)
            ->firstOrFail();

        $this->assertSame(3, $raport->total_halaman_ziyadah);
        $this->assertSame(20, $raport->total_halaman_dauriyyah);
        $this->assertSame(2, $raport->frekuensi_setoran);

        $profil = TahfidzProfil::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame(2, $profil->juz_saat_ini);
        $this->assertSame(24, $profil->halaman_saat_ini);

        // 3. Edit Ziyadah -> updates jumlah_halaman & raport aggregate
        $setoranZiyadah = TahfidzSetoran::where('santri_id', $santri->id)
            ->where('jenis_setoran', 'ziyadah')
            ->firstOrFail();

        $this->actingAs($admin, 'web')
            ->put("/tahfidz/setoran/{$setoranZiyadah->id}", [
                'tanggal_setor' => '2025-08-20',
                'jenis_setoran' => 'ziyadah',
                'juz_mulai' => 2,
                'halaman_mulai' => 22,
                'halaman_sampai' => 25,
                'predikat' => 'Jayyid',
            ])
            ->assertRedirect();

        $this->assertSame(4, $raport->fresh()->total_halaman_ziyadah);

        // 4. Delete Dauriyyah -> soft-deleted & aggregate re-synced
        $setoranDauriyyah = TahfidzSetoran::where('santri_id', $santri->id)
            ->where('jenis_setoran', 'dauriyyah')
            ->firstOrFail();

        $this->actingAs($muhaffizh, 'web')
            ->delete("/tahfidz/setoran/{$setoranDauriyyah->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('tahfidz_setorans', ['id' => $setoranDauriyyah->id]);
        $this->assertSame(0, $raport->fresh()->total_halaman_dauriyyah);
        $this->assertSame(1, $raport->fresh()->frekuensi_setoran);
    }

    public function test_musyrif_authorization_and_kehadiran_halaqah_bulk_save(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $musyrifA = User::factory()->create(['jabatan' => 'pengampu_tahfidz', 'role' => 'pengampu_tahfidz']);
        $musyrifB = User::factory()->create(['jabatan' => 'pengampu_tahfidz', 'role' => 'pengampu_tahfidz']);

        $santri = Santri::create([
            'nis' => '2608502',
            'nama_lengkap' => 'Santri Kehadiran',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $halaqahA = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah A',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $musyrifA->id,
        ]);

        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'halaqah_id' => $halaqahA->id,
            'santri_id' => $santri->id,
        ]);

        // Musyrif B cannot save kehadiran or setoran for Halaqah A
        $this->actingAs($musyrifB, 'web')
            ->put("/tahfidz/setoran/{$halaqahA->id}/kehadiran", [
                'semester_id' => $semester->id,
                'entries' => [
                    ['santri_id' => $santri->id, 'bulan' => 7, 'tahun' => 2025, 'predikat' => 'A'],
                ],
            ])
            ->assertForbidden();

        // Musyrif A can save monthly kehadiran
        $this->actingAs($musyrifA, 'web')
            ->put("/tahfidz/setoran/{$halaqahA->id}/kehadiran", [
                'semester_id' => $semester->id,
                'entries' => [
                    ['santri_id' => $santri->id, 'bulan' => 7, 'tahun' => 2025, 'predikat' => 'A'],
                    ['santri_id' => $santri->id, 'bulan' => 8, 'tahun' => 2025, 'predikat' => 'B'],
                    ['santri_id' => $santri->id, 'bulan' => 9, 'tahun' => 2025, 'predikat' => null],
                ],
            ])
            ->assertRedirect();

        $raport = TahfidzRaport::where('semester_id', $semester->id)
            ->where('santri_id', $santri->id)
            ->firstOrFail();

        $this->assertSame(3, TahfidzRaportKehadiran::where('tahfidz_raport_id', $raport->id)->count());
        $this->assertSame(
            'A',
            TahfidzRaportKehadiran::where('tahfidz_raport_id', $raport->id)
                ->where('bulan', 7)
                ->firstOrFail()
                ->predikat
                ->value
        );
        $this->assertNull(
            TahfidzRaportKehadiran::where('tahfidz_raport_id', $raport->id)
                ->where('bulan', 9)
                ->firstOrFail()
                ->predikat
        );
    }

    public function test_edge_cases_tahun_ajaran_mismatch_range_validation_and_locked_raport(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $tahunAjaranAktif = TahunAjaran::where('is_active', true)->firstOrFail();
        $semesterAktif = Semester::where('is_active', true)->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $tahunAjaranLain = TahunAjaran::create([
            'tahun_mulai' => 2028,
            'tahun_selesai' => 2029,
            'nama' => '2028 - 2029',
            'is_active' => false,
        ]);

        $santri = Santri::create([
            'nis' => '2608599',
            'nama_lengkap' => 'Santri Edge Case',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        TahfidzProfil::create([
            'santri_id' => $santri->id,
            'mustawa_aktif_id' => $m2->id,
            'total_hafalan_juz' => 3.0,
            'juz_saat_ini' => 3,
        ]);

        $halaqahAktif = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaranAktif->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Aktif',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $admin->id,
        ]);

        $halaqahLain = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaranLain->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Tahun Lain',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $admin->id,
        ]);

        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaranAktif->id,
            'halaqah_id' => $halaqahAktif->id,
            'santri_id' => $santri->id,
        ]);

        // 1. Mismatched tahun_ajaran between semester_id and halaqah_id is rejected
        $this->actingAs($admin, 'web')
            ->post('/tahfidz/setoran', [
                'semester_id' => $semesterAktif->id,
                'halaqah_id' => $halaqahLain->id,
                'santri_id' => $santri->id,
                'tanggal_setor' => '2025-08-22',
                'jenis_setoran' => 'ziyadah',
                'jumlah_halaman' => 2,
            ])
            ->assertSessionHasErrors('halaqah_id');

        $this->actingAs($admin, 'web')
            ->put("/tahfidz/setoran/{$halaqahLain->id}/kehadiran", [
                'semester_id' => $semesterAktif->id,
                'entries' => [
                    ['santri_id' => $santri->id, 'bulan' => 7, 'tahun' => 2025, 'predikat' => 'A'],
                ],
            ])
            ->assertSessionHasErrors('halaqah_id');

        // 2. Filling juz_sampai / halaman_sampai without mulai returns clear error on mulai
        $this->actingAs($admin, 'web')
            ->post('/tahfidz/setoran', [
                'semester_id' => $semesterAktif->id,
                'halaqah_id' => $halaqahAktif->id,
                'santri_id' => $santri->id,
                'tanggal_setor' => '2025-08-22',
                'jenis_setoran' => 'ziyadah',
                'juz_sampai' => 4,
                'halaman_sampai' => 65,
                'jumlah_halaman' => 2,
            ])
            ->assertSessionHasErrors(['juz_mulai', 'halaman_mulai']);

        // 3. Create Ziyadah then delete it -> halaman_saat_ini resets to null, imported juz_saat_ini remains intact
        $this->actingAs($admin, 'web')
            ->post('/tahfidz/setoran', [
                'semester_id' => $semesterAktif->id,
                'halaqah_id' => $halaqahAktif->id,
                'santri_id' => $santri->id,
                'tanggal_setor' => '2025-08-22',
                'jenis_setoran' => 'ziyadah',
                'juz_mulai' => 4,
                'halaman_mulai' => 61,
                'halaman_sampai' => 62,
                'predikat' => 'Mumtaz',
            ])
            ->assertRedirect();

        $setoran = TahfidzSetoran::where('santri_id', $santri->id)->firstOrFail();
        $this->assertSame(62, TahfidzProfil::where('santri_id', $santri->id)->firstOrFail()->halaman_saat_ini);

        $this->actingAs($admin, 'web')
            ->delete("/tahfidz/setoran/{$setoran->id}")
            ->assertRedirect();

        $profilAfterDelete = TahfidzProfil::where('santri_id', $santri->id)->firstOrFail();
        $this->assertNull($profilAfterDelete->halaman_saat_ini);
        $this->assertSame(4, $profilAfterDelete->juz_saat_ini);

        // 4. Finalized/published raport blocks setoran mutations & kehadiran edits
        $raport = TahfidzRaport::where('semester_id', $semesterAktif->id)
            ->where('santri_id', $santri->id)
            ->firstOrFail();
        $raport->update(['status' => 'final']);

        $this->actingAs($admin, 'web')
            ->post('/tahfidz/setoran', [
                'semester_id' => $semesterAktif->id,
                'halaqah_id' => $halaqahAktif->id,
                'santri_id' => $santri->id,
                'tanggal_setor' => '2025-08-23',
                'jenis_setoran' => 'ziyadah',
                'jumlah_halaman' => 1,
            ])
            ->assertSessionHasErrors('santri_id');

        $this->actingAs($admin, 'web')
            ->put("/tahfidz/setoran/{$halaqahAktif->id}/kehadiran", [
                'semester_id' => $semesterAktif->id,
                'entries' => [
                    ['santri_id' => $santri->id, 'bulan' => 7, 'tahun' => 2025, 'predikat' => 'A'],
                ],
            ])
            ->assertSessionHas('error');
    }
}
