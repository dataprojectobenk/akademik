<?php

namespace Tests\Feature;

use App\Enums\Tahfidz\JenisSetoranTahfidz;
use App\Enums\Tahfidz\JenisUjianSertifikat;
use App\Enums\Tahfidz\PredikatKehadiranHalaqah;
use App\Enums\Tahfidz\PredikatSetoran;
use App\Enums\Tahfidz\StatusRaportTahfidz;
use App\Enums\Tahfidz\StatusSertifikatTahfidz;
use App\Models\Role;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportJuz;
use App\Models\TahfidzRaportKehadiran;
use App\Models\TahfidzRaportTahsin;
use App\Models\TahfidzSertifikat;
use App\Models\TahfidzSertifikatJuz;
use App\Models\TahfidzSetoran;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TahfidzMustawaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahfidzSchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_mustawa_seeder_is_idempotent_and_populates_all_levels(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(TahfidzMustawaSeeder::class);

        $this->assertSame(7, TahfidzMustawa::count());

        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();
        $this->assertSame('I', $m1->angka_romawi);
        $this->assertSame('tahsin', $m1->tipe);
        $this->assertTrue($m1->isTahsin());
        $this->assertFalse($m1->isTahfizh());

        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();
        $this->assertSame('II', $m2->angka_romawi);
        $this->assertSame(1, $m2->target_juz_min);
        $this->assertSame(6, $m2->target_juz_max);
        $this->assertTrue($m2->isTahfizh());

        $khatam = TahfidzMustawa::where('kode', 'KHATAM')->firstOrFail();
        $this->assertSame('-', $khatam->angka_romawi);
        $this->assertSame(30, $khatam->target_juz_max);
    }

    public function test_tahfidz_permissions_are_synced_to_system_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pjRole = Role::where('kode', 'pj_tahfidz')->firstOrFail();
        $this->assertContains('tahfidz.halaqah.manage', $pjRole->permissions);
        $this->assertContains('tahfidz.setoran', $pjRole->permissions);
        $this->assertContains('tahfidz.nilai', $pjRole->permissions);
        $this->assertContains('tahfidz.cetak', $pjRole->permissions);

        $pengampuRole = Role::where('kode', 'pengampu_tahfidz')->firstOrFail();
        $this->assertContains('tahfidz.setoran', $pengampuRole->permissions);
        $this->assertContains('tahfidz.nilai', $pengampuRole->permissions);
        $this->assertContains('tahfidz.cetak', $pengampuRole->permissions);
        $this->assertNotContains('tahfidz.halaqah.manage', $pengampuRole->permissions);

        $musyrif = User::factory()->create(['role' => 'musyrif', 'is_active' => true]);
        $this->assertFalse($musyrif->hasPermission('tahfidz.setoran'));
        $this->assertFalse($musyrif->hasPermission('tahfidz.nilai'));
        $this->assertFalse($musyrif->hasPermission('tahfidz.cetak'));

        $ustadz = User::factory()->create(['role' => 'ustadz', 'is_active' => true]);
        $this->assertFalse($ustadz->hasPermission('tahfidz.setoran'));
        $this->assertFalse($ustadz->hasPermission('tahfidz.nilai'));
        $this->assertFalse($ustadz->hasPermission('tahfidz.cetak'));
        $this->assertFalse($ustadz->hasPermission('tahfidz.halaqah.manage'));

        $mudir = User::factory()->create(['role' => 'mudir', 'is_active' => true]);
        $this->assertTrue($mudir->hasPermission('tahfidz.cetak'));
        $this->assertFalse($mudir->hasPermission('tahfidz.setoran'));

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertTrue($admin->hasPermission('tahfidz.halaqah.manage'));
    }

    public function test_tahsin_and_tahfizh_schema_relations_and_enum_casts_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tahunAjaran = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $m1 = TahfidzMustawa::where('kode', 'M1')->firstOrFail();
        $m2 = TahfidzMustawa::where('kode', 'M2')->firstOrFail();

        $muhaffizh = User::factory()->create([
            'jabatan' => 'musyrif',
            'role' => 'musyrif',
            'nama_lengkap' => 'Ust. Syukron',
        ]);
        $penguji = User::factory()->create([
            'jabatan' => 'pengajar',
            'role' => 'ustadz',
            'nama_lengkap' => 'Ust. Putra',
        ]);

        $santriTahsin = Santri::create([
            'nis' => '2607001',
            'nama_lengkap' => 'Santri Tahsin',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
        ]);

        $santriTahfizh = Santri::create([
            'nis' => '2608002',
            'nama_lengkap' => 'Salman Musyaffa',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
        ]);

        $halaqahM1 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m1->id,
            'nama_halaqah' => 'Halaqah Tahsin Ikhwan',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $muhaffizh->id,
        ]);

        $halaqahM2 = TahfidzHalaqah::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mustawa_id' => $m2->id,
            'nama_halaqah' => 'Halaqah Ust. Syukron - Mustawa II',
            'jenis_kelamin' => 'L',
            'muhaffizh_id' => $muhaffizh->id,
        ]);

        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'halaqah_id' => $halaqahM1->id,
            'santri_id' => $santriTahsin->id,
            'tanggal_gabung' => '2026-07-15',
        ]);

        TahfidzHalaqahSantri::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'halaqah_id' => $halaqahM2->id,
            'santri_id' => $santriTahfizh->id,
            'tanggal_gabung' => '2026-07-15',
        ]);

        $profil = TahfidzProfil::create([
            'santri_id' => $santriTahfizh->id,
            'mustawa_aktif_id' => $m2->id,
            'muhaffizh_aktif_id' => $muhaffizh->id,
            'total_hafalan_juz' => 3.0,
            'rincian_hafalan' => '1-3',
            'juz_saat_ini' => 3,
            'halaman_saat_ini' => 55,
            'updated_by' => $muhaffizh->id,
        ]);

        $setoran = TahfidzSetoran::create([
            'semester_id' => $semester->id,
            'halaqah_id' => $halaqahM2->id,
            'santri_id' => $santriTahfizh->id,
            'muhaffizh_id' => $muhaffizh->id,
            'tanggal_setor' => '2026-08-19',
            'jenis_setoran' => JenisSetoranTahfidz::Dauriyyah,
            'juz_mulai' => 1,
            'juz_sampai' => 2,
            'juz' => '1 - 2',
            'halaman_mulai' => 1,
            'halaman_sampai' => 21,
            'no_halaman' => '1 - 21',
            'jumlah_halaman' => 21,
            'predikat' => PredikatSetoran::Mumtaz,
            'input_by' => $muhaffizh->id,
        ]);

        // Mustawa 1 (Tahsin) Raport
        $raportM1 = TahfidzRaport::create([
            'semester_id' => $semester->id,
            'santri_id' => $santriTahsin->id,
            'mustawa_id' => $m1->id,
            'halaqah_id' => $halaqahM1->id,
            'muhaffizh_id' => $muhaffizh->id,
            'muhaffizh_nama_snapshot' => $muhaffizh->nama_lengkap,
            'nilai_akhir' => 88.00,
            'status' => StatusRaportTahfidz::Draft,
            'updated_by' => $muhaffizh->id,
        ]);

        TahfidzRaportTahsin::create([
            'tahfidz_raport_id' => $raportM1->id,
            'nilai_bacaan_halaman_acak' => 86.00,
            'nilai_halaman_talaqqi' => 90.00,
            'nilai_lainnya' => 88.00,
            'catatan' => 'Perhatikan panjang mad wajib dan makhraj huruf.',
            'nilai_rata_rata' => 88.00,
            'updated_by' => $muhaffizh->id,
        ]);

        // Mustawa 2 (Tahfizh) Raport + Kenaikan Juz + Kehadiran + Sertifikat PTM
        $raportM2 = TahfidzRaport::create([
            'semester_id' => $semester->id,
            'santri_id' => $santriTahfizh->id,
            'mustawa_id' => $m2->id,
            'halaqah_id' => $halaqahM2->id,
            'muhaffizh_id' => $muhaffizh->id,
            'muhaffizh_nama_snapshot' => $muhaffizh->nama_lengkap,
            'total_juz_awal' => 1.0,
            'total_juz_akhir' => 3.0,
            'rincian_hafalan_snapshot' => '1 - 3',
            'total_halaman_dauriyyah' => 21,
            'frekuensi_setoran' => 1,
            'rata_rata_tasmi' => 88.00,
            'rata_rata_munaqosyah' => 96.83,
            'nilai_akhir' => 92.42,
            'status' => StatusRaportTahfidz::Published,
            'updated_by' => $muhaffizh->id,
        ]);

        TahfidzRaportJuz::create([
            'tahfidz_raport_id' => $raportM2->id,
            'juz_ke' => 1,
            'urutan' => 1,
            'nilai_tasmi' => 82.50,
            'nilai_munaqosyah' => 100.00,
            'nilai_akhir_juz' => 91.25,
            'penguji_id' => $penguji->id,
            'penguji_nama_snapshot' => $penguji->nama_lengkap,
            'updated_by' => $penguji->id,
        ]);

        TahfidzRaportKehadiran::create([
            'tahfidz_raport_id' => $raportM2->id,
            'bulan' => 7,
            'tahun' => 2026,
            'predikat' => PredikatKehadiranHalaqah::A,
            'updated_by' => $muhaffizh->id,
        ]);

        $sertifikat = TahfidzSertifikat::create([
            'santri_id' => $santriTahfizh->id,
            'semester_id' => $semester->id,
            'mustawa_id' => $m2->id,
            'jenis_ujian' => JenisUjianSertifikat::Ptm,
            'paket_juz' => '1,2,3',
            'rata_rata_tasmi' => 94.83,
            'rata_rata_munaqosyah' => 98.83,
            'nilai_akhir' => 96.83,
            'no_sertifikat' => 'PTM/2026/010',
            'no_bulan_keluar' => '09/2026',
            'status' => StatusSertifikatTahfidz::Terbit,
            'updated_by' => $muhaffizh->id,
        ]);

        TahfidzSertifikatJuz::create([
            'tahfidz_sertifikat_id' => $sertifikat->id,
            'juz_ke' => 1,
            'urutan' => 1,
            'nilai_tasmi' => 95.50,
            'nilai_munaqosyah' => 99.00,
            'penguji_id' => $penguji->id,
            'penguji_nama_snapshot' => $penguji->nama_lengkap,
        ]);

        // Assert relationships & soft delete
        $this->assertSame(JenisSetoranTahfidz::Dauriyyah, $setoran->fresh()->jenis_setoran);
        $this->assertSame(PredikatSetoran::Mumtaz, $setoran->fresh()->predikat);
        $this->assertSame('86.00', $raportM1->tahsin->nilai_bacaan_halaman_acak);
        $this->assertCount(1, $raportM2->juzs);
        $this->assertCount(1, $raportM2->kehadirans);
        $this->assertSame(PredikatKehadiranHalaqah::A, $raportM2->kehadirans->first()->predikat);
        $this->assertSame($m2->id, $santriTahfizh->tahfidzProfil->mustawa_aktif_id);
        $this->assertCount(1, $santriTahfizh->tahfidzSertifikats);
        $this->assertCount(1, $sertifikat->juzs);
        $this->assertCount(2, $muhaffizh->tahfidzHalaqahs);
        $this->assertCount(2, $tahunAjaran->tahfidzHalaqahs);
        $this->assertCount(1, $semester->tahfidzSetorans);
        $this->assertSame($profil->id, $santriTahfizh->tahfidzProfil->id);

        $setoran->delete();
        $this->assertSoftDeleted('tahfidz_setorans', ['id' => $setoran->id]);
    }
}
