<?php

namespace App\Services\Tahfidz;

use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzPengaturan;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportJuz;
use App\Models\TahfidzRaportTahsin;
use App\Models\User;
use Carbon\Carbon;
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

class TahfidzPenilaianImportService
{
    public function __construct(
        private readonly TahfidzWorkspaceService $workspace,
        private readonly TahfidzNilaiCalculator $calculator,
    ) {}

    /**
     * Hasilkan template Excel (.xlsx) sesuai tipe Mustawa (tahsin vs tahfizh) untuk Admin / PJ Tahfidz.
     *
     * @param  Collection<int, TahfidzHalaqah>  $halaqahs
     */
    public function generateTemplateXlsx(
        Collection $halaqahs,
        Semester $semester,
        string $mode,
        ?TahfidzPengaturan $pengaturan = null,
    ): string {
        $pengaturan ??= $this->workspace->resolvePengaturan();
        $isTahsin = $mode === 'tahsin';
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'template_nilai_'.$mode.'_'.uniqid().'.xlsx';

        $options = new XlsxWriterOptions;
        $options->setColumnWidth(16, 1, 4, 5, 6, 7, 8, 9, 10);
        $options->setColumnWidth(28, 2, 3, 11, 12, 13);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );

        $filteredHalaqahs = $halaqahs->filter(
            fn (TahfidzHalaqah $h) => $isTahsin ? (bool) $h->mustawa?->isTahsin() : ! $h->mustawa?->isTahsin()
        )->values();

        $halaqahIds = $filteredHalaqahs->pluck('id')->all();
        $members = $halaqahIds === []
            ? collect()
            : TahfidzHalaqahSantri::query()
                ->with(['santri:id,nis,nama_lengkap', 'halaqah:id,nama_halaqah', 'santri.tahfidzProfil'])
                ->whereIn('halaqah_id', $halaqahIds)
                ->where('is_active', true)
                ->whereHas('santri')
                ->get()
                ->sortBy(fn (TahfidzHalaqahSantri $hs) => ($hs->halaqah?->nama_halaqah ?? '').'|'.$hs->santri->nama_lengkap);

        $santriIds = $members->pluck('santri_id')->all();
        $existingRaports = $santriIds === []
            ? collect()
            : TahfidzRaport::query()
                ->with(['tahsin', 'juzs.penguji:id,nama_lengkap'])
                ->where('semester_id', $semester->id)
                ->whereIn('santri_id', $santriIds)
                ->get()
                ->keyBy('santri_id');

