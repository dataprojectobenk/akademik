<?php

namespace App\Services\Pesantren;

use App\Enums\Kesehatan\StatusPerawatanKesehatan;
use App\Enums\Pesantren\JenisPerizinan;
use App\Enums\Pesantren\StatusAbsensiHarian;
use App\Enums\Pesantren\StatusPerizinan;
use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\KesehatanPerawatan;
use App\Models\PesantrenAbsensiKegiatan;
use App\Models\PesantrenAbsensiKetidakhadiran;
use App\Models\PesantrenAbsensiSesi;
use App\Models\PesantrenPerizinan;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class AbsensiHarianService
{
    /**
     * Deteksi kondisi sakit (UKS approved) dan izin keluar/pulang aktif per santri pada tanggal tertentu.
     *
     * @return array{
     *     health_by_santri: array<int, array<string, mixed>>,
     *     izin_by_santri: array<int, array<string, mixed>>
     * }
     */
    public function resolveAutoFlagsForKelas(Kelas $kelas, string $tanggal): array
    {
        $santriIds = KelasSantri::query()
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->pluck('santri_id')
            ->all();

        if ($santriIds === []) {
            return [
                'health_by_santri' => [],
                'izin_by_santri' => [],
            ];
        }

        $healthRecords = KesehatanPerawatan::query()
            ->whereIn('santri_id', $santriIds)
            ->approvedAktifPadaTanggal($tanggal)
            ->orderByDesc('id')
            ->get();

        $healthBySantri = [];
        foreach ($healthRecords as $rec) {
            if (isset($healthBySantri[$rec->santri_id])) {
                continue;
            }
            $statusEnum = $rec->status_perawatan instanceof StatusPerawatanKesehatan
                ? $rec->status_perawatan
                : StatusPerawatanKesehatan::tryFrom((string) $rec->status_perawatan);

            $label = $statusEnum?->label() ?? 'Dirawat UKS';
            $healthBySantri[$rec->santri_id] = [
                'sumber' => 'kesehatan',
                'default_status' => StatusAbsensiHarian::Sakit->value,
                'label' => $label,
                'keterangan' => trim((string) ($rec->keluhan_awal ?? '')) ?: $label,
            ];
        }

        $izinRecords = PesantrenPerizinan::query()
            ->whereIn('santri_id', $santriIds)
            ->belumKembaliPadaTanggal($tanggal)
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusPerizinan::Keluar->value])
            ->orderByDesc('id')
            ->get();

        $izinBySantri = [];
        foreach ($izinRecords as $izin) {
            if (isset($izinBySantri[$izin->santri_id])) {
                continue;
            }
            $jenisEnum = $izin->jenis_izin instanceof JenisPerizinan
                ? $izin->jenis_izin
                : JenisPerizinan::tryFrom((string) $izin->jenis_izin);

            $isOverdue = $izin->isOverduePadaTanggal($tanggal);
            $label = $isOverdue
                ? 'Belum Kembali (Lewat Estimasi)'
                : ($jenisEnum?->label() ?? 'Sedang Izin');

            $izinBySantri[$izin->santri_id] = [
                'sumber' => 'perizinan',
                'default_status' => StatusAbsensiHarian::Izin->value,
                'label' => $label,
                'keterangan' => trim((string) $izin->keperluan) ?: $label,
            ];
        }

        return [
            'health_by_santri' => $healthBySantri,
            'izin_by_santri' => $izinBySantri,
        ];
    }

    /**
     * Simpan atau perbarui absensi kegiatan harian metode Negative Attendance secara idempoten.
     *
     * @param  array<int, array{santri_id: int, status: string, keterangan?: ?string, sumber_otomatis?: ?string}>  $exceptions
     */
    public function recordSesi(
        Kelas $kelas,
        Semester $semester,
        PesantrenAbsensiKegiatan $kegiatan,
        string $tanggal,
        array $exceptions,
        ?string $catatan,
        int $actorId,
    ): PesantrenAbsensiSesi {
        $activeSantriIds = KelasSantri::query()
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->whereHas('santri')
            ->pluck('santri_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $activeLookup = array_flip($activeSantriIds);
        $cleanExceptions = [];
        $tidakHadirCount = 0;
        $terlambatCount = 0;

        foreach ($exceptions as $item) {
            $santriId = (int) ($item['santri_id'] ?? 0);
            if ($santriId <= 0 || ! isset($activeLookup[$santriId])) {
                continue;
            }

            $statusEnum = StatusAbsensiHarian::tryFrom((string) ($item['status'] ?? ''));
            if (! $statusEnum) {
                continue;
            }

            if ($statusEnum === StatusAbsensiHarian::Terlambat) {
                $terlambatCount++;
            }
            if ($statusEnum->isKetidakhadiran()) {
                $tidakHadirCount++;
            }

            $cleanExceptions[$santriId] = [
                'santri_id' => $santriId,
                'status' => $statusEnum->value,
                'keterangan' => trim((string) ($item['keterangan'] ?? '')) ?: null,
                'sumber_otomatis' => trim((string) ($item['sumber_otomatis'] ?? '')) ?: 'manual',
            ];
        }

        $totalAktif = count($activeSantriIds);
        $hadirCount = max(0, $totalAktif - $tidakHadirCount);

        return DB::transaction(function () use (
            $kelas,
            $semester,
            $kegiatan,
            $tanggal,
            $totalAktif,
            $hadirCount,
            $tidakHadirCount,
            $terlambatCount,
            $catatan,
            $cleanExceptions,
            $actorId
        ): PesantrenAbsensiSesi {
            $existing = PesantrenAbsensiSesi::query()
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $kelas->id)
                ->where('kegiatan_id', $kegiatan->id)
                ->whereDate('tanggal', $tanggal)
                ->first();

            if ($existing) {
                $existing->update([
                    'total_santri_aktif' => $totalAktif,
                    'jumlah_hadir' => $hadirCount,
                    'jumlah_tidak_hadir' => $tidakHadirCount,
                    'jumlah_terlambat' => $terlambatCount,
                    'catatan' => trim((string) $catatan) ?: null,
                    'updated_by' => $actorId,
                ]);
                $sesi = $existing;
            } else {
                $sesi = PesantrenAbsensiSesi::query()->create([
                    'semester_id' => $semester->id,
                    'kelas_id' => $kelas->id,
                    'kegiatan_id' => $kegiatan->id,
                    'tanggal' => $tanggal,
                    'total_santri_aktif' => $totalAktif,
                    'jumlah_hadir' => $hadirCount,
                    'jumlah_tidak_hadir' => $tidakHadirCount,
                    'jumlah_terlambat' => $terlambatCount,
                    'catatan' => trim((string) $catatan) ?: null,
                    'dicatat_oleh' => $actorId,
                    'updated_by' => $actorId,
                ]);
            }

            PesantrenAbsensiKetidakhadiran::query()
                ->where('pesantren_absensi_sesi_id', $sesi->id)
                ->delete();

            foreach ($cleanExceptions as $ex) {
                PesantrenAbsensiKetidakhadiran::query()->create([
                    'pesantren_absensi_sesi_id' => $sesi->id,
                    'santri_id' => $ex['santri_id'],
                    'status' => $ex['status'],
                    'keterangan' => $ex['keterangan'],
                    'sumber_otomatis' => $ex['sumber_otomatis'],
                    'updated_by' => $actorId,
                ]);
            }

            return $sesi->fresh(['ketidakhadirans', 'kegiatan']);
        });
    }

    /**
     * Susun rekap absensi harian bulanan atau satu semester per santri dan riwayat sesi.
     *
     * @return array{
     *     santriRows: list<array<string, mixed>>,
     *     sesiHistory: list<array<string, mixed>>,
     *     stats: array<string, int|float>
     * }
     */
    public function buildRecap(
        Kelas $kelas,
        Semester $semester,
        string $mode = 'bulanan',
        ?int $bulan = null,
        ?int $tahun = null,
        ?int $kegiatanId = null,
    ): array {
        $roster = KelasSantri::query()
            ->with('santri:id,nis,nama_lengkap,jenis_kelamin')
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->whereHas('santri')
            ->get()
            ->sortBy(fn (KelasSantri $ks) => [
                $ks->no_urut ?? 9999,
                mb_strtolower((string) $ks->santri?->nama_lengkap),
            ])
            ->values();

        $sesis = PesantrenAbsensiSesi::query()
            ->with([
                'kegiatan:id,kode,nama,kategori',
                'pencatat:id,nama_lengkap',
                'ketidakhadirans.santri:id,nama_lengkap',
            ])
            ->where('semester_id', $semester->id)
            ->where('kelas_id', $kelas->id)
            ->when($kegiatanId !== null, fn ($q) => $q->where('kegiatan_id', $kegiatanId))
            ->when($mode === 'bulanan' && $bulan && $tahun, fn ($q) => $q->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $totalSesi = $sesis->count();
        $countsBySantri = [];

        foreach ($sesis as $sesi) {
            foreach ($sesi->ketidakhadirans as $kh) {
                $sid = (int) $kh->santri_id;
                $countsBySantri[$sid] ??= ['sakit' => 0, 'izin' => 0, 'alpa' => 0, 'terlambat' => 0];
                $statusVal = $kh->status instanceof StatusAbsensiHarian ? $kh->status->value : (string) $kh->status;
                if (isset($countsBySantri[$sid][$statusVal])) {
                    $countsBySantri[$sid][$statusVal]++;
                }
            }
        }

        $santriRows = [];
        $sumPersen = 0.0;
        $counted = 0;

        foreach ($roster as $idx => $ks) {
            $santri = $ks->santri;
            $stat = $countsBySantri[$santri->id] ?? ['sakit' => 0, 'izin' => 0, 'alpa' => 0, 'terlambat' => 0];
            $tidakHadir = $stat['sakit'] + $stat['izin'] + $stat['alpa'];
            $hadir = max(0, $totalSesi - $tidakHadir);
            $persenHadir = $totalSesi > 0 ? round(($hadir / $totalSesi) * 100, 1) : null;

            if ($persenHadir !== null) {
                $sumPersen += $persenHadir;
                $counted++;
            }

            $santriRows[] = [
                'no' => $idx + 1,
                'santri_id' => $santri->id,
                'nis' => $santri->nis,
                'nama_lengkap' => $santri->nama_lengkap,
                'total_sesi' => $totalSesi,
                'hadir' => $hadir,
                'sakit' => $stat['sakit'],
                'izin' => $stat['izin'],
                'alpa' => $stat['alpa'],
                'terlambat' => $stat['terlambat'],
                'persen_hadir' => $persenHadir,
            ];
        }

        $sesiHistory = $sesis->map(fn (PesantrenAbsensiSesi $s): array => [
            'id' => $s->id,
            'tanggal' => $s->tanggal->format('Y-m-d'),
            'kegiatan_id' => $s->kegiatan_id,
            'kegiatan_nama' => $s->kegiatan?->nama ?? '-',
            'total_santri_aktif' => $s->total_santri_aktif,
            'jumlah_hadir' => $s->jumlah_hadir,
            'jumlah_tidak_hadir' => $s->jumlah_tidak_hadir,
            'jumlah_terlambat' => $s->jumlah_terlambat,
            'catatan' => $s->catatan,
            'pencatat_nama' => $s->pencatat?->nama_lengkap ?? '-',
        ])->values()->all();

        return [
            'santriRows' => $santriRows,
            'sesiHistory' => $sesiHistory,
            'stats' => [
                'total_sesi' => $totalSesi,
                'total_santri' => count($santriRows),
                'rata_persen_hadir' => $counted > 0 ? round($sumPersen / $counted, 1) : 0.0,
            ],
        ];
    }

    /**
     * Ekspor rekap absensi harian dan riwayat sesi ke Excel (.xlsx) via OpenSpout.
     *
     * @param  array{santriRows: list<array<string, mixed>>, sesiHistory: list<array<string, mixed>>}  $recap
     */
    public function generateRecapWorkbook(Kelas $kelas, Semester $semester, string $periodeLabel, array $recap): string
    {
        $base = tempnam(sys_get_temp_dir(), 'mafatih_absensi_harian_');
        $path = $base.'.xlsx';
        @unlink($base);

        $options = new XlsxWriterOptions;
        $options->setColumnWidth(6, 1);
        $options->setColumnWidth(14, 2);
        $options->setColumnWidth(28, 3);
        $options->setColumnWidth(14, 4, 5, 6, 7, 8, 9);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );

        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Rekap Absensi Harian');
        $writer->addRow(Row::fromValuesWithStyle([
            'No',
            'NIS',
            'Nama Santri',
            'Total Sesi',
            'Hadir',
            'Sakit',
            'Izin',
            'Alpa',
            'Terlambat',
            '% Hadir',
        ], $headerStyle));

        foreach ($recap['santriRows'] as $r) {
            $writer->addRow(Row::fromValues([
                (int) $r['no'],
                (string) $r['nis'],
                (string) $r['nama_lengkap'],
                (int) $r['total_sesi'],
                (int) $r['hadir'],
                (int) $r['sakit'],
                (int) $r['izin'],
                (int) $r['alpa'],
                (int) $r['terlambat'],
                $r['persen_hadir'] !== null ? "{$r['persen_hadir']}%" : '-',
            ]));
        }

        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Riwayat Sesi Kegiatan');
        $writer->addRow(Row::fromValuesWithStyle([
            'Tanggal',
            'Kegiatan',
            'Hadir / Aktif',
            'Tidak Hadir',
            'Terlambat',
            'Pencatat',
            'Catatan',
        ], $headerStyle));

        foreach ($recap['sesiHistory'] as $s) {
            $writer->addRow(Row::fromValues([
                (string) $s['tanggal'],
                (string) $s['kegiatan_nama'],
                "{$s['jumlah_hadir']} / {$s['total_santri_aktif']}",
                (int) $s['jumlah_tidak_hadir'],
                (int) $s['jumlah_terlambat'],
                (string) $s['pencatat_nama'],
                (string) ($s['catatan'] ?? '-'),
            ]));
        }

        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('Info');
        $writer->addRow(Row::fromValuesWithStyle(['Parameter', 'Nilai'], $headerStyle));
        $writer->addRow(Row::fromValues(['Kelas', $kelas->nama_kelas]));
        $writer->addRow(Row::fromValues(['Semester', "{$semester->nama} ({$semester->tahunAjaran?->nama})"]));
        $writer->addRow(Row::fromValues(['Periode', $periodeLabel]));

        $writer->close();

        return $path;
    }
}
