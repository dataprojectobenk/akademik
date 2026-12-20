<?php

namespace App\Services\Tahfidz;

use App\Enums\Tahfidz\PredikatKehadiranHalaqah;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzPengaturan;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportKehadiran;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class TahfidzAbsensiImportService
{
    public function __construct(
        private readonly TahfidzWorkspaceService $workspace,
    ) {}

    /**
     * Hasilkan file template Excel untuk impor rekap kehadiran bulanan santri oleh Admin.
     *
     * @param  Collection<int, TahfidzHalaqah>  $halaqahs
     */
    public function generateTemplateXlsx(
        Collection $halaqahs,
        Semester $semester,
        int $bulan,
        int $tahun,
        ?TahfidzPengaturan $pengaturan = null,
    ): string {
        $pengaturan ??= $this->workspace->resolvePengaturan();
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'template_rekap_kehadiran_tahfidz_'.uniqid().'.xlsx';

        $options = new XlsxWriterOptions;
        $options->setColumnWidth(16, 1, 4, 5, 6, 7, 8, 9, 10, 11, 12);
        $options->setColumnWidth(28, 2, 3, 13);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );

        $writer->getCurrentSheet()->setName('REKAP KEHADIRAN');
        $writer->addRow(Row::fromValuesWithStyle([
            'NIS',
            'Nama Santri',
            'Halaqah',
            'Bulan',
            'Tahun',
            'Total Sesi',
            'Hadir',
            'Sakit',
            'Izin',
            'Alpa',
            'Terlambat',
            'Predikat (A/B/C/D)',
            'Catatan',
        ], $headerStyle));

        $halaqahIds = $halaqahs->pluck('id')->all();
        $members = $halaqahIds === []
            ? collect()
            : TahfidzHalaqahSantri::query()
                ->with(['santri:id,nis,nama_lengkap', 'halaqah:id,nama_halaqah'])
                ->whereIn('halaqah_id', $halaqahIds)
                ->where('is_active', true)
                ->whereHas('santri')
                ->get()
                ->sortBy(fn (TahfidzHalaqahSantri $hs) => ($hs->halaqah?->nama_halaqah ?? '').'|'.$hs->santri->nama_lengkap);

        if ($members->isEmpty()) {
            $writer->addRow(Row::fromValues([
                '220001',
                'Contoh Santri',
                'Halaqah Mustawa II Banin',
                $bulan,
                $tahun,
                40,
                38,
                1,
                1,
                0,
                1,
                'A',
                'Rekap manual lapangan',
            ]));
        } else {
            foreach ($members as $hs) {
                $writer->addRow(Row::fromValues([
                    (string) $hs->santri->nis,
                    (string) $hs->santri->nama_lengkap,
                    (string) ($hs->halaqah?->nama_halaqah ?? '-'),
                    $bulan,
                    $tahun,
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                ]));
            }
        }

        $ambang = $pengaturan->resolvedAmbangPredikat();
        $panduanSheet = $writer->addNewSheetAndMakeItCurrent();
        $panduanSheet->setName('PANDUAN');
        $writer->addRow(Row::fromValuesWithStyle(['Kolom / Aturan', 'Keterangan'], $headerStyle));
        $writer->addRow(Row::fromValues(['NIS', 'Wajib diisi sesuai master santri. Digunakan sebagai kunci pencocokan utama.']));
        $writer->addRow(Row::fromValues(['Bulan & Tahun', "Angka bulan 1–12 (contoh: {$bulan}) dan tahun 4 digit (contoh: {$tahun})."]));
        $writer->addRow(Row::fromValues(['Total Sesi & Hadir/S/I/A/T', 'Isi angka >= 0. Jika Hadir dikosongkan, sistem menghitung otomatis Total Sesi - (Sakit+Izin+Alpa).']));
        $writer->addRow(Row::fromValues([
            'Predikat (A/B/C/D)',
            sprintf(
                'Opsional. Jika dikosongkan dan Total Sesi > 0, sistem menentukan otomatis (A >= %d%% & Alpa <= %s, B >= %d%% & Alpa <= %s, C >= %d%%).',
                $ambang['A']['min_persen'],
                $ambang['A']['max_alpa'] ?? '-',
                $ambang['B']['min_persen'],
                $ambang['B']['max_alpa'] ?? '-',
                $ambang['C']['min_persen'],
            ),
        ]));
        $writer->addRow(Row::fromValues(['Periode Aktif', "{$semester->nama} ({$semester->tahunAjaran?->nama})"]));

        $writer->close();

        return $path;
    }

    /**
     * Baca file Excel/CSV lalu hasilkan preview validasi baris sebelum disimpan ke database.
     *
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     summary: array{total: int, valid: int, invalid: int}
     * }
     */
    public function preview(
        UploadedFile $file,
        Semester $semester,
        int $defaultBulan,
        int $defaultTahun,
        ?TahfidzPengaturan $pengaturan = null,
    ): array {
        $pengaturan ??= $this->workspace->resolvePengaturan();
        $rawRows = $this->readSpreadsheetRows($file);

        if ($rawRows === []) {
            return [
                'rows' => [],
                'summary' => ['total' => 0, 'valid' => 0, 'invalid' => 0],
            ];
        }

        $headers = array_map(fn ($v) => strtolower(trim((string) $v)), $rawRows[0]);
        $colIdx = [
            'nis' => $this->findColumnIndex($headers, ['nis']),
            'nama' => $this->findColumnIndex($headers, ['nama santri', 'nama', 'nama_lengkap']),
            'bulan' => $this->findColumnIndex($headers, ['bulan']),
            'tahun' => $this->findColumnIndex($headers, ['tahun']),
            'total_sesi' => $this->findColumnIndex($headers, ['total sesi', 'total_sesi', 'sesi']),
            'hadir' => $this->findColumnIndex($headers, ['hadir', 'jumlah_hadir']),
            'sakit' => $this->findColumnIndex($headers, ['sakit', 'jumlah_sakit', 's']),
            'izin' => $this->findColumnIndex($headers, ['izin', 'jumlah_izin', 'i']),
            'alpa' => $this->findColumnIndex($headers, ['alpa', 'alpha', 'jumlah_alpa', 'a']),
            'terlambat' => $this->findColumnIndex($headers, ['terlambat', 'jumlah_terlambat', 't']),
            'predikat' => $this->findColumnIndex($headers, ['predikat (a/b/c/d)', 'predikat']),
            'catatan' => $this->findColumnIndex($headers, ['catatan', 'keterangan']),
        ];

        $santrisByNis = Santri::query()
            ->where('status_santri', 'aktif')
            ->get(['id', 'nis', 'nama_lengkap'])
            ->keyBy(fn (Santri $s) => trim((string) $s->nis));

        $santrisByName = Santri::query()
            ->where('status_santri', 'aktif')
            ->get(['id', 'nis', 'nama_lengkap'])
            ->keyBy(fn (Santri $s) => strtolower(trim($s->nama_lengkap)));

        $placementsBySantri = TahfidzHalaqahSantri::query()
            ->with('halaqah:id,mustawa_id')
            ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
            ->where('is_active', true)
            ->get()
            ->keyBy('santri_id');

        $profilsBySantri = TahfidzProfil::query()
            ->get(['santri_id', 'mustawa_aktif_id'])
            ->keyBy('santri_id');

        $raportsBySantri = TahfidzRaport::query()
            ->where('semester_id', $semester->id)
            ->get()
            ->keyBy('santri_id');

        $terlambatDihitungHadir = (bool) $pengaturan->terlambat_dihitung_hadir;
        $previewRows = [];
        $validCount = 0;
        $invalidCount = 0;

        foreach (array_slice($rawRows, 1) as $idx => $cells) {
            $rowNumber = $idx + 2;
            $joined = implode('', array_map(fn ($v) => trim((string) $v), $cells));
            if ($joined === '') {
                continue;
            }

            $nis = $colIdx['nis'] !== null ? trim((string) ($cells[$colIdx['nis']] ?? '')) : '';
            $nama = $colIdx['nama'] !== null ? trim((string) ($cells[$colIdx['nama']] ?? '')) : '';

            $bulanRaw = $colIdx['bulan'] !== null ? trim((string) ($cells[$colIdx['bulan']] ?? '')) : '';
            $tahunRaw = $colIdx['tahun'] !== null ? trim((string) ($cells[$colIdx['tahun']] ?? '')) : '';

            $bulan = is_numeric($bulanRaw) ? (int) $bulanRaw : $defaultBulan;
            $tahun = is_numeric($tahunRaw) ? (int) $tahunRaw : $defaultTahun;

            $totalSesiRaw = $colIdx['total_sesi'] !== null ? trim((string) ($cells[$colIdx['total_sesi']] ?? '')) : '';
            $hadirRaw = $colIdx['hadir'] !== null ? trim((string) ($cells[$colIdx['hadir']] ?? '')) : '';
            $sakitRaw = $colIdx['sakit'] !== null ? trim((string) ($cells[$colIdx['sakit']] ?? '')) : '';
            $izinRaw = $colIdx['izin'] !== null ? trim((string) ($cells[$colIdx['izin']] ?? '')) : '';
            $alpaRaw = $colIdx['alpa'] !== null ? trim((string) ($cells[$colIdx['alpa']] ?? '')) : '';
            $terlambatRaw = $colIdx['terlambat'] !== null ? trim((string) ($cells[$colIdx['terlambat']] ?? '')) : '';
            $predikatRaw = strtoupper($colIdx['predikat'] !== null ? trim((string) ($cells[$colIdx['predikat']] ?? '')) : '');
            $catatan = $colIdx['catatan'] !== null ? trim((string) ($cells[$colIdx['catatan']] ?? '')) : '';

            $sakit = is_numeric($sakitRaw) ? max(0, (int) $sakitRaw) : 0;
            $izin = is_numeric($izinRaw) ? max(0, (int) $izinRaw) : 0;
            $alpa = is_numeric($alpaRaw) ? max(0, (int) $alpaRaw) : 0;
            $terlambat = is_numeric($terlambatRaw) ? max(0, (int) $terlambatRaw) : 0;

            $totalSesi = is_numeric($totalSesiRaw) ? max(0, (int) $totalSesiRaw) : null;
            $hadir = is_numeric($hadirRaw) ? max(0, (int) $hadirRaw) : null;

            if ($totalSesi !== null && $hadir === null) {
                $potonganTerlambat = $terlambatDihitungHadir ? 0 : $terlambat;
                $hadir = max(0, $totalSesi - ($sakit + $izin + $alpa + $potonganTerlambat));
            } elseif ($totalSesi === null && $hadir !== null) {
                $potonganTerlambat = $terlambatDihitungHadir ? 0 : $terlambat;
                $totalSesi = $hadir + $sakit + $izin + $alpa + $potonganTerlambat;
            }

            $errors = [];
            $santri = $nis !== '' ? $santrisByNis->get($nis) : null;
            if (! $santri && $nama !== '') {
                $santri = $santrisByName->get(strtolower($nama));
            }
            if (! $santri) {
                $errors[] = 'Santri aktif tidak ditemukan berdasarkan NIS/Nama.';
            } else {
                $raport = $raportsBySantri->get($santri->id);
                $placement = $placementsBySantri->get($santri->id);
                $profil = $profilsBySantri->get($santri->id);

                if ($raport && $this->workspace->isRaportLocked($raport)) {
                    $errors[] = 'Raport santri sudah difinalisasi/diterbitkan sehingga kehadiran terkunci.';
                } elseif (! $raport && ! $placement?->halaqah?->mustawa_id && ! $profil?->mustawa_aktif_id) {
                    $errors[] = 'Santri belum ditempatkan pada halaqah/mustawa di tahun ajaran ini.';
                }
            }

            if ($bulan < 1 || $bulan > 12) {
                $errors[] = 'Bulan harus antara 1–12.';
            }
            if ($tahun < 2000 || $tahun > 2100) {
                $errors[] = 'Tahun tidak valid.';
            }

            if ($predikatRaw !== '' && ! PredikatKehadiranHalaqah::tryFrom($predikatRaw)) {
                $errors[] = "Predikat '{$predikatRaw}' tidak valid (gunakan A, B, C, atau D).";
            }

            if ($totalSesi === null && $predikatRaw === '') {
                $errors[] = 'Isi Total Sesi/Hadir atau Predikat (A/B/C/D).';
            }

            if ($predikatRaw === '' && $totalSesi !== null && $totalSesi > 0 && $hadir !== null) {
                $persen = ($hadir / $totalSesi) * 100;
                $predikatRaw = $pengaturan->tentukanPredikatKehadiran($persen, $alpa)->value;
            }

            $isValid = $errors === [];
            if ($isValid) {
                $validCount++;
            } else {
                $invalidCount++;
            }

            $previewRows[] = [
                'row_number' => $rowNumber,
                'is_valid' => $isValid,
                'error' => $errors !== [] ? implode(' ', $errors) : null,
                'santri_id' => $santri?->id,
                'nis' => $santri?->nis ?? $nis,
                'nama_santri' => $santri?->nama_lengkap ?? $nama,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'total_sesi' => $totalSesi,
                'jumlah_hadir' => $hadir,
                'jumlah_sakit' => $totalSesi !== null ? $sakit : null,
                'jumlah_izin' => $totalSesi !== null ? $izin : null,
                'jumlah_alpa' => $totalSesi !== null ? $alpa : null,
                'jumlah_terlambat' => $totalSesi !== null ? $terlambat : null,
                'predikat' => $predikatRaw !== '' ? $predikatRaw : null,
                'catatan' => $catatan !== '' ? $catatan : null,
            ];
        }

        return [
            'rows' => $previewRows,
            'summary' => [
                'total' => count($previewRows),
                'valid' => $validCount,
                'invalid' => $invalidCount,
            ],
        ];
    }

    /**
     * Simpan baris valid hasil preview impor ke tahfidz_raport_kehadirans.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function commit(array $rows, Semester $semester, int $actorId): int
    {
        $imported = 0;

        DB::transaction(function () use ($rows, $semester, $actorId, &$imported): void {
            $santriIds = collect($rows)->pluck('santri_id')->filter()->unique()->values()->all();
            if ($santriIds === []) {
                return;
            }

            $existingRaports = TahfidzRaport::query()
                ->where('semester_id', $semester->id)
                ->whereIn('santri_id', $santriIds)
                ->get()
                ->keyBy('santri_id');

            $activePlacements = TahfidzHalaqahSantri::query()
                ->with('halaqah.muhaffizh')
                ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                ->whereIn('santri_id', $santriIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('santri_id');

            $profils = TahfidzProfil::query()
                ->whereIn('santri_id', $santriIds)
                ->get()
                ->keyBy('santri_id');

            foreach ($rows as $row) {
                $santriId = (int) ($row['santri_id'] ?? 0);
                if ($santriId <= 0 || ! ($row['is_valid'] ?? false)) {
                    continue;
                }

                $raport = $existingRaports->get($santriId);
                if (! $raport) {
                    $placement = $activePlacements->get($santriId);
                    $profil = $profils->get($santriId);
                    $mustawaId = $placement?->halaqah?->mustawa_id ?? $profil?->mustawa_aktif_id;

                    if (! $mustawaId) {
                        continue;
                    }

                    $raport = TahfidzRaport::query()->create([
                        'semester_id' => $semester->id,
                        'santri_id' => $santriId,
                        'mustawa_id' => $mustawaId,
                        'halaqah_id' => $placement?->halaqah_id,
                        'muhaffizh_id' => $placement?->halaqah?->muhaffizh_id,
                        'muhaffizh_nama_snapshot' => $placement?->halaqah?->muhaffizh?->nama_lengkap,
                        'total_juz_awal' => $profil?->total_hafalan_juz,
                        'total_juz_akhir' => $profil?->total_hafalan_juz,
                        'rincian_hafalan_snapshot' => $profil?->rincian_hafalan,
                        'status' => 'draft',
                        'updated_by' => $actorId,
                    ]);
                    $existingRaports->put($santriId, $raport);
                }

                if ($this->workspace->isRaportLocked($raport)) {
                    continue;
                }

                TahfidzRaportKehadiran::query()->updateOrCreate(
                    [
                        'tahfidz_raport_id' => $raport->id,
                        'tahun' => (int) $row['tahun'],
                        'bulan' => (int) $row['bulan'],
                    ],
                    [
                        'total_sesi' => $row['total_sesi'] !== null ? (int) $row['total_sesi'] : null,
                        'jumlah_hadir' => $row['jumlah_hadir'] !== null ? (int) $row['jumlah_hadir'] : null,
                        'jumlah_sakit' => $row['jumlah_sakit'] !== null ? (int) $row['jumlah_sakit'] : null,
                        'jumlah_izin' => $row['jumlah_izin'] !== null ? (int) $row['jumlah_izin'] : null,
                        'jumlah_alpa' => $row['jumlah_alpa'] !== null ? (int) $row['jumlah_alpa'] : null,
                        'jumlah_terlambat' => $row['jumlah_terlambat'] !== null ? (int) $row['jumlah_terlambat'] : null,
                        'sumber_data' => 'import_excel',
                        'predikat' => ($row['predikat'] ?? '') !== '' ? $row['predikat'] : null,
                        'catatan' => ($row['catatan'] ?? '') !== '' ? mb_substr((string) $row['catatan'], 0, 255) : null,
                        'updated_by' => $actorId,
                    ]
                );

                $imported++;
            }
        });

        return $imported;
    }

    /**
     * @return list<list<mixed>>
     */
    private function readSpreadsheetRows(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $reader = $ext === 'csv' ? new CsvReader : new XlsxReader;
        $reader->open($file->getRealPath());

        $rows = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(
                        fn ($cell) => $cell instanceof \DateTimeInterface ? $cell->format('Y-m-d') : $cell,
                        $row->toArray()
                    );
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<string>  $candidates
     */
    private function findColumnIndex(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            $found = array_search($candidate, $headers, true);
            if ($found !== false) {
                return (int) $found;
            }
        }

        return null;
    }
}