        if ($isTahsin) {
            $writer->getCurrentSheet()->setName('NILAI TAHSIN');
            $writer->addRow(Row::fromValuesWithStyle([
                'NIS',
                'Nama Santri',
                'Halaqah',
                'Nilai Bacaan Halaman Acak',
                'Nilai Halaman Talaqqi',
                'Nilai Lainnya',
                'Naik Mustawa 2 (Ya/Tidak)',
                'Catatan',
            ], $headerStyle));

            if ($members->isEmpty()) {
                $writer->addRow(Row::fromValues([
                    '220001',
                    'Contoh Santri Tahsin',
                    'Halaqah Mustawa I',
                    85,
                    88,
                    82,
                    'Ya',
                    'Bacaan sudah lancar',
                ]));
            } else {
                foreach ($members as $hs) {
                    $raport = $existingRaports->get($hs->santri_id);
                    $tahsin = $raport?->tahsin;
                    $rek = $raport?->rekomendasi_kenaikan_mustawa;
                    $rekLabel = $rek === true ? 'Ya' : ($rek === false ? 'Tidak' : '');

                    $writer->addRow(Row::fromValues([
                        (string) $hs->santri->nis,
                        (string) $hs->santri->nama_lengkap,
                        (string) ($hs->halaqah?->nama_halaqah ?? '-'),
                        $tahsin?->nilai_bacaan_halaman_acak !== null ? (float) $tahsin->nilai_bacaan_halaman_acak : '',
                        $tahsin?->nilai_halaman_talaqqi !== null ? (float) $tahsin->nilai_halaman_talaqqi : '',
                        $tahsin?->nilai_lainnya !== null ? (float) $tahsin->nilai_lainnya : '',
                        $rekLabel,
                        (string) ($tahsin?->catatan ?? ''),
                    ]));
                }
            }
        } else {
            $writer->getCurrentSheet()->setName('NILAI TAHFIZH');
            $writer->addRow(Row::fromValuesWithStyle([
                'NIS',
                'Nama Santri',
                'Halaqah',
                'Juz Ke-',
                "Nilai Tasmi'",
                'Nilai Munaqosyah',
                'Penguji',
                'Tanggal Ujian (YYYY-MM-DD)',
                'Remedial (Ya/Tidak)',
                'Total Hafalan (Juz)',
                'Rincian Hafalan',
                'Naik Mustawa (Ya/Tidak)',
                'Catatan',
            ], $headerStyle));

            if ($members->isEmpty()) {
                $writer->addRow(Row::fromValues([
                    '220002',
                    'Contoh Santri Tahfizh',
                    'Halaqah Mustawa II',
                    1,
                    88,
                    84,
                    'Ust. Ahmad',
                    now()->toDateString(),
                    'Tidak',
                    4.0,
                    '30, 1-3',
                    'Ya',
                    'Hafalan mutqin',
                ]));
            } else {
                foreach ($members as $hs) {
                    $raport = $existingRaports->get($hs->santri_id);
                    $profil = $hs->santri->tahfidzProfil;
                    $rek = $raport?->rekomendasi_kenaikan_mustawa;
                    $rekLabel = $rek === true ? 'Ya' : ($rek === false ? 'Tidak' : '');
                    $totalJuz = $raport?->total_juz_akhir ?? $profil?->total_hafalan_juz;
                    $rincian = $raport?->rincian_hafalan_snapshot ?? $profil?->rincian_hafalan ?? '';
                    $catatan = $raport?->catatan_muhaffizh ?? '';

                    $juzs = $raport?->juzs ?? collect();
                    if ($juzs->isEmpty()) {
                        $writer->addRow(Row::fromValues([
                            (string) $hs->santri->nis,
                            (string) $hs->santri->nama_lengkap,
                            (string) ($hs->halaqah?->nama_halaqah ?? '-'),
                            '',
                            '',
                            '',
                            '',
                            '',
                            '',
                            $totalJuz !== null ? (float) $totalJuz : '',
                            (string) $rincian,
                            $rekLabel,
                            (string) $catatan,
                        ]));
                    } else {
                        foreach ($juzs as $jIdx => $juzRow) {
                            $writer->addRow(Row::fromValues([
                                (string) $hs->santri->nis,
                                (string) $hs->santri->nama_lengkap,
                                (string) ($hs->halaqah?->nama_halaqah ?? '-'),
                                (int) $juzRow->juz_ke,
                                $juzRow->nilai_tasmi !== null ? (float) $juzRow->nilai_tasmi : '',
                                $juzRow->nilai_munaqosyah !== null ? (float) $juzRow->nilai_munaqosyah : '',
                                (string) ($juzRow->penguji?->nama_lengkap ?? $juzRow->penguji_nama_snapshot ?? ''),
                                $juzRow->tanggal_ujian?->format('Y-m-d') ?? '',
                                $juzRow->is_remedial ? 'Ya' : 'Tidak',
                                $jIdx === 0 && $totalJuz !== null ? (float) $totalJuz : '',
                                $jIdx === 0 ? (string) $rincian : '',
                                $jIdx === 0 ? $rekLabel : '',
                                (string) ($juzRow->catatan ?: ($jIdx === 0 ? $catatan : '')),
                            ]));
                        }
                    }
                }
            }
        }

