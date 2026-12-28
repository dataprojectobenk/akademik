<?php

namespace Tests\Feature;

use App\Enums\Pesantren\JenisPerizinan;
use App\Enums\Pesantren\StatusPerizinan;
use App\Models\KbmAbsensiKetidakhadiran;
use App\Models\KbmJurnalPertemuan;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\KesehatanPerawatan;
use App\Models\PesantrenPerizinan;
use App\Models\Raport;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class KbmJurnalAndKesehatanTest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_for_kbm_jurnal_rekap_and_divisi_kesehatan(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $mudir = User::where('username', 'mudir')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();

        $ustadz = User::factory()->create([
            'username' => 'ustadz_kbm_rbac',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);

        $petugasKesehatan = User::factory()->create([
            'username' => 'uks_mafatih',
            'password' => Hash::make('secret123'),
            'jabatan' => 'kesehatan',
            'role' => 'kesehatan',
            'is_pengajar' => false,
            'is_active' => true,
        ]);

        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas12 = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $kmList = KelasMataPelajaran::where('kelas_id', $kelas12->id)->where('semester_id', $semester->id)->take(2)->get();
        $kmUstadz = $kmList[0];
        $kmMudir = $kmList[1];
        $kmUstadz->update(['guru_pengampu_id' => $ustadz->id]);

        // Ustadz bisa buka /kbm/jurnal & /kbm/rekap, ditolak di /kesehatan
        $this->actingAs($ustadz, 'web')->get('/kbm/jurnal')->assertOk();
        $this->actingAs($ustadz, 'web')->get('/kbm/rekap')->assertOk();
        $this->actingAs($ustadz, 'web')->get('/kesehatan')->assertForbidden();

        // Mudir tanpa mapel ampu: boleh lihat /kbm/rekap & /kesehatan (read-only), ditolak /kbm/jurnal & POST /kesehatan
        $this->actingAs($mudir, 'web')->get('/kbm/rekap')->assertOk();
        $this->actingAs($mudir, 'web')->get('/kesehatan')->assertOk();
        $this->actingAs($mudir, 'web')->get('/kbm/jurnal')->assertForbidden();
        $this->actingAs($mudir, 'web')->post('/kesehatan', [])->assertForbidden();

        // Saat Mudir merangkap pengampu mapel -> otomatis mendapat akses /kbm/jurnal untuk mapel ampuannya
        $kmMudir->update(['guru_pengampu_id' => $mudir->id]);
        $mudirFresh = $mudir->fresh();
        $this->actingAs($mudirFresh, 'web')->get('/kbm/jurnal')->assertOk();
        $this->actingAs($mudirFresh, 'web')->post('/kbm/jurnal', [
            'kelas_mata_pelajaran_id' => $kmMudir->id,
            'tanggal' => '2026-08-10',
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'status_pertemuan' => 'terlaksana',
            'materi_diajarkan' => 'Bab Tauhid Dasar',
            'rencana_pertemuan_berikutnya' => 'Latihan Soal',
        ])->assertRedirect()->assertSessionHas('success');

        // Mudir tetap ditolak mengisi jurnal mapel ustadz lain
        $this->actingAs($mudirFresh, 'web')->post('/kbm/jurnal', [
            'kelas_mata_pelajaran_id' => $kmUstadz->id,
            'tanggal' => '2026-08-10',
            'jam_ke_mulai' => 3,
            'jam_ke_selesai' => 4,
            'status_pertemuan' => 'terlaksana',
            'materi_diajarkan' => 'Illegal',
        ])->assertForbidden();

        // Petugas Divisi Kesehatan boleh buka /kesehatan & /santri, ditolak di modul KBM & Nilai
        $this->actingAs($petugasKesehatan, 'web')->get('/kesehatan')->assertOk();
        $this->actingAs($petugasKesehatan, 'web')->get('/santri')->assertOk();
        $this->actingAs($petugasKesehatan, 'web')->get('/kbm/jurnal')->assertForbidden();
        $this->actingAs($petugasKesehatan, 'web')->get('/rapor/nilai')->assertForbidden();

        // Admin & Wali tetap berfungsi normal
        $this->actingAs($admin, 'web')->get('/kesehatan')->assertOk();
        $this->actingAs($wali, 'web')->get('/kbm/rekap')->assertOk();
    }

    public function test_jurnal_negative_attendance_jp_conflict_health_two_way_flow_and_raport_sync(): void
    {
        $this->seed(DatabaseSeeder::class);

        $wali = User::where('username', 'alvy')->firstOrFail();
        $ustadz1 = User::factory()->create([
            'username' => 'ustadz_kbm_1',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);
        $ustadz2 = User::factory()->create([
            'username' => 'ustadz_kbm_2',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);
        $kesehatanUser = User::factory()->create([
            'username' => 'uks_petugas',
            'password' => Hash::make('secret123'),
            'jabatan' => 'kesehatan',
            'role' => 'kesehatan',
            'is_pengajar' => false,
            'is_active' => true,
        ]);

        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $kmList = KelasMataPelajaran::where('kelas_id', $kelas->id)->where('semester_id', $semester->id)->take(3)->get();
        $km1 = $kmList[0];
        $km2 = $kmList[1];
        $km3 = $kmList[2];
        $km1->update(['guru_pengampu_id' => $ustadz1->id]);
        $km2->update(['guru_pengampu_id' => $ustadz2->id]);
        $km3->update(['guru_pengampu_id' => $ustadz1->id]);

        $santriDirawat = Santri::create([
            'nis' => '269101',
            'nama_lengkap' => 'Santri Dirawat UKS',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        $santriSakitKelas = Santri::create([
            'nis' => '269102',
            'nama_lengkap' => 'Santri Sakit Mendadak',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        $santriPuraPura = Santri::create([
            'nis' => '269103',
            'nama_lengkap' => 'Santri Alpa Ditolak UKS',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);

        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santriDirawat->id, 'no_urut' => 1, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santriSakitKelas->id, 'no_urut' => 2, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santriPuraPura->id, 'no_urut' => 3, 'status' => 'aktif']);

        // 1. Divisi Kesehatan mencatat Santri 1 sedang dirawat pada 2026-08-18
        $this->actingAs($kesehatanUser, 'web')->post('/kesehatan', [
            'semester_id' => $semester->id,
            'santri_id' => $santriDirawat->id,
            'tanggal_mulai' => '2026-08-18',
            'status_perawatan' => 'dirawat_uks',
            'keluhan_awal' => 'Demam tinggi',
        ])->assertRedirect()->assertSessionHas('success');

        // 2. Ustadz 1 membuka /kbm/jurnal pada 2026-08-18 -> otomatis mendapat notifikasi banner & pre-select Sakit untuk Santri 1
        $jurnalView = $this->actingAs($ustadz1, 'web')
            ->get("/kbm/jurnal?semester_id={$semester->id}&kelas_id={$kelas->id}&kelas_mata_pelajaran_id={$km1->id}&tanggal=2026-08-18")
            ->assertOk()
            ->viewData('page');

        $this->assertCount(1, $jurnalView['props']['healthBannerAlerts']);
        $this->assertSame($santriDirawat->id, $jurnalView['props']['healthBannerAlerts'][0]['santri_id']);
        $rosterBySantri = collect($jurnalView['props']['roster'])->keyBy('santri_id');
        $this->assertSame('sakit', $rosterBySantri->get($santriDirawat->id)['status']);
        $this->assertSame('approved', $rosterBySantri->get($santriDirawat->id)['status_verifikasi_kesehatan']);

        // 3. Ustadz 1 menyimpan JP 1-4 (4 JP): Santri 1 Sakit (approved), Santri 2 Sakit mendadak (pending UKS), Santri 3 Sakit (pending UKS)
        $this->actingAs($ustadz1, 'web')->post('/kbm/jurnal', [
            'kelas_mata_pelajaran_id' => $km1->id,
            'tanggal' => '2026-08-18',
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 4,
            'status_pertemuan' => 'terlaksana',
            'materi_diajarkan' => 'Bab Fiqih Thaharah',
            'rencana_pertemuan_berikutnya' => 'Praktek Wudhu',
            'exceptions' => [
                ['santri_id' => $santriDirawat->id, 'status' => 'sakit', 'keterangan' => 'Demam tinggi'],
                ['santri_id' => $santriSakitKelas->id, 'status' => 'sakit', 'keterangan' => 'Pusing di kelas'],
                ['santri_id' => $santriPuraPura->id, 'status' => 'sakit', 'keterangan' => 'Mengaku sakit perut'],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $jurnal1 = KbmJurnalPertemuan::where('kelas_mata_pelajaran_id', $km1->id)->firstOrFail();
        $this->assertSame(4, $jurnal1->jumlah_jp);
        $this->assertSame(0, $jurnal1->jumlah_hadir);
        $this->assertSame(3, $jurnal1->jumlah_tidak_hadir);

        // Cek bentrok slot JP (Ustadz 2 coba input JP 3-4 di hari & kelas yang sama -> gagal validasi)
        $this->actingAs($ustadz2, 'web')->post('/kbm/jurnal', [
            'kelas_mata_pelajaran_id' => $km2->id,
            'tanggal' => '2026-08-18',
            'jam_ke_mulai' => 3,
            'jam_ke_selesai' => 4,
            'status_pertemuan' => 'terlaksana',
            'materi_diajarkan' => 'Bentrok',
        ])->assertSessionHasErrors('jam_ke_mulai');

        // Tiket pending otomatis terbentuk di Divisi Kesehatan untuk Santri 2 & Santri 3
        $pendingSantri2 = KesehatanPerawatan::where('santri_id', $santriSakitKelas->id)->where('status_verifikasi', 'pending')->firstOrFail();
        $pendingSantri3 = KesehatanPerawatan::where('santri_id', $santriPuraPura->id)->where('status_verifikasi', 'pending')->firstOrFail();

        // Sebelum di-approve UKS, Santri 2 belum dihitung sebagai Sakit resmi di rekap raport
        $rekapBefore = $this->actingAs($wali, 'web')
            ->get("/kbm/rekap?semester_id={$semester->id}&kelas_id={$kelas->id}&mode=semester")
            ->assertOk()
            ->viewData('page');

        $rekapRowsBefore = collect($rekapBefore['props']['santriRows'])->keyBy('santri_id');
        $this->assertSame(1, $rekapRowsBefore->get($santriDirawat->id)['raport_sakit_hari']);
        $this->assertSame(0, $rekapRowsBefore->get($santriSakitKelas->id)['raport_sakit_hari']);
        $this->assertSame(1, $rekapRowsBefore->get($santriSakitKelas->id)['sakit_pending_hari']);

        // 4. Divisi Kesehatan memverifikasi: Approve Santri 2 (benar sakit), Reject Santri 3 -> ubah jadi Alpa
        $this->actingAs($kesehatanUser, 'web')->patch("/kesehatan/{$pendingSantri2->id}/verify", [
            'decision' => 'approved',
            'status_perawatan' => 'istirahat_asrama',
            'tindakan_medis' => 'Diberi parasetamol & istirahat',
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($kesehatanUser, 'web')->patch("/kesehatan/{$pendingSantri3->id}/verify", [
            'decision' => 'rejected',
            'tindak_lanjut_ditolak' => 'alpa',
            'catatan_verifikasi' => 'Tidak ditemukan indikasi sakit, tidak kembali ke kelas',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('approved', KbmAbsensiKetidakhadiran::where('kbm_jurnal_pertemuan_id', $jurnal1->id)->where('santri_id', $santriSakitKelas->id)->firstOrFail()->status_verifikasi_kesehatan->value);
        $this->assertSame('alpa', KbmAbsensiKetidakhadiran::where('kbm_jurnal_pertemuan_id', $jurnal1->id)->where('santri_id', $santriPuraPura->id)->firstOrFail()->status->value);

        // 5. Hari berikutnya (2026-08-19):
        //    - Santri 1 ditandai sembuh oleh UKS pada 2026-08-18 -> tidak muncul lagi di banner 2026-08-19
        //    - Santri 2 masih istirahat -> otomatis muncul di banner 2026-08-19
        $perawatanSantri1 = KesehatanPerawatan::where('santri_id', $santriDirawat->id)->firstOrFail();
        $this->actingAs($kesehatanUser, 'web')->patch("/kesehatan/{$perawatanSantri1->id}/sembuh", [
            'tanggal_selesai' => '2026-08-18',
            'tindakan_medis' => 'Sudah sehat',
        ])->assertRedirect()->assertSessionHas('success');

        $nextDayView = $this->actingAs($ustadz2, 'web')
            ->get("/kbm/jurnal?semester_id={$semester->id}&kelas_id={$kelas->id}&kelas_mata_pelajaran_id={$km2->id}&tanggal=2026-08-19")
            ->assertOk()
            ->viewData('page');

        $this->assertCount(1, $nextDayView['props']['healthBannerAlerts']);
        $this->assertSame($santriSakitKelas->id, $nextDayView['props']['healthBannerAlerts'][0]['santri_id']);

        // Ustadz 2 & Ustadz 1 catat pertemuan 2026-08-19:
        // JP 1-2 (2 JP): Santri 1 Izin
        // JP 3-4 (2 JP): Santri 1 Alpa (total 4 JP seri Izin vs Alpa -> prioritas Izin!)
        $this->actingAs($ustadz2, 'web')->post('/kbm/jurnal', [
            'kelas_mata_pelajaran_id' => $km2->id,
            'tanggal' => '2026-08-19',
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'status_pertemuan' => 'terlaksana',
            'materi_diajarkan' => 'Nahwu Mubtada Khabar',
            'exceptions' => [
                ['santri_id' => $santriDirawat->id, 'status' => 'izin', 'keterangan' => 'Izin keluarga'],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($ustadz1, 'web')->post('/kbm/jurnal', [
            'kelas_mata_pelajaran_id' => $km3->id,
            'tanggal' => '2026-08-19',
            'jam_ke_mulai' => 3,
            'jam_ke_selesai' => 4,
            'status_pertemuan' => 'terlaksana',
            'materi_diajarkan' => 'Hadits Arba\'in 1',
            'exceptions' => [
                ['santri_id' => $santriDirawat->id, 'status' => 'alpa', 'keterangan' => 'Tidak kembali setelah istirahat'],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        // Hari ketiga (2026-08-20): Santri 3 hanya absen 2 JP (< 4 JP) -> tidak dihitung hari absen raport
        $this->actingAs($ustadz1, 'web')->post('/kbm/jurnal', [
            'kelas_mata_pelajaran_id' => $km1->id,
            'tanggal' => '2026-08-20',
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'status_pertemuan' => 'terlaksana',
            'materi_diajarkan' => 'Lanjutan Fiqih',
            'exceptions' => [
                ['santri_id' => $santriPuraPura->id, 'status' => 'alpa', 'keterangan' => 'Telat masuk asrama'],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        // 6. Sinkronkan ke Raport oleh Wali Kelas
        $this->actingAs($wali, 'web')->post("/kbm/rekap/{$kelas->id}/sync-raport", [
            'semester_id' => $semester->id,
        ])->assertRedirect()->assertSessionHas('success');

        $raport1 = Raport::where('santri_id', $santriDirawat->id)->where('semester_id', $semester->id)->firstOrFail();
        $raport2 = Raport::where('santri_id', $santriSakitKelas->id)->where('semester_id', $semester->id)->firstOrFail();
        $raport3 = Raport::where('santri_id', $santriPuraPura->id)->where('semester_id', $semester->id)->firstOrFail();

        // Santri 1: 18 Ags = 4 JP Sakit -> 1 Sakit; 19 Ags = 2 Izin + 2 Alpa (4 JP seri) -> 1 Izin
        $this->assertSame(1, $raport1->sakit);
        $this->assertSame(1, $raport1->izin);
        $this->assertSame(0, $raport1->tanpa_keterangan);

        // Santri 2: 18 Ags = 4 JP Sakit (sudah approved) -> 1 Sakit
        $this->assertSame(1, $raport2->sakit);
        $this->assertSame(0, $raport2->izin);
        $this->assertSame(0, $raport2->tanpa_keterangan);

        // Santri 3: 18 Ags = 4 JP Alpa (ditolak UKS -> Alpa) -> 1 Alpa; 20 Ags = 2 JP Alpa (< 4 JP) -> 0
        $this->assertSame(0, $raport3->sakit);
        $this->assertSame(0, $raport3->izin);
        $this->assertSame(1, $raport3->tanpa_keterangan);

        // 7. Verifikasi Ekspor Excel Rekap KBM (Wali / Global view)
        $rekapWali = $this->actingAs($wali, 'web')
            ->get("/kbm/rekap?semester_id={$semester->id}&kelas_id={$kelas->id}&mode=semester")
            ->assertOk()
            ->viewData('page');

        $this->assertFalse($rekapWali['props']['isPengampuView']);
        $this->assertSame('all', $rekapWali['props']['activeKmId']);

        $exportResp = $this->actingAs($wali, 'web')
            ->get("/kbm/rekap/export?semester_id={$semester->id}&kelas_id={$kelas->id}&mode=semester")
            ->assertOk();

        $reader = new Reader;
        $reader->open($exportResp->getFile()->getPathname());
        $sheetNames = [];
        $waliHeaders = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $sheetNames[] = $sheet->getName();
            if ($sheet->getName() === 'Rekap Absensi') {
                foreach ($sheet->getRowIterator() as $row) {
                    $waliHeaders = $row->toArray();
                    break;
                }
            }
        }
        $reader->close();

        $this->assertSame(['Rekap Absensi', 'Jurnal Pembelajaran', 'Info Aturan'], $sheetNames);
        $this->assertContains('Raport Sakit (Hr)', $waliHeaders);
        $this->assertContains('Sakit Pending (Hr)', $waliHeaders);
        $this->assertContains('Raport Izin (Hr)', $waliHeaders);
        $this->assertContains('Raport Alpa (Hr)', $waliHeaders);
        $this->assertNotContains('Total JP', $waliHeaders);
        $this->assertNotContains('Sakit (JP)', $waliHeaders);

        // 8. Verifikasi Rekap Khusus Guru Pengampu: hanya mapel ampuan (tanpa 'Semua Mapel') & hitung per pertemuan
        $rekapPengampu = $this->actingAs($ustadz1, 'web')
            ->get("/kbm/rekap?semester_id={$semester->id}&kelas_id={$kelas->id}&mode=semester")
            ->assertOk()
            ->viewData('page');

        $this->assertTrue($rekapPengampu['props']['isPengampuView']);
        $this->assertFalse($rekapPengampu['props']['canSyncRaport']);
        $this->assertSame($km1->id, $rekapPengampu['props']['activeKmId']);

        $mapelOptionIds = collect($rekapPengampu['props']['mapelOptions'])->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$km1->id, $km3->id], $mapelOptionIds);
        $this->assertNotContains($km2->id, $mapelOptionIds);

        // Meskipun query param meminta mapel lain ($km2) atau 'all', pengampu tetap terkunci pada mapel ampuannya
        $rekapPengampuFiltered = $this->actingAs($ustadz1, 'web')
            ->get("/kbm/rekap?semester_id={$semester->id}&kelas_id={$kelas->id}&kelas_mata_pelajaran_id=all&mode=semester")
            ->assertOk()
            ->viewData('page');

        $this->assertSame($km1->id, $rekapPengampuFiltered['props']['activeKmId']);

        $pengampuRows = collect($rekapPengampu['props']['santriRows'])->keyBy('santri_id');
        // Untuk mapel km1: santriDirawat Sakit 1 pertemuan, santriPuraPura Alpa 2 pertemuan (18 Ags + 20 Ags)
        $this->assertSame(1, $pengampuRows->get($santriDirawat->id)['sakit_pertemuan']);
        $this->assertSame(0, $pengampuRows->get($santriDirawat->id)['alpa_pertemuan']);
        $this->assertSame(2, $pengampuRows->get($santriPuraPura->id)['alpa_pertemuan']);

        $exportPengampuResp = $this->actingAs($ustadz1, 'web')
            ->get("/kbm/rekap/export?semester_id={$semester->id}&kelas_id={$kelas->id}&mode=semester")
            ->assertOk();

        $readerPengampu = new Reader;
        $readerPengampu->open($exportPengampuResp->getFile()->getPathname());
        $pengampuHeaders = [];
        foreach ($readerPengampu->getSheetIterator() as $sheet) {
            if ($sheet->getName() === 'Rekap Absensi') {
                foreach ($sheet->getRowIterator() as $row) {
                    $pengampuHeaders = $row->toArray();
                    break;
                }
            }
        }
        $readerPengampu->close();

        $this->assertContains('Sakit (Pertemuan)', $pengampuHeaders);
        $this->assertContains('Izin (Pertemuan)', $pengampuHeaders);
        $this->assertContains('Alpa (Pertemuan)', $pengampuHeaders);
        $this->assertNotContains('Raport Sakit (Hr)', $pengampuHeaders);

        // 9. Verifikasi pemisahan menu & hak akses /kbm/rekap/pengampu, /kbm/rekap/wali, /kbm/rekap/admin
        $this->actingAs($ustadz1, 'web')->get('/kbm/rekap/pengampu?mode=semester')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('rekapScope', 'pengampu')
                ->where('isPengampuView', true)
            );
        $this->actingAs($ustadz1, 'web')->get('/kbm/rekap/wali')->assertForbidden();
        $this->actingAs($ustadz1, 'web')->get('/kbm/rekap/admin')->assertForbidden();

        // Wali tanpa mapel ampu ditolak di /kbm/rekap/pengampu & /kbm/rekap/admin
        $waliRoleOnly = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);
        $kelas->update(['wali_kelas_id' => $waliRoleOnly->id]);
        $this->actingAs($waliRoleOnly, 'web')->get('/kbm/rekap/wali?mode=semester')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('rekapScope', 'wali')
                ->where('isPengampuView', false)
                ->has('kelasOptions', 1)
            );
        $this->actingAs($waliRoleOnly, 'web')->get('/kbm/rekap/pengampu')->assertForbidden();
        $this->actingAs($waliRoleOnly, 'web')->get('/kbm/rekap/admin')->assertForbidden();

        // Admin membuka /kbm/rekap/admin default ke Semua Kelas ('all') + ekspor Excel menyertakan kolom Kelas
        $admin = User::where('username', 'admin')->firstOrFail();
        $rekapAdmin = $this->actingAs($admin, 'web')
            ->get('/kbm/rekap/admin?mode=semester')
            ->assertOk()
            ->viewData('page');

        $this->assertSame('admin', $rekapAdmin['props']['rekapScope']);
        $this->assertSame('all', $rekapAdmin['props']['activeKelasId']);
        $this->assertNotEmpty($rekapAdmin['props']['santriRows']);
        $this->assertArrayHasKey('kelas_nama', $rekapAdmin['props']['santriRows'][0]);

        $exportAdminResp = $this->actingAs($admin, 'web')
            ->get("/kbm/rekap/export?scope=admin&semester_id={$semester->id}&kelas_id=all&mode=semester")
            ->assertOk();

        $readerAdmin = new Reader;
        $readerAdmin->open($exportAdminResp->getFile()->getPathname());
        $adminHeaders = [];
        foreach ($readerAdmin->getSheetIterator() as $sheet) {
            if ($sheet->getName() === 'Rekap Absensi') {
                foreach ($sheet->getRowIterator() as $row) {
                    $adminHeaders = $row->toArray();
                    break;
                }
            }
        }
        $readerAdmin->close();
        $this->assertContains('Kelas', $adminHeaders);
        $this->assertContains('Raport Sakit (Hr)', $adminHeaders);

        // User rangkap peran (Wali Kelas + Ustadz Pengampu) bisa mengakses kedua menu terpisah
        $rangkapUser = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);
        $rangkapUser->syncRoles(['wali_kelas', 'ustadz'], 'wali_kelas');
        $km2->update(['guru_pengampu_id' => $rangkapUser->id]);
        $kelas->update(['wali_kelas_id' => $rangkapUser->id]);

        $this->actingAs($rangkapUser->fresh(), 'web')->get('/kbm/rekap/wali?mode=semester')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('rekapScope', 'wali')->where('isPengampuView', false));
        $this->actingAs($rangkapUser->fresh(), 'web')->get('/kbm/rekap/pengampu?mode=semester')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('rekapScope', 'pengampu')
                ->where('isPengampuView', true)
                ->where('activeKmId', $km2->id)
            );

        // 10. Verifikasi halaman terpisah Riwayat Jurnal (/kbm/riwayat-jurnal)
        $riwayatUstadz1 = $this->actingAs($ustadz1, 'web')
            ->get('/kbm/riwayat-jurnal?mode=semester')
            ->assertOk()
            ->viewData('page');

        $this->assertSame('Kbm/RiwayatJurnal/Index', $riwayatUstadz1['component']);
        $ustadz1KmIds = collect($riwayatUstadz1['props']['jurnals']['data'])
            ->pluck('kelas_mata_pelajaran_id')
            ->unique()
            ->all();
        $this->assertEqualsCanonicalizing([$km1->id, $km3->id], $ustadz1KmIds);
        $this->assertNotContains($km2->id, $ustadz1KmIds);

        // Pencarian materi pada Riwayat Jurnal
        $this->actingAs($ustadz1, 'web')
            ->get('/kbm/riwayat-jurnal?mode=semester&q=Arba')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('jurnals.data', 1)
                ->where('jurnals.data.0.kelas_mata_pelajaran_id', $km3->id)
            );

        // Admin melihat seluruh jurnal termasuk km2; user Kesehatan ditolak
        $riwayatAdmin = $this->actingAs($admin, 'web')
            ->get('/kbm/riwayat-jurnal?mode=semester')
            ->assertOk()
            ->viewData('page');
        $this->assertContains($km2->id, collect($riwayatAdmin['props']['jurnals']['data'])->pluck('kelas_mata_pelajaran_id')->all());
        $this->actingAs($kesehatanUser, 'web')->get('/kbm/riwayat-jurnal')->assertForbidden();
    }

    public function test_kbm_jurnal_and_dashboard_automatically_notify_unreturned_izin_and_hide_after_return(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $ustadz = User::factory()->create([
            'username' => 'ustadz_izin_notif',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);
        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $km = KelasMataPelajaran::where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->firstOrFail();
        $km->update(['guru_pengampu_id' => $ustadz->id]);

        $santriIzinAktif = Santri::create(['nis' => '269901', 'nama_lengkap' => 'Santri Izin Aktif', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'ulya', 'tingkat_kelas_aktif' => 12, 'status_santri' => 'aktif']);
        $santriIzinOverdue = Santri::create(['nis' => '269902', 'nama_lengkap' => 'Santri Izin Overdue', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'ulya', 'tingkat_kelas_aktif' => 12, 'status_santri' => 'aktif']);
        $santriSudahKembali = Santri::create(['nis' => '269903', 'nama_lengkap' => 'Santri Sudah Kembali', 'jenis_kelamin' => 'L', 'jenjang_aktif' => 'ulya', 'tingkat_kelas_aktif' => 12, 'status_santri' => 'aktif']);

        foreach ([$santriIzinAktif, $santriIzinOverdue, $santriSudahKembali] as $idx => $s) {
            KelasSantri::create([
                'kelas_id' => $kelas->id,
                'santri_id' => $s->id,
                'no_urut' => 100 + $idx,
                'status' => 'aktif',
            ]);
        }

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $twoDaysAgo = now()->subDays(2)->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        // 1. Santri A sedang izin keluar (masih dalam estimasi kembali)
        $izinAktif = PesantrenPerizinan::create([
            'semester_id' => $semester->id,
            'santri_id' => $santriIzinAktif->id,
            'jenis_izin' => JenisPerizinan::KeluarPondok->value,
            'keperluan' => 'Kontrol kesehatan gigi',
            'tanggal_keluar' => $today,
            'estimasi_kembali' => $tomorrow,
            'status' => StatusPerizinan::Keluar->value,
            'diajukan_oleh' => $admin->id,
            'disetujui_oleh' => $admin->id,
        ]);

        // 2. Santri B sedang izin keluar dan sudah melewati estimasi kembali (overdue, belum kembali)
        PesantrenPerizinan::create([
            'semester_id' => $semester->id,
            'santri_id' => $santriIzinOverdue->id,
            'jenis_izin' => JenisPerizinan::Pulang->value,
            'keperluan' => 'Acara keluarga',
            'tanggal_keluar' => $twoDaysAgo,
            'estimasi_kembali' => $yesterday,
            'status' => StatusPerizinan::Keluar->value,
            'diajukan_oleh' => $admin->id,
            'disetujui_oleh' => $admin->id,
        ]);

        // 3. Santri C pernah izin & kembali terlambat (status Terlambat, sudah ada tanggal_kembali_aktual)
        PesantrenPerizinan::create([
            'semester_id' => $semester->id,
            'santri_id' => $santriSudahKembali->id,
            'jenis_izin' => JenisPerizinan::KeluarPondok->value,
            'keperluan' => 'Ambil berkas KTP',
            'tanggal_keluar' => $twoDaysAgo,
            'estimasi_kembali' => $yesterday,
            'status' => StatusPerizinan::Terlambat->value,
            'tanggal_kembali_aktual' => now()->subHours(2),
            'diajukan_oleh' => $admin->id,
            'disetujui_oleh' => $admin->id,
            'dicatat_kembali_oleh' => $admin->id,
        ]);

        // Guru pengampu membuka /kbm/jurnal pada tanggal hari ini
        $jurnalPage = $this->actingAs($ustadz, 'web')
            ->get("/kbm/jurnal?semester_id={$semester->id}&kelas_id={$kelas->id}&kelas_mata_pelajaran_id={$km->id}&tanggal={$today}")
            ->assertOk()
            ->viewData('page');

        $alerts = collect($jurnalPage['props']['izinBannerAlerts'])->keyBy('santri_id');
        $this->assertTrue($alerts->has($santriIzinAktif->id));
        $this->assertFalse($alerts->get($santriIzinAktif->id)['is_overdue']);
        $this->assertTrue($alerts->has($santriIzinOverdue->id));
        $this->assertTrue($alerts->get($santriIzinOverdue->id)['is_overdue']);
        $this->assertFalse($alerts->has($santriSudahKembali->id));

        $rosterBySantri = collect($jurnalPage['props']['roster'])->keyBy('santri_id');
        $this->assertSame('izin', $rosterBySantri->get($santriIzinAktif->id)['status']);
        $this->assertSame('Kontrol kesehatan gigi', $rosterBySantri->get($santriIzinAktif->id)['keterangan']);
        $this->assertNotNull($rosterBySantri->get($santriIzinAktif->id)['active_izin']);

        $this->assertSame('izin', $rosterBySantri->get($santriIzinOverdue->id)['status']);
        $this->assertTrue($rosterBySantri->get($santriIzinOverdue->id)['active_izin']['is_overdue']);
        $this->assertStringContainsString('belum kembali', $rosterBySantri->get($santriIzinOverdue->id)['keterangan']);

        $this->assertSame('hadir', $rosterBySantri->get($santriSudahKembali->id)['status']);
        $this->assertNull($rosterBySantri->get($santriSudahKembali->id)['active_izin']);

        // Dashboard guru pengampu menampilkan Santri A & B (tidak menampilkan Santri C yang sudah kembali)
        $dashPage = $this->actingAs($ustadz, 'web')->get('/dashboard')->assertOk()->viewData('page');
        $berhalangan = collect($dashPage['props']['roleDashboard']['sections']['ustadz']['santri_berhalangan']);
        $this->assertTrue($berhalangan->contains('id', "izin-{$izinAktif->id}"));
        $this->assertTrue($berhalangan->contains('jenis', 'Izin Belum Kembali'));
        $this->assertFalse($berhalangan->contains('santri_nama', $santriSudahKembali->nama_lengkap));

        // Setelah Santri A dicatat kembali, otomatis hilang dari info KBM & dashboard pengampu
        $this->actingAs($admin, 'web')
            ->patch("/pelanggaran/izin/{$izinAktif->id}/kembali", [
                'waktu_kembali_aktual' => now()->format('Y-m-d\TH:i'),
                'catatan' => 'Kembali tepat waktu',
            ])
            ->assertRedirect();

        $jurnalAfterReturn = $this->actingAs($ustadz, 'web')
            ->get("/kbm/jurnal?semester_id={$semester->id}&kelas_id={$kelas->id}&kelas_mata_pelajaran_id={$km->id}&tanggal={$today}")
            ->assertOk()
            ->viewData('page');
        $alertsAfter = collect($jurnalAfterReturn['props']['izinBannerAlerts'])->keyBy('santri_id');
        $this->assertFalse($alertsAfter->has($santriIzinAktif->id));

        $rosterAfter = collect($jurnalAfterReturn['props']['roster'])->keyBy('santri_id');
        $this->assertSame('hadir', $rosterAfter->get($santriIzinAktif->id)['status']);
        $this->assertNull($rosterAfter->get($santriIzinAktif->id)['active_izin']);
    }
}
