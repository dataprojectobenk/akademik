<?php

namespace Tests\Feature;

use App\Models\AspekSikapPerilaku;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\MataPelajaran;
use App\Models\Raport;
use App\Models\RaportEkstrakurikuler;
use App\Models\RaportNilai;
use App\Models\RaportPrestasi;
use App\Models\RaportSikapPerilaku;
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
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class RaporModuleStage5Test extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_and_teacher_wali_scoping_across_rapor_modules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();
        $mudir = User::where('username', 'mudir')->firstOrFail();

        $ustadzPengampu = User::factory()->create([
            'username' => 'ustadz_a',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);

        $ustadzLain = User::factory()->create([
            'username' => 'ustadz_b',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas12 = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();

        // Buat kelas lain bukan binaan wali 'alvy'
        $kelasLain = Kelas::query()->create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7 Wustha Akhwat',
            'jenis_kelamin' => 'P',
            'wali_kelas_id' => $ustadzLain->id,
            'kkm_default' => 65,
        ]);

        $santri = Santri::query()->create([
            'nis' => '2512001',
            'nisn' => '0081111111',
            'nama_lengkap' => 'Santri Uji Raport',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        KelasSantri::query()->create(['kelas_id' => $kelas12->id, 'santri_id' => $santri->id, 'status' => 'aktif']);

        $kmList = KelasMataPelajaran::query()->where('kelas_id', $kelas12->id)->where('semester_id', $semester->id)->take(2)->get();
        $kmMilikUstadz = $kmList[0];
        $kmMilikLain = $kmList[1];
        $kmMilikUstadz->update(['guru_pengampu_id' => $ustadzPengampu->id]);
        $kmMilikLain->update(['guru_pengampu_id' => $ustadzLain->id]);

        // Pastikan record Raport ter-provision saat wali buka /rapor/nilai
        $this->actingAs($wali, 'web')->get("/rapor/nilai?kelas_id={$kelas12->id}")->assertOk();
        $raport = Raport::where('santri_id', $santri->id)->where('semester_id', $semester->id)->firstOrFail();

        // Ustadz hanya bisa simpan mapel yang diampu; mapel ustadz lain ditolak 403
        $this->actingAs($ustadzPengampu, 'web')->put("/rapor/nilai/{$kmMilikUstadz->id}", [
            'entries' => [[
                'raport_id' => $raport->id,
                'nilai_pts' => 80,
                'uh_1' => 80,
                'uh_2' => 80,
                'uh_3' => 80,
                'uh_4' => 80,
                'nilai_pas' => 80,
                'predikat_minat' => 'A',
            ]],
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($ustadzPengampu, 'web')->put("/rapor/nilai/{$kmMilikLain->id}", [
            'entries' => [[
                'raport_id' => $raport->id,
                'nilai_pts' => 90,
            ]],
        ])->assertForbidden();

        // Ustadz tidak bisa akses sikap/absensi/catatan/cetak
        $this->actingAs($ustadzPengampu, 'web')->get('/rapor/sikap')->assertForbidden();
        $this->actingAs($ustadzPengampu, 'web')->get('/rapor/absensi')->assertForbidden();
        $this->actingAs($ustadzPengampu, 'web')->get('/rapor/catatan')->assertForbidden();
        $this->actingAs($ustadzPengampu, 'web')->get('/rapor/cetak')->assertForbidden();

        // Wali kelas tidak bisa ubah kelas lain yang bukan binaannya
        $this->actingAs($wali, 'web')->put("/rapor/catatan/{$kelasLain->id}", [
            'semester_id' => $semester->id,
            'entries' => [['raport_id' => $raport->id, 'catatan_asatidz' => 'Illegal']],
        ])->assertForbidden();

        // Mudir bisa lihat & cetak, tapi tidak bisa finalisasi/hitung ulang
        $this->actingAs($mudir, 'web')->get("/rapor/cetak?kelas_id={$kelas12->id}")->assertOk();
        $this->actingAs($mudir, 'web')->get("/rapor/cetak/santri/{$raport->id}")->assertOk();
        $this->actingAs($mudir, 'web')->get("/rapor/cetak/biodata/{$santri->id}")->assertOk();
        $this->actingAs($mudir, 'web')->patch("/rapor/cetak/{$kelas12->id}/status", [
            'semester_id' => $semester->id,
            'status' => 'final',
        ])->assertForbidden();

        // Non-super_admin tidak bisa mempublikasikan atau membuka kunci mapel
        $this->actingAs($wali, 'web')->patch("/rapor/cetak/{$kelas12->id}/status", [
            'semester_id' => $semester->id,
            'status' => 'published',
        ])->assertForbidden();

        $this->actingAs($admin, 'web')->patch("/rapor/nilai/{$kmMilikUstadz->id}/status", [
            'status_input' => 'terkunci',
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($ustadzPengampu, 'web')->patch("/rapor/nilai/{$kmMilikUstadz->id}/status", [
            'status_input' => 'proses',
        ])->assertForbidden();
    }

    public function test_full_rapor_stage5_workflow_calculation_finalization_and_printing(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $km = KelasMataPelajaran::where('kelas_id', $kelas->id)->where('semester_id', $semester->id)->firstOrFail();
        $ekskul = Ekstrakurikuler::firstOrFail();
        $aspekSikap = AspekSikapPerilaku::where('kategori', 'sikap')->firstOrFail();

        $santri1 = Santri::create([
            'nis' => '261001',
            'nisn' => '0081000001',
            'nama_lengkap' => 'Santri Peringkat Satu',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        $santri2 = Santri::create([
            'nis' => '261002',
            'nisn' => '0081000002',
            'nama_lengkap' => 'Santri Remedial Cap KKM',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);

        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santri1->id, 'no_urut' => 1, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santri2->id, 'no_urut' => 2, 'status' => 'aktif']);

        // Buka halaman nilai untuk auto-provision draft raport
        $this->actingAs($admin, 'web')->get("/rapor/nilai?kelas_id={$kelas->id}&kelas_mata_pelajaran_id={$km->id}")->assertOk();

        $raport1 = Raport::where('santri_id', $santri1->id)->where('semester_id', $semester->id)->firstOrFail();
        $raport2 = Raport::where('santri_id', $santri2->id)->where('semester_id', $semester->id)->firstOrFail();

        // 1. Simpan Leger Nilai (santri2 nilai murni 50, remedial 85 -> otomatis cap KKM 60.00)
        $this->actingAs($admin, 'web')->put("/rapor/nilai/{$km->id}", [
            'entries' => [
                [
                    'raport_id' => $raport1->id,
                    'nilai_pts' => 90,
                    'uh_1' => 90,
                    'uh_2' => 90,
                    'uh_3' => 90,
                    'uh_4' => 90,
                    'nilai_pas' => 90,
                    'nilai_remedial' => null,
                    'predikat_minat' => 'A',
                ],
                [
                    'raport_id' => $raport2->id,
                    'nilai_pts' => 50,
                    'uh_1' => 50,
                    'uh_2' => 50,
                    'uh_3' => 50,
                    'uh_4' => 50,
                    'nilai_pas' => 50,
                    'nilai_remedial' => 85,
                    'predikat_minat' => 'B',
                ],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $nilai2 = RaportNilai::where('raport_id', $raport2->id)->where('kelas_mata_pelajaran_id', $km->id)->firstOrFail();
        $this->assertTrue($nilai2->is_remedial);
        $this->assertSame('60.00', (string) $nilai2->nilai_akademik);
        $this->assertSame('proses', $km->fresh()->status_input);
        $this->assertSame(1, $raport1->fresh()->peringkat);
        $this->assertSame(2, $raport2->fresh()->peringkat);

        // 2. Minat & Ekskul
        $this->actingAs($wali, 'web')->get("/rapor/minat?kelas_id={$kelas->id}")->assertOk();
        $this->actingAs($wali, 'web')->put("/rapor/minat/{$kelas->id}/ekskul", [
            'semester_id' => $semester->id,
            'ekstrakurikuler_id' => $ekskul->id,
            'entries' => [
                [
                    'raport_id' => $raport1->id,
                    'nilai_minat' => 'A',
                    'nilai_kesungguhan' => 'A',
                    'nilai_inovasi' => 'B',
                ],
                [
                    'raport_id' => $raport2->id,
                    'nilai_minat' => null,
                    'nilai_kesungguhan' => null,
                    'nilai_inovasi' => null,
                ],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('raport_ekstrakurikulers', [
            'raport_id' => $raport1->id,
            'ekstrakurikuler_id' => $ekskul->id,
            'nilai_minat' => 'A',
        ]);
        $this->assertDatabaseMissing('raport_ekstrakurikulers', ['raport_id' => $raport2->id]);

        // 3. Sikap & Perilaku (simpan satu santri & batch fill default B)
        $this->actingAs($wali, 'web')->get("/rapor/sikap?kelas_id={$kelas->id}")->assertOk();
        $this->actingAs($wali, 'web')->put("/rapor/sikap/{$kelas->id}/{$santri1->id}", [
            'semester_id' => $semester->id,
            'scores' => [$aspekSikap->id => 'A'],
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($wali, 'web')->post("/rapor/sikap/{$kelas->id}/batch-default", [
            'semester_id' => $semester->id,
            'predikat' => 'B',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('A', RaportSikapPerilaku::where('raport_id', $raport1->id)->where('aspek_sikap_perilaku_id', $aspekSikap->id)->value('predikat'));
        $this->assertSame(22, RaportSikapPerilaku::where('raport_id', $raport2->id)->where('predikat', 'B')->count());

        // 4. Absensi & Prestasi
        $this->actingAs($wali, 'web')->get("/rapor/absensi?kelas_id={$kelas->id}")->assertOk();
        $this->actingAs($wali, 'web')->put("/rapor/absensi/{$kelas->id}", [
            'semester_id' => $semester->id,
            'entries' => [
                ['raport_id' => $raport1->id, 'sakit' => 1, 'izin' => 0, 'tanpa_keterangan' => 0],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($wali, 'web')->post("/rapor/absensi/{$raport1->id}/prestasi", [
            'jenis_kegiatan' => 'Lomba Kaligrafi',
            'keterangan_nilai' => 'Juara 1',
        ])->assertRedirect()->assertSessionHas('success');

        $prestasi = RaportPrestasi::where('raport_id', $raport1->id)->firstOrFail();

        // 5. Catatan Asatidz
        $this->actingAs($wali, 'web')->get("/rapor/catatan?kelas_id={$kelas->id}")->assertOk();
        $this->actingAs($wali, 'web')->put("/rapor/catatan/{$kelas->id}", [
            'semester_id' => $semester->id,
            'entries' => [
                ['raport_id' => $raport1->id, 'catatan_asatidz' => 'Pertahankan prestasi dan akhlak.', 'tanggapan_orang_tua' => ''],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        // 6. Finalisasi kelas oleh wali kelas & publikasi oleh super admin & cetak halaman A4
        $this->actingAs($wali, 'web')->patch("/rapor/cetak/{$kelas->id}/status", [
            'semester_id' => $semester->id,
            'status' => 'final',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('final', $raport1->fresh()->status);

        // Setelah difinalisasi, tambah prestasi ditolak
        $this->actingAs($wali, 'web')->post("/rapor/absensi/{$raport1->id}/prestasi", [
            'jenis_kegiatan' => 'Blocked',
            'keterangan_nilai' => 'Blocked',
        ])->assertRedirect()->assertSessionHas('error');

        $this->actingAs($admin, 'web')->patch("/rapor/cetak/{$kelas->id}/status", [
            'semester_id' => $semester->id,
            'status' => 'published',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('published', $raport1->fresh()->status);
        $this->assertNotNull($raport1->fresh()->finalized_at);

        // Cetak single raport, batch kelas raport, dan biodata
        $printSingle = $this->actingAs($admin, 'web')->get("/rapor/cetak/santri/{$raport1->id}")->assertOk()->viewData('page');
        $this->assertCount(1, $printSingle['props']['documents']);
        $this->assertSame(1, $printSingle['props']['documents'][0]['rekap']['peringkat']);
        $this->assertSame('Pertahankan prestasi dan akhlak.', $printSingle['props']['documents'][0]['catatan_asatidz']);
        $this->assertArrayHasKey('kode_angka', $printSingle['props']['documents'][0]['periode']);
        $this->assertArrayHasKey('rata_rata_kelas', $printSingle['props']['documents'][0]['mapel_pokok'][0]);
        $this->assertNotNull($printSingle['props']['documents'][0]['mapel_pokok'][0]['rata_rata_kelas']);

        $printBatch = $this->actingAs($admin, 'web')->get("/rapor/cetak/kelas/{$kelas->id}?semester_id={$semester->id}")->assertOk()->viewData('page');
        $this->assertCount(2, $printBatch['props']['documents']);

        $this->actingAs($admin, 'web')->get("/rapor/cetak/biodata/{$santri1->id}")->assertOk();
        $this->assertDatabaseHas('raport_prestasis', ['id' => $prestasi->id]);
    }

    public function test_excel_multi_sheet_grade_import_is_idempotent_and_calculates_rankings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();

        $kelas7Ikhwan = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7 Wustha Ikhwan',
            'jenis_kelamin' => 'L',
            'kkm_default' => 60,
        ]);

        $kelas7Akhwat = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7 Wustha Akhwat',
            'jenis_kelamin' => 'P',
            'kkm_default' => 60,
        ]);

        $santriPutra = Santri::create([
            'nis' => '260008',
            'nama_lengkap' => 'M.Syafiq Nashrulloh',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
            'status_santri' => 'aktif',
        ]);
        $santriPutri = Santri::create([
            'nis' => '260015',
            'nama_lengkap' => 'Afiyah Mustanirah',
            'jenis_kelamin' => 'P',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
            'status_santri' => 'aktif',
        ]);

        KelasSantri::create(['kelas_id' => $kelas7Ikhwan->id, 'santri_id' => $santriPutra->id, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelas7Akhwat->id, 'santri_id' => $santriPutri->id, 'status' => 'aktif']);

        $xlsxPath = sys_get_temp_dir().'/test_nilai_'.uniqid().'.xlsx';
        $writer = new Writer;
        $writer->openToFile($xlsxPath);

        $writer->getCurrentSheet()->setName('Kelas 7');
        $writer->addRow(Row::fromValues(['REKAP NILAI AKHIR']));
        $writer->addRow(Row::fromValues(['PESANTREN MAFATIH']));
        $writer->addRow(Row::fromValues(['SEMESTER GANJIL']));
        $writer->addRow(Row::fromValues(['No', 'Mata Pelajaran', 'Muhammad Syafiq Nashrulloh', '', '', '', '', '', '']));
        $writer->addRow(Row::fromValues(['POKOK', '', 'PTS', 'UH 1', 'UH 2', 'UH 3', 'UH 4', 'PAS', 'NA']));
        $writer->addRow(Row::fromValues(['1', 'Aqidah', '80', '80', '80', '80', '80', '80', '=C7*30%']));
        $writer->addRow(Row::fromValues(['TAMBAHAN']));
        $writer->addRow(Row::fromValues(['1', 'Matematika', '70', '80', '80', '80', '80', '90', '=C9*30%']));

        $akhwatSheet = $writer->addNewSheetAndMakeItCurrent();
        $akhwatSheet->setName('Kelas 7 Akhwat');
        $writer->addRow(Row::fromValues(['REKAP NILAI AKHIR']));
        $writer->addRow(Row::fromValues(['PESANTREN MAFATIH']));
        $writer->addRow(Row::fromValues(['SEMESTER GANJIL']));
        $writer->addRow(Row::fromValues(['No', 'Mata Pelajaran', 'Afiyah Mustanirah', '', '', '', '', '', '']));
        $writer->addRow(Row::fromValues(['POKOK', '', 'PTS', 'UH 1', 'UH 2', 'UH 3', 'UH 4', 'PAS', 'NA']));
        $writer->addRow(Row::fromValues(['1', 'Aqidah', '90', '90', '90', '90', '90', '90', '=C7*30%']));

        $writer->close();

        $upload = new UploadedFile(
            $xlsxPath,
            'nilai.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($admin, 'web')->post('/impor-ekspor/nilai/import', [
            'file' => $upload,
            'semester_id' => $semester->id,
        ])->assertRedirect()->assertSessionHas('success');

        $raportPutra = Raport::where('santri_id', $santriPutra->id)->where('semester_id', $semester->id)->firstOrFail();
        $raportPutri = Raport::where('santri_id', $santriPutri->id)->where('semester_id', $semester->id)->firstOrFail();

        $this->assertSame('160.00', (string) $raportPutra->jumlah_nilai);
        $this->assertSame('80.00', (string) $raportPutra->rata_rata_nilai);
        $this->assertSame(1, $raportPutra->peringkat);
        $this->assertSame('90.00', (string) $raportPutri->rata_rata_nilai);

        // Re-impor ulang tidak membuat duplikasi baris RaportNilai
        $upload2 = new UploadedFile(
            $xlsxPath,
            'nilai.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
        $this->actingAs($admin, 'web')->post('/impor-ekspor/nilai/import', [
            'file' => $upload2,
            'semester_id' => $semester->id,
        ])->assertRedirect()->assertSessionHas('success');

        @unlink($xlsxPath);

        $this->assertSame(2, RaportNilai::where('raport_id', $raportPutra->id)->count());
        $this->assertSame(1, RaportNilai::where('raport_id', $raportPutri->id)->count());
        $this->assertDatabaseHas('mata_pelajarans', ['nama' => 'Aqidah', 'kategori' => 'pokok']);
    }

    public function test_rapor_per_mapel_and_non_akademik_excel_templates_and_importers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();
        $ustadzLain = User::factory()->create([
            'username' => 'ustadz_c',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);

        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();
        $km = KelasMataPelajaran::where('kelas_id', $kelas->id)->where('semester_id', $semester->id)->firstOrFail();
        $ekskul = Ekstrakurikuler::firstOrFail();

        $santri = Santri::create([
            'nis' => '261201',
            'nisn' => '0081200001',
            'nama_lengkap' => 'Santri Template Uji',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santri->id, 'status' => 'aktif']);

        // Ustadz bukan pengampu ditolak mengunduh / impor template mapel
        $this->actingAs($ustadzLain, 'web')->get("/rapor/nilai/{$km->id}/template")->assertForbidden();

        // 1. Unduh template per-mapel & verifikasi sheet Contoh & Panduan
        $tplResp = $this->actingAs($admin, 'web')
            ->get("/rapor/nilai/{$km->id}/template")
            ->assertOk();

        $tplReader = new Reader;
        $tplReader->open($tplResp->getFile()->getPathname());
        $sheetNames = [];
        foreach ($tplReader->getSheetIterator() as $s) {
            $sheetNames[] = $s->getName();
        }
        $tplReader->close();
        $this->assertSame(['Nilai Mapel', 'Contoh & Panduan'], $sheetNames);

        // 2. Impor nilai mapel via Excel (termasuk nilai remedial -> cap KKM 60.00)
        $nilaiPath = sys_get_temp_dir().'/test_tpl_nilai_'.uniqid().'.xlsx';
        $writer = new Writer;
        $writer->openToFile($nilaiPath);
        $writer->getCurrentSheet()->setName('Nilai Mapel');
        $writer->addRow(Row::fromValues([
            'nis', 'nama_lengkap', 'nilai_pts', 'uh_1', 'uh_2', 'uh_3', 'uh_4', 'nilai_pas', 'nilai_remedial', 'predikat_minat',
        ]));
        $writer->addRow(Row::fromValues([
            '261201', 'Santri Template Uji', 45, 50, 50, 50, 50, 45, 80, 'B',
        ]));
        $writer->close();

        $this->actingAs($admin, 'web')->post("/rapor/nilai/{$km->id}/import", [
            'file' => new UploadedFile($nilaiPath, 'nilai-mapel.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ])->assertRedirect()->assertSessionHas('success');
        @unlink($nilaiPath);

        $raport = Raport::where('santri_id', $santri->id)->where('semester_id', $semester->id)->firstOrFail();
        $nilaiRow = RaportNilai::where('raport_id', $raport->id)->where('kelas_mata_pelajaran_id', $km->id)->firstOrFail();
        $this->assertTrue($nilaiRow->is_remedial);
        $this->assertSame('60.00', (string) $nilaiRow->nilai_akademik);
        $this->assertSame('B', $nilaiRow->predikat_minat);

        // 3. Template contoh rekap multi-sheet
        $this->actingAs($admin, 'web')->get('/impor-ekspor/nilai/template')->assertOk();

        // 4. Template 5-sheet Non-Akademik & impornya oleh Wali Kelas
        $naResp = $this->actingAs($wali, 'web')
            ->get("/rapor/kelas/{$kelas->id}/non-akademik/template?semester_id={$semester->id}")
            ->assertOk();

        $naReader = new Reader;
        $naReader->open($naResp->getFile()->getPathname());
        $naSheets = [];
        foreach ($naReader->getSheetIterator() as $s) {
            $naSheets[] = $s->getName();
        }
        $naReader->close();
        $this->assertSame(['Absensi & Catatan', 'Sikap & Perilaku', 'Ekstrakurikuler', 'Prestasi', 'Contoh & Panduan'], $naSheets);

        $naPath = sys_get_temp_dir().'/test_na_'.uniqid().'.xlsx';
        $naWriter = new Writer;
        $naWriter->openToFile($naPath);
        $naWriter->getCurrentSheet()->setName('Absensi & Catatan');
        $naWriter->addRow(Row::fromValues(['nis', 'nama_lengkap', 'sakit', 'izin', 'tanpa_keterangan', 'catatan_asatidz', 'tanggapan_orang_tua']));
        $naWriter->addRow(Row::fromValues(['261201', 'Santri Template Uji', 2, 1, 0, 'Semangat belajar.', 'Baik']));

        $s2 = $naWriter->addNewSheetAndMakeItCurrent();
        $s2->setName('Sikap & Perilaku');
        $naWriter->addRow(Row::fromValues(['nis', 'nama_lengkap', 'Ketaatan kepada Allah dan Rasul', 'Beribadah']));
        $naWriter->addRow(Row::fromValues(['261201', 'Santri Template Uji', 'A', 'A']));

        $s3 = $naWriter->addNewSheetAndMakeItCurrent();
        $s3->setName('Ekstrakurikuler');
        $naWriter->addRow(Row::fromValues(['nis', 'nama_lengkap', 'ekstrakurikuler', 'nilai_minat', 'nilai_kesungguhan', 'nilai_inovasi']));
        $naWriter->addRow(Row::fromValues(['261201', 'Santri Template Uji', $ekskul->nama, 'A', 'B', 'A']));

        $s4 = $naWriter->addNewSheetAndMakeItCurrent();
        $s4->setName('Prestasi');
        $naWriter->addRow(Row::fromValues(['nis', 'nama_lengkap', 'jenis_kegiatan', 'keterangan_nilai']));
        $naWriter->addRow(Row::fromValues(['261201', 'Santri Template Uji', 'MHQ 3 Juz', 'Mumtaz']));
        $naWriter->close();

        $this->actingAs($wali, 'web')->post("/rapor/kelas/{$kelas->id}/non-akademik/import", [
            'semester_id' => $semester->id,
            'file' => new UploadedFile($naPath, 'non-akademik.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ])->assertRedirect()->assertSessionHas('success');

        // Re-impor kedua tidak menggandakan prestasi
        $this->actingAs($wali, 'web')->post("/rapor/kelas/{$kelas->id}/non-akademik/import", [
            'semester_id' => $semester->id,
            'file' => new UploadedFile($naPath, 'non-akademik.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ])->assertRedirect()->assertSessionHas('success');
        @unlink($naPath);

        $raport->refresh();
        $this->assertSame(2, $raport->sakit);
        $this->assertSame(1, $raport->izin);
        $this->assertSame('Semangat belajar.', $raport->catatan_asatidz);
        $this->assertSame(2, RaportSikapPerilaku::where('raport_id', $raport->id)->count());
        $this->assertSame(1, RaportEkstrakurikuler::where('raport_id', $raport->id)->count());
        $this->assertSame(1, RaportPrestasi::where('raport_id', $raport->id)->count());
    }

    public function test_super_admin_database_export_and_import_sql_and_json(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();

        // Role staf dengan data_transfer.manage non-super_admin tetap DILARANG ekspor/impor DB
        Role::query()->create([
            'kode' => 'operator_excel',
            'nama' => 'Operator Excel',
            'permissions' => ['dashboard.view', 'data_transfer.manage'],
            'is_system' => false,
            'is_active' => true,
            'urutan' => 15,
        ]);
        $operator = User::factory()->create([
            'username' => 'op_excel',
            'password' => Hash::make('secret123'),
            'role' => 'operator_excel',
            'is_active' => true,
        ]);

        $this->actingAs($operator, 'web')->get('/impor-ekspor/database/export?format=sql')->assertForbidden();
        $this->actingAs($operator, 'web')->post('/impor-ekspor/database/import', [])->assertForbidden();

        // Buat data santri sebelum backup
        Santri::create([
            'nis' => '269001',
            'nisn' => '0090000001',
            'nama_lengkap' => 'Santri Sebelum Backup',
            'jenis_kelamin' => 'L',
            'status_santri' => 'aktif',
        ]);

        // 1. Ekspor JSON & SQL
        $jsonResp = $this->actingAs($admin, 'web')->get('/impor-ekspor/database/export?format=json')->assertOk();
        $jsonContent = $jsonResp->streamedContent();
        $decoded = json_decode($jsonContent, true);
        $this->assertSame('akademik-mafatih', $decoded['app']);

        $sqlResp = $this->actingAs($admin, 'web')->get('/impor-ekspor/database/export?format=sql')->assertOk();
        $sqlContent = $sqlResp->streamedContent();
        $this->assertStringContainsString('Santri Sebelum Backup', $sqlContent);

        // Hapus santri lalu pulihkan via JSON
        Santri::where('nis', '269001')->forceDelete();
        $this->assertDatabaseMissing('santris', ['nis' => '269001']);

        $jsonPath = sys_get_temp_dir().'/backup_'.uniqid().'.json';
        file_put_contents($jsonPath, $jsonContent);

        // Tanpa kata konfirmasi PULIHKAN wajib gagal validasi
        $this->actingAs($admin, 'web')->post('/impor-ekspor/database/import', [
            'file' => new UploadedFile($jsonPath, 'backup.json', 'application/json', null, true),
            'confirmation' => 'SALAH',
        ])->assertSessionHasErrors('confirmation');

        $this->actingAs($admin, 'web')->post('/impor-ekspor/database/import', [
            'file' => new UploadedFile($jsonPath, 'backup.json', 'application/json', null, true),
            'confirmation' => 'PULIHKAN',
        ])->assertRedirect()->assertSessionHas('success');
        @unlink($jsonPath);

        $this->assertDatabaseHas('santris', ['nis' => '269001', 'nama_lengkap' => 'Santri Sebelum Backup']);

        // 2. Hapus lagi lalu pulihkan via SQL
        Santri::where('nis', '269001')->forceDelete();
        $sqlPath = sys_get_temp_dir().'/backup_'.uniqid().'.sql';
        file_put_contents($sqlPath, $sqlContent);

        $this->actingAs($admin, 'web')->post('/impor-ekspor/database/import', [
            'file' => new UploadedFile($sqlPath, 'backup.sql', 'text/plain', null, true),
            'confirmation' => 'PULIHKAN',
        ])->assertRedirect()->assertSessionHas('success');
        @unlink($sqlPath);

        $this->assertDatabaseHas('santris', ['nis' => '269001', 'nama_lengkap' => 'Santri Sebelum Backup']);

        // 3. Tolak SQL berbahaya
        $badSqlPath = sys_get_temp_dir().'/bad_'.uniqid().'.sql';
        file_put_contents($badSqlPath, 'DROP DATABASE mysql;');
        $this->actingAs($admin, 'web')->post('/impor-ekspor/database/import', [
            'file' => new UploadedFile($badSqlPath, 'bad.sql', 'text/plain', null, true),
            'confirmation' => 'PULIHKAN',
        ])->assertRedirect()->assertSessionHas('error');
        @unlink($badSqlPath);
    }

    public function test_sampul_raport_printing_and_rbac_for_single_and_batch_class(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $waliUlya = User::where('username', 'alvy')->firstOrFail();
        $waliLain = User::factory()->create([
            'username' => 'wali_lain_sampul',
            'password' => Hash::make('secret123'),
            'role' => 'wali_kelas',
            'is_active' => true,
        ]);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();

        $kelasUlya = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'ulya',
            'tingkat_kelas' => 12,
            'nama_kelas' => '12 Ulya Sampul',
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $waliUlya->id,
            'kkm_default' => 60,
        ]);

        $kelasWustha = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7 Wustha Sampul',
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $waliLain->id,
            'kkm_default' => 60,
        ]);

        $santriUlya1 = Santri::create([
            'nis' => '268001',
            'nisn' => '0076341020',
            'nama_lengkap' => 'Faishal Ibrahim',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        $santriUlya2 = Santri::create([
            'nis' => '268002',
            'nisn' => '0076341021',
            'nama_lengkap' => 'Ahmad Fauzan',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        $santriWustha = Santri::create([
            'nis' => '268003',
            'nisn' => null,
            'nama_lengkap' => 'Zaid Abdullah',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 7,
            'status_santri' => 'aktif',
        ]);

        KelasSantri::create(['kelas_id' => $kelasUlya->id, 'santri_id' => $santriUlya1->id, 'no_urut' => 1, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelasUlya->id, 'santri_id' => $santriUlya2->id, 'no_urut' => 2, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelasWustha->id, 'santri_id' => $santriWustha->id, 'no_urut' => 1, 'status' => 'aktif']);

        // 1. Single sampul Ulya oleh wali kelas sendiri
        $singleUlya = $this->actingAs($waliUlya, 'web')
            ->get("/rapor/cetak/sampul/santri/{$santriUlya1->id}")
            ->assertOk()
            ->viewData('page');

        $this->assertSame('Rapor/Cetak/PrintSampul', $singleUlya['component']);
        $this->assertCount(1, $singleUlya['props']['covers']);
        $this->assertSame("TINGKAT ULYA'", $singleUlya['props']['covers'][0]['tingkat_label']);
        $this->assertSame('Faishal Ibrahim', $singleUlya['props']['covers'][0]['nama_lengkap']);
        $this->assertSame('0076341020', $singleUlya['props']['covers'][0]['no_induk']);

        // 2. Single sampul Wustha (NISN kosong fallback ke NIS) oleh admin
        $singleWustha = $this->actingAs($admin, 'web')
            ->get("/rapor/cetak/sampul/santri/{$santriWustha->id}")
            ->assertOk()
            ->viewData('page');

        $this->assertSame('TINGKAT WUSTHA', $singleWustha['props']['covers'][0]['tingkat_label']);
        $this->assertSame('268003', $singleWustha['props']['covers'][0]['no_induk']);

        // 3. Batch sampul kelas oleh wali kelas sendiri & admin
        $batchUlya = $this->actingAs($waliUlya, 'web')
            ->get("/rapor/cetak/sampul/kelas/{$kelasUlya->id}")
            ->assertOk()
            ->viewData('page');

        $this->assertCount(2, $batchUlya['props']['covers']);
        $this->assertSame('Faishal Ibrahim', $batchUlya['props']['covers'][0]['nama_lengkap']);
        $this->assertSame('Ahmad Fauzan', $batchUlya['props']['covers'][1]['nama_lengkap']);

        // 4. RBAC: wali kelas lain dilarang mencetak sampul kelas/santri yang bukan perwaliannya
        $this->actingAs($waliLain, 'web')->get("/rapor/cetak/sampul/santri/{$santriUlya1->id}")->assertForbidden();
        $this->actingAs($waliLain, 'web')->get("/rapor/cetak/sampul/kelas/{$kelasUlya->id}")->assertForbidden();
    }

    public function test_remedial_list_and_print_page_filter_scores_and_enforce_rbac(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();
        $ustadzPengampu = User::factory()->create([
            'username' => 'ustadz_rem_1',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);
        $ustadzLain = User::factory()->create([
            'username' => 'ustadz_rem_2',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();

        $kelas = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'ulya',
            'tingkat_kelas' => 11,
            'nama_kelas' => '11 Ulya Remedial Test',
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $wali->id,
            'kkm_default' => 60,
        ]);

        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8 Wustha Remedial Test',
            'jenis_kelamin' => 'L',
            'kkm_default' => 60,
        ]);

        $mapel1 = MataPelajaran::where('kode', 'TRK')->firstOrFail();
        $mapel2 = MataPelajaran::where('kode', 'NHW')->firstOrFail();

        $km1 = KelasMataPelajaran::create([
            'kelas_id' => $kelas->id,
            'semester_id' => $semester->id,
            'mata_pelajaran_id' => $mapel1->id,
            'guru_pengampu_id' => $ustadzPengampu->id,
            'kkm' => 60,
            'bobot_uh' => 30,
            'bobot_pts' => 30,
            'bobot_pas' => 40,
            'urutan' => 1,
        ]);

        $km2 = KelasMataPelajaran::create([
            'kelas_id' => $kelas->id,
            'semester_id' => $semester->id,
            'mata_pelajaran_id' => $mapel2->id,
            'guru_pengampu_id' => $ustadzLain->id,
            'kkm' => 60,
            'bobot_uh' => 30,
            'bobot_pts' => 30,
            'bobot_pas' => 40,
            'urutan' => 2,
        ]);

        $santriPerluRem = Santri::create([
            'nis' => '269501',
            'nama_lengkap' => 'Santri Perlu Remedial',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 11,
            'status_santri' => 'aktif',
        ]);
        $santriSudahRem = Santri::create([
            'nis' => '269502',
            'nama_lengkap' => 'Santri Sudah Remedial',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 11,
            'status_santri' => 'aktif',
        ]);
        $santriTuntas = Santri::create([
            'nis' => '269503',
            'nama_lengkap' => 'Santri Sudah Tuntas',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 11,
            'status_santri' => 'aktif',
        ]);

        $raportA = Raport::create(['santri_id' => $santriPerluRem->id, 'semester_id' => $semester->id, 'kelas_id' => $kelas->id, 'status' => 'draft']);
        $raportB = Raport::create(['santri_id' => $santriSudahRem->id, 'semester_id' => $semester->id, 'kelas_id' => $kelas->id, 'status' => 'draft']);
        $raportC = Raport::create(['santri_id' => $santriTuntas->id, 'semester_id' => $semester->id, 'kelas_id' => $kelas->id, 'status' => 'draft']);

        // Santri A belum tuntas di mapel1 & mapel2
        RaportNilai::create([
            'raport_id' => $raportA->id,
            'kelas_mata_pelajaran_id' => $km1->id,
            'nilai_murni' => 45,
            'nilai_remedial' => null,
            'is_remedial' => false,
            'nilai_akademik' => 45,
            'kkm_snapshot' => 60,
        ]);
        RaportNilai::create([
            'raport_id' => $raportA->id,
            'kelas_mata_pelajaran_id' => $km2->id,
            'nilai_murni' => 52,
            'nilai_remedial' => null,
            'is_remedial' => false,
            'nilai_akademik' => 52,
            'kkm_snapshot' => 60,
        ]);

        // Santri B sudah input remedial -> nilai akhir cap KKM 60
        RaportNilai::create([
            'raport_id' => $raportB->id,
            'kelas_mata_pelajaran_id' => $km1->id,
            'nilai_murni' => 48,
            'nilai_remedial' => 85,
            'is_remedial' => true,
            'nilai_akademik' => 60,
            'kkm_snapshot' => 60,
        ]);

        // Santri C tuntas langsung tanpa remedial -> tidak boleh muncul
        RaportNilai::create([
            'raport_id' => $raportC->id,
            'kelas_mata_pelajaran_id' => $km1->id,
            'nilai_murni' => 82,
            'nilai_remedial' => null,
            'is_remedial' => false,
            'nilai_akademik' => 82,
            'kkm_snapshot' => 60,
        ]);

        // 1. Default filter (belum_tuntas) untuk admin pada kelas ini -> matriks 1 santri x 2 mapel (Tarikh & Nahwu)
        $rekapAdmin = $this->actingAs($admin, 'web')
            ->get("/rapor/remedial?semester_id={$semester->id}&kelas_id={$kelas->id}")
            ->assertOk()
            ->viewData('page');

        $this->assertSame('Rapor/Remedial/Index', $rekapAdmin['component']);
        $this->assertSame(1, $rekapAdmin['props']['summary']['total_santri']);
        $this->assertSame(2, $rekapAdmin['props']['summary']['total_mapel_terdampak']);
        $this->assertCount(2, $rekapAdmin['props']['mapelColumns']);
        $this->assertCount(1, $rekapAdmin['props']['matrixRows']);
        $this->assertSame(45.0, $rekapAdmin['props']['matrixRows'][0]['cells'][(string) $mapel1->id]['nilai_akhir']);
        $this->assertSame('Remedial', $rekapAdmin['props']['matrixRows'][0]['cells'][(string) $mapel1->id]['keterangan']);
        $this->assertSame(52.0, $rekapAdmin['props']['matrixRows'][0]['cells'][(string) $mapel2->id]['nilai_akhir']);
        $this->assertSame('Remedial', $rekapAdmin['props']['matrixRows'][0]['cells'][(string) $mapel2->id]['keterangan']);

        // 2. Filter sudah_remedial -> hanya Santri B (1 santri, 1 kolom mapel TRK)
        $rekapSudah = $this->actingAs($admin, 'web')
            ->get("/rapor/remedial?semester_id={$semester->id}&kelas_id={$kelas->id}&filter=sudah_remedial")
            ->assertOk()
            ->viewData('page');

        $this->assertSame(1, $rekapSudah['props']['summary']['total_santri']);
        $this->assertSame('269502', $rekapSudah['props']['matrixRows'][0]['nis']);
        $this->assertSame(60.0, $rekapSudah['props']['matrixRows'][0]['cells'][(string) $mapel1->id]['nilai_akhir']);
        $this->assertSame('Tuntas Rem', $rekapSudah['props']['matrixRows'][0]['cells'][(string) $mapel1->id]['keterangan']);

        // 3. Ekspor Excel (.xlsx) dengan filter semua -> header baris 1 merge 2 kolom per mapel, baris 2 Nilai/Keterangan
        $exportResponse = $this->actingAs($wali, 'web')
            ->get("/rapor/remedial/export?semester_id={$semester->id}&kelas_id={$kelas->id}&filter=semua")
            ->assertOk();

        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('content-type'),
        );

        $file = $exportResponse->getFile();
        $reader = new Reader;
        $reader->open($file->getPathname());
        $sheetNames = [];
        $matrixSheetRows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $sheetNames[] = $sheet->getName();
            if ($sheet->getName() === 'Daftar Remedial') {
                foreach ($sheet->getRowIterator() as $row) {
                    $matrixSheetRows[] = array_map(fn (mixed $v) => (string) $v, $row->toArray());
                }
            }
        }
        $reader->close();

        $this->assertContains('Daftar Remedial', $sheetNames);
        $this->assertContains('Info Filter', $sheetNames);
        $this->assertCount(4, $matrixSheetRows); // 2 baris header + 2 santri (Santri A & Santri B)
        $this->assertSame('No', $matrixSheetRows[0][0]);
        $this->assertSame('NIS', $matrixSheetRows[0][1]);
        $this->assertSame('Nama Santri', $matrixSheetRows[0][2]);
        $this->assertSame('Tarikh', $matrixSheetRows[0][3]);
        $this->assertSame('Nahwu', $matrixSheetRows[0][5]);
        $this->assertSame('Nilai', $matrixSheetRows[1][3]);
        $this->assertSame('Keterangan', $matrixSheetRows[1][4]);
        $this->assertSame('Remedial', $matrixSheetRows[2][4]);

        // 4. Scoping ustadz pengampu: hanya melihat mapel yang diampu (km1 -> TRK), dan 403 untuk kelas lain
        $rekapUstadz = $this->actingAs($ustadzPengampu, 'web')
            ->get("/rapor/remedial?semester_id={$semester->id}&kelas_id={$kelas->id}")
            ->assertOk()
            ->viewData('page');

        $this->assertCount(1, $rekapUstadz['props']['mapelColumns']);
        $this->assertSame('TRK', $rekapUstadz['props']['mapelColumns'][0]['kode']);

        $this->actingAs($ustadzPengampu, 'web')
            ->get("/rapor/remedial/export?semester_id={$semester->id}&kelas_id={$kelasLain->id}")
            ->assertForbidden();
    }

    public function test_mudir_assigned_as_guru_pengampu_can_input_and_submit_only_own_mapel_grades(): void
    {
        $this->seed(DatabaseSeeder::class);

        $mudir = User::where('username', 'mudir')->firstOrFail();
        $ustadzLain = User::factory()->create([
            'username' => 'ustadz_lain_mudir_test',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);

        // Sebelum mengampu mapel, Mudir tidak memiliki akses leger nilai / minat
        $this->assertFalse($mudir->hasPermission('rapor.nilai'));
        $this->actingAs($mudir, 'web')->get('/rapor/nilai')->assertForbidden();
        $this->actingAs($mudir, 'web')->get('/rapor/minat')->assertForbidden();

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();

        // Kelas tingkat 7 (urutan pertama di dropdown) yang tidak diampu Mudir
        $kelas7 = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 7,
            'nama_kelas' => '7 Wustha',
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $ustadzLain->id,
            'kkm_default' => 60,
        ]);

        $kelas12 = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();

        $santri = Santri::create([
            'nis' => '269701',
            'nama_lengkap' => 'Santri Mapel Mudir',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        KelasSantri::create(['kelas_id' => $kelas12->id, 'santri_id' => $santri->id, 'status' => 'aktif']);

        $kmList = KelasMataPelajaran::query()
            ->where('kelas_id', $kelas12->id)
            ->where('semester_id', $semester->id)
            ->take(2)
            ->get();

        $kmMudir = $kmList[0];
        $kmLain = $kmList[1];
        $kmMudir->update(['guru_pengampu_id' => $mudir->id]);
        $kmLain->update(['guru_pengampu_id' => $ustadzLain->id]);

        $mudirFresh = $mudir->fresh();
        $this->assertTrue($mudirFresh->hasPermission('rapor.nilai'));
        $this->assertTrue($mudirFresh->hasPermission('rapor.minat'));

        // Membuka /rapor/nilai tanpa kelas_id otomatis memilih kelas yang diampu Mudir (12 Ulya) & mapelnya
        $nilaiPage = $this->actingAs($mudirFresh, 'web')
            ->get('/rapor/nilai')
            ->assertOk()
            ->viewData('page');

        $this->assertSame($kelas12->id, $nilaiPage['props']['activeKelasId']);
        $this->assertSame($kmMudir->id, $nilaiPage['props']['activeMapel']['id']);
        $this->assertTrue($nilaiPage['props']['canEditMapel']);

        $raport = Raport::where('santri_id', $santri->id)->where('semester_id', $semester->id)->firstOrFail();

        // Mudir dapat menyimpan nilai, mengunduh template, menandai selesai, dan mengisi minat mapel ampuannya
        $this->actingAs($mudirFresh, 'web')->put("/rapor/nilai/{$kmMudir->id}", [
            'entries' => [[
                'raport_id' => $raport->id,
                'nilai_pts' => 88,
                'uh_1' => 85,
                'uh_2' => 86,
                'uh_3' => 87,
                'uh_4' => 88,
                'nilai_pas' => 90,
                'predikat_minat' => 'A',
            ]],
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($mudirFresh, 'web')->patch("/rapor/nilai/{$kmMudir->id}/status", [
            'status_input' => 'selesai',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame('selesai', $kmMudir->fresh()->status_input);

        $this->actingAs($mudirFresh, 'web')->get("/rapor/nilai/{$kmMudir->id}/template")->assertOk();

        $this->actingAs($mudirFresh, 'web')->put("/rapor/minat/{$kelas12->id}/mapel", [
            'kelas_mata_pelajaran_id' => $kmMudir->id,
            'entries' => [[
                'raport_id' => $raport->id,
                'predikat_minat' => 'B',
            ]],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('B', RaportNilai::where('raport_id', $raport->id)->where('kelas_mata_pelajaran_id', $kmMudir->id)->value('predikat_minat'));

        // Mudir tetap ditolak untuk mapel guru lain, penguncian mapel, finalisasi raport, dan modul wali
        $this->actingAs($mudirFresh, 'web')->put("/rapor/nilai/{$kmLain->id}", [
            'entries' => [['raport_id' => $raport->id, 'nilai_pts' => 70]],
        ])->assertForbidden();

        $this->actingAs($mudirFresh, 'web')->patch("/rapor/nilai/{$kmMudir->id}/status", [
            'status_input' => 'terkunci',
        ])->assertForbidden();

        $this->actingAs($mudirFresh, 'web')->patch("/rapor/cetak/{$kelas12->id}/status", [
            'semester_id' => $semester->id,
            'status' => 'final',
        ])->assertForbidden();

        $this->actingAs($mudirFresh, 'web')->get('/rapor/sikap')->assertForbidden();

        // Dashboard menandai kelas yang diampu Mudir dengan can_entry_nilai = true
        $dashboardPage = $this->actingAs($mudirFresh, 'web')->get('/dashboard')->assertOk()->viewData('page');
        $kelasDash = collect($dashboardPage['props']['kelasList'])->keyBy('id');
        $this->assertFalse($kelasDash->get($kelas7->id)['can_entry_nilai']);
        $this->assertTrue($kelasDash->get($kelas12->id)['can_entry_nilai']);
    }

    public function test_ekskul_scores_are_isolated_to_assigned_pembina_wali_kelas_and_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $wali = User::where('username', 'alvy')->firstOrFail();
        $ustadzMapel = User::factory()->create([
            'username' => 'ustadz_non_ekskul',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);
        $pembinaA = User::factory()->create([
            'username' => 'pembina_ekskul_a',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);
        $pembinaB = User::factory()->create([
            'username' => 'pembina_ekskul_b',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_pengajar' => true,
            'is_active' => true,
        ]);

        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();
        $kelas12 = Kelas::where('nama_kelas', '12 Ulya')->firstOrFail();

        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8 Wustha Ekskul Test',
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $pembinaB->id,
            'kkm_default' => 60,
        ]);

        $mapelLain = MataPelajaran::where('kode', 'TRK')->firstOrFail();
        KelasMataPelajaran::create([
            'kelas_id' => $kelasLain->id,
            'semester_id' => $semester->id,
            'mata_pelajaran_id' => $mapelLain->id,
            'guru_pengampu_id' => $wali->id,
            'kkm' => 60,
            'bobot_uh' => 40,
            'bobot_pts' => 30,
            'bobot_pas' => 30,
            'urutan' => 1,
        ]);

        $kmKelas12 = KelasMataPelajaran::where('kelas_id', $kelas12->id)->where('semester_id', $semester->id)->take(2)->get();
        $kmKelas12[0]->update(['guru_pengampu_id' => $ustadzMapel->id]);
        $kmKelas12[1]->update(['guru_pengampu_id' => $pembinaB->id]);

        $santri = Santri::create([
            'nis' => '269801',
            'nama_lengkap' => 'Santri Isolasi Ekskul',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'ulya',
            'tingkat_kelas_aktif' => 12,
            'status_santri' => 'aktif',
        ]);
        KelasSantri::create(['kelas_id' => $kelas12->id, 'santri_id' => $santri->id, 'status' => 'aktif']);

        $raport = Raport::create([
            'santri_id' => $santri->id,
            'semester_id' => $semester->id,
            'kelas_id' => $kelas12->id,
            'status' => 'draft',
        ]);

        $ekskulA = Ekstrakurikuler::create(['nama' => 'Panahan Sunnah', 'pembina_id' => $pembinaA->id, 'is_active' => true]);
        $ekskulB = Ekstrakurikuler::firstOrFail(); // pembina_id null
        $ekskulC = Ekstrakurikuler::create(['nama' => 'Kaligrafi Arab', 'pembina_id' => $pembinaB->id, 'is_active' => true]);

        RaportEkstrakurikuler::create([
            'raport_id' => $raport->id,
            'ekstrakurikuler_id' => $ekskulA->id,
            'nilai_minat' => 'A',
            'nilai_kesungguhan' => 'A',
            'nilai_inovasi' => 'B',
        ]);
        RaportEkstrakurikuler::create([
            'raport_id' => $raport->id,
            'ekstrakurikuler_id' => $ekskulB->id,
            'nilai_minat' => 'B',
            'nilai_kesungguhan' => 'B',
            'nilai_inovasi' => 'C',
        ]);
        RaportEkstrakurikuler::create([
            'raport_id' => $raport->id,
            'ekstrakurikuler_id' => $ekskulC->id,
            'nilai_minat' => 'A',
            'nilai_kesungguhan' => 'B',
            'nilai_inovasi' => 'A',
        ]);

        // 1. Ustadz pengampu mapel (bukan pembina ekskul & bukan wali kelas) tidak melihat ekskul & nilainya sama sekali
        $ustadzPage = $this->actingAs($ustadzMapel, 'web')
            ->get("/rapor/minat?kelas_id={$kelas12->id}&ekstrakurikuler_id={$ekskulA->id}")
            ->assertOk()
            ->viewData('page');

        $this->assertSame([], $ustadzPage['props']['ekskulOptions']);
        $this->assertSame([], $ustadzPage['props']['ekskulRows']);
        $this->assertFalse($ustadzPage['props']['canEditEkskul']);
        $this->assertFalse($ustadzPage['props']['canManageNonAkademik']);
        $this->assertCount(1, $ustadzPage['props']['mapelOptions']);
        $this->assertSame($kmKelas12[0]->id, $ustadzPage['props']['mapelOptions'][0]['id']);

        $this->actingAs($ustadzMapel, 'web')->put("/rapor/minat/{$kelas12->id}/ekskul", [
            'semester_id' => $semester->id,
            'ekstrakurikuler_id' => $ekskulA->id,
            'entries' => [['raport_id' => $raport->id, 'nilai_minat' => 'C']],
        ])->assertForbidden();

        // 2. Pembina Ekskul A hanya melihat & dapat mengedit Ekskul A (tidak melihat Ekskul B / C)
        $pembinaAPage = $this->actingAs($pembinaA, 'web')
            ->get("/rapor/minat?kelas_id={$kelas12->id}&ekstrakurikuler_id={$ekskulC->id}")
            ->assertOk()
            ->viewData('page');

        $this->assertCount(1, $pembinaAPage['props']['ekskulOptions']);
        $this->assertSame($ekskulA->id, $pembinaAPage['props']['ekskulOptions'][0]['id']);
        $this->assertSame($ekskulA->id, $pembinaAPage['props']['activeEkskulId']);
        $this->assertTrue($pembinaAPage['props']['canEditEkskul']);
        $this->assertFalse($pembinaAPage['props']['canManageNonAkademik']);

        $this->actingAs($pembinaA, 'web')->put("/rapor/minat/{$kelas12->id}/ekskul", [
            'semester_id' => $semester->id,
            'ekstrakurikuler_id' => $ekskulA->id,
            'entries' => [['raport_id' => $raport->id, 'nilai_minat' => 'A', 'nilai_kesungguhan' => 'A', 'nilai_inovasi' => 'A']],
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($pembinaA, 'web')->put("/rapor/minat/{$kelas12->id}/ekskul", [
            'semester_id' => $semester->id,
            'ekstrakurikuler_id' => $ekskulC->id,
            'entries' => [['raport_id' => $raport->id, 'nilai_minat' => 'D']],
        ])->assertForbidden();

        // 3. Wali kelas melihat semua ekskul di kelas perwaliannya, tetapi tidak di kelas lain yang bukan perwaliannya
        $waliOwnPage = $this->actingAs($wali, 'web')
            ->get("/rapor/minat?kelas_id={$kelas12->id}")
            ->assertOk()
            ->viewData('page');

        $this->assertCount(3, $waliOwnPage['props']['ekskulOptions']);
        $this->assertTrue($waliOwnPage['props']['canEditEkskul']);
        $this->assertTrue($waliOwnPage['props']['canManageNonAkademik']);

        $waliOtherPage = $this->actingAs($wali, 'web')
            ->get("/rapor/minat?kelas_id={$kelasLain->id}")
            ->assertOk()
            ->viewData('page');

        $this->assertSame([], $waliOtherPage['props']['ekskulOptions']);
        $this->assertSame([], $waliOtherPage['props']['ekskulRows']);
        $this->assertFalse($waliOtherPage['props']['canEditEkskul']);
        $this->assertFalse($waliOtherPage['props']['canManageNonAkademik']);
    }

    public function test_per_student_draft_hold_selective_batch_only_final_publish_and_portal_wali_isolation(): void
    {
        $this->seed(DatabaseSeeder::class);

        config([
            'services.portal_wali.api_key' => 'test-portal-key',
            'services.portal_wali.api_secret' => 'test-portal-secret',
        ]);

        $admin = User::where('username', 'admin')->firstOrFail();
        $wali = User::where('username', 'alvy')->firstOrFail();
        $ta = TahunAjaran::where('is_active', true)->firstOrFail();
        $semester = Semester::where('is_active', true)->firstOrFail();

        // Buat peran khusus Bendahara / TU yang hanya diberi izin rapor.publish (bukan super_admin)
        $roleKeuangan = Role::create([
            'kode' => 'keuangan_infaq',
            'nama' => 'Staf Keuangan Infaq',
            'deskripsi' => 'Mengelola penahanan/pembukaan draft raport berbasis infaq',
            'permissions' => ['dashboard.view', 'rapor.publish'],
            'is_system' => false,
            'urutan' => 20,
        ]);

        $stafKeuangan = User::create([
            'username' => 'keuangan_infaq_user',
            'nama_lengkap' => 'Ust. Bendahara Infaq',
            'jabatan' => 'staff_tu',
            'role' => $roleKeuangan->kode,
            'password' => Hash::make('secret123'),
            'is_pengajar' => false,
            'is_active' => true,
        ]);
        $stafKeuangan->syncRoles([$roleKeuangan->kode], $roleKeuangan->kode);

        $kelas = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8A Uji Infaq',
            'jenis_kelamin' => 'L',
            'wali_kelas_id' => $wali->id,
            'kkm_default' => 70,
        ]);

        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $ta->id,
            'jenjang' => 'wustha',
            'tingkat_kelas' => 8,
            'nama_kelas' => '8B Kelas Lain',
            'jenis_kelamin' => 'L',
            'kkm_default' => 70,
        ]);

        $santriLunas = Santri::create([
            'nis' => '269901',
            'nama_lengkap' => 'Santri Lunas Infaq',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
            'status_santri' => 'aktif',
        ]);
        $santriTertahan = Santri::create([
            'nis' => '269902',
            'nama_lengkap' => 'Santri Belum Infaq',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
            'status_santri' => 'aktif',
        ]);
        $santriKelasLain = Santri::create([
            'nis' => '269903',
            'nama_lengkap' => 'Santri Kelas Sebelah',
            'jenis_kelamin' => 'L',
            'jenjang_aktif' => 'wustha',
            'tingkat_kelas_aktif' => 8,
            'status_santri' => 'aktif',
        ]);

        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santriLunas->id, 'no_urut' => 1, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelas->id, 'santri_id' => $santriTertahan->id, 'no_urut' => 2, 'status' => 'aktif']);
        KelasSantri::create(['kelas_id' => $kelasLain->id, 'santri_id' => $santriKelasLain->id, 'no_urut' => 1, 'status' => 'aktif']);

        $raportLunas = Raport::create([
            'semester_id' => $semester->id,
            'kelas_id' => $kelas->id,
            'santri_id' => $santriLunas->id,
            'jumlah_nilai' => 850,
            'rata_rata_nilai' => 85,
            'peringkat' => 1,
            'status' => 'published',
            'finalized_at' => now(),
        ]);
        $raportTertahan = Raport::create([
            'semester_id' => $semester->id,
            'kelas_id' => $kelas->id,
            'santri_id' => $santriTertahan->id,
            'jumlah_nilai' => 800,
            'rata_rata_nilai' => 80,
            'peringkat' => 2,
            'status' => 'published',
            'finalized_at' => now(),
        ]);
        $raportKelasLain = Raport::create([
            'semester_id' => $semester->id,
            'kelas_id' => $kelasLain->id,
            'santri_id' => $santriKelasLain->id,
            'status' => 'published',
            'finalized_at' => now(),
        ]);

        // 1. Wali kelas tanpa izin rapor.publish TIDAK boleh membuka draft atau publish per siswa / terpilih
        $this->actingAs($wali, 'web')
            ->patch("/rapor/cetak/santri/{$raportTertahan->id}/status", ['status' => 'draft'])
            ->assertForbidden();

        $this->actingAs($wali, 'web')
            ->patch("/rapor/cetak/{$kelas->id}/status-selected", [
                'semester_id' => $semester->id,
                'status' => 'draft',
                'raport_ids' => [$raportTertahan->id],
            ])
            ->assertForbidden();

        // 2. Staf berizin rapor.publish dapat membuka halaman cetak semua kelas dan menahan 1 siswa ke draft
        $cetakPage = $this->actingAs($stafKeuangan, 'web')
            ->get("/rapor/cetak?kelas_id={$kelas->id}")
            ->assertOk()
            ->viewData('page');

        $this->assertTrue($cetakPage['props']['canManageKelas']);
        $this->assertTrue($cetakPage['props']['canPublishOrReopen']);
        $this->assertSame(2, $cetakPage['props']['statusSummary']['published']);

        $this->actingAs($stafKeuangan, 'web')
            ->patch("/rapor/cetak/santri/{$raportTertahan->id}/status", ['status' => 'draft'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('draft', $raportTertahan->fresh()->status);
        $this->assertNull($raportTertahan->fresh()->finalized_at);
        $this->assertSame(2, $raportTertahan->fresh()->peringkat);
        $this->assertSame('published', $raportLunas->fresh()->status);

        // 3. Verifikasi isolasi Portal Wali: santri lunas (published) BISA akses, santri tertahan (draft) DITOLAK (404)
        $sign = static function (string $path): array {
            $ts = (string) time();

            return [
                'X-API-KEY' => 'test-portal-key',
                'X-TIMESTAMP' => $ts,
                'X-SIGNATURE' => hash_hmac('sha256', sprintf('%s.GET.%s', $ts, $path), 'test-portal-secret'),
            ];
        };

        $pathLunas = "/api/v1/portal-wali/santri/{$santriLunas->nis}/raport";
        $this->withHeaders($sign($pathLunas))
            ->getJson($pathLunas)
            ->assertOk()
            ->assertJsonPath('status', true);

        $pathTertahan = "/api/v1/portal-wali/santri/{$santriTertahan->nis}/raport";
        $this->withHeaders($sign($pathTertahan))
            ->getJson($pathTertahan)
            ->assertNotFound();

        $pathSemestersTertahan = "/api/v1/portal-wali/santri/{$santriTertahan->nis}/semesters";
        $this->withHeaders($sign($pathSemestersTertahan))
            ->getJson($pathSemestersTertahan)
            ->assertOk()
            ->assertJsonCount(0, 'data.semesters');

        // 4. Smart Batch Publish (only_final = true): ubah santriLunas jadi final, publikasikan only_final -> santriTertahan tetap draft!
        $raportLunas->update(['status' => 'final']);

        $this->actingAs($admin, 'web')
            ->patch("/rapor/cetak/{$kelas->id}/status", [
                'semester_id' => $semester->id,
                'status' => 'published',
                'only_final' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('published', $raportLunas->fresh()->status);
        $this->assertSame('draft', $raportTertahan->fresh()->status);

        // 5. Batch terpilih hanya mengubah raport pada kelas target (mengabaikan ID dari kelas lain)
        $this->actingAs($stafKeuangan, 'web')
            ->patch("/rapor/cetak/{$kelas->id}/status-selected", [
                'semester_id' => $semester->id,
                'status' => 'draft',
                'raport_ids' => [$raportLunas->id, $raportKelasLain->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('draft', $raportLunas->fresh()->status);
        $this->assertSame('published', $raportKelasLain->fresh()->status);

        // 6. Setelah melunasi infaq, santriTertahan dipublish kembali dan langsung bisa diakses di Portal Wali
        $this->actingAs($stafKeuangan, 'web')
            ->patch("/rapor/cetak/santri/{$raportTertahan->id}/status", ['status' => 'published'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('published', $raportTertahan->fresh()->status);
        $this->withHeaders($sign($pathTertahan))
            ->getJson($pathTertahan)
            ->assertOk()
            ->assertJsonPath('status', true);
    }
}
