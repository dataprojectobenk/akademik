<?php

namespace App\Services\Kbm;

use App\Enums\Kbm\StatusAbsensiKbm;
use App\Enums\Kbm\StatusPertemuanKbm;
use App\Enums\Kesehatan\StatusPerawatanKesehatan;
use App\Enums\Kesehatan\StatusVerifikasiKesehatan;
use App\Enums\Pesantren\JenisPerizinan;
use App\Enums\Pesantren\StatusPerizinan;
use App\Models\KbmAbsensiKetidakhadiran;
use App\Models\KbmJurnalPertemuan;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\KesehatanPerawatan;
use App\Models\PengaturanLembaga;
use App\Models\PesantrenPerizinan;
use App\Models\Raport;
use App\Models\Santri;
use App\Models\Semester;
use App\Services\Raport\RaportWorkspaceService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class KbmAbsensiService
{
    public function __construct(
        private readonly RaportWorkspaceService $raportWorkspace,
    ) {}

    /**
     * Ambil pengaturan aturan JP dan ketidakhadiran KBM dari Pengaturan Lembaga.
     *
     * @return array{jp_per_hari: int, ambang_jp_tidak_masuk: int, terlambat_dihitung_hadir: bool}
     */
    public function resolveLembagaSettings(?PengaturanLembaga $lembaga = null): array
    {
        $lembaga ??= PengaturanLembaga::query()->first();

        return [
            'jp_per_hari' => max(1, (int) ($lembaga?->jp_per_hari ?? 6)),
            'ambang_jp_tidak_masuk' => max(1, (int) ($lembaga?->ambang_jp_tidak_masuk ?? 4)),
            'terlambat_dihitung_hadir' => (bool) ($lembaga?->kbm_terlambat_dihitung_hadir ?? true),
        ];
    }

    /**
     * Ambil status kesehatan aktif (approved dan pending) seluruh santri di kelas pada tanggal tertentu.
     *
     * @return array{
     *     approved_by_santri: array<int, array<string, mixed>>,
     *     pending_by_santri: array<int, array<string, mixed>>
     * }
     */
    public function resolveHealthStatusesForKelas(Kelas $kelas, string $tanggal): array
    {
        $santriIds = KelasSantri::query()
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->pluck('santri_id')
            ->all();

        if ($santriIds === []) {
            return [
                'approved_by_santri' => [],
                'pending_by_santri' => [],
            ];
        }

        $approved = KesehatanPerawatan::query()
            ->with('santri:id,nis,nama_lengkap')
            ->whereIn('santri_id', $santriIds)
            ->approvedAktifPadaTanggal($tanggal)
            ->orderByDesc('id')
            ->get();

        $approvedMap = [];
        foreach ($approved as $rec) {
            if (isset($approvedMap[$rec->santri_id])) {
                continue;
            }
            $statusEnum = $rec->status_perawatan instanceof StatusPerawatanKesehatan
                ? $rec->status_perawatan
                : StatusPerawatanKesehatan::tryFrom((string) $rec->status_perawatan);

            $approvedMap[$rec->santri_id] = [
                'perawatan_id' => $rec->id,
                'santri_id' => $rec->santri_id,
                'nama_lengkap' => $rec->santri?->nama_lengkap ?? '-',
                'nis' => $rec->santri?->nis ?? '-',
                'status_perawatan' => $statusEnum?->value ?? (string) $rec->status_perawatan,
                'status_label' => $statusEnum?->label() ?? (string) $rec->status_perawatan,
                'keluhan_awal' => $rec->keluhan_awal,
                'tanggal_mulai' => $rec->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $rec->tanggal_selesai?->format('Y-m-d'),
            ];
        }

        $pending = KesehatanPerawatan::query()
            ->with('santri:id,nis,nama_lengkap')
            ->whereIn('santri_id', $santriIds)
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Pending->value)
            ->whereDate('tanggal_mulai', $tanggal)
            ->orderByDesc('id')
            ->get();

        $pendingMap = [];
        foreach ($pending as $rec) {
            if (isset($pendingMap[$rec->santri_id]) || isset($approvedMap[$rec->santri_id])) {
                continue;
            }
            $pendingMap[$rec->santri_id] = [
                'perawatan_id' => $rec->id,
                'santri_id' => $rec->santri_id,
                'nama_lengkap' => $rec->santri?->nama_lengkap ?? '-',
                'nis' => $rec->santri?->nis ?? '-',
                'keluhan_awal' => $rec->keluhan_awal,
                'tanggal_mulai' => $rec->tanggal_mulai->format('Y-m-d'),
            ];
        }

        return [
            'approved_by_santri' => $approvedMap,
            'pending_by_santri' => $pendingMap,
        ];
    }

    /**
     * Ambil daftar santri di kelas yang sedang izin keluar/pulang dan belum kembali pada tanggal tertentu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function resolveIzinStatusesForKelas(Kelas $kelas, string $tanggal): array
    {
        $santriIds = KelasSantri::query()
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->pluck('santri_id')
            ->all();

        if ($santriIds === []) {
            return [];
        }

        $records = PesantrenPerizinan::query()
            ->with('santri:id,nis,nama_lengkap')
            ->whereIn('santri_id', $santriIds)
            ->belumKembaliPadaTanggal($tanggal)
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusPerizinan::Keluar->value])
            ->orderByDesc('id')
            ->get();

        $bySantri = [];
        foreach ($records as $izin) {
            if (isset($bySantri[$izin->santri_id])) {
                continue;
            }

            $jenisEnum = $izin->jenis_izin instanceof JenisPerizinan
                ? $izin->jenis_izin
                : JenisPerizinan::tryFrom((string) $izin->jenis_izin);

            $statusEnum = $izin->status instanceof StatusPerizinan
                ? $izin->status
                : StatusPerizinan::tryFrom((string) $izin->status);

            $isOverdue = $izin->isOverduePadaTanggal($tanggal);
            $estimasiStr = $izin->estimasi_kembali?->format('d/m/Y') ?? '-';
            if ($izin->jam_estimasi_kembali) {
                $estimasiStr .= ' '.$izin->jam_estimasi_kembali;
            }

            $bySantri[$izin->santri_id] = [
                'perizinan_id' => $izin->id,
                'santri_id' => $izin->santri_id,
                'nama_lengkap' => $izin->santri?->nama_lengkap ?? '-',
                'nis' => $izin->santri?->nis ?? '-',
                'jenis_izin' => $jenisEnum?->value ?? (string) $izin->jenis_izin,
                'jenis_label' => $jenisEnum?->label() ?? 'Izin Pondok',
                'status' => $statusEnum?->value ?? (string) $izin->status,
                'status_label' => $isOverdue
                    ? 'Belum Kembali (Lewat Estimasi)'
                    : ($statusEnum?->label() ?? 'Sedang Keluar / Pulang'),
                'is_overdue' => $isOverdue,
                'keperluan' => trim((string) $izin->keperluan),
                'tanggal_keluar' => $izin->tanggal_keluar?->format('Y-m-d'),
                'estimasi_kembali' => $izin->estimasi_kembali?->format('Y-m-d'),
                'estimasi_label' => $estimasiStr,
                'jam_estimasi_kembali' => $izin->jam_estimasi_kembali,
            ];
        }

        return $bySantri;
    }

    /**
     * Simpan atau perbarui jurnal pembelajaran sekaligus absensi Negative Attendance pertemuan KBM.
     *
     * @param  array{
     *     tanggal: string,
     *     pertemuan_ke?: ?int,
     *     jam_ke_mulai: int,
     *     jam_ke_selesai: int,
     *     status_pertemuan: string,
     *     materi_diajarkan: string,
     *     rencana_pertemuan_berikutnya?: ?string,
     *     catatan_kbm?: ?string
     * }  $jurnalData
     * @param  array<int, array{santri_id: int, status: string, keterangan?: ?string}>  $exceptions
     */
    public function recordJurnalAndAbsensi(
        KelasMataPelajaran $kelasMapel,
        Semester $semester,
        array $jurnalData,
        array $exceptions,
        int $actorId,
        ?KbmJurnalPertemuan $existingJurnal = null,
    ): KbmJurnalPertemuan {
        $kelasMapel->loadMissing(['kelas', 'mataPelajaran']);
        $kelas = $kelasMapel->kelas;
        $settings = $this->resolveLembagaSettings();
        $terlambatDihitungHadir = $settings['terlambat_dihitung_hadir'];

        $tanggal = (string) $jurnalData['tanggal'];
        $jamMulai = (int) $jurnalData['jam_ke_mulai'];
        $jamSelesai = (int) $jurnalData['jam_ke_selesai'];
        $jumlahJp = ($jamSelesai - $jamMulai) + 1;

        // Cek bentrok slot Jam Pelajaran pada kelas & tanggal yang sama
        $overlapping = KbmJurnalPertemuan::query()
            ->with('kelasMataPelajaran.mataPelajaran:id,nama')
            ->where('semester_id', $semester->id)
            ->where('kelas_id', $kelas->id)
            ->whereDate('tanggal', $tanggal)
            ->where('jam_ke_mulai', '<=', $jamSelesai)
            ->where('jam_ke_selesai', '>=', $jamMulai)
            ->when($existingJurnal !== null, fn ($q) => $q->where('id', '!=', $existingJurnal->id))
            ->first();

        if ($overlapping) {
            $mapelBentrok = $overlapping->kelasMataPelajaran?->mataPelajaran?->nama ?? 'Mapel lain';
            throw ValidationException::withMessages([
                'jam_ke_mulai' => "Slot JP {$jamMulai}–{$jamSelesai} pada tanggal {$tanggal} bentrok dengan jurnal {$mapelBentrok} (JP {$overlapping->jam_ke_mulai}–{$overlapping->jam_ke_selesai}).",
            ]);
        }

        $activeSantriIds = KelasSantri::query()
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->whereHas('santri')
            ->pluck('santri_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $activeLookup = array_flip($activeSantriIds);
        $cleanExceptions = [];
        $jumlahTidakHadir = 0;
        $jumlahTerlambat = 0;

        foreach ($exceptions as $item) {
            $santriId = (int) ($item['santri_id'] ?? 0);
            if ($santriId <= 0 || ! isset($activeLookup[$santriId])) {
                continue;
            }

            $statusEnum = StatusAbsensiKbm::tryFrom((string) ($item['status'] ?? ''));
            if (! $statusEnum) {
                continue;
            }

            if ($statusEnum === StatusAbsensiKbm::Terlambat) {
                $jumlahTerlambat++;
            }
            if ($statusEnum->isKetidakhadiran($terlambatDihitungHadir)) {
                $jumlahTidakHadir++;
            }

            $cleanExceptions[$santriId] = [
                'santri_id' => $santriId,
                'status' => $statusEnum->value,
                'keterangan' => trim((string) ($item['keterangan'] ?? '')) ?: null,
            ];
        }

        $totalAktif = count($activeSantriIds);
        $jumlahHadir = max(0, $totalAktif - $jumlahTidakHadir);

        $pertemuanKe = ! empty($jurnalData['pertemuan_ke'])
            ? (int) $jurnalData['pertemuan_ke']
            : ($existingJurnal?->pertemuan_ke ?? (((int) KbmJurnalPertemuan::query()
                ->where('kelas_mata_pelajaran_id', $kelasMapel->id)
                ->max('pertemuan_ke')) + 1));

        return DB::transaction(function () use (
            $kelasMapel,
            $kelas,
            $semester,
            $jurnalData,
            $tanggal,
            $pertemuanKe,
            $jamMulai,
            $jamSelesai,
            $jumlahJp,
            $totalAktif,
            $jumlahTidakHadir,
            $jumlahTerlambat,
            $jumlahHadir,
            $cleanExceptions,
            $actorId,
            $existingJurnal
        ): KbmJurnalPertemuan {
            $payload = [
                'semester_id' => $semester->id,
                'kelas_id' => $kelas->id,
                'kelas_mata_pelajaran_id' => $kelasMapel->id,
                'guru_id' => $existingJurnal?->guru_id ?? $actorId,
                'tanggal' => $tanggal,
                'pertemuan_ke' => $pertemuanKe,
                'jam_ke_mulai' => $jamMulai,
                'jam_ke_selesai' => $jamSelesai,
                'jumlah_jp' => $jumlahJp,
                'status_pertemuan' => $jurnalData['status_pertemuan'] ?: StatusPertemuanKbm::Terlaksana->value,
                'materi_diajarkan' => trim((string) $jurnalData['materi_diajarkan']),
                'rencana_pertemuan_berikutnya' => trim((string) ($jurnalData['rencana_pertemuan_berikutnya'] ?? '')) ?: null,
                'catatan_kbm' => trim((string) ($jurnalData['catatan_kbm'] ?? '')) ?: null,
                'total_santri_aktif' => $totalAktif,
                'jumlah_hadir' => $jumlahHadir,
                'jumlah_tidak_hadir' => $jumlahTidakHadir,
                'jumlah_terlambat' => $jumlahTerlambat,
                'updated_by' => $actorId,
            ];

            if ($existingJurnal) {
                $existingJurnal->update($payload);
                $jurnal = $existingJurnal;
            } else {
                $jurnal = KbmJurnalPertemuan::query()->create($payload);
            }

            // Simpan catatan kesehatan sebelumnya bila ada status sakit yang sudah di-approve/reject pada jurnal ini
            $previousBySantri = $jurnal->ketidakhadirans()->get()->keyBy('santri_id');
            $healthAlerts = $this->resolveHealthStatusesForKelas($kelas, $tanggal);
            $approvedHealth = $healthAlerts['approved_by_santri'];
            $pendingHealth = $healthAlerts['pending_by_santri'];

            $jurnal->ketidakhadirans()->delete();

            $newSickSantriIds = [];

            foreach ($cleanExceptions as $row) {
                $santriId = $row['santri_id'];
                $verifKesehatan = null;
                $perawatanId = null;

                if ($row['status'] === StatusAbsensiKbm::Sakit->value) {
                    $newSickSantriIds[] = $santriId;
                    /** @var ?KbmAbsensiKetidakhadiran $prev */
                    $prev = $previousBySantri->get($santriId);

                    if (isset($approvedHealth[$santriId])) {
                        $verifKesehatan = StatusVerifikasiKesehatan::Approved->value;
                        $perawatanId = (int) $approvedHealth[$santriId]['perawatan_id'];
                    } elseif ($prev && $prev->status === StatusAbsensiKbm::Sakit && $prev->status_verifikasi_kesehatan !== null) {
                        $verifKesehatan = $prev->status_verifikasi_kesehatan->value;
                        $perawatanId = $prev->kesehatan_perawatan_id;
                    } elseif (isset($pendingHealth[$santriId])) {
                        $verifKesehatan = StatusVerifikasiKesehatan::Pending->value;
                        $perawatanId = (int) $pendingHealth[$santriId]['perawatan_id'];
                    } else {
                        // Sakit mendadak di kelas yang belum tercatat oleh Divisi Kesehatan
                        $perawatan = KesehatanPerawatan::query()->create([
                            'semester_id' => $semester->id,
                            'santri_id' => $santriId,
                            'tanggal_mulai' => $tanggal,
                            'status_perawatan' => StatusPerawatanKesehatan::DirawatUks->value,
                            'keluhan_awal' => $row['keterangan'] ?: 'Dilaporkan sakit saat KBM berlangsung',
                            'sumber' => 'laporan_kelas',
                            'status_verifikasi' => StatusVerifikasiKesehatan::Pending->value,
                            'kbm_jurnal_pertemuan_id' => $jurnal->id,
                            'dilaporkan_oleh' => $actorId,
                        ]);

                        $verifKesehatan = StatusVerifikasiKesehatan::Pending->value;
                        $perawatanId = $perawatan->id;
                    }
                }

                KbmAbsensiKetidakhadiran::query()->create([
                    'kbm_jurnal_pertemuan_id' => $jurnal->id,
                    'santri_id' => $santriId,
                    'status' => $row['status'],
                    'status_verifikasi_kesehatan' => $verifKesehatan,
                    'kesehatan_perawatan_id' => $perawatanId,
                    'keterangan' => $row['keterangan'],
                    'updated_by' => $actorId,
                ]);
            }

            // Bersihkan tiket laporan_kelas pending yang dipicu jurnal ini jika santri tidak lagi ditandai sakit
            $this->cleanupOrphanPendingHealthTickets($jurnal->id, $newSickSantriIds);

            return $jurnal->fresh(['ketidakhadirans.kesehatanPerawatan']);
        });
    }

    public function deleteJurnal(KbmJurnalPertemuan $jurnal): void
    {
        DB::transaction(function () use ($jurnal): void {
            $jurnalId = $jurnal->id;
            $jurnal->delete();
            $this->cleanupOrphanPendingHealthTickets($jurnalId, []);
        });
    }

    /**
     * Hitung konversi absensi harian raport berdasarkan aturan JP per hari (default 6 JP)
     * dan ambang JP ketidakhadiran harian (default >= 4 JP = 1 hari tidak masuk).
     *
     * @param  iterable<int, KbmJurnalPertemuan>  $jurnals
     * @param  array{jp_per_hari?: int, ambang_jp_tidak_masuk?: int, terlambat_dihitung_hadir?: bool}|null  $settings
     * @return array<int, array{
     *     sakit_hari: int,
     *     sakit_pending_hari: int,
     *     izin_hari: int,
     *     alpa_hari: int,
     *     total_hari_tidak_masuk: int,
     *     sakit_jp: int,
     *     sakit_pending_jp: int,
     *     izin_jp: int,
     *     alpa_jp: int,
     *     sakit_pertemuan: int,
     *     sakit_pending_pertemuan: int,
     *     izin_pertemuan: int,
     *     alpa_pertemuan: int,
     *     terlambat_count: int,
     *     daily_breakdown: list<array<string, mixed>>
     * }>
     */
    public function calculateDailyRaportAbsences(iterable $jurnals, ?array $settings = null): array
    {
        $settings ??= $this->resolveLembagaSettings();
        $ambangJp = max(1, (int) ($settings['ambang_jp_tidak_masuk'] ?? 4));
        $terlambatDihitungHadir = (bool) ($settings['terlambat_dihitung_hadir'] ?? true);

        /** @var array<int, array<string, array{sakit: int, izin: int, alpa: int, pending_sakit: int}>> $dailyBySantri */
        $dailyBySantri = [];
        /** @var array<int, array{sakit_jp: int, sakit_pending_jp: int, izin_jp: int, alpa_jp: int, sakit_pertemuan: int, sakit_pending_pertemuan: int, izin_pertemuan: int, alpa_pertemuan: int, terlambat_count: int}> $jpTotals */
        $jpTotals = [];

        foreach ($jurnals as $jurnal) {
            $tanggal = $jurnal->tanggal instanceof CarbonInterface
                ? $jurnal->tanggal->format('Y-m-d')
                : (string) $jurnal->tanggal;
            $jp = max(1, (int) $jurnal->jumlah_jp);

            foreach ($jurnal->ketidakhadirans as $kh) {
                $sid = (int) $kh->santri_id;
                $jpTotals[$sid] ??= [
                    'sakit_jp' => 0,
                    'sakit_pending_jp' => 0,
                    'izin_jp' => 0,
                    'alpa_jp' => 0,
                    'sakit_pertemuan' => 0,
                    'sakit_pending_pertemuan' => 0,
                    'izin_pertemuan' => 0,
                    'alpa_pertemuan' => 0,
                    'terlambat_count' => 0,
                ];
                $dailyBySantri[$sid][$tanggal] ??= ['sakit' => 0, 'izin' => 0, 'alpa' => 0, 'pending_sakit' => 0];

                $status = $kh->status instanceof StatusAbsensiKbm
                    ? $kh->status
                    : StatusAbsensiKbm::tryFrom((string) $kh->status);

                if (! $status) {
                    continue;
                }

                if ($status === StatusAbsensiKbm::Sakit) {
                    $verif = $kh->status_verifikasi_kesehatan instanceof StatusVerifikasiKesehatan
                        ? $kh->status_verifikasi_kesehatan->value
                        : (string) ($kh->status_verifikasi_kesehatan ?? '');

                    if ($verif === StatusVerifikasiKesehatan::Pending->value) {
                        $jpTotals[$sid]['sakit_pending_jp'] += $jp;
                        $jpTotals[$sid]['sakit_pending_pertemuan']++;
                        $dailyBySantri[$sid][$tanggal]['pending_sakit'] += $jp;
                    } elseif ($verif !== StatusVerifikasiKesehatan::Rejected->value) {
                        // Hanya sakit terverifikasi (approved) yang dihitung ke JP sakit resmi
                        $jpTotals[$sid]['sakit_jp'] += $jp;
                        $jpTotals[$sid]['sakit_pertemuan']++;
                        $dailyBySantri[$sid][$tanggal]['sakit'] += $jp;
                    }
                } elseif ($status === StatusAbsensiKbm::Izin) {
                    $jpTotals[$sid]['izin_jp'] += $jp;
                    $jpTotals[$sid]['izin_pertemuan']++;
                    $dailyBySantri[$sid][$tanggal]['izin'] += $jp;
                } elseif ($status === StatusAbsensiKbm::Alpa) {
                    $jpTotals[$sid]['alpa_jp'] += $jp;
                    $jpTotals[$sid]['alpa_pertemuan']++;
                    $dailyBySantri[$sid][$tanggal]['alpa'] += $jp;
                } elseif ($status === StatusAbsensiKbm::Terlambat) {
                    $jpTotals[$sid]['terlambat_count']++;
                    if (! $terlambatDihitungHadir) {
                        $jpTotals[$sid]['alpa_jp'] += $jp;
                        $jpTotals[$sid]['alpa_pertemuan']++;
                        $dailyBySantri[$sid][$tanggal]['alpa'] += $jp;
                    }
                }
            }
        }

        $result = [];
        $allSantriIds = array_unique([...array_keys($jpTotals), ...array_keys($dailyBySantri)]);

        foreach ($allSantriIds as $sid) {
            $tot = $jpTotals[$sid] ?? [
                'sakit_jp' => 0,
                'sakit_pending_jp' => 0,
                'izin_jp' => 0,
                'alpa_jp' => 0,
                'sakit_pertemuan' => 0,
                'sakit_pending_pertemuan' => 0,
                'izin_pertemuan' => 0,
                'alpa_pertemuan' => 0,
                'terlambat_count' => 0,
            ];
            $days = $dailyBySantri[$sid] ?? [];
            ksort($days);

            $sakitHari = 0;
            $sakitPendingHari = 0;
            $izinHari = 0;
            $alpaHari = 0;
            $breakdown = [];

            foreach ($days as $tgl => $d) {
                $totalAbsenJp = $d['sakit'] + $d['izin'] + $d['alpa'];
                $counted = $totalAbsenJp >= $ambangJp;
                $kategori = null;

                if (! $counted && $d['pending_sakit'] > 0 && ($totalAbsenJp + $d['pending_sakit']) >= $ambangJp) {
                    $sakitPendingHari++;
                }

                if ($counted) {
                    // Pilih kategori dengan JP terbanyak; jika seri, prioritas: sakit > izin > alpa
                    if ($d['sakit'] >= $d['izin'] && $d['sakit'] >= $d['alpa']) {
                        $kategori = 'sakit';
                        $sakitHari++;
                    } elseif ($d['izin'] >= $d['alpa']) {
                        $kategori = 'izin';
                        $izinHari++;
                    } else {
                        $kategori = 'tanpa_keterangan';
                        $alpaHari++;
                    }
                }

                $breakdown[] = [
                    'tanggal' => $tgl,
                    'sakit_jp' => $d['sakit'],
                    'pending_sakit_jp' => $d['pending_sakit'],
                    'izin_jp' => $d['izin'],
                    'alpa_jp' => $d['alpa'],
                    'total_jp_absen' => $totalAbsenJp,
                    'dihitung_absen_raport' => $counted,
                    'kategori_raport' => $kategori,
                ];
            }

            $result[$sid] = [
                'sakit_hari' => $sakitHari,
                'sakit_pending_hari' => $sakitPendingHari,
                'izin_hari' => $izinHari,
                'alpa_hari' => $alpaHari,
                'total_hari_tidak_masuk' => $sakitHari + $izinHari + $alpaHari,
                'sakit_jp' => $tot['sakit_jp'],
                'sakit_pending_jp' => $tot['sakit_pending_jp'],
                'izin_jp' => $tot['izin_jp'],
                'alpa_jp' => $tot['alpa_jp'],
                'sakit_pertemuan' => $tot['sakit_pertemuan'],
                'sakit_pending_pertemuan' => $tot['sakit_pending_pertemuan'],
                'izin_pertemuan' => $tot['izin_pertemuan'],
                'alpa_pertemuan' => $tot['alpa_pertemuan'],
                'terlambat_count' => $tot['terlambat_count'],
                'daily_breakdown' => $breakdown,
            ];
        }

        return $result;
    }

    /**
     * Susun data rekap absensi bulanan atau satu semester beserta riwayat jurnal pembelajaran.
     *
     * @param  Collection<int, KelasMataPelajaran>|null  $allowedKms
     * @return array{
     *     santriRows: list<array<string, mixed>>,
     *     jurnalRows: list<array<string, mixed>>,
     *     stats: array<string, int|float>,
     *     aturan: array{jp_per_hari: int, ambang_jp_tidak_masuk: int, terlambat_dihitung_hadir: bool}
     * }
     */
    public function buildRecapData(
        Kelas $kelas,
        Semester $semester,
        string $mode = 'bulanan',
        ?int $bulan = null,
        ?int $tahun = null,
        ?KelasMataPelajaran $activeKm = null,
        ?Collection $allowedKms = null,
    ): array {
        $settings = $this->resolveLembagaSettings();

        $roster = KelasSantri::query()
            ->with('santri:id,nis,nama_lengkap')
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->whereHas('santri')
            ->get()
            ->sortBy(fn (KelasSantri $ks) => [$ks->no_urut ?? 9999, mb_strtolower((string) $ks->santri?->nama_lengkap)])
            ->values();

        $jurnalQuery = KbmJurnalPertemuan::query()
            ->with([
                'kelasMataPelajaran.mataPelajaran:id,kode,nama',
                'guru:id,nama_lengkap',
                'ketidakhadirans.santri:id,nis,nama_lengkap',
            ])
            ->where('semester_id', $semester->id)
            ->where('kelas_id', $kelas->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_ke_mulai');

        if ($activeKm !== null) {
            $jurnalQuery->where('kelas_mata_pelajaran_id', $activeKm->id);
        } elseif ($allowedKms !== null) {
            $kmIds = $allowedKms->pluck('id')->all();
            $jurnalQuery->whereIn('kelas_mata_pelajaran_id', $kmIds === [] ? [0] : $kmIds);
        }

        if ($mode === 'bulanan' && $bulan && $tahun) {
            $jurnalQuery->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
        }

        $jurnals = $jurnalQuery->get();

        // Hitung konversi raport dari SEMUA mapel kelas pada periode/semester ini agar akurat 6 JP/hari
        $allKelasJurnalsForRaport = ($activeKm !== null || $mode === 'bulanan')
            ? KbmJurnalPertemuan::query()
                ->with('ketidakhadirans')
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $kelas->id)
                ->when($mode === 'bulanan' && $bulan && $tahun, fn ($q) => $q->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan))
                ->get()
            : $jurnals;

        $totalPertemuan = $jurnals->count();
        $totalJp = (int) $jurnals->sum('jumlah_jp');

        $filteredStats = $this->calculateDailyRaportAbsences($jurnals, $settings);
        $kelasRaportStats = $this->calculateDailyRaportAbsences($allKelasJurnalsForRaport, $settings);

        $raportIds = Raport::query()
            ->where('semester_id', $semester->id)
            ->where('kelas_id', $kelas->id)
            ->get()
            ->keyBy('santri_id');

        $santriRows = [];
        $sumPersen = 0.0;
        $countedPersen = 0;
        $totalSantriKenaAmbang = 0;

        foreach ($roster as $idx => $ks) {
            $santri = $ks->santri;
            $stat = $filteredStats[$santri->id] ?? [
                'sakit_hari' => 0,
                'sakit_pending_hari' => 0,
                'izin_hari' => 0,
                'alpa_hari' => 0,
                'total_hari_tidak_masuk' => 0,
                'sakit_jp' => 0,
                'sakit_pending_jp' => 0,
                'izin_jp' => 0,
                'alpa_jp' => 0,
                'sakit_pertemuan' => 0,
                'sakit_pending_pertemuan' => 0,
                'izin_pertemuan' => 0,
                'alpa_pertemuan' => 0,
                'terlambat_count' => 0,
                'daily_breakdown' => [],
            ];
            $raportDaily = $kelasRaportStats[$santri->id] ?? $stat;

            $tidakHadirJp = $stat['sakit_jp'] + $stat['izin_jp'] + $stat['alpa_jp'];
            $hadirJp = max(0, $totalJp - $tidakHadirJp);
            $persenHadir = $totalJp > 0 ? round(($hadirJp / $totalJp) * 100, 1) : null;

            if ($persenHadir !== null) {
                $sumPersen += $persenHadir;
                $countedPersen++;
            }
            if ($raportDaily['total_hari_tidak_masuk'] > 0) {
                $totalSantriKenaAmbang++;
            }

            /** @var ?Raport $raport */
            $raport = $raportIds->get($santri->id);

            $santriRows[] = [
                'no' => $idx + 1,
                'santri_id' => $santri->id,
                'nis' => $santri->nis,
                'nama_lengkap' => $santri->nama_lengkap,
                'kelas_id' => $kelas->id,
                'kelas_nama' => $kelas->nama_kelas,
                'total_jp' => $totalJp,
                'hadir_jp' => $hadirJp,
                'sakit_jp' => $stat['sakit_jp'],
                'sakit_pending_jp' => $stat['sakit_pending_jp'],
                'izin_jp' => $stat['izin_jp'],
                'alpa_jp' => $stat['alpa_jp'],
                'sakit_pertemuan' => $stat['sakit_pertemuan'],
                'sakit_pending_pertemuan' => $stat['sakit_pending_pertemuan'],
                'izin_pertemuan' => $stat['izin_pertemuan'],
                'alpa_pertemuan' => $stat['alpa_pertemuan'],
                'terlambat_count' => $stat['terlambat_count'],
                'persen_hadir' => $persenHadir,
                'raport_sakit_hari' => $raportDaily['sakit_hari'],
                'sakit_pending_hari' => $raportDaily['sakit_pending_hari'] ?? 0,
                'raport_izin_hari' => $raportDaily['izin_hari'],
                'raport_alpa_hari' => $raportDaily['alpa_hari'],
                'raport_total_hari' => $raportDaily['total_hari_tidak_masuk'],
                'raport_tersimpan' => $raport ? [
                    'sakit' => (int) $raport->sakit,
                    'izin' => (int) $raport->izin,
                    'tanpa_keterangan' => (int) $raport->tanpa_keterangan,
                    'status' => $raport->status,
                ] : null,
                'daily_breakdown' => $raportDaily['daily_breakdown'],
            ];
        }

        $jurnalRows = $jurnals->map(function (KbmJurnalPertemuan $j) use ($kelas): array {
            $statusEnum = $j->status_pertemuan instanceof StatusPertemuanKbm
                ? $j->status_pertemuan
                : StatusPertemuanKbm::tryFrom((string) $j->status_pertemuan);

            return [
                'id' => $j->id,
                'kelas_mata_pelajaran_id' => $j->kelas_mata_pelajaran_id,
                'kelas_nama' => $j->kelas?->nama_kelas ?? $kelas->nama_kelas,
                'mapel_nama' => $j->kelasMataPelajaran?->mataPelajaran?->nama ?? '-',
                'guru_nama' => $j->guru?->nama_lengkap ?? '-',
                'tanggal' => $j->tanggal->format('Y-m-d'),
                'pertemuan_ke' => $j->pertemuan_ke,
                'jam_ke_mulai' => $j->jam_ke_mulai,
                'jam_ke_selesai' => $j->jam_ke_selesai,
                'jumlah_jp' => $j->jumlah_jp,
                'status_pertemuan' => $statusEnum?->value ?? (string) $j->status_pertemuan,
                'status_label' => $statusEnum?->label() ?? (string) $j->status_pertemuan,
                'materi_diajarkan' => $j->materi_diajarkan,
                'rencana_pertemuan_berikutnya' => $j->rencana_pertemuan_berikutnya,
                'catatan_kbm' => $j->catatan_kbm,
                'total_santri_aktif' => $j->total_santri_aktif,
                'jumlah_hadir' => $j->jumlah_hadir,
                'jumlah_tidak_hadir' => $j->jumlah_tidak_hadir,
                'jumlah_terlambat' => $j->jumlah_terlambat,
                'ketidakhadiran_list' => $j->ketidakhadirans->map(fn (KbmAbsensiKetidakhadiran $kh) => [
                    'santri_id' => $kh->santri_id,
                    'nama_lengkap' => $kh->santri?->nama_lengkap ?? '-',
                    'status' => $kh->status instanceof StatusAbsensiKbm ? $kh->status->value : (string) $kh->status,
                    'status_verifikasi_kesehatan' => $kh->status_verifikasi_kesehatan instanceof StatusVerifikasiKesehatan
                        ? $kh->status_verifikasi_kesehatan->value
                        : $kh->status_verifikasi_kesehatan,
                    'keterangan' => $kh->keterangan,
                ])->values()->all(),
            ];
        })->values()->all();

        return [
            'santriRows' => $santriRows,
            'jurnalRows' => $jurnalRows,
            'stats' => [
                'total_pertemuan' => $totalPertemuan,
                'total_jp' => $totalJp,
                'total_santri' => count($santriRows),
                'rata_persen_hadir' => $countedPersen > 0 ? round($sumPersen / $countedPersen, 1) : 0.0,
                'santri_absen_raport' => $totalSantriKenaAmbang,
            ],
            'aturan' => $settings,
        ];
    }

    /**
     * Susun data rekap absensi seluruh santri lintas kelas (khusus tampilan Admin/Mudir).
     *
     * @param  Collection<int, Kelas>  $kelasList
     * @return array{
     *     santriRows: list<array<string, mixed>>,
     *     jurnalRows: list<array<string, mixed>>,
     *     stats: array<string, int|float>,
     *     aturan: array{jp_per_hari: int, ambang_jp_tidak_masuk: int, terlambat_dihitung_hadir: bool}
     * }
     */
    public function buildRecapAllKelasData(
        Collection $kelasList,
        Semester $semester,
        string $mode = 'bulanan',
        ?int $bulan = null,
        ?int $tahun = null,
    ): array {
        $settings = $this->resolveLembagaSettings();
        $kelasIds = $kelasList->pluck('id')->all();

        if ($kelasIds === []) {
            return [
                'santriRows' => [],
                'jurnalRows' => [],
                'stats' => [
                    'total_pertemuan' => 0,
                    'total_jp' => 0,
                    'total_santri' => 0,
                    'rata_persen_hadir' => 0.0,
                    'santri_absen_raport' => 0,
                ],
                'aturan' => $settings,
            ];
        }

        $roster = KelasSantri::query()
            ->with([
                'santri:id,nis,nama_lengkap',
                'kelas:id,nama_kelas,tingkat_kelas,jenis_kelamin',
            ])
            ->whereIn('kelas_id', $kelasIds)
            ->where('status', 'aktif')
            ->whereHas('santri')
            ->get()
            ->sortBy(fn (KelasSantri $ks) => [
                $ks->kelas?->tingkat_kelas ?? 99,
                $ks->kelas?->nama_kelas ?? '',
                $ks->no_urut ?? 9999,
                mb_strtolower((string) $ks->santri?->nama_lengkap),
            ])
            ->values();

        $jurnalQuery = KbmJurnalPertemuan::query()
            ->with([
                'kelas:id,nama_kelas',
                'kelasMataPelajaran.mataPelajaran:id,kode,nama',
                'guru:id,nama_lengkap',
                'ketidakhadirans.santri:id,nis,nama_lengkap',
            ])
            ->where('semester_id', $semester->id)
            ->whereIn('kelas_id', $kelasIds)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_ke_mulai');

        if ($mode === 'bulanan' && $bulan && $tahun) {
            $jurnalQuery->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
        }

        $jurnals = $jurnalQuery->get();
        $jurnalsByKelas = $jurnals->groupBy('kelas_id');
        $calculated = $this->calculateDailyRaportAbsences($jurnals, $settings);

        $raports = Raport::query()
            ->where('semester_id', $semester->id)
            ->whereIn('kelas_id', $kelasIds)
            ->get()
            ->keyBy(fn (Raport $r) => "{$r->kelas_id}:{$r->santri_id}");

        $santriRows = [];
        $sumPersen = 0.0;
        $countedPersen = 0;
        $totalSantriKenaAmbang = 0;

        foreach ($roster as $idx => $ks) {
            $santri = $ks->santri;
            $kelasJurnals = $jurnalsByKelas->get($ks->kelas_id, collect());
            $kelasTotalJp = (int) $kelasJurnals->sum('jumlah_jp');

            $stat = $calculated[$santri->id] ?? [
                'sakit_hari' => 0,
                'sakit_pending_hari' => 0,
                'izin_hari' => 0,
                'alpa_hari' => 0,
                'total_hari_tidak_masuk' => 0,
                'sakit_jp' => 0,
                'sakit_pending_jp' => 0,
                'izin_jp' => 0,
                'alpa_jp' => 0,
                'sakit_pertemuan' => 0,
                'sakit_pending_pertemuan' => 0,
                'izin_pertemuan' => 0,
                'alpa_pertemuan' => 0,
                'terlambat_count' => 0,
                'daily_breakdown' => [],
            ];

            $tidakHadirJp = $stat['sakit_jp'] + $stat['izin_jp'] + $stat['alpa_jp'];
            $hadirJp = max(0, $kelasTotalJp - $tidakHadirJp);
            $persenHadir = $kelasTotalJp > 0 ? round(($hadirJp / $kelasTotalJp) * 100, 1) : null;

            if ($persenHadir !== null) {
                $sumPersen += $persenHadir;
                $countedPersen++;
            }
            if ($stat['total_hari_tidak_masuk'] > 0) {
                $totalSantriKenaAmbang++;
            }

            /** @var ?Raport $raport */
            $raport = $raports->get("{$ks->kelas_id}:{$santri->id}");

            $santriRows[] = [
                'no' => $idx + 1,
                'santri_id' => $santri->id,
                'nis' => $santri->nis,
                'nama_lengkap' => $santri->nama_lengkap,
                'kelas_id' => $ks->kelas_id,
                'kelas_nama' => $ks->kelas?->nama_kelas ?? '-',
                'total_jp' => $kelasTotalJp,
                'hadir_jp' => $hadirJp,
                'sakit_jp' => $stat['sakit_jp'],
                'sakit_pending_jp' => $stat['sakit_pending_jp'],
                'izin_jp' => $stat['izin_jp'],
                'alpa_jp' => $stat['alpa_jp'],
                'sakit_pertemuan' => $stat['sakit_pertemuan'],
                'sakit_pending_pertemuan' => $stat['sakit_pending_pertemuan'],
                'izin_pertemuan' => $stat['izin_pertemuan'],
                'alpa_pertemuan' => $stat['alpa_pertemuan'],
                'terlambat_count' => $stat['terlambat_count'],
                'persen_hadir' => $persenHadir,
                'raport_sakit_hari' => $stat['sakit_hari'],
                'sakit_pending_hari' => $stat['sakit_pending_hari'] ?? 0,
                'raport_izin_hari' => $stat['izin_hari'],
                'raport_alpa_hari' => $stat['alpa_hari'],
                'raport_total_hari' => $stat['total_hari_tidak_masuk'],
                'raport_tersimpan' => $raport ? [
                    'sakit' => (int) $raport->sakit,
                    'izin' => (int) $raport->izin,
                    'tanpa_keterangan' => (int) $raport->tanpa_keterangan,
                    'status' => $raport->status,
                ] : null,
                'daily_breakdown' => $stat['daily_breakdown'],
            ];
        }

        $jurnalRows = $jurnals->map(function (KbmJurnalPertemuan $j): array {
            $statusEnum = $j->status_pertemuan instanceof StatusPertemuanKbm
                ? $j->status_pertemuan
                : StatusPertemuanKbm::tryFrom((string) $j->status_pertemuan);

            return [
                'id' => $j->id,
                'kelas_mata_pelajaran_id' => $j->kelas_mata_pelajaran_id,
                'kelas_nama' => $j->kelas?->nama_kelas ?? '-',
                'mapel_nama' => $j->kelasMataPelajaran?->mataPelajaran?->nama ?? '-',
                'guru_nama' => $j->guru?->nama_lengkap ?? '-',
                'tanggal' => $j->tanggal->format('Y-m-d'),
                'pertemuan_ke' => $j->pertemuan_ke,
                'jam_ke_mulai' => $j->jam_ke_mulai,
                'jam_ke_selesai' => $j->jam_ke_selesai,
                'jumlah_jp' => $j->jumlah_jp,
                'status_pertemuan' => $statusEnum?->value ?? (string) $j->status_pertemuan,
                'status_label' => $statusEnum?->label() ?? (string) $j->status_pertemuan,
                'materi_diajarkan' => $j->materi_diajarkan,
                'rencana_pertemuan_berikutnya' => $j->rencana_pertemuan_berikutnya,
                'catatan_kbm' => $j->catatan_kbm,
                'total_santri_aktif' => $j->total_santri_aktif,
                'jumlah_hadir' => $j->jumlah_hadir,
                'jumlah_tidak_hadir' => $j->jumlah_tidak_hadir,
                'jumlah_terlambat' => $j->jumlah_terlambat,
                'ketidakhadiran_list' => $j->ketidakhadirans->map(fn (KbmAbsensiKetidakhadiran $kh) => [
                    'santri_id' => $kh->santri_id,
                    'nama_lengkap' => $kh->santri?->nama_lengkap ?? '-',
                    'status' => $kh->status instanceof StatusAbsensiKbm ? $kh->status->value : (string) $kh->status,
                    'status_verifikasi_kesehatan' => $kh->status_verifikasi_kesehatan instanceof StatusVerifikasiKesehatan
                        ? $kh->status_verifikasi_kesehatan->value
                        : $kh->status_verifikasi_kesehatan,
                    'keterangan' => $kh->keterangan,
                ])->values()->all(),
            ];
        })->values()->all();

        return [
            'santriRows' => $santriRows,
            'jurnalRows' => $jurnalRows,
            'stats' => [
                'total_pertemuan' => $jurnals->count(),
                'total_jp' => (int) $jurnals->sum('jumlah_jp'),
                'total_santri' => count($santriRows),
                'rata_persen_hadir' => $countedPersen > 0 ? round($sumPersen / $countedPersen, 1) : 0.0,
                'santri_absen_raport' => $totalSantriKenaAmbang,
            ],
            'aturan' => $settings,
        ];
    }

    /**
     * Sinkronkan akumulasi ketidakhadiran KBM satu semester penuh ke tabel raports (aturan >= ambang JP/hari).
     */
    public function syncToRaport(Kelas $kelas, Semester $semester, int $actorId): int
    {
        $settings = $this->resolveLembagaSettings();
        $jurnals = KbmJurnalPertemuan::query()
            ->with('ketidakhadirans')
            ->where('semester_id', $semester->id)
            ->where('kelas_id', $kelas->id)
            ->get();

        if ($jurnals->isEmpty()) {
            return 0;
        }

        $calculated = $this->calculateDailyRaportAbsences($jurnals, $settings);
        $roster = $this->raportWorkspace->ensureKelasRosterWithRaports($kelas, $semester, $actorId);

        $synced = 0;

        DB::transaction(function () use ($roster, $calculated, $actorId, &$synced): void {
            foreach ($roster as $item) {
                /** @var Santri $santri */
                $santri = $item['santri'];
                /** @var Raport $raport */
                $raport = $item['raport'];
                if ($raport->status !== 'draft') {
                    continue;
                }

                $stat = $calculated[$santri->id] ?? ['sakit_hari' => 0, 'izin_hari' => 0, 'alpa_hari' => 0];

                $raport->update([
                    'sakit' => min(200, (int) $stat['sakit_hari']),
                    'izin' => min(200, (int) $stat['izin_hari']),
                    'tanpa_keterangan' => min(200, (int) $stat['alpa_hari']),
                    'updated_by' => $actorId,
                ]);
                $synced++;
            }
        });

        return $synced;
    }

    /**
     * Ekspor rekap absensi KBM dan jurnal pembelajaran ke file Excel (.xlsx).
     *
     * @param  array{santriRows: list<array<string, mixed>>, jurnalRows: list<array<string, mixed>>, aturan: array<string, mixed>, stats?: array<string, mixed>}  $recap
     */
    public function generateRecapWorkbook(?Kelas $kelas, Semester $semester, string $periodeLabel, array $recap, bool $isPengampuView = false): string
    {
        $base = tempnam(sys_get_temp_dir(), 'mafatih_kbm_');
        $path = $base.'.xlsx';
        @unlink($base);

        $isAllClasses = $kelas === null;

        $options = new XlsxWriterOptions;
        $options->setColumnWidth(6, 1);
        $options->setColumnWidth(14, 2);
        $options->setColumnWidth(28, 3);
        $options->setColumnWidth(14, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );

        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Rekap Absensi');

        if ($isPengampuView) {
            $writer->addRow(Row::fromValuesWithStyle([
                'No',
                'NIS',
                'Nama Santri',
                'Total Pertemuan',
                'Sakit (Pertemuan)',
                'Sakit Pending',
                'Izin (Pertemuan)',
                'Alpa (Pertemuan)',
            ], $headerStyle));

            $totalPertemuan = (int) ($recap['stats']['total_pertemuan'] ?? count($recap['jurnalRows']));

            foreach ($recap['santriRows'] as $row) {
                $writer->addRow(Row::fromValues([
                    (int) $row['no'],
                    (string) $row['nis'],
                    (string) $row['nama_lengkap'],
                    $totalPertemuan,
                    (int) ($row['sakit_pertemuan'] ?? 0),
                    (int) ($row['sakit_pending_pertemuan'] ?? 0),
                    (int) ($row['izin_pertemuan'] ?? 0),
                    (int) ($row['alpa_pertemuan'] ?? 0),
                ]));
            }
        } else {
            $headers = [
                'No',
                'NIS',
                'Nama Santri',
            ];
            if ($isAllClasses) {
                $headers[] = 'Kelas';
            }
            $headers = [
                ...$headers,
                'Raport Sakit (Hr)',
                'Sakit Pending (Hr)',
                'Raport Izin (Hr)',
                'Raport Alpa (Hr)',
            ];
            $writer->addRow(Row::fromValuesWithStyle($headers, $headerStyle));

            foreach ($recap['santriRows'] as $row) {
                $vals = [
                    (int) $row['no'],
                    (string) $row['nis'],
                    (string) $row['nama_lengkap'],
                ];
                if ($isAllClasses) {
                    $vals[] = (string) ($row['kelas_nama'] ?? '-');
                }
                $vals = [
                    ...$vals,
                    (int) $row['raport_sakit_hari'],
                    (int) ($row['sakit_pending_hari'] ?? 0),
                    (int) $row['raport_izin_hari'],
                    (int) $row['raport_alpa_hari'],
                ];
                $writer->addRow(Row::fromValues($vals));
            }
        }

        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Jurnal Pembelajaran');
        $jurnalHeaders = [
            'Tanggal',
            'Pertemuan',
            'Jam Ke',
            'JP',
        ];
        if ($isAllClasses) {
            $jurnalHeaders[] = 'Kelas';
        }
        $jurnalHeaders = [
            ...$jurnalHeaders,
            'Mata Pelajaran',
            'Pengajar',
            'Status',
            'Materi yang Telah Diajarkan',
            'Rencana Pertemuan Selanjutnya',
            'Hadir / Aktif',
        ];
        $writer->addRow(Row::fromValuesWithStyle($jurnalHeaders, $headerStyle));

        foreach ($recap['jurnalRows'] as $j) {
            $jVals = [
                (string) $j['tanggal'],
                (int) $j['pertemuan_ke'],
                "{$j['jam_ke_mulai']} - {$j['jam_ke_selesai']}",
                (int) $j['jumlah_jp'],
            ];
            if ($isAllClasses) {
                $jVals[] = (string) ($j['kelas_nama'] ?? '-');
            }
            $jVals = [
                ...$jVals,
                (string) $j['mapel_nama'],
                (string) $j['guru_nama'],
                (string) $j['status_label'],
                (string) $j['materi_diajarkan'],
                (string) ($j['rencana_pertemuan_berikutnya'] ?? '-'),
                "{$j['jumlah_hadir']} / {$j['total_santri_aktif']}",
            ];
            $writer->addRow(Row::fromValues($jVals));
        }

        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('Info Aturan');
        $writer->addRow(Row::fromValuesWithStyle(['Parameter', 'Nilai'], $headerStyle));
        $writer->addRow(Row::fromValues(['Kelas', $kelas?->nama_kelas ?? 'Semua Kelas']));
        $writer->addRow(Row::fromValues(['Semester', "{$semester->nama} ({$semester->tahunAjaran?->nama})"]));
        $writer->addRow(Row::fromValues(['Periode Rekap', $periodeLabel]));
        $writer->addRow(Row::fromValues(['Standar JP / Hari', (int) ($recap['aturan']['jp_per_hari'] ?? 6)]));
        $writer->addRow(Row::fromValues(['Ambang Tidak Masuk (JP/Hari)', (int) ($recap['aturan']['ambang_jp_tidak_masuk'] ?? 4)]));

        $writer->close();

        return $path;
    }

    /**
     * Susun opsi bulan akademik pada semester terpilih, termasuk bulan yang tercatat di jurnal.
     *
     * @return list<array{bulan: int, tahun: int, label: string}>
     */
    public function resolveMonthOptions(?Semester $semester, ?Kelas $kelas = null): array
    {
        if (! $semester) {
            return [];
        }

        $ta = $semester->tahunAjaran;
        $tahunMulai = (int) ($ta?->tahun_mulai ?? now()->year);
        $tahunSelesai = (int) ($ta?->tahun_selesai ?? ($tahunMulai + 1));

        $months = (int) $semester->kode_angka === 1
            ? [
                ['bulan' => 7, 'tahun' => $tahunMulai],
                ['bulan' => 8, 'tahun' => $tahunMulai],
                ['bulan' => 9, 'tahun' => $tahunMulai],
                ['bulan' => 10, 'tahun' => $tahunMulai],
                ['bulan' => 11, 'tahun' => $tahunMulai],
                ['bulan' => 12, 'tahun' => $tahunMulai],
            ]
            : [
                ['bulan' => 1, 'tahun' => $tahunSelesai],
                ['bulan' => 2, 'tahun' => $tahunSelesai],
                ['bulan' => 3, 'tahun' => $tahunSelesai],
                ['bulan' => 4, 'tahun' => $tahunSelesai],
                ['bulan' => 5, 'tahun' => $tahunSelesai],
                ['bulan' => 6, 'tahun' => $tahunSelesai],
            ];

        $recordedDates = KbmJurnalPertemuan::query()
            ->where('semester_id', $semester->id)
            ->when($kelas !== null, fn ($q) => $q->where('kelas_id', $kelas->id))
            ->pluck('tanggal');

        foreach ($recordedDates as $tgl) {
            $dt = Carbon::parse($tgl);
            $exists = collect($months)->contains(fn (array $m) => $m['bulan'] === (int) $dt->month && $m['tahun'] === (int) $dt->year);
            if (! $exists) {
                $months[] = ['bulan' => (int) $dt->month, 'tahun' => (int) $dt->year];
            }
        }

        return collect($months)
            ->sortBy(fn (array $m) => sprintf('%04d-%02d', $m['tahun'], $m['bulan']))
            ->values()
            ->map(fn (array $m) => [
                'bulan' => $m['bulan'],
                'tahun' => $m['tahun'],
                'label' => Carbon::create($m['tahun'], $m['bulan'], 1)->translatedFormat('F Y'),
            ])
            ->all();
    }

    /**
     * @param  list<int>  $keepSickSantriIds
     */
    private function cleanupOrphanPendingHealthTickets(int $jurnalId, array $keepSickSantriIds): void
    {
        $orphanQuery = KesehatanPerawatan::query()
            ->where('kbm_jurnal_pertemuan_id', $jurnalId)
            ->where('sumber', 'laporan_kelas')
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Pending->value);

        if ($keepSickSantriIds !== []) {
            $orphanQuery->whereNotIn('santri_id', $keepSickSantriIds);
        }

        $orphans = $orphanQuery->get();
        foreach ($orphans as $ticket) {
            if (! $ticket->kbmKetidakhadirans()->exists()) {
                $ticket->delete();
            }
        }
    }
}
