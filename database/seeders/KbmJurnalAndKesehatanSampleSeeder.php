<?php

namespace Database\Seeders;

use App\Enums\Kbm\StatusAbsensiKbm;
use App\Enums\Kbm\StatusPertemuanKbm;
use App\Enums\Kesehatan\StatusPerawatanKesehatan;
use App\Enums\Kesehatan\StatusVerifikasiKesehatan;
use App\Models\Ekstrakurikuler;
use App\Models\KbmJurnalPertemuan;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KesehatanPerawatan;
use App\Models\Semester;
use App\Models\User;
use App\Services\Kbm\KbmAbsensiService;
use App\Services\Kesehatan\KesehatanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class KbmJurnalAndKesehatanSampleSeeder extends Seeder
{
    /**
     * Isi data dummy untuk Jurnal Pembelajaran, Absensi KBM (Negative Attendance),
     * Divisi Kesehatan (UKS), pengampu ekskul, serta contoh Mudir merangkap pengampu mapel.
     */
    public function run(): void
    {
        $semester = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();
        if (! $semester) {
            return;
        }

        $hashedPassword = Hash::make((string) env('SEED_DEFAULT_PASSWORD', 'password'));

        $uksUser = User::query()->updateOrCreate(
            ['username' => 'uks'],
            [
                'password' => $hashedPassword,
                'niy' => 'UKS-001',
                'nama_lengkap' => 'Ustadz Hakim (Tim Kesehatan UKS)',
                'jabatan' => 'kesehatan',
                'role' => 'kesehatan',
                'is_pengajar' => false,
                'is_active' => true,
            ]
        );

        $mudir = User::query()->where('role', 'mudir')->first();
        $ustadzFauzi = User::query()->where('username', 'fauzi')->first()
            ?? User::query()->where('role', 'ustadz')->first();
        $ustadzZaki = User::query()->where('username', 'zaki')->first()
            ?? User::query()->where('role', 'ustadz')->orderByDesc('id')->first()
            ?? $ustadzFauzi;

        // Pastikan master ekskul memiliki pengampu agar demonstrasi isolasi nilai ekskul langsung terlihat
        $ekskulPertama = Ekstrakurikuler::query()->orderBy('id')->first();
        if ($ekskulPertama && ! $ekskulPertama->pembina_id && $ustadzFauzi) {
            $ekskulPertama->update(['pembina_id' => $ustadzFauzi->id]);
        }
        if ($ustadzZaki) {
            Ekstrakurikuler::query()->firstOrCreate(
                ['nama' => 'Panahan Sunnah'],
                ['pembina_id' => $ustadzZaki->id, 'is_active' => true]
            );
        }

        // Cari rombel aktif di semester berjalan yang memiliki santri aktif
        $kelasAktifList = Kelas::query()
            ->with(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('santri')->orderBy('no_urut')])
            ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
            ->whereHas('kelasSantris', fn ($q) => $q->where('status', 'aktif')->whereHas('santri'))
            ->orderByDesc('tingkat_kelas')
            ->get();

        if ($kelasAktifList->isEmpty()) {
            return;
        }

        /** @var Kelas $kelasUtama */
        $kelasUtama = $kelasAktifList->firstWhere('nama_kelas', '11B Ikhwan') ?? $kelasAktifList->first();
        $santrisUtama = $kelasUtama->kelasSantris->pluck('santri')->filter()->values();

        if ($santrisUtama->isEmpty()) {
            return;
        }

        $kmList = KelasMataPelajaran::query()
            ->with('mataPelajaran')
            ->where('kelas_id', $kelasUtama->id)
            ->where('semester_id', $semester->id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        if ($kmList->count() < 3) {
            return;
        }

        $km1 = $kmList[0];
        $km2 = $kmList[1];
        $km3 = $kmList[2];

        // Tetapkan pengampu mapel contoh: Mudir merangkap 1 mapel, Ustadz Fauzi & Zaki mengampu mapel lainnya
        if ($mudir && ! KelasMataPelajaran::query()->where('semester_id', $semester->id)->where('guru_pengampu_id', $mudir->id)->exists()) {
            $km3->update(['guru_pengampu_id' => $mudir->id]);
        }
        if ($ustadzFauzi && ! $km1->guru_pengampu_id) {
            $km1->update(['guru_pengampu_id' => $ustadzFauzi->id]);
        }
        if ($ustadzZaki && ! $km2->guru_pengampu_id) {
            $km2->update(['guru_pengampu_id' => $ustadzZaki->id]);
        }

        $guru1Id = $km1->guru_pengampu_id ?? $ustadzFauzi?->id ?? 1;
        $guru2Id = $km2->guru_pengampu_id ?? $ustadzZaki?->id ?? $guru1Id;
        $guru3Id = $km3->guru_pengampu_id ?? $mudir?->id ?? $guru1Id;

        $santri1 = $santrisUtama->get(0);
        $santri2 = $santrisUtama->get(1) ?? $santri1;
        $santri3 = $santrisUtama->get(2) ?? $santri1;
        $santri4 = $santrisUtama->get(3) ?? $santri2;

        $today = now();
        $tglRiwayatLama = $today->copy()->subDays(7)->toDateString();
        $tglRiwayatSembuh = $today->copy()->subDays(6)->toDateString();
        $tglHari1 = $today->copy()->subDays(5)->toDateString();
        $tglHari2 = $today->copy()->subDays(3)->toDateString();
        $tglHari3 = $today->copy()->subDays(1)->toDateString();
        $tglHariIni = $today->toDateString();

        // Bersihkan data dummy KBM & Kesehatan pada tanggal-tanggal contoh agar idempoten saat dijalankan ulang
        DB::transaction(function () use ($semester, $kelasUtama, $tglRiwayatLama, $tglHari1, $tglHari2, $tglHari3, $tglHariIni): void {
            $jurnalIds = KbmJurnalPertemuan::query()
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $kelasUtama->id)
                ->whereIn('tanggal', [$tglHari1, $tglHari2, $tglHari3])
                ->pluck('id')
                ->all();

            if ($jurnalIds !== []) {
                KesehatanPerawatan::query()->whereIn('kbm_jurnal_pertemuan_id', $jurnalIds)->delete();
                KbmJurnalPertemuan::query()->whereIn('id', $jurnalIds)->delete();
            }

            KesehatanPerawatan::query()
                ->where('semester_id', $semester->id)
                ->whereIn('tanggal_mulai', [$tglRiwayatLama, $tglHari3, $tglHariIni])
                ->delete();
        });

        $kbmService = app(KbmAbsensiService::class);
        $kesehatanService = app(KesehatanService::class);

        // 1. Riwayat perawatan yang sudah sembuh (untuk Tab Riwayat di /kesehatan)
        $riwayat = $kesehatanService->createDirectRecord(
            $santri4,
            $semester,
            [
                'tanggal_mulai' => $tglRiwayatLama,
                'tanggal_selesai' => $tglRiwayatSembuh,
                'status_perawatan' => StatusPerawatanKesehatan::IstirahatAsrama->value,
                'keluhan_awal' => 'Kelelahan dan flu ringan',
                'tindakan_medis' => 'Vitamin dan istirahat cukup',
                'catatan_verifikasi' => 'Sudah sehat kembali ke kelas',
            ],
            $uksUser->id,
        );
        $kesehatanService->markRecovered($riwayat, $tglRiwayatSembuh, 'Sudah pulih dan aktif KBM', $uksUser->id);

        // 2. Santri sedang dirawat aktif HARI INI (agar banner otomatis langsung muncul di /kbm/jurnal hari ini)
        $kesehatanService->createDirectRecord(
            $santri1,
            $semester,
            [
                'tanggal_mulai' => $tglHari3,
                'tanggal_selesai' => null,
                'status_perawatan' => StatusPerawatanKesehatan::DirawatUks->value,
                'keluhan_awal' => 'Demam dan sakit kepala sejak kemarin malam',
                'tindakan_medis' => 'Kompres hangat, obat penurun panas, dan observasi UKS',
            ],
            $uksUser->id,
        );

        // 3. Jurnal Hari 1: Ketidakhadiran < 4 JP (hanya 2 JP Izin untuk santri2 -> tidak dihitung 1 hari absen di raport)
        $kbmService->recordJurnalAndAbsensi(
            $km1,
            $semester,
            [
                'tanggal' => $tglHari1,
                'pertemuan_ke' => 1,
                'jam_ke_mulai' => 1,
                'jam_ke_selesai' => 2,
                'status_pertemuan' => StatusPertemuanKbm::Terlaksana->value,
                'materi_diajarkan' => 'Pembahasan Bab 1: Pengantar Materi & Dalil Pokok',
                'rencana_pertemuan_berikutnya' => 'Bedah contoh kasus dan hafalan kaidah dasar',
                'catatan_kbm' => 'Santri aktif bertanya selama diskusi.',
            ],
            [
                ['santri_id' => $santri2->id, 'status' => StatusAbsensiKbm::Izin->value, 'keterangan' => 'Izin keperluan keluarga pagi'],
            ],
            $guru1Id,
        );

        $kbmService->recordJurnalAndAbsensi(
            $km2,
            $semester,
            [
                'tanggal' => $tglHari1,
                'pertemuan_ke' => 1,
                'jam_ke_mulai' => 3,
                'jam_ke_selesai' => 4,
                'status_pertemuan' => StatusPertemuanKbm::Terlaksana->value,
                'materi_diajarkan' => 'Mufrodat dan Tasykil Qiraah Bagian 1',
                'rencana_pertemuan_berikutnya' => 'Latihan I\'rab paragraf kedua',
            ],
            [
                ['santri_id' => $santri3->id, 'status' => StatusAbsensiKbm::Terlambat->value, 'keterangan' => 'Terlambat 10 menit'],
            ],
            $guru2Id,
        );

        // 4. Jurnal Hari 2: Santri 3 absen 2 JP + 2 JP = 4 JP Alpa (>= 4 JP -> dihitung 1 hari Alpa di raport)
        //    Sekaligus Mudir merangkap pengampu mapel pada JP 5-6!
        $kbmService->recordJurnalAndAbsensi(
            $km1,
            $semester,
            [
                'tanggal' => $tglHari2,
                'pertemuan_ke' => 2,
                'jam_ke_mulai' => 1,
                'jam_ke_selesai' => 2,
                'status_pertemuan' => StatusPertemuanKbm::Terlaksana->value,
                'materi_diajarkan' => 'Lanjutan Bab 1: Kaidah Aplikasi & Latihan Soal',
                'rencana_pertemuan_berikutnya' => 'Evaluasi singkat dan masuk Bab 2',
            ],
            [
                ['santri_id' => $santri3->id, 'status' => StatusAbsensiKbm::Alpa->value, 'keterangan' => 'Tidak hadir tanpa keterangan'],
            ],
            $guru1Id,
        );

        $kbmService->recordJurnalAndAbsensi(
            $km2,
            $semester,
            [
                'tanggal' => $tglHari2,
                'pertemuan_ke' => 2,
                'jam_ke_mulai' => 3,
                'jam_ke_selesai' => 4,
                'status_pertemuan' => StatusPertemuanKbm::Terlaksana->value,
                'materi_diajarkan' => 'Latihan I\'rab dan Terjemah Teks Kitab',
                'rencana_pertemuan_berikutnya' => 'Setoran hafalan kaidah inti',
            ],
            [
                ['santri_id' => $santri3->id, 'status' => StatusAbsensiKbm::Alpa->value, 'keterangan' => 'Belum masuk kelas setelah jam istirahat'],
            ],
            $guru2Id,
        );

        $kbmService->recordJurnalAndAbsensi(
            $km3,
            $semester,
            [
                'tanggal' => $tglHari2,
                'pertemuan_ke' => 1,
                'jam_ke_mulai' => 5,
                'jam_ke_selesai' => 6,
                'status_pertemuan' => StatusPertemuanKbm::Terlaksana->value,
                'materi_diajarkan' => 'Kajian Tematik & Pembinaan Adab Penuntut Ilmu (Mapel Ampuan Mudir)',
                'rencana_pertemuan_berikutnya' => 'Diskusi studi kasus adab di asrama dan kelas',
            ],
            [],
            $guru3Id,
        );

        // 5. Jurnal Hari 3 (Kemarin):
        //    - Santri 1 sakit (otomatis approved karena dirawat UKS sejak kemarin -> 4 JP Sakit = 1 hari Sakit raport)
        //    - Santri 2 sakit mendadak di tengah pelajaran -> otomatis masuk antrean PENDING di Divisi Kesehatan (/kesehatan)
        //    - Santri 4 dilaporkan sakit lalu ditolak UKS menjadi Alpa (untuk contoh riwayat penolakan)
        $kbmService->recordJurnalAndAbsensi(
            $km1,
            $semester,
            [
                'tanggal' => $tglHari3,
                'pertemuan_ke' => 3,
                'jam_ke_mulai' => 1,
                'jam_ke_selesai' => 4,
                'status_pertemuan' => StatusPertemuanKbm::Terlaksana->value,
                'materi_diajarkan' => 'Bab 2: Pendalaman Materi & Praktik Terbimbing',
                'rencana_pertemuan_berikutnya' => 'Ulangan Harian 1 Bab 1–2',
            ],
            [
                ['santri_id' => $santri1->id, 'status' => StatusAbsensiKbm::Sakit->value, 'keterangan' => 'Dirawat di UKS'],
                ['santri_id' => $santri2->id, 'status' => StatusAbsensiKbm::Sakit->value, 'keterangan' => 'Mengeluh pusing dan mual saat jam pelajaran ke-2'],
                ['santri_id' => $santri4->id, 'status' => StatusAbsensiKbm::Sakit->value, 'keterangan' => 'Izin ke UKS mengaku lemas'],
            ],
            $guru1Id,
        );

        // Tolak tiket Santri 4 agar terlihat di riwayat penolakan Divisi Kesehatan (sementara Santri 2 tetap PENDING untuk diuji di UI!)
        $tiketSantri4 = KesehatanPerawatan::query()
            ->where('santri_id', $santri4->id)
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Pending->value)
            ->latest('id')
            ->first();

        if ($tiketSantri4) {
            $kesehatanService->verifyClassReport(
                $tiketSantri4,
                [
                    'decision' => StatusVerifikasiKesehatan::Rejected->value,
                    'tindak_lanjut_ditolak' => 'izin',
                    'catatan_verifikasi' => 'Tidak ditemukan demam/sakit, diarahkan izin singkat lalu kembali belajar',
                ],
                $uksUser->id,
            );
        }

        // 6. Sinkronkan rekap KBM ke Raport kelas utama
        $kbmService->syncToRaport($kelasUtama, $semester, $kelasUtama->wali_kelas_id ?? $guru1Id);
    }
}
