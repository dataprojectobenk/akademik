<?php

namespace App\Services\Raport;

use App\Models\AspekSikapPerilaku;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\Raport;
use App\Models\RaportEkstrakurikuler;
use App\Models\RaportNilai;
use App\Models\RaportPrestasi;
use App\Models\RaportSikapPerilaku;
use App\Models\Semester;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class RaportSpreadsheetService
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly RaportNilaiCalculator $calculator,
    ) {}

    /**
     * Hasilkan template Excel (.xlsx) untuk Leger Nilai per Kelas & Mata Pelajaran beserta sheet Contoh & Panduan.
     */
    public function generateNilaiMapelTemplate(KelasMataPelajaran $km, ?int $actingUserId = null): string
    {
        $km->loadMissing(['kelas', 'semester.tahunAjaran', 'mataPelajaran']);
        $roster = $this->workspace->ensureKelasRosterWithRaports($km->kelas, $km->semester, $actingUserId);
        $raportIds = $roster->pluck('raport.id')->all();

        $existingNilais = $raportIds !== []
            ? RaportNilai::query()
                ->where('kelas_mata_pelajaran_id', $km->id)
                ->whereIn('raport_id', $raportIds)
                ->get()
                ->keyBy('raport_id')
            : collect();

        $path = $this->createTempPath('xlsx');
        $options = new XlsxWriterOptions();
        $options->setColumnWidth(14, 1, 3, 4, 5, 6, 7, 8, 9, 10);
        $options->setColumnWidth(30, 2);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Nilai Mapel');

        $writer->addRow(Row::fromValuesWithStyle([
            'nis',
            'nama_lengkap',
            'nilai_pts',
            'uh_1',
            'uh_2',
            'uh_3',
            'uh_4',
            'nilai_pas',
            'nilai_remedial',
            'predikat_minat',
        ], $headerStyle));

        if ($roster->isEmpty()) {
            $writer->addRow(Row::fromValues(['260001', 'Contoh Santri Satu', 85, 80, 82, 84, 88, 86, '', 'A']));
            $writer->addRow(Row::fromValues(['260002', 'Contoh Santri Remedial', 50, 55, 50, 48, 52, 45, 78, 'B']));
        } else {
            foreach ($roster as $item) {
                /** @var \App\Models\Santri $santri */
                $santri = $item['santri'];
                /** @var Raport $raport */
                $raport = $item['raport'];
                /** @var ?RaportNilai $nilai */
                $nilai = $existingNilais->get($raport->id);

                $writer->addRow(Row::fromValues([
                    (string) $santri->nis,
                    (string) $santri->nama_lengkap,
                    $nilai?->nilai_pts !== null ? (float) $nilai->nilai_pts : '',
                    $nilai?->uh_1 !== null ? (float) $nilai->uh_1 : '',
                    $nilai?->uh_2 !== null ? (float) $nilai->uh_2 : '',
                    $nilai?->uh_3 !== null ? (float) $nilai->uh_3 : '',
                    $nilai?->uh_4 !== null ? (float) $nilai->uh_4 : '',
                    $nilai?->nilai_pas !== null ? (float) $nilai->nilai_pas : '',
                    $nilai?->nilai_remedial !== null ? (float) $nilai->nilai_remedial : '',
                    (string) ($nilai?->predikat_minat ?? ''),
                ]));
            }
        }

        $guideSheet = $writer->addNewSheetAndMakeItCurrent();
        $guideSheet->setName('Contoh & Panduan');
        $writer->addRow(Row::fromValuesWithStyle(['Informasi / Kolom', 'Penjelasan & Aturan', 'Contoh Pengisian'], $headerStyle));
        $guides = [
            ['Konteks Mapel', ($km->kelas?->nama_kelas ?? '-').' · '.($km->mataPelajaran?->nama ?? '-'), "KKM: {$km->kkm} | Bobot PTS {$km->bobot_pts}%, UH {$km->bobot_uh}%, PAS {$km->bobot_pas}%"],
            ['nis', 'Nomor Induk Santri (jangan diubah agar cocok otomatis)', '260001'],
            ['nama_lengkap', 'Nama lengkap santri (referensi pencocokan cadangan)', 'Ahmad Bagja'],
            ['nilai_pts, uh_1..uh_4, nilai_pas', 'Nilai angka 0 s.d. 100 (boleh desimal). Kosong dihitung 0 saat kalkulasi murni.', '85 atau 82.5'],
            ['nilai_remedial', 'Isi hanya jika santri remedial. Jika >= KKM, nilai akhir otomatis dikunci di KKM.', '78 (atau kosongkan)'],
            ['predikat_minat', 'Huruf A, B, C, D, atau kosongkan (-)', 'A'],
        ];
        foreach ($guides as $g) {
            $writer->addRow(Row::fromValues($g));
        }

        $writer->addRow(Row::fromValues(['', '', '']));
        $writer->addRow(Row::fromValuesWithStyle([
            'CONTOH BARIS SIAP PAKAI',
            'nis | nama | pts | uh1..4 | pas | remedial | minat',
            '260001 | Contoh | 85 | 80 | 82 | 84 | 88 | 86 | (kosong) | A',
        ], $headerStyle));

        $writer->close();

        return $path;
    }

    /**
     * Impor Excel Leger Nilai untuk satu KelasMataPelajaran.
     *
     * @return array{saved: int, skipped: list<string>, error: string|null}
     */
    public function importNilaiMapel(UploadedFile $file, KelasMataPelajaran $km, int $actingUserId): array
    {
        $km->loadMissing(['kelas', 'semester']);
        $rawRows = $this->readSheetRowsByName($file->getRealPath(), ['nilai mapel']) ?? $this->readFirstSheetRows($file->getRealPath());

        if (count($rawRows) < 2) {
            return ['saved' => 0, 'skipped' => [], 'error' => 'Berkas Excel tidak memiliki baris data nilai.'];
        }

        $headers = array_map(
            static fn ($h): string => strtolower(trim(str_replace([' ', '-'], '_', (string) $h))),
            $rawRows[0]
        );

        if (! in_array('nis', $headers, true) && ! in_array('nama_lengkap', $headers, true)) {
            return ['saved' => 0, 'skipped' => [], 'error' => 'Kolom nis atau nama_lengkap wajib ada pada baris header sheet Nilai Mapel.'];
        }

        $roster = $this->workspace->ensureKelasRosterWithRaports($km->kelas, $km->semester, $actingUserId);
        [$byNis, $byName] = $this->buildRosterLookup($roster);

        $saved = 0;
        $skipped = [];

        DB::transaction(function () use ($rawRows, $headers, $byNis, $byName, $km, $actingUserId, &$saved, &$skipped): void {
            for ($i = 1; $i < count($rawRows); $i++) {
                $row = $this->assocRow($headers, $rawRows[$i]);
                if ($row === null) {
                    continue;
                }

                $lineNumber = $i + 1;
                $entry = $this->findRosterMatch($row, $byNis, $byName);
                if (! $entry) {
                    $label = $row['nis'] !== '' ? $row['nis'] : ($row['nama_lengkap'] ?? '-');
                    $skipped[] = "Baris {$lineNumber} ({$label} tidak terdaftar di kelas ini)";
                    continue;
                }

                /** @var Raport $raport */
                $raport = $entry['raport'];
                if ($raport->status !== 'draft') {
                    $skipped[] = "Baris {$lineNumber} ({$entry['santri']->nama_lengkap} berstatus {$raport->status})";
                    continue;
                }

                $pts = $this->parseScoreOrNull($row['nilai_pts'] ?? ($row['pts'] ?? null));
                $uh1 = $this->parseScoreOrNull($row['uh_1'] ?? null);
                $uh2 = $this->parseScoreOrNull($row['uh_2'] ?? null);
                $uh3 = $this->parseScoreOrNull($row['uh_3'] ?? null);
                $uh4 = $this->parseScoreOrNull($row['uh_4'] ?? null);
                $pas = $this->parseScoreOrNull($row['nilai_pas'] ?? ($row['pas'] ?? null));
                $rem = $this->parseScoreOrNull($row['nilai_remedial'] ?? ($row['remedial'] ?? null));
                $minatRaw = strtoupper(trim((string) ($row['predikat_minat'] ?? ($row['minat'] ?? ''))));
                $minat = in_array($minatRaw, ['A', 'B', 'C', 'D'], true) ? $minatRaw : null;

                if ($pts === null && $uh1 === null && $uh2 === null && $uh3 === null && $uh4 === null && $pas === null && $rem === null && $minat === null) {
                    continue;
                }

                $nilai = RaportNilai::query()->firstOrNew([
                    'raport_id' => $raport->id,
                    'kelas_mata_pelajaran_id' => $km->id,
                ]);

                $nilai->nilai_pts = $pts;
                $nilai->uh_1 = $uh1;
                $nilai->uh_2 = $uh2;
                $nilai->uh_3 = $uh3;
                $nilai->uh_4 = $uh4;
                $nilai->nilai_pas = $pas;
                $nilai->nilai_remedial = $rem;
                $nilai->predikat_minat = $minat;
                $nilai->updated_by = $actingUserId;

                $this->calculator->populateComputedFields($nilai, $km)->save();
                $saved++;
            }

            if ($saved > 0 && $km->status_input === 'belum_mulai') {
                $km->update(['status_input' => 'proses']);
            }
        });

        $this->calculator->recalculateKelasRanking($km->kelas_id, $km->semester_id);

        return ['saved' => $saved, 'skipped' => $skipped, 'error' => null];
    }

    /**
     * Hasilkan contoh template Excel Multi-Sheet Rekap Nilai Akademik (.xlsx).
     */
    public function generateMultiSheetNilaiExampleTemplate(?Kelas $kelas = null, ?Semester $semester = null): string
    {
        $path = $this->createTempPath('xlsx');
        $options = new XlsxWriterOptions();
        $options->setColumnWidth(8, 1);
        $options->setColumnWidth(26, 2);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(fontBold: true, fontColor: Color::WHITE, backgroundColor: '0B1713');

        $sheetTitle = $kelas
            ? ('Kelas '.$kelas->tingkat_kelas.($kelas->jenis_kelamin === 'P' ? ' Akhwat' : ''))
            : 'Kelas 7';
        $writer->getCurrentSheet()->setName($sheetTitle);

        $writer->addRow(Row::fromValues(['REKAP NILAI AKHIR']));
        $writer->addRow(Row::fromValues(['PESANTREN MAFATIH']));
        $writer->addRow(Row::fromValues(['SEMESTER '.strtoupper((string) ($semester?->nama ?? 'GANJIL')).' TA '.($semester?->tahunAjaran?->nama ?? '2025/2026')]));

        $rosterNames = [];
        $subjectsPokok = ['Aqidah', 'Nahwu', 'Hadits', 'Bahasa Arab'];
        $subjectsTambahan = ['Bahasa Indonesia', 'Matematika'];

        if ($kelas && $semester) {
            $roster = $this->workspace->ensureKelasRosterWithRaports($kelas, $semester);
            $rosterNames = $roster->pluck('santri.nama_lengkap')->take(5)->values()->all();

            $kms = KelasMataPelajaran::query()
                ->with('mataPelajaran')
                ->where('kelas_id', $kelas->id)
                ->where('semester_id', $semester->id)
                ->orderBy('urutan')
                ->get();
            if ($kms->isNotEmpty()) {
                $subjectsPokok = $kms->filter(fn ($k) => ($k->mataPelajaran?->kategori ?? 'pokok') === 'pokok')->pluck('mataPelajaran.nama')->values()->all();
                $subjectsTambahan = $kms->filter(fn ($k) => ($k->mataPelajaran?->kategori ?? 'pokok') === 'tambahan')->pluck('mataPelajaran.nama')->values()->all();
            }
        }

        if ($rosterNames === []) {
            $rosterNames = ['Ahmad Bagja', 'Fahri Haidir'];
        }

        $nameHeader = ['No', 'Mata Pelajaran'];
        $compHeader = ['POKOK', ''];
        foreach ($rosterNames as $name) {
            array_push($nameHeader, $name, '', '', '', '', '', '');
            array_push($compHeader, 'PTS', 'UH 1', 'UH 2', 'UH 3', 'UH 4', 'PAS', 'NA');
        }
        $writer->addRow(Row::fromValues($nameHeader));
        $writer->addRow(Row::fromValuesWithStyle($compHeader, $headerStyle));

        $no = 1;
        foreach ($subjectsPokok as $subName) {
            $row = [(string) $no++, $subName];
            foreach ($rosterNames as $ignored) {
                array_push($row, 80, 80, 80, 80, 80, 80, '');
            }
            $writer->addRow(Row::fromValues($row));
        }

        if ($subjectsTambahan !== []) {
            $writer->addRow(Row::fromValues(['TAMBAHAN']));
            $noT = 1;
            foreach ($subjectsTambahan as $subName) {
                $row = [(string) $noT++, $subName];
                foreach ($rosterNames as $ignored) {
                    array_push($row, 85, 80, 85, 80, 85, 85, '');
                }
                $writer->addRow(Row::fromValues($row));
            }
        }

        $guideSheet = $writer->addNewSheetAndMakeItCurrent();
        $guideSheet->setName('Panduan Format');
        $writer->addRow(Row::fromValuesWithStyle(['Bagian', 'Aturan Format Rekap Multi-Sheet'], $headerStyle));
        $writer->addRow(Row::fromValues(['Nama Sheet', 'Gunakan pola "Kelas 7", "Kelas 8", ..., "Kelas 12" untuk Ikhwan dan "Kelas 7 Akhwat", "Kelas 8 Akhwat", dst untuk Akhwat.']));
        $writer->addRow(Row::fromValues(['Baris Nama Santri', 'Tepat di atas baris header PTS | UH 1 | UH 2 | UH 3 | UH 4 | PAS | NA, berjarak setiap 7 kolom.']));
        $writer->addRow(Row::fromValues(['Kolom NA', 'Boleh dikosongkan atau berisi rumus Excel; sistem menghitung Nilai Murni & Peringkat otomatis dari PTS, UH 1-4, dan PAS.']));

        $writer->close();

        return $path;
    }

    /**
     * Hasilkan template Excel (.xlsx) Non-Akademik Wali Kelas (Absensi & Catatan, Sikap & Perilaku, Ekstrakurikuler, Prestasi + Contoh).
     */
    public function generateNonAkademikTemplate(Kelas $kelas, Semester $semester, ?int $actingUserId = null): string
    {
        $roster = $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $actingUserId);
        $raportIds = $roster->pluck('raport.id')->all();

        $aspeks = AspekSikapPerilaku::query()
            ->where('is_active', true)
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $spMap = $raportIds !== []
            ? RaportSikapPerilaku::query()->whereIn('raport_id', $raportIds)->get()->groupBy('raport_id')
            : collect();

        $ekskulList = Ekstrakurikuler::query()->where('is_active', true)->orderBy('nama')->get();
        $firstEkskulName = $ekskulList->first()?->nama ?? 'Pencak Silat Perisai Diri';

        $ekskulMap = $raportIds !== []
            ? RaportEkstrakurikuler::query()->with('ekstrakurikuler')->whereIn('raport_id', $raportIds)->get()->groupBy('raport_id')
            : collect();

        $prestasiMap = $raportIds !== []
            ? RaportPrestasi::query()->whereIn('raport_id', $raportIds)->orderBy('urutan')->get()->groupBy('raport_id')
            : collect();

        $path = $this->createTempPath('xlsx');
        $options = new XlsxWriterOptions();
        $options->setColumnWidth(14, 1);
        $options->setColumnWidth(28, 2);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(fontBold: true, fontColor: Color::WHITE, backgroundColor: '0B1713');

        // Sheet 1: Absensi & Catatan
        $writer->getCurrentSheet()->setName('Absensi & Catatan');
        $writer->addRow(Row::fromValuesWithStyle([
            'nis',
            'nama_lengkap',
            'sakit',
            'izin',
            'tanpa_keterangan',
            'catatan_asatidz',
            'tanggapan_orang_tua',
        ], $headerStyle));

        if ($roster->isEmpty()) {
            $writer->addRow(Row::fromValues(['260001', 'Contoh Santri Satu', 1, 0, 0, 'Tingkatkan murajaah dan kedisiplinan.', '']));
        } else {
            foreach ($roster as $item) {
                $s = $item['santri'];
                /** @var Raport $r */
                $r = $item['raport'];
                $writer->addRow(Row::fromValues([
                    (string) $s->nis,
                    (string) $s->nama_lengkap,
                    (int) $r->sakit,
                    (int) $r->izin,
                    (int) $r->tanpa_keterangan,
                    (string) ($r->catatan_asatidz ?? ''),
                    (string) ($r->tanggapan_orang_tua ?? ''),
                ]));
            }
        }

        // Sheet 2: Sikap & Perilaku
        $spSheet = $writer->addNewSheetAndMakeItCurrent();
        $spSheet->setName('Sikap & Perilaku');
        $spHeaders = ['nis', 'nama_lengkap', ...$aspeks->pluck('nama')->all()];
        $writer->addRow(Row::fromValuesWithStyle($spHeaders, $headerStyle));

        if ($roster->isEmpty()) {
            $writer->addRow(Row::fromValues(['260001', 'Contoh Santri Satu', ...array_fill(0, $aspeks->count(), 'B')]));
        } else {
            foreach ($roster as $item) {
                $s = $item['santri'];
                $r = $item['raport'];
                $scores = $spMap->get($r->id, collect())->pluck('predikat', 'aspek_sikap_perilaku_id');
                $row = [(string) $s->nis, (string) $s->nama_lengkap];
                foreach ($aspeks as $aspek) {
                    $row[] = (string) ($scores->get($aspek->id) ?? '');
                }
                $writer->addRow(Row::fromValues($row));
            }
        }

        // Sheet 3: Ekstrakurikuler
        $ekSheet = $writer->addNewSheetAndMakeItCurrent();
        $ekSheet->setName('Ekstrakurikuler');
        $writer->addRow(Row::fromValuesWithStyle([
            'nis',
            'nama_lengkap',
            'ekstrakurikuler',
            'nilai_minat',
            'nilai_kesungguhan',
            'nilai_inovasi',
        ], $headerStyle));

        if ($roster->isEmpty()) {
            $writer->addRow(Row::fromValues(['260001', 'Contoh Santri Satu', $firstEkskulName, 'A', 'A', 'B']));
        } else {
            foreach ($roster as $item) {
                $s = $item['santri'];
                $r = $item['raport'];
                $rows = $ekskulMap->get($r->id, collect());
                if ($rows->isEmpty()) {
                    $writer->addRow(Row::fromValues([(string) $s->nis, (string) $s->nama_lengkap, $firstEkskulName, '', '', '']));
                } else {
                    foreach ($rows as $rec) {
                        $writer->addRow(Row::fromValues([
                            (string) $s->nis,
                            (string) $s->nama_lengkap,
                            (string) ($rec->ekstrakurikuler?->nama ?? $firstEkskulName),
                            (string) ($rec->nilai_minat ?? ''),
                            (string) ($rec->nilai_kesungguhan ?? ''),
                            (string) ($rec->nilai_inovasi ?? ''),
                        ]));
                    }
                }
            }
        }

        // Sheet 4: Prestasi
        $prSheet = $writer->addNewSheetAndMakeItCurrent();
        $prSheet->setName('Prestasi');
        $writer->addRow(Row::fromValuesWithStyle([
            'nis',
            'nama_lengkap',
            'jenis_kegiatan',
            'keterangan_nilai',
        ], $headerStyle));

        $hasAnyPrestasi = false;
        foreach ($roster as $item) {
            $s = $item['santri'];
            $r = $item['raport'];
            foreach ($prestasiMap->get($r->id, collect()) as $pr) {
                $hasAnyPrestasi = true;
                $writer->addRow(Row::fromValues([
                    (string) $s->nis,
                    (string) $s->nama_lengkap,
                    (string) $pr->jenis_kegiatan,
                    (string) $pr->keterangan_nilai,
                ]));
            }
        }
        if (! $hasAnyPrestasi) {
            $firstSantri = $roster->first()['santri'] ?? null;
            $writer->addRow(Row::fromValues([
                (string) ($firstSantri?->nis ?? '260001'),
                (string) ($firstSantri?->nama_lengkap ?? 'Contoh Santri Satu'),
                '',
                '',
            ]));
        }

        // Sheet 5: Contoh & Panduan
        $guideSheet = $writer->addNewSheetAndMakeItCurrent();
        $guideSheet->setName('Contoh & Panduan');
        $writer->addRow(Row::fromValuesWithStyle(['Sheet', 'Ketentuan Pengisian', 'Contoh Isian'], $headerStyle));
        $writer->addRow(Row::fromValues(['Absensi & Catatan', 'sakit/izin/tanpa_keterangan berupa angka >= 0; catatan_asatidz teks pembinaan', '1 | 0 | 0 | Rajin shalat berjamaah & hafalan lancar.']));
        $writer->addRow(Row::fromValues(['Sikap & Perilaku', 'Isi predikat A, B, C, D, atau kosongkan pada 22 kolom aspek', 'A atau B']));
        $writer->addRow(Row::fromValues(['Ekstrakurikuler', 'Nama ekskul harus sesuai Master Ekskul (' . ($ekskulList->pluck('nama')->implode(', ') ?: $firstEkskulName) . '). Kosongkan predikat jika tidak ikut.', "{$firstEkskulName} | A | B | B"]));
        $writer->addRow(Row::fromValues(['Prestasi', 'Tambahkan satu baris per prestasi santri. Kosongkan jika tidak ada.', 'MHQ 5 Juz | Juara 1 Tingkat Ma\'had']));

        $writer->close();

        return $path;
    }

    /**
     * Impor data Non-Akademik Wali Kelas dari Excel multi-sheet.
     *
     * @return array{
     *     absensi_updated: int,
     *     sikap_saved: int,
     *     ekskul_saved: int,
     *     prestasi_added: int,
     *     skipped: list<string>,
     *     error: string|null
     * }
     */
    public function importNonAkademik(UploadedFile $file, Kelas $kelas, Semester $semester, int $actingUserId): array
    {
        $sheets = $this->readAllSheets($file->getRealPath());
        if ($sheets === []) {
            return [
                'absensi_updated' => 0,
                'sikap_saved' => 0,
                'ekskul_saved' => 0,
                'prestasi_added' => 0,
                'skipped' => [],
                'error' => 'Berkas Excel kosong atau tidak terbaca.',
            ];
        }

        $roster = $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $actingUserId);
        [$byNis, $byName] = $this->buildRosterLookup($roster);

        $aspekByName = AspekSikapPerilaku::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (AspekSikapPerilaku $a) => mb_strtolower(trim($a->nama)));

        $ekskulByName = Ekstrakurikuler::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (Ekstrakurikuler $e) => mb_strtolower(trim($e->nama)));

        $absensiUpdated = 0;
        $sikapSaved = 0;
        $ekskulSaved = 0;
        $prestasiAdded = 0;
        $skipped = [];

        DB::transaction(function () use (
            $sheets,
            $byNis,
            $byName,
            $aspekByName,
            $ekskulByName,
            $actingUserId,
            &$absensiUpdated,
            &$sikapSaved,
            &$ekskulSaved,
            &$prestasiAdded,
            &$skipped
        ): void {
            foreach ($sheets as $sheetName => $rows) {
                $lowerSheet = mb_strtolower(trim($sheetName));
                if (count($rows) < 2 || str_contains($lowerSheet, 'panduan')) {
                    continue;
                }

                $rawHeaders = $rows[0];
                $normalizedHeaders = array_map(
                    static fn ($h): string => strtolower(trim(str_replace([' ', '-'], '_', (string) $h))),
                    $rawHeaders
                );

                // 1. Absensi & Catatan
                if (str_contains($lowerSheet, 'absensi') || in_array('catatan_asatidz', $normalizedHeaders, true)) {
                    for ($i = 1; $i < count($rows); $i++) {
                        $row = $this->assocRow($normalizedHeaders, $rows[$i]);
                        if ($row === null) {
                            continue;
                        }
                        $entry = $this->findRosterMatch($row, $byNis, $byName);
                        if (! $entry) {
                            $skipped[] = "{$sheetName} baris ".($i + 1)." tidak cocok";
                            continue;
                        }
                        /** @var Raport $raport */
                        $raport = $entry['raport'];
                        if ($raport->status !== 'draft') {
                            continue;
                        }

                        $payload = ['updated_by' => $actingUserId];
                        if (array_key_exists('sakit', $row) && $row['sakit'] !== '') {
                            $payload['sakit'] = max(0, min(200, (int) $row['sakit']));
                        }
                        if (array_key_exists('izin', $row) && $row['izin'] !== '') {
                            $payload['izin'] = max(0, min(200, (int) $row['izin']));
                        }
                        if (array_key_exists('tanpa_keterangan', $row) && $row['tanpa_keterangan'] !== '') {
                            $payload['tanpa_keterangan'] = max(0, min(200, (int) $row['tanpa_keterangan']));
                        }
                        if (array_key_exists('catatan_asatidz', $row)) {
                            $catatan = trim($row['catatan_asatidz']);
                            $payload['catatan_asatidz'] = $catatan === '' ? null : mb_substr($catatan, 0, 2000);
                        }
                        if (array_key_exists('tanggapan_orang_tua', $row)) {
                            $tanggapan = trim($row['tanggapan_orang_tua']);
                            $payload['tanggapan_orang_tua'] = $tanggapan === '' ? null : mb_substr($tanggapan, 0, 2000);
                        }

                        $raport->update($payload);
                        $absensiUpdated++;
                    }
                    continue;
                }

                // 2. Sikap & Perilaku
                if (str_contains($lowerSheet, 'sikap')) {
                    for ($i = 1; $i < count($rows); $i++) {
                        $row = $this->assocRow($rawHeaders, $rows[$i]);
                        if ($row === null) {
                            continue;
                        }
                        $normRow = $this->assocRow($normalizedHeaders, $rows[$i]) ?? [];
                        $entry = $this->findRosterMatch($normRow, $byNis, $byName);
                        if (! $entry) {
                            continue;
                        }
                        /** @var Raport $raport */
                        $raport = $entry['raport'];
                        if ($raport->status !== 'draft') {
                            continue;
                        }

                        foreach ($rawHeaders as $idx => $colTitle) {
                            $aspek = $aspekByName->get(mb_strtolower(trim((string) $colTitle)));
                            if (! $aspek) {
                                continue;
                            }
                            $predRaw = strtoupper(trim((string) ($rows[$i][$idx] ?? '')));
                            if (! in_array($predRaw, ['A', 'B', 'C', 'D', ''], true)) {
                                continue;
                            }
                            if ($predRaw === '') {
                                continue;
                            }

                            RaportSikapPerilaku::query()->updateOrCreate(
                                ['raport_id' => $raport->id, 'aspek_sikap_perilaku_id' => $aspek->id],
                                ['predikat' => $predRaw, 'updated_by' => $actingUserId]
                            );
                            $sikapSaved++;
                        }
                    }
                    continue;
                }

                // 3. Ekstrakurikuler
                if (str_contains($lowerSheet, 'ekstra') || in_array('ekstrakurikuler', $normalizedHeaders, true)) {
                    for ($i = 1; $i < count($rows); $i++) {
                        $row = $this->assocRow($normalizedHeaders, $rows[$i]);
                        if ($row === null) {
                            continue;
                        }
                        $entry = $this->findRosterMatch($row, $byNis, $byName);
                        if (! $entry) {
                            continue;
                        }
                        /** @var Raport $raport */
                        $raport = $entry['raport'];
                        if ($raport->status !== 'draft') {
                            continue;
                        }

                        $ekName = mb_strtolower(trim((string) ($row['ekstrakurikuler'] ?? '')));
                        $ekskul = $ekskulByName->get($ekName);
                        if (! $ekskul) {
                            continue;
                        }

                        $minat = $this->parsePredikat($row['nilai_minat'] ?? null);
                        $sungguh = $this->parsePredikat($row['nilai_kesungguhan'] ?? null);
                        $inovasi = $this->parsePredikat($row['nilai_inovasi'] ?? null);

                        if ($minat === null && $sungguh === null && $inovasi === null) {
                            continue;
                        }

                        RaportEkstrakurikuler::query()->updateOrCreate(
                            ['raport_id' => $raport->id, 'ekstrakurikuler_id' => $ekskul->id],
                            [
                                'nilai_minat' => $minat,
                                'nilai_kesungguhan' => $sungguh,
                                'nilai_inovasi' => $inovasi,
                                'updated_by' => $actingUserId,
                            ]
                        );
                        $ekskulSaved++;
                    }
                    continue;
                }

                // 4. Prestasi
                if (str_contains($lowerSheet, 'prestasi') || in_array('jenis_kegiatan', $normalizedHeaders, true)) {
                    for ($i = 1; $i < count($rows); $i++) {
                        $row = $this->assocRow($normalizedHeaders, $rows[$i]);
                        if ($row === null) {
                            continue;
                        }
                        $entry = $this->findRosterMatch($row, $byNis, $byName);
                        if (! $entry) {
                            continue;
                        }
                        /** @var Raport $raport */
                        $raport = $entry['raport'];
                        if ($raport->status !== 'draft') {
                            continue;
                        }

                        $jenis = trim((string) ($row['jenis_kegiatan'] ?? ''));
                        $ket = trim((string) ($row['keterangan_nilai'] ?? ''));
                        if ($jenis === '' || $ket === '') {
                            continue;
                        }

                        $existing = RaportPrestasi::query()
                            ->where('raport_id', $raport->id)
                            ->where('jenis_kegiatan', mb_substr($jenis, 0, 200))
                            ->where('keterangan_nilai', mb_substr($ket, 0, 200))
                            ->exists();

                        if (! $existing) {
                            $nextUrutan = ((int) $raport->raportPrestasis()->max('urutan')) + 1;
                            $raport->raportPrestasis()->create([
                                'jenis_kegiatan' => mb_substr($jenis, 0, 200),
                                'keterangan_nilai' => mb_substr($ket, 0, 200),
                                'urutan' => $nextUrutan,
                                'updated_by' => $actingUserId,
                            ]);
                            $prestasiAdded++;
                        }
                    }
                }
            }
        });

        return [
            'absensi_updated' => $absensiUpdated,
            'sikap_saved' => $sikapSaved,
            'ekskul_saved' => $ekskulSaved,
            'prestasi_added' => $prestasiAdded,
            'skipped' => $skipped,
            'error' => null,
        ];
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function buildRosterLookup(Collection $roster): array
    {
        $byNis = [];
        $byName = [];

        foreach ($roster as $entry) {
            $nis = trim((string) $entry['santri']->nis);
            if ($nis !== '') {
                $byNis[$nis] = $entry;
            }
            $nameKey = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $entry['santri']->nama_lengkap)) ?? '');
            if ($nameKey !== '') {
                $byName[$nameKey] = $entry;
            }
        }

        return [$byNis, $byName];
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, mixed>  $byNis
     * @param  array<string, mixed>  $byName
     */
    private function findRosterMatch(array $row, array $byNis, array $byName): ?array
    {
        $nis = trim((string) ($row['nis'] ?? ''));
        if ($nis !== '' && isset($byNis[$nis])) {
            return $byNis[$nis];
        }

        $nama = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) ($row['nama_lengkap'] ?? ($row['nama'] ?? '')))) ?? '');
        if ($nama !== '' && isset($byName[$nama])) {
            return $byName[$nama];
        }

        return null;
    }

    /**
     * @param  list<mixed>  $headers
     * @param  list<mixed>  $values
     * @return ?array<string, string>
     */
    private function assocRow(array $headers, array $values): ?array
    {
        $hasData = false;
        foreach ($values as $v) {
            if (trim((string) $v) !== '') {
                $hasData = true;
                break;
            }
        }
        if (! $hasData) {
            return null;
        }

        $row = [];
        foreach ($headers as $idx => $key) {
            $k = (string) $key;
            if ($k === '') {
                continue;
            }
            $row[$k] = isset($values[$idx]) ? trim((string) $values[$idx]) : '';
        }

        return $row;
    }

    /**
     * @return array<string, list<list<string>>>
     */
    private function readAllSheets(string $filePath): array
    {
        $reader = new XlsxReader();
        $reader->open($filePath);

        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = array_map(
                    static fn (mixed $v): string => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : trim((string) $v),
                    $row->toArray()
                );
            }
            $sheets[$sheet->getName()] = $rows;
        }

        $reader->close();

        return $sheets;
    }

    /**
     * @param  list<string>  $targetNames
     * @return ?list<list<string>>
     */
    private function readSheetRowsByName(string $filePath, array $targetNames): ?array
    {
        $sheets = $this->readAllSheets($filePath);
        foreach ($sheets as $name => $rows) {
            if (in_array(mb_strtolower(trim($name)), $targetNames, true)) {
                return $rows;
            }
        }

        return null;
    }

    /**
     * @return list<list<string>>
     */
    private function readFirstSheetRows(string $filePath): array
    {
        $sheets = $this->readAllSheets($filePath);

        return $sheets !== [] ? reset($sheets) : [];
    }

    private function parseScoreOrNull(mixed $raw): ?float
    {
        $str = trim((string) ($raw ?? ''));
        if ($str === '' || ! is_numeric($str)) {
            return null;
        }
        $val = round((float) $str, 2);

        return ($val >= 0 && $val <= 100) ? $val : null;
    }

    private function parsePredikat(mixed $raw): ?string
    {
        $val = strtoupper(trim((string) ($raw ?? '')));

        return in_array($val, ['A', 'B', 'C', 'D'], true) ? $val : null;
    }

    private function createTempPath(string $extension): string
    {
        $base = tempnam(sys_get_temp_dir(), 'mafatih_rapor_');
        $target = $base.'.'.$extension;
        @unlink($base);

        return $target;
    }

    /**
     * Ekspor daftar santri remedial ke Excel (.xlsx) dengan format matriks mapel (judul merge 2 kolom: Nilai & Keterangan).
     *
     * @param  array<string, mixed>  $payload
     */
    public function generateRemedialWorkbook(array $payload): string
    {
        $path = $this->createTempPath('xlsx');
        $mapelColumns = $payload['mapelColumns'] ?? [];
        $matrixRows = $payload['matrixRows'] ?? [];

        $options = new XlsxWriterOptions();
        $options->setColumnWidth(6, 1);   // No
        $options->setColumnWidth(13, 2);  // NIS
        $options->setColumnWidth(28, 3);  // Nama Santri

        // Merge vertikal header identitas (A1:A2, B1:B2, C1:C2) pada Sheet 0
        $options->mergeCells(0, 1, 0, 2, 0);
        $options->mergeCells(1, 1, 1, 2, 0);
        $options->mergeCells(2, 1, 2, 2, 0);

        foreach ($mapelColumns as $idx => $col) {
            $colStart = 3 + ($idx * 2); // 0-indexed untuk mergeCells
            // Lebar kolom Nilai (1-based: colStart + 1) & Keterangan (colStart + 2)
            $options->setColumnWidth(9, $colStart + 1);
            $options->setColumnWidth(14, $colStart + 2);
            // Judul mapel merge 2 kolom pada baris 1
            $options->mergeCells($colStart, 1, $colStart + 1, 1, 0);
        }

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );
        $subHeaderStyle = new Style(
            fontBold: true,
            fontColor: Color::BLACK,
            backgroundColor: 'E2E8F0',
        );
        $remedialCellStyle = new Style(
            fontBold: true,
            fontColor: '9F1239',
            backgroundColor: 'FFE4E6',
        );
        $remedialKurangStyle = new Style(
            fontBold: true,
            fontColor: '92400E',
            backgroundColor: 'FEF3C7',
        );
        $tuntasRemStyle = new Style(
            fontColor: '065F46',
            backgroundColor: 'D1FAE5',
        );

        // Sheet 1: Daftar Remedial (Matrix per Santri x Mapel dengan Header Merge 2 Kolom)
        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Daftar Remedial');

        $headerRow1 = ['No', 'NIS', 'Nama Santri'];
        $headerRow2 = ['', '', ''];

        foreach ($mapelColumns as $col) {
            $headerRow1[] = (string) ($col['nama'] ?? '-');
            $headerRow1[] = '';
            $headerRow2[] = 'Nilai';
            $headerRow2[] = 'Keterangan';
        }

        $writer->addRow(Row::fromValuesWithStyle($headerRow1, $headerStyle));
        $writer->addRow(Row::fromValuesWithStyle($headerRow2, $subHeaderStyle));

        foreach ($matrixRows as $row) {
            $cells = $row['cells'] ?? [];
            $rowCells = [
                Cell::fromValue((int) $row['no']),
                Cell::fromValue((string) $row['nis']),
                Cell::fromValue((string) $row['nama_lengkap']),
            ];

            foreach ($mapelColumns as $col) {
                $cellData = $cells[(string) $col['id']] ?? null;
                $statusKey = (string) ($cellData['status_key'] ?? 'empty');
                $cellStyle = match ($statusKey) {
                    'perlu_remedial' => $remedialCellStyle,
                    'remedial_kurang' => $remedialKurangStyle,
                    'tuntas_remedial' => $tuntasRemStyle,
                    default => null,
                };

                $scoreVal = ($cellData && $cellData['nilai_akhir'] !== null)
                    ? (float) $cellData['nilai_akhir']
                    : '-';
                $ketVal = (string) ($cellData['keterangan'] ?? '-');

                $rowCells[] = Cell::fromValue($scoreVal, $cellStyle);
                $rowCells[] = Cell::fromValue($ketVal, $cellStyle);
            }

            $writer->addRow(new Row($rowCells));
        }

        // Sheet 2: Info Filter & Ringkasan
        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Info Filter');
        $writer->addRow(Row::fromValuesWithStyle(['Parameter', 'Keterangan'], $headerStyle));
        $semester = $payload['selectedSemester'] ?? null;
        $writer->addRow(Row::fromValues(['Tahun Ajaran / Semester', $semester ? "{$semester['tahun_ajaran']} · {$semester['nama']}" : '-']));
        $writer->addRow(Row::fromValues(['Rombel / Kelas', $payload['activeKelas']['nama_kelas'] ?? 'Semua Kelas']));
        $writer->addRow(Row::fromValues(['Kategori Filter', (string) ($payload['statusFilterLabel'] ?? '-')]));
        $writer->addRow(Row::fromValues(['Jumlah Santri', (int) ($payload['summary']['total_santri'] ?? 0)]));
        $writer->addRow(Row::fromValues(['Jumlah Mapel Terdampak', (int) ($payload['summary']['total_mapel_terdampak'] ?? 0)]));
        $writer->addRow(Row::fromValues(['Total Kasus Remedial', (int) ($payload['summary']['total_entri'] ?? 0)]));

        $writer->close();

        return $path;
    }
}