        $panduanSheet = $writer->addNewSheetAndMakeItCurrent();
        $panduanSheet->setName('PANDUAN');
        $writer->addRow(Row::fromValuesWithStyle(['Kolom / Aturan', 'Keterangan'], $headerStyle));
        $writer->addRow(Row::fromValues(['NIS', 'Wajib diisi sesuai master santri. Kunci pencocokan utama.']));
        $writer->addRow(Row::fromValues(['Periode', "{$semester->nama} ({$semester->tahunAjaran?->nama})"]));
        if ($isTahsin) {
            $writer->addRow(Row::fromValues(['Nilai Tahsin', 'Angka 0–100 untuk Bacaan Hal. Acak, Hal. Talaqqi, dan Nilai Lainnya.']));
        } else {
            $writer->addRow(Row::fromValues(['Juz Ke- & Nilai', 'Isi Juz 1–30, Nilai Tasmi\' (0–100), Nilai Munaqosyah (0–100). Satu santri boleh memiliki beberapa baris untuk beberapa juz.']));
            $writer->addRow(Row::fromValues(['Penguji', 'Nama lengkap atau NIY asatidz penguji (opsional).']));
        }
        $writer->addRow(Row::fromValues(['Raport Terkunci', 'Baris santri yang raport-nya sudah berstatus Final atau Published akan ditolak demi keamanan data.']));

        $writer->close();

