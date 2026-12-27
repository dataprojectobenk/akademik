<?php

namespace Tests\Feature;

use App\Enums\Pesantren\KondisiSarpras;
use App\Enums\Pesantren\StatusLaporanSarpras;
use App\Enums\Pesantren\StatusPeminjamanSarpras;
use App\Models\SarprasInventaris;
use App\Models\SarprasLaporan;
use App\Models\SarprasLokasi;
use App\Models\SarprasPeminjaman;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class SarprasTest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_role_sarpras_pelapor_mudir_and_unauthorized_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $mudir = User::where('username', 'mudir')->firstOrFail();
        $ustadz = User::factory()->create(['role' => 'ustadz', 'jabatan' => 'pengajar', 'is_active' => true]);
        $sarprasUser = User::factory()->create(['role' => 'sarpras', 'jabatan' => 'sarpras', 'is_active' => true]);
        $tahfidzPengampu = User::factory()->create(['role' => 'pengampu_tahfidz', 'jabatan' => 'pengampu_tahfidz', 'is_active' => true]);

        $lokasi = SarprasLokasi::where('kode', 'MSJ-01')->firstOrFail();

        // Pengampu Tahfidz tidak punya pesantren.sarpras -> 403
        $this->actingAs($tahfidzPengampu, 'web')->get('/sarpras')->assertForbidden();

        // Role sarpras terisolasi dari kurikulum & hak akses admin
        $this->actingAs($sarprasUser, 'web')->get('/sarpras')->assertOk();
        $this->actingAs($sarprasUser, 'web')->get('/kurikulum')->assertForbidden();
        $this->actingAs($sarprasUser, 'web')->get('/jabatan-akses')->assertForbidden();

        // Mudir read-only -> GET OK, POST laporan/lokasi -> 403
        $this->actingAs($mudir, 'web')->get('/sarpras')->assertOk();
        $this->actingAs($mudir, 'web')
            ->post('/sarpras/laporan', [
                'lokasi_id' => $lokasi->id,
                'urgensi' => 'sedang',
                'judul' => 'Mudir test',
                'uraian' => 'Tidak boleh tersimpan',
            ])
            ->assertForbidden();

        // Ustadz hanya bisa melapor & meminjam, bukan mengelola master lokasi
        $this->actingAs($ustadz, 'web')->get('/sarpras')->assertOk();
        $this->actingAs($ustadz, 'web')
            ->post('/sarpras/lokasi', [
                'kode' => 'TST-01',
                'nama' => 'Gudang Uji',
                'kategori' => 'umum',
            ])
            ->assertForbidden();
    }

    public function test_full_sarpras_workflow_inventaris_laporan_peminjaman_active_period_and_export(): void
    {
        $this->seed(DatabaseSeeder::class);

        $sarprasUser = User::factory()->create(['role' => 'sarpras', 'jabatan' => 'sarpras', 'is_active' => true]);
        $ustadz = User::factory()->create(['role' => 'ustadz', 'jabatan' => 'pengajar', 'is_active' => true]);
        $activeSemester = Semester::where('is_active', true)->firstOrFail();
        $activeTa = TahunAjaran::findOrFail($activeSemester->tahun_ajaran_id);

        $inactiveSemester = Semester::create([
            'tahun_ajaran_id' => $activeTa->id,
            'nama' => 'Genap',
            'kode_angka' => 2,
            'is_active' => false,
            'is_locked' => false,
            'kota_titimangsa' => 'Purwakarta',
        ]);

        // 1. Divisi Sarpras membuat lokasi & aset inventaris
        $this->actingAs($sarprasUser, 'web')
            ->post('/sarpras/lokasi', [
                'kode' => 'LAB-01',
                'nama' => 'Ruang Multimedia',
                'kategori' => 'kantor_lab',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $lokasi = SarprasLokasi::where('kode', 'LAB-01')->firstOrFail();

        $this->actingAs($sarprasUser, 'web')
            ->post('/sarpras/inventaris', [
                'lokasi_id' => $lokasi->id,
                'nama_barang' => 'Proyektor Epson EB-X500',
                'kategori_barang' => 'elektronik',
                'jumlah' => 2,
                'satuan' => 'unit',
                'kondisi' => 'baik',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $aset = SarprasInventaris::where('lokasi_id', $lokasi->id)->firstOrFail();
        $this->assertSame('INV-LAB01-001', $aset->kode_inventaris);
        $this->assertSame(KondisiSarpras::Baik, $aset->kondisi);

        // 2. Penguncian semester aktif menolak pelaporan / peminjaman pada semester non-aktif
        $this->actingAs($ustadz, 'web')
            ->post('/sarpras/laporan', [
                'semester_id' => $inactiveSemester->id,
                'lokasi_id' => $lokasi->id,
                'inventaris_id' => $aset->id,
                'urgensi' => 'tinggi',
                'judul' => 'Proyektor mati',
                'uraian' => 'Tidak mau menyala saat ujian',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('semester_id');

        // 3. Ustadz melaporkan kerusakan dengan tandai_aset_rusak = true
        $this->actingAs($ustadz, 'web')
            ->post('/sarpras/laporan', [
                'lokasi_id' => $lokasi->id,
                'inventaris_id' => $aset->id,
                'urgensi' => 'tinggi',
                'judul' => 'Proyektor berkedip merah',
                'uraian' => 'Lampu proyektor meredup dan indikator merah menyala',
                'jumlah_terdampak' => 1,
                'tandai_aset_rusak' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $laporan = SarprasLaporan::where('inventaris_id', $aset->id)->firstOrFail();
        $this->assertSame(StatusLaporanSarpras::Dilaporkan, $laporan->status);
        $this->assertSame(KondisiSarpras::RusakBerat, $aset->fresh()->kondisi);

        // Ustadz tidak bisa memproses tindak lanjut (harus tim Sarpras)
        $this->actingAs($ustadz, 'web')
            ->patch("/sarpras/laporan/{$laporan->id}/handle", [
                'status' => 'selesai',
            ])
            ->assertForbidden();

        // 4. Tim Sarpras menindaklanjuti laporan -> selesai dan memulihkan kondisi aset ke Baik
        $this->actingAs($sarprasUser, 'web')
            ->patch("/sarpras/laporan/{$laporan->id}/handle", [
                'status' => 'selesai',
                'tindakan_perbaikan' => 'Lampu proyektor dibersihkan & kabel power diganti baru',
                'tanggal_selesai' => now()->toDateString(),
                'pulihkan_kondisi_aset' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $laporan->refresh();
        $this->assertSame(StatusLaporanSarpras::Selesai, $laporan->status);
        $this->assertSame(KondisiSarpras::Baik, $aset->fresh()->kondisi);

        // 5. Ustadz mengajukan peminjaman alat -> Sarpras menyetujui -> dipinjam -> terdeteksi telat -> dikembalikan
        $this->actingAs($ustadz, 'web')
            ->post('/sarpras/peminjaman', [
                'jenis' => 'peminjaman_aset',
                'lokasi_id' => $lokasi->id,
                'inventaris_id' => $aset->id,
                'nama_kebutuhan' => $aset->nama_barang,
                'jumlah' => 1,
                'keperluan' => 'Presentasi kajian malam Jumat',
                'tanggal_pakai' => now()->subDays(3)->toDateString(),
                'tanggal_kembali_rencana' => now()->subDay()->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $peminjaman = SarprasPeminjaman::where('inventaris_id', $aset->id)->firstOrFail();
        $this->assertSame(StatusPeminjamanSarpras::Menunggu, $peminjaman->status);

        $this->actingAs($sarprasUser, 'web')
            ->patch("/sarpras/peminjaman/{$peminjaman->id}/handle", [
                'status' => 'dipinjam',
                'catatan_petugas' => 'Diserahkan lengkap dengan tas & kabel HDMI',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Terdeteksi terlambat di summary & props halaman /sarpras
        $this->actingAs($sarprasUser, 'web')
            ->get('/sarpras')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Pesantren/Sarpras/Index')
                ->where('summary.peminjaman_overdue', 1)
                ->where('peminjamanRows.0.is_overdue', true)
            );

        // Catat pengembalian
        $this->actingAs($sarprasUser, 'web')
            ->patch("/sarpras/peminjaman/{$peminjaman->id}/handle", [
                'status' => 'dikembalikan',
                'tanggal_kembali_aktual' => now()->toDateString(),
                'catatan_petugas' => 'Dikembalikan utuh',
            ])
            ->assertRedirect();

        $this->assertSame(StatusPeminjamanSarpras::Dikembalikan, $peminjaman->fresh()->status);

        // 6. Ekspor Excel menghasilkan 3 sheet valid
        $exportResponse = $this->actingAs($sarprasUser, 'web')->get('/sarpras/export');
        $exportResponse->assertOk();

        $binaryFile = $exportResponse->getFile();
        $reader = new Reader;
        $reader->open($binaryFile->getPathname());
        $sheetNames = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $sheetNames[] = $sheet->getName();
        }
        $reader->close();

        $this->assertSame(['Laporan Kerusakan', 'Peminjaman & Kebutuhan', 'Inventaris Aset'], $sheetNames);
    }
}
