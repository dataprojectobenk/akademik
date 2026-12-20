<?php

namespace App\Services\Tahfidz;

use App\Enums\Tahfidz\StatusAbsensiHalaqah;
use App\Models\Semester;
use App\Models\TahfidzAbsensiKetidakhadiran;
use App\Models\TahfidzAbsensiSesi;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzPengaturan;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportKehadiran;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TahfidzAbsensiService
{
    public function __construct(
        private readonly TahfidzWorkspaceService $workspace,
    ) {}

    /**
     * Simpan satu sesi absensi harian halaqah dengan metode Negative Attendance.
     * Hanya santri yang tidak hadir/terlambat yang disimpan ke tabel pengecualian.
     *
     * @param  array<int, array{santri_id: int, status: string, keterangan?: ?string}>  $exceptions
     */
    public function recordSession(
        TahfidzHalaqah $halaqah,
        Semester $semester,
        string $tanggal,
        string $waktuSesi,
        array $exceptions,
        ?string $catatanSesi,
        int $actorId,
        ?TahfidzPengaturan $pengaturan = null,
    ): TahfidzAbsensiSesi {
        $pengaturan ??= $this->workspace->resolvePengaturan();
        $terlambatDihitungHadir = (bool) $pengaturan->terlambat_dihitung_hadir;

        $activeSantriIds = TahfidzHalaqahSantri::query()
            ->where('halaqah_id', $halaqah->id)
            ->where('is_active', true)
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

            $statusEnum = StatusAbsensiHalaqah::tryFrom((string) ($item['status'] ?? ''));
            if (! $statusEnum) {
                continue;
            }

            if ($statusEnum === StatusAbsensiHalaqah::Terlambat) {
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

        $sesi = DB::transaction(function () use (
            $halaqah,
            $semester,
            $tanggal,
            $waktuSesi,
            $totalAktif,
            $jumlahTidakHadir,
            $jumlahTerlambat,
            $jumlahHadir,
            $catatanSesi,
            $actorId,
            $cleanExceptions
        ): TahfidzAbsensiSesi {
            $sesi = TahfidzAbsensiSesi::query()->updateOrCreate(
                [
                    'halaqah_id' => $halaqah->id,
                    'tanggal' => $tanggal,
                    'waktu_sesi' => $waktuSesi,
                ],
                [
                    'semester_id' => $semester->id,
                    'total_santri_aktif' => $totalAktif,
                    'jumlah_tidak_hadir' => $jumlahTidakHadir,
                    'jumlah_terlambat' => $jumlahTerlambat,
                    'jumlah_hadir' => $jumlahHadir,
                    'catatan_sesi' => trim((string) $catatanSesi) ?: null,
                    'dicatat_oleh' => $actorId,
                ]
            );

            $sesi->ketidakhadirans()->delete();

            if ($cleanExceptions !== []) {
                foreach ($cleanExceptions as $row) {
                    TahfidzAbsensiKetidakhadiran::query()->create([
                        'tahfidz_absensi_sesi_id' => $sesi->id,
                        'santri_id' => $row['santri_id'],
                        'status' => $row['status'],
                        'keterangan' => $row['keterangan'],
                        'updated_by' => $actorId,
                    ]);
                }
            }

            return $sesi->fresh(['ketidakhadirans']);
        });

        // Otomatis perbarui rekap kehadiran bulanan di tahfidz_raport_kehadirans (tanpa menimpa impor Excel)
        $parsedDate = Carbon::parse($tanggal);
        $this->syncMonthToRaport(
            $halaqah,
            $semester,
            (int) $parsedDate->month,
            (int) $parsedDate->year,
            $actorId,
            $pengaturan,
            respectImportExcel: true,
        );

        return $sesi;
    }

    /**
     * Susun rekap absensi bulanan per halaqah dan per santri (gabungan Negative Attendance + Impor Excel).
     *
     * @param  Collection<int, TahfidzHalaqah>  $halaqahs
     * @return array{
     *     halaqahSummaries: list<array<string, mixed>>,
     *     santriRows: list<array<string, mixed>>,
     *     stats: array<string, int|float>
     * }
     */
    public function buildMonthlyRecap(
        Collection $halaqahs,
        Semester $semester,
        int $bulan,
        int $tahun,
        ?TahfidzPengaturan $pengaturan = null,
    ): array {
        $pengaturan ??= $this->workspace->resolvePengaturan();
        $terlambatDihitungHadir = (bool) $pengaturan->terlambat_dihitung_hadir;
        $halaqahIds = $halaqahs->pluck('id')->all();

        if ($halaqahIds === []) {
            return [
                'halaqahSummaries' => [],
                'santriRows' => [],
                'stats' => [
                    'total_halaqah' => 0,
                    'total_sesi' => 0,
                    'total_santri' => 0,
                    'rata_persen_hadir' => 0.0,
                    'total_impor' => 0,
                ],
            ];
        }

        $membersByHalaqah = TahfidzHalaqahSantri::query()
            ->with([
                'santri.kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas'),
            ])
            ->whereIn('halaqah_id', $halaqahIds)
            ->where('is_active', true)
            ->whereHas('santri')
            ->get()
            ->sortBy(fn (TahfidzHalaqahSantri $hs) => $hs->santri->nama_lengkap)
            ->groupBy('halaqah_id');

        $sesisByHalaqah = TahfidzAbsensiSesi::query()
            ->with('ketidakhadirans')
            ->where('semester_id', $semester->id)
            ->whereIn('halaqah_id', $halaqahIds)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->orderByDesc('tanggal')
            ->get()
            ->groupBy('halaqah_id');

        $allSantriIds = $membersByHalaqah->flatten(1)->pluck('santri_id')->unique()->values()->all();

        $savedKehadiranBySantri = TahfidzRaport::query()
            ->with(['kehadirans' => fn ($q) => $q->where('tahun', $tahun)->where('bulan', $bulan)])
            ->where('semester_id', $semester->id)
            ->whereIn('santri_id', $allSantriIds === [] ? [0] : $allSantriIds)
            ->get()
            ->mapWithKeys(fn (TahfidzRaport $r) => [$r->santri_id => $r->kehadirans->first()]);

        $halaqahSummaries = [];
        $santriRows = [];
        $rowNo = 1;
        $sumPersen = 0.0;
        $countedPersen = 0;
        $totalImpor = 0;
        $totalSesiAll = 0;

        foreach ($halaqahs as $hq) {
            $hqMembers = $membersByHalaqah->get($hq->id, collect());
            $hqSesis = $sesisByHalaqah->get($hq->id, collect());
            $sesiCount = $hqSesis->count();
            $totalSesiAll += $sesiCount;

            $sesiBreakdown = $hqSesis->groupBy('waktu_sesi')->map->count()->all();

            // Peta ketidakhadiran harian per santri di halaqah ini
            $dailyStats = [];
            foreach ($hqSesis as $sesi) {
                foreach ($sesi->ketidakhadirans as $kh) {
                    $sid = (int) $kh->santri_id;
                    $dailyStats[$sid] ??= ['sakit' => 0, 'izin' => 0, 'alpa' => 0, 'terlambat' => 0];
                    $statusVal = $kh->status instanceof StatusAbsensiHalaqah ? $kh->status->value : (string) $kh->status;
                    if (isset($dailyStats[$sid][$statusVal])) {
                        $dailyStats[$sid][$statusVal]++;
                    }
                }
            }

            $hqPersenSum = 0.0;
            $hqPersenCnt = 0;
            $hqImporCnt = 0;

            foreach ($hqMembers as $hs) {
                $santri = $hs->santri;
                $saved = $savedKehadiranBySantri->get($santri->id);
                $dStat = $dailyStats[$santri->id] ?? ['sakit' => 0, 'izin' => 0, 'alpa' => 0, 'terlambat' => 0];

                $useImported = $saved && $saved->sumber_data === 'import_excel' && $saved->total_sesi !== null;

                if ($useImported) {
                    $totalSesiSantri = (int) $saved->total_sesi;
                    $sakit = (int) ($saved->jumlah_sakit ?? 0);
                    $izin = (int) ($saved->jumlah_izin ?? 0);
                    $alpa = (int) ($saved->jumlah_alpa ?? 0);
                    $terlambat = (int) ($saved->jumlah_terlambat ?? 0);
                    $hadir = $saved->jumlah_hadir !== null
                        ? (int) $saved->jumlah_hadir
                        : max(0, $totalSesiSantri - ($sakit + $izin + $alpa + ($terlambatDihitungHadir ? 0 : $terlambat)));
                    $sumberData = 'import_excel';
                    $hqImporCnt++;
                    $totalImpor++;
                } elseif ($sesiCount > 0) {
                    $totalSesiSantri = $sesiCount;
                    $sakit = $dStat['sakit'];
                    $izin = $dStat['izin'];
                    $alpa = $dStat['alpa'];
                    $terlambat = $dStat['terlambat'];
                    $tidakHadir = $sakit + $izin + $alpa + ($terlambatDihitungHadir ? 0 : $terlambat);
                    $hadir = max(0, $totalSesiSantri - $tidakHadir);
                    $sumberData = 'negative_attendance';
                } else {
                    $totalSesiSantri = (int) ($saved?->total_sesi ?? 0);
                    $sakit = (int) ($saved?->jumlah_sakit ?? 0);
                    $izin = (int) ($saved?->jumlah_izin ?? 0);
                    $alpa = (int) ($saved?->jumlah_alpa ?? 0);
                    $terlambat = (int) ($saved?->jumlah_terlambat ?? 0);
                    $hadir = (int) ($saved?->jumlah_hadir ?? 0);
                    $sumberData = $saved?->sumber_data ?? 'belum_ada';
                }

                $persen = $totalSesiSantri > 0
                    ? round(($hadir / $totalSesiSantri) * 100, 1)
                    : null;

                $rekomendasiPredikat = $persen !== null
                    ? $pengaturan->tentukanPredikatKehadiran($persen, $alpa)->value
                    : null;

                $predikatTersimpan = $saved?->predikat?->value;

                if ($persen !== null) {
                    $hqPersenSum += $persen;
                    $hqPersenCnt++;
                    $sumPersen += $persen;
                    $countedPersen++;
                }

                $kelasLabel = $santri->kelasSantris->first()?->kelas?->nama_kelas
                    ?? ($santri->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-');

                $santriRows[] = [
                    'no' => $rowNo++,
                    'santri_id' => $santri->id,
                    'nis' => $santri->nis,
                    'nama_lengkap' => $santri->nama_lengkap,
                    'kelas_label' => $kelasLabel,
                    'halaqah_id' => $hq->id,
                    'halaqah_nama' => $hq->nama_halaqah,
                    'mustawa_romawi' => $hq->mustawa?->angka_romawi ?? '-',
                    'total_sesi' => $totalSesiSantri,
                    'hadir' => $hadir,
                    'sakit' => $sakit,
                    'izin' => $izin,
                    'alpa' => $alpa,
                    'terlambat' => $terlambat,
                    'persen_hadir' => $persen,
                    'rekomendasi_predikat' => $rekomendasiPredikat,
                    'predikat_raport' => $predikatTersimpan,
                    'sumber_data' => $sumberData,
                    'catatan' => $saved?->catatan,
                ];
            }

            $halaqahSummaries[] = [
                'halaqah_id' => $hq->id,
                'nama_halaqah' => $hq->nama_halaqah,
                'jenis_kelamin' => $hq->jenis_kelamin,
                'gender_label' => $hq->jenis_kelamin === 'P' ? 'Banat' : 'Banin',
                'mustawa_nama' => $hq->mustawa?->nama ?? '-',
                'mustawa_romawi' => $hq->mustawa?->angka_romawi ?? '-',
                'muhaffizh_nama' => $hq->muhaffizh?->nama_lengkap ?? '-',
                'total_anggota' => $hqMembers->count(),
                'sesi_tercatat' => $sesiCount,
                'sesi_breakdown' => $sesiBreakdown,
                'terakhir_diisi' => $hqSesis->first()?->tanggal?->format('Y-m-d'),
                'impor_excel_count' => $hqImporCnt,
                'rata_persen_hadir' => $hqPersenCnt > 0 ? round($hqPersenSum / $hqPersenCnt, 1) : null,
            ];
        }

        return [
            'halaqahSummaries' => $halaqahSummaries,
            'santriRows' => $santriRows,
            'stats' => [
                'total_halaqah' => $halaqahs->count(),
                'total_sesi' => $totalSesiAll,
                'total_santri' => count($santriRows),
                'rata_persen_hadir' => $countedPersen > 0 ? round($sumPersen / $countedPersen, 1) : 0.0,
                'total_impor' => $totalImpor,
            ],
        ];
    }

    /**
     * Sinkronkan hasil agregasi bulanan Negative Attendance ke tabel tahfidz_raport_kehadirans.
     */
    public function syncMonthToRaport(
        TahfidzHalaqah $halaqah,
        Semester $semester,
        int $bulan,
        int $tahun,
        int $actorId,
        ?TahfidzPengaturan $pengaturan = null,
        bool $respectImportExcel = false,
    ): int {
        $pengaturan ??= $this->workspace->resolvePengaturan();
        $terlambatDihitungHadir = (bool) $pengaturan->terlambat_dihitung_hadir;

        $sesis = TahfidzAbsensiSesi::query()
            ->with('ketidakhadirans')
            ->where('semester_id', $semester->id)
            ->where('halaqah_id', $halaqah->id)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->get();

        $totalSesi = $sesis->count();
        if ($totalSesi <= 0) {
            return 0;
        }

        $dailyStats = [];
        foreach ($sesis as $sesi) {
            foreach ($sesi->ketidakhadirans as $kh) {
                $sid = (int) $kh->santri_id;
                $dailyStats[$sid] ??= ['sakit' => 0, 'izin' => 0, 'alpa' => 0, 'terlambat' => 0];
                $statusVal = $kh->status instanceof StatusAbsensiHalaqah ? $kh->status->value : (string) $kh->status;
                if (isset($dailyStats[$sid][$statusVal])) {
                    $dailyStats[$sid][$statusVal]++;
                }
            }
        }

        $synced = 0;

        DB::transaction(function () use (
            $halaqah,
            $semester,
            $bulan,
            $tahun,
            $actorId,
            $pengaturan,
            $terlambatDihitungHadir,
            $totalSesi,
            $dailyStats,
            $respectImportExcel,
            &$synced
        ): void {
            $roster = $this->workspace->ensureHalaqahRosterWithRaports($halaqah, $semester, $actorId);
            $existingByRaportId = TahfidzRaportKehadiran::query()
                ->whereIn('tahfidz_raport_id', $roster->pluck('raport.id')->all() ?: [0])
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->get()
                ->keyBy('tahfidz_raport_id');

            foreach ($roster as $item) {
                $santri = $item['santri'];
                $raport = $item['raport'];
                if ($this->workspace->isRaportLocked($raport)) {
                    continue;
                }
                $existing = $existingByRaportId->get($raport->id);
                if ($respectImportExcel && $existing && $existing->sumber_data === 'import_excel') {
                    continue;
                }
                $stat = $dailyStats[$santri->id] ?? ['sakit' => 0, 'izin' => 0, 'alpa' => 0, 'terlambat' => 0];

                $tidakHadir = $stat['sakit'] + $stat['izin'] + $stat['alpa'] + ($terlambatDihitungHadir ? 0 : $stat['terlambat']);
                $hadir = max(0, $totalSesi - $tidakHadir);
                $persen = ($hadir / $totalSesi) * 100;
                $rekomendasi = $pengaturan->tentukanPredikatKehadiran($persen, $stat['alpa'])->value;

                TahfidzRaportKehadiran::query()->updateOrCreate(
                    [
                        'tahfidz_raport_id' => $raport->id,
                        'tahun' => $tahun,
                        'bulan' => $bulan,
                    ],
                    [
                        'total_sesi' => $totalSesi,
                        'jumlah_hadir' => $hadir,
                        'jumlah_sakit' => $stat['sakit'],
                        'jumlah_izin' => $stat['izin'],
                        'jumlah_alpa' => $stat['alpa'],
                        'jumlah_terlambat' => $stat['terlambat'],
                        'sumber_data' => 'negative_attendance',
                        'predikat' => $rekomendasi,
                        'updated_by' => $actorId,
                    ]
                );
                $synced++;
            }
        });

        return $synced;
    }
}