        return $path;
    }

    /**
     * Baca dan validasi file Excel/CSV penilaian Mustawa sebelum disimpan ke database.
     *
     * @return array{
     *     mode: string,
     *     rows: list<array<string, mixed>>,
     *     summary: array{total: int, valid: int, invalid: int}
     * }
     */
    public function preview(
        UploadedFile $file,
        Semester $semester,
        string $mode,
        ?TahfidzHalaqah $targetHalaqah = null,
        ?TahfidzPengaturan $pengaturan = null,
    ): array {
        $pengaturan ??= $this->workspace->resolvePengaturan();
        $rawRows = $this->readSpreadsheetRows($file);

        if ($rawRows === []) {
            return [
                'mode' => $mode,
                'rows' => [],
                'summary' => ['total' => 0, 'valid' => 0, 'invalid' => 0],
            ];
        }

        $headers = array_map(fn ($v) => strtolower(trim((string) $v)), $rawRows[0]);
        $isTahsin = $mode === 'tahsin';

        $santrisByNis = Santri::query()
            ->get(['id', 'nis', 'nama_lengkap'])
            ->keyBy(fn (Santri $s) => trim((string) $s->nis));

        $santrisByName = Santri::query()
            ->get(['id', 'nis', 'nama_lengkap'])
            ->keyBy(fn (Santri $s) => strtolower(trim($s->nama_lengkap)));

        $placementsBySantri = TahfidzHalaqahSantri::query()
            ->with('halaqah.mustawa')
            ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
            ->where('is_active', true)
            ->get()
            ->keyBy('santri_id');

        $raportsBySantri = TahfidzRaport::query()
            ->where('semester_id', $semester->id)
            ->get()
            ->keyBy('santri_id');

        $usersByName = User::query()
            ->where('is_active', true)
            ->get(['id', 'nama_lengkap', 'niy'])
            ->keyBy(fn (User $u) => strtolower(trim($u->nama_lengkap)));

        $usersByNiy = User::query()
            ->where('is_active', true)
            ->whereNotNull('niy')
            ->get(['id', 'nama_lengkap', 'niy'])
            ->keyBy(fn (User $u) => strtolower(trim((string) $u->niy)));

        $colIdx = $isTahsin
            ? [
                'nis' => $this->findColumnIndex($headers, ['nis']),
                'nama' => $this->findColumnIndex($headers, ['nama santri', 'nama', 'nama_lengkap']),
                'acak' => $this->findColumnIndex($headers, ['nilai bacaan halaman acak', 'bacaan halaman acak', 'hal acak', 'halaman acak']),
                'talaqqi' => $this->findColumnIndex($headers, ['nilai halaman talaqqi', 'halaman talaqqi', 'talaqqi']),
                'lainnya' => $this->findColumnIndex($headers, ['nilai lainnya', 'lainnya', 'materi']),
                'rekomendasi' => $this->findColumnIndex($headers, ['naik mustawa 2 (ya/tidak)', 'naik mustawa 2', 'naik mustawa', 'rekomendasi']),
                'catatan' => $this->findColumnIndex($headers, ['catatan', 'catatan tahsin']),
            ]
            : [
                'nis' => $this->findColumnIndex($headers, ['nis']),
                'nama' => $this->findColumnIndex($headers, ['nama santri', 'nama', 'nama_lengkap']),
                'juz_ke' => $this->findColumnIndex($headers, ['juz ke-', 'juz ke', 'juz']),
                'tasmi' => $this->findColumnIndex($headers, ["nilai tasmi'", 'nilai tasmi', 'tasmi']),
                'munaqosyah' => $this->findColumnIndex($headers, ['nilai munaqosyah', 'munaqosyah']),
                'penguji' => $this->findColumnIndex($headers, ['penguji', 'nama penguji']),
                'tanggal' => $this->findColumnIndex($headers, ['tanggal ujian (yyyy-mm-dd)', 'tanggal ujian', 'tanggal']),
                'remedial' => $this->findColumnIndex($headers, ['remedial (ya/tidak)', 'remedial']),
                'total_juz' => $this->findColumnIndex($headers, ['total hafalan (juz)', 'total hafalan', 'total_juz_akhir']),
                'rincian' => $this->findColumnIndex($headers, ['rincian hafalan', 'rincian']),
                'rekomendasi' => $this->findColumnIndex($headers, ['naik mustawa (ya/tidak)', 'naik mustawa', 'rekomendasi']),
                'catatan_raport' => $this->findColumnIndex($headers, ['catatan raport', 'catatan muhaffizh']),
                'catatan' => $this->findColumnIndex($headers, ['catatan', 'catatan muhaffizh']),
            ];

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

            $errors = [];
            $santri = $nis !== '' ? $santrisByNis->get($nis) : null;
            if (! $santri && $nama !== '') {
                $santri = $santrisByName->get(strtolower($nama));
            }

            $placement = $santri ? $placementsBySantri->get($santri->id) : null;
            $raport = $santri ? $raportsBySantri->get($santri->id) : null;

            if (! $santri) {
                $errors[] = 'Santri tidak ditemukan berdasarkan NIS/Nama.';
            } elseif ($targetHalaqah && (int) $placement?->halaqah_id !== (int) $targetHalaqah->id) {
                $errors[] = "Santri bukan anggota aktif halaqah {$targetHalaqah->nama_halaqah}.";
            } elseif (! $placement && ! $raport) {
                $errors[] = 'Santri belum ditempatkan pada halaqah di tahun ajaran ini.';
            } elseif ($placement?->halaqah?->mustawa) {
                $rowIsTahsin = $placement->halaqah->mustawa->isTahsin();
                if ($isTahsin && ! $rowIsTahsin) {
                    $errors[] = 'Santri berada di Mustawa Tahfizh (bukan Tahsin Mustawa 1).';
                } elseif (! $isTahsin && $rowIsTahsin) {
                    $errors[] = 'Santri berada di Mustawa 1 (Tahsin), tidak cocok dengan template Tahfizh.';
                }
            }

            if ($raport && $this->workspace->isRaportLocked($raport)) {
                $errors[] = 'Raport santri sudah difinalisasi/diterbitkan sehingga terkunci.';
            }

            $rekRaw = $colIdx['rekomendasi'] !== null ? trim((string) ($cells[$colIdx['rekomendasi']] ?? '')) : '';
            $rekomendasi = $this->parseNullableBool($rekRaw);
            $catatan = $colIdx['catatan'] !== null ? trim((string) ($cells[$colIdx['catatan']] ?? '')) : '';

            if ($isTahsin) {
                $acak = $this->parseScore($colIdx['acak'] !== null ? ($cells[$colIdx['acak']] ?? null) : null, 'Nilai Halaman Acak', $errors);
                $talaqqi = $this->parseScore($colIdx['talaqqi'] !== null ? ($cells[$colIdx['talaqqi']] ?? null) : null, 'Nilai Halaman Talaqqi', $errors);
                $lainnya = $this->parseScore($colIdx['lainnya'] !== null ? ($cells[$colIdx['lainnya']] ?? null) : null, 'Nilai Lainnya', $errors);

                if ($acak === null && $talaqqi === null && $lainnya === null && $catatan === '' && $rekomendasi === null) {
                    $errors[] = 'Baris tidak memiliki nilai maupun catatan Tahsin.';
                }

                $nilaiAkhir = $this->calculator->calculateTahsinNilai($acak, $talaqqi, $lainnya, $pengaturan);

                $isValid = $errors === [];
                $isValid ? $validCount++ : $invalidCount++;

                $previewRows[] = [
                    'row_number' => $rowNumber,
                    'is_valid' => $isValid,
                    'error' => $errors !== [] ? implode(' ', $errors) : null,
                    'santri_id' => $santri?->id,
                    'nis' => $santri?->nis ?? $nis,
                    'nama_santri' => $santri?->nama_lengkap ?? $nama,
                    'nilai_bacaan_halaman_acak' => $acak,
                    'nilai_halaman_talaqqi' => $talaqqi,
                    'nilai_lainnya' => $lainnya,
                    'nilai_akhir_preview' => $nilaiAkhir,
                    'rekomendasi_kenaikan_mustawa' => $rekomendasi,
                    'catatan' => $catatan !== '' ? $catatan : null,
                ];
            } else {
                $juzRaw = $colIdx['juz_ke'] !== null ? trim((string) ($cells[$colIdx['juz_ke']] ?? '')) : '';
                $juzKe = null;
                if ($juzRaw !== '') {
                    if (! is_numeric($juzRaw) || (int) $juzRaw < 1 || (int) $juzRaw > 30) {
                        $errors[] = "Juz '{$juzRaw}' harus angka 1–30.";
                    } else {
                        $juzKe = (int) $juzRaw;
                    }
                }

                $tasmi = $this->parseScore($colIdx['tasmi'] !== null ? ($cells[$colIdx['tasmi']] ?? null) : null, "Nilai Tasmi'", $errors);
                $munaqosyah = $this->parseScore($colIdx['munaqosyah'] !== null ? ($cells[$colIdx['munaqosyah']] ?? null) : null, 'Nilai Munaqosyah', $errors);

                if ($juzKe === null && ($tasmi !== null || $munaqosyah !== null)) {
                    $errors[] = 'Juz Ke- wajib diisi apabila Nilai Tasmi\' atau Munaqosyah diisi.';
                }

                $pengujiRaw = $colIdx['penguji'] !== null ? trim((string) ($cells[$colIdx['penguji']] ?? '')) : '';
                $matchedPenguji = $pengujiRaw !== ''
                    ? ($usersByName->get(strtolower($pengujiRaw)) ?? $usersByNiy->get(strtolower($pengujiRaw)))
                    : null;

                $tglRaw = $colIdx['tanggal'] !== null ? trim((string) ($cells[$colIdx['tanggal']] ?? '')) : '';
                $tglUjian = $this->parseDateString($tglRaw, $errors);

                $remedialRaw = $colIdx['remedial'] !== null ? trim((string) ($cells[$colIdx['remedial']] ?? '')) : '';
                $isRemedial = $this->parseNullableBool($remedialRaw) ?? false;

                $totalJuzRaw = $colIdx['total_juz'] !== null ? trim((string) ($cells[$colIdx['total_juz']] ?? '')) : '';
                $totalJuzNormalized = str_replace(',', '.', $totalJuzRaw);
                $totalJuzAkhir = null;
                if ($totalJuzRaw !== '') {
                    if (! is_numeric($totalJuzNormalized) || (float) $totalJuzNormalized < 0 || (float) $totalJuzNormalized > 30) {
                        $errors[] = "Total Hafalan '{$totalJuzRaw}' harus angka 0–30.";
                    } else {
                        $totalJuzAkhir = round((float) $totalJuzNormalized, 1);
                    }
                }

                $rincian = $colIdx['rincian'] !== null ? trim((string) ($cells[$colIdx['rincian']] ?? '')) : '';
                $catatanRaport = $colIdx['catatan_raport'] !== null ? trim((string) ($cells[$colIdx['catatan_raport']] ?? '')) : '';

                if ($juzKe === null && $totalJuzAkhir === null && $rincian === '' && $catatan === '' && $catatanRaport === '' && $rekomendasi === null) {
                    $errors[] = 'Baris tidak memiliki data ujian juz maupun rekap Tahfizh.';
                }

                $nilaiAkhirJuz = $juzKe !== null
                    ? $this->calculator->calculateJuzNilaiAkhir($tasmi, $munaqosyah, $pengaturan)
                    : null;

                $isValid = $errors === [];
                $isValid ? $validCount++ : $invalidCount++;

                $previewRows[] = [
                    'row_number' => $rowNumber,
                    'is_valid' => $isValid,
                    'error' => $errors !== [] ? implode(' ', $errors) : null,
                    'santri_id' => $santri?->id,
                    'nis' => $santri?->nis ?? $nis,
                    'nama_santri' => $santri?->nama_lengkap ?? $nama,
                    'juz_ke' => $juzKe,
                    'nilai_tasmi' => $tasmi,
                    'nilai_munaqosyah' => $munaqosyah,
                    'nilai_akhir_juz' => $nilaiAkhirJuz,
                    'penguji_id' => $matchedPenguji?->id,
                    'penguji_nama' => $matchedPenguji?->nama_lengkap ?? ($pengujiRaw !== '' ? $pengujiRaw : null),
                    'tanggal_ujian' => $tglUjian,
                    'is_remedial' => $isRemedial,
                    'total_juz_akhir' => $totalJuzAkhir,
                    'rincian_hafalan_snapshot' => $rincian !== '' ? $rincian : null,
                    'rekomendasi_kenaikan_mustawa' => $rekomendasi,
                    'catatan_muhaffizh' => $catatanRaport !== '' ? $catatanRaport : null,
                    'catatan' => $catatan !== '' ? $catatan : null,
                ];
            }
        }

        return [
            'mode' => $mode,
            'rows' => $previewRows,
            'summary' => [
                'total' => count($previewRows),
                'valid' => $validCount,
                'invalid' => $invalidCount,
            ],
        ];
    }

    /**
     * Simpan baris valid hasil preview impor ke tabel raport tahfidz.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function commit(
        array $rows,
        Semester $semester,
        string $mode,
        int $actorId,
        ?TahfidzPengaturan $pengaturan = null,
    ): int {
        $pengaturan ??= $this->workspace->resolvePengaturan();
        $imported = 0;

        DB::transaction(function () use ($rows, $semester, $mode, $actorId, $pengaturan, &$imported): void {
            $santriIds = collect($rows)->pluck('santri_id')->filter()->unique()->values()->all();
            if ($santriIds === []) {
                return;
            }

            $existingRaports = TahfidzRaport::query()
                ->with(['mustawa', 'tahsin', 'juzs'])
                ->where('semester_id', $semester->id)
                ->whereIn('santri_id', $santriIds)
                ->get()
                ->keyBy('santri_id');

            $activePlacements = TahfidzHalaqahSantri::query()
                ->with('halaqah.muhaffizh', 'halaqah.mustawa')
                ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                ->whereIn('santri_id', $santriIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('santri_id');

            $profils = TahfidzProfil::query()
                ->whereIn('santri_id', $santriIds)
                ->get()
                ->keyBy('santri_id');

            $touchedRaportIds = [];

            foreach ($rows as $row) {
                $santriId = (int) ($row['santri_id'] ?? 0);
                if ($santriId <= 0 || ! ($row['is_valid'] ?? false)) {
                    continue;
                }

                /** @var ?TahfidzRaport $raport */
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
                    $raport->load('mustawa');
                    $existingRaports->put($santriId, $raport);
                }

                if ($this->workspace->isRaportLocked($raport)) {
                    continue;
                }

                if ($mode === 'tahsin') {
                    if (! $raport->mustawa?->isTahsin()) {
                        continue;
                    }

                    $acak = ($row['nilai_bacaan_halaman_acak'] ?? null) !== null ? (float) $row['nilai_bacaan_halaman_acak'] : null;
                    $talaqqi = ($row['nilai_halaman_talaqqi'] ?? null) !== null ? (float) $row['nilai_halaman_talaqqi'] : null;
                    $lainnya = ($row['nilai_lainnya'] ?? null) !== null ? (float) $row['nilai_lainnya'] : null;
                    $catatan = ($row['catatan'] ?? '') !== '' ? trim((string) $row['catatan']) : null;
                    $nilaiRata = $this->calculator->calculateTahsinNilai($acak, $talaqqi, $lainnya, $pengaturan);

                    TahfidzRaportTahsin::query()->updateOrCreate(
                        ['tahfidz_raport_id' => $raport->id],
                        [
                            'nilai_bacaan_halaman_acak' => $acak,
                            'nilai_halaman_talaqqi' => $talaqqi,
                            'nilai_lainnya' => $lainnya,
                            'catatan' => $catatan,
                            'nilai_rata_rata' => $nilaiRata,
                            'updated_by' => $actorId,
                        ]
                    );

                    $kkm = $this->calculator->resolveKkm($raport->mustawa, $pengaturan);
                    $rek = array_key_exists('rekomendasi_kenaikan_mustawa', $row) && $row['rekomendasi_kenaikan_mustawa'] !== null
                        ? (bool) $row['rekomendasi_kenaikan_mustawa']
                        : ($nilaiRata !== null ? $nilaiRata >= $kkm : $raport->rekomendasi_kenaikan_mustawa);

                    $raport->update([
                        'rekomendasi_kenaikan_mustawa' => $rek,
                        'catatan_muhaffizh' => $catatan ?? $raport->catatan_muhaffizh,
                    ]);
                } else {
                    if ($raport->mustawa?->isTahsin()) {
                        continue;
                    }

                    if (! empty($row['juz_ke'])) {
                        $juzKe = (int) $row['juz_ke'];
                        $tasmi = ($row['nilai_tasmi'] ?? null) !== null ? (float) $row['nilai_tasmi'] : null;
                        $munaqosyah = ($row['nilai_munaqosyah'] ?? null) !== null ? (float) $row['nilai_munaqosyah'] : null;
                        $pengujiId = ! empty($row['penguji_id']) ? (int) $row['penguji_id'] : null;
                        $pengujiNama = ($row['penguji_nama'] ?? '') !== '' ? trim((string) $row['penguji_nama']) : null;

                        $existingJuz = TahfidzRaportJuz::query()
                            ->where('tahfidz_raport_id', $raport->id)
                            ->where('juz_ke', $juzKe)
                            ->first();

                        $urutan = $existingJuz
                            ? $existingJuz->urutan
                            : (((int) TahfidzRaportJuz::query()->where('tahfidz_raport_id', $raport->id)->max('urutan')) + 1);

                        TahfidzRaportJuz::query()->updateOrCreate(
                            [
                                'tahfidz_raport_id' => $raport->id,
                                'juz_ke' => $juzKe,
                            ],
                            [
                                'urutan' => $urutan,
                                'nilai_tasmi' => $tasmi,
                                'nilai_munaqosyah' => $munaqosyah,
                                'nilai_akhir_juz' => $this->calculator->calculateJuzNilaiAkhir($tasmi, $munaqosyah, $pengaturan),
                                'penguji_id' => $pengujiId,
                                'penguji_nama_snapshot' => $pengujiNama,
                                'tanggal_ujian' => $row['tanggal_ujian'] ?? null,
                                'is_remedial' => (bool) ($row['is_remedial'] ?? false),
                                'catatan' => ($row['catatan'] ?? '') !== '' ? trim((string) $row['catatan']) : null,
                                'updated_by' => $actorId,
                            ]
                        );
                    }

                    $updates = [];
                    if (($row['total_juz_akhir'] ?? null) !== null) {
                        $updates['total_juz_akhir'] = round((float) $row['total_juz_akhir'], 1);
                    }
                    if (($row['rincian_hafalan_snapshot'] ?? '') !== '' && $row['rincian_hafalan_snapshot'] !== null) {
                        $updates['rincian_hafalan_snapshot'] = trim((string) $row['rincian_hafalan_snapshot']);
                    }
                    if (array_key_exists('rekomendasi_kenaikan_mustawa', $row) && $row['rekomendasi_kenaikan_mustawa'] !== null) {
                        $updates['rekomendasi_kenaikan_mustawa'] = (bool) $row['rekomendasi_kenaikan_mustawa'];
                    }
                    if (($row['catatan_muhaffizh'] ?? '') !== '' && $row['catatan_muhaffizh'] !== null) {
                        $updates['catatan_muhaffizh'] = trim((string) $row['catatan_muhaffizh']);
                    } elseif (empty($row['juz_ke']) && ($row['catatan'] ?? '') !== '' && $row['catatan'] !== null) {
                        $updates['catatan_muhaffizh'] = trim((string) $row['catatan']);
                    }

                    if ($updates !== []) {
                        $updates['updated_by'] = $actorId;
                        $raport->update($updates);

                        if ($semester->is_active && (isset($updates['total_juz_akhir']) || isset($updates['rincian_hafalan_snapshot']))) {
                            $profil = TahfidzProfil::query()->firstOrNew(['santri_id' => $santriId]);
                            if (isset($updates['total_juz_akhir'])) {
                                $profil->total_hafalan_juz = min(30.0, max(0.0, $updates['total_juz_akhir']));
                                $profil->is_khatam = $updates['total_juz_akhir'] >= 30.0;
                            }
                            if (isset($updates['rincian_hafalan_snapshot'])) {
                                $profil->rincian_hafalan = $updates['rincian_hafalan_snapshot'];
                            }
                            $profil->updated_by = $actorId;
                            $profil->save();
                        }
                    }
                }

                $touchedRaportIds[$raport->id] = $raport;
                $imported++;
            }

            foreach ($touchedRaportIds as $raport) {
                $this->calculator->recalculateRaport($raport, $pengaturan, $actorId);
            }
        });

        return $imported;
    }

    /**
     * @param  list<string>  $errors
     */
    private function parseScore(mixed $raw, string $label, array &$errors): ?float
    {
        $str = trim((string) ($raw ?? ''));
        if ($str === '') {
            return null;
        }
        $normalized = str_replace(',', '.', $str);
        if (! is_numeric($normalized)) {
            $errors[] = "{$label} '{$str}' bukan angka valid.";

            return null;
        }
        $val = round((float) $normalized, 2);
        if ($val < 0 || $val > 100) {
            $errors[] = "{$label} harus antara 0–100.";

            return null;
        }

        return $val;
    }

    private function parseNullableBool(string $raw): ?bool
    {
        $norm = strtolower(trim($raw));
        if ($norm === '') {
            return null;
        }
        if (in_array($norm, ['ya', 'y', 'yes', 'true', '1', 'naik', 'lulus'], true)) {
            return true;
        }
        if (in_array($norm, ['tidak', 'tdk', 'no', 'n', 'false', '0', 'tetap', 'belum'], true)) {
            return false;
        }

        return null;
    }

    /**
     * @param  list<string>  $errors
     */
    private function parseDateString(string $raw, array &$errors): ?string
    {
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $raw;
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $raw, $matches)) {
            $day = (int) $matches[1];
            $month = (int) $matches[2];
            $year = (int) $matches[3];
            if (checkdate($month, $day, $year)) {
                return Carbon::createFromDate($year, $month, $day)->format('Y-m-d');
            }
        }

        $ts = strtotime($raw);
        if ($ts === false) {
            $errors[] = "Format tanggal '{$raw}' tidak valid (gunakan YYYY-MM-DD).";

            return null;
        }

        return date('Y-m-d', $ts);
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
