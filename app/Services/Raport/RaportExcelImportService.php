<?php

namespace App\Services\Raport;

use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\MataPelajaran;
use App\Models\PengaturanLembaga;
use App\Models\Raport;
use App\Models\RaportNilai;
use App\Models\Santri;
use App\Models\Semester;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class RaportExcelImportService
{
    private const SUBJECT_ALIASES = [
        'tajwid' => 'Tajwid',
        'nahwu shorof' => 'Nahwu Sharaf',
        'nahwu sharaf' => 'Nahwu Sharaf',
        'fikih ibadah' => 'Fikih Ibadah',
        'fikih muamalah' => 'Fikih Muamalah',
        'fikih kontemporer' => 'Fikih Kontemporer',
        'ilmu balaghoh' => 'Ilmu Balaghoh',
        'ilmu hadits' => 'Ilmu Hadits',
        'studi pemikiran islam' => 'Studi Pemikiran Islam',
        "ulumul qur'an" => "Ulumul Qur'an",
        'amaliyatu tadris' => 'Amaliyatu Tadris',
        'bahasa arab' => 'Bahasa Arab',
        'bahasa indonesia' => 'Bahasa Indonesia',
        'bahasa inggris' => 'Bahasa Inggris',
        'matematika' => 'Matematika',
        'sains' => 'Sains',
        'ips' => 'IPS',
    ];

    private const TAMBAHAN_NAMES = [
        'bahasa indonesia',
        'bahasa inggris',
        'matematika',
        'sains',
        'ips',
    ];

    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly RaportNilaiCalculator $calculator,
    ) {}

    /**
     * Impor berkas Excel Rekap Nilai Akhir (format multi-sheet per rombel dengan PTS, UH 1-4, PAS).
     *
     * @return array{
     *     sheets_processed: int,
     *     students_matched: int,
     *     scores_saved: int,
     *     mapels_created: int,
     *     skipped_students: list<string>,
     *     skipped_sheets: list<string>,
     *     error: string|null
     * }
     */
    public function import(string $filePath, ?int $semesterId = null, ?int $actingUserId = null): array
    {
        if (! is_file($filePath)) {
            return [
                'sheets_processed' => 0,
                'students_matched' => 0,
                'scores_saved' => 0,
                'mapels_created' => 0,
                'skipped_students' => [],
                'skipped_sheets' => [],
                'error' => "Berkas tidak ditemukan: {$filePath}",
            ];
        }

        $semester = $semesterId
            ? Semester::query()->find($semesterId)
            : Semester::query()->where('is_active', true)->first();

        if (! $semester) {
            return [
                'sheets_processed' => 0,
                'students_matched' => 0,
                'scores_saved' => 0,
                'mapels_created' => 0,
                'skipped_students' => [],
                'skipped_sheets' => [],
                'error' => 'Periode semester aktif belum ditemukan.',
            ];
        }

        if ($semester->is_locked) {
            return [
                'sheets_processed' => 0,
                'students_matched' => 0,
                'scores_saved' => 0,
                'mapels_created' => 0,
                'skipped_students' => [],
                'skipped_sheets' => [],
                'error' => "Semester {$semester->nama} sudah dikunci.",
            ];
        }

        $sheets = $this->readWorkbookSheets($filePath);
        $lembaga = PengaturanLembaga::query()->first();
        $bobotUh = $lembaga?->bobot_uh_default ?? 40;
        $bobotPts = $lembaga?->bobot_pts_default ?? 30;
        $bobotPas = $lembaga?->bobot_pas_default ?? 30;

        $sheetsProcessed = 0;
        $studentsMatched = 0;
        $scoresSaved = 0;
        $mapelsCreated = 0;
        $skippedStudents = [];
        $skippedSheets = [];
        $affectedKelasIds = [];

        DB::transaction(function () use (
            $sheets,
            $semester,
            $bobotUh,
            $bobotPts,
            $bobotPas,
            $actingUserId,
            &$sheetsProcessed,
            &$studentsMatched,
            &$scoresSaved,
            &$mapelsCreated,
            &$skippedStudents,
            &$skippedSheets,
            &$affectedKelasIds
        ): void {
            foreach ($sheets as $sheetName => $rows) {
                $target = $this->parseSheetTarget($sheetName);
                if (! $target) {
                    $skippedSheets[] = $sheetName;
                    continue;
                }

                $kelas = Kelas::query()
                    ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                    ->where('tingkat_kelas', $target['tingkat'])
                    ->where('jenis_kelamin', $target['gender'])
                    ->orderBy('id')
                    ->first();

                if (! $kelas) {
                    $skippedSheets[] = "{$sheetName} (rombel tidak ditemukan)";
                    continue;
                }

                $compIdx = $this->findComponentHeaderRowIndex($rows);
                if ($compIdx === null || $compIdx < 1) {
                    $skippedSheets[] = "{$sheetName} (header PTS/UH tidak ditemukan)";
                    continue;
                }

                $nameRow = $rows[$compIdx - 1];
                $roster = $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $actingUserId);

                // Petakan kolom Excel ke Raport santri dalam kelas target
                $columnRaports = [];
                for ($c = 2; $c < count($nameRow); $c += 7) {
                    $rawStudentName = trim((string) ($nameRow[$c] ?? ''));
                    if ($rawStudentName === '') {
                        continue;
                    }

                    $matched = $this->matchRosterEntry($rawStudentName, $roster);
                    if (! $matched) {
                        $skippedStudents[] = "{$sheetName}: {$rawStudentName}";
                        continue;
                    }

                    /** @var Raport $raport */
                    $raport = $matched['raport'];
                    if ($raport->status !== 'draft') {
                        continue;
                    }

                    $columnRaports[$c] = $raport;
                    $studentsMatched++;
                }

                $inTambahan = false;
                $urutan = 0;
                $existingMapels = MataPelajaran::query()->get()->keyBy(fn (MataPelajaran $m) => mb_strtolower(trim($m->nama)));

                for ($r = $compIdx + 1; $r < count($rows); $r++) {
                    $c0 = trim((string) ($rows[$r][0] ?? ''));
                    $c1 = trim((string) ($rows[$r][1] ?? ''));

                    if (strtoupper($c0) === 'TAMBAHAN' || strtoupper($c1) === 'TAMBAHAN') {
                        $inTambahan = true;
                        continue;
                    }

                    if ($c1 === '' || strtoupper($c1) === 'POKOK') {
                        continue;
                    }

                    $urutan++;
                    $canonicalName = $this->canonicalSubjectName($c1);
                    $lowerKey = mb_strtolower($canonicalName);
                    $kategori = ($inTambahan || in_array($lowerKey, self::TAMBAHAN_NAMES, true))
                        ? 'tambahan'
                        : 'pokok';

                    /** @var ?MataPelajaran $mapel */
                    $mapel = $existingMapels->get($lowerKey);
                    if (! $mapel) {
                        $mapel = MataPelajaran::query()->create([
                            'kode' => $this->generateUniqueKode($canonicalName),
                            'nama' => $canonicalName,
                            'kategori' => $kategori,
                            'is_active' => true,
                        ]);
                        $existingMapels->put($lowerKey, $mapel);
                        $mapelsCreated++;
                    }

                    $km = KelasMataPelajaran::query()->firstOrCreate(
                        [
                            'kelas_id' => $kelas->id,
                            'semester_id' => $semester->id,
                            'mata_pelajaran_id' => $mapel->id,
                        ],
                        [
                            'kkm' => $kelas->kkm_default,
                            'bobot_uh' => $bobotUh,
                            'bobot_pts' => $bobotPts,
                            'bobot_pas' => $bobotPas,
                            'urutan' => $urutan,
                            'status_input' => 'belum_mulai',
                        ]
                    );

                    if ($km->status_input === 'terkunci') {
                        continue;
                    }

                    $rowSaved = 0;
                    foreach ($columnRaports as $colIdx => $raport) {
                        $pts = $this->parseScore($rows[$r][$colIdx] ?? null);
                        $uh1 = $this->parseScore($rows[$r][$colIdx + 1] ?? null);
                        $uh2 = $this->parseScore($rows[$r][$colIdx + 2] ?? null);
                        $uh3 = $this->parseScore($rows[$r][$colIdx + 3] ?? null);
                        $uh4 = $this->parseScore($rows[$r][$colIdx + 4] ?? null);
                        $pas = $this->parseScore($rows[$r][$colIdx + 5] ?? null);

                        if ($pts === null && $uh1 === null && $uh2 === null && $uh3 === null && $uh4 === null && $pas === null) {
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
                        $nilai->updated_by = $actingUserId;

                        $this->calculator->populateComputedFields($nilai, $km)->save();
                        $scoresSaved++;
                        $rowSaved++;
                    }

                    if ($rowSaved > 0 && $km->status_input === 'belum_mulai') {
                        $km->update(['status_input' => 'proses']);
                    }
                }

                $sheetsProcessed++;
                $affectedKelasIds[$kelas->id] = true;
            }
        });

        foreach (array_keys($affectedKelasIds) as $kelasId) {
            $this->calculator->recalculateKelasRanking((int) $kelasId, $semester->id);
        }

        return [
            'sheets_processed' => $sheetsProcessed,
            'students_matched' => $studentsMatched,
            'scores_saved' => $scoresSaved,
            'mapels_created' => $mapelsCreated,
            'skipped_students' => $skippedStudents,
            'skipped_sheets' => $skippedSheets,
            'error' => null,
        ];
    }

    /**
     * @return array<string, list<list<string>>>
     */
    private function readWorkbookSheets(string $filePath): array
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
     * @return ?array{tingkat: int, gender: string}
     */
    private function parseSheetTarget(string $sheetName): ?array
    {
        if (preg_match('/(\d+)/', $sheetName, $m) !== 1) {
            return null;
        }

        $tingkat = (int) $m[1];
        if ($tingkat < 7 || $tingkat > 12) {
            return null;
        }

        $gender = preg_match('/\b(akhwat|putri)\b/i', $sheetName) === 1 ? 'P' : 'L';

        return ['tingkat' => $tingkat, 'gender' => $gender];
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function findComponentHeaderRowIndex(array $rows): ?int
    {
        foreach ($rows as $idx => $cells) {
            $c2 = strtoupper(trim((string) ($cells[2] ?? '')));
            $c3 = strtoupper(trim((string) ($cells[3] ?? '')));
            if ($c2 === 'PTS' && str_starts_with($c3, 'UH')) {
                return $idx;
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, array{kelas_santri: mixed, santri: Santri, raport: Raport}>  $roster
     * @return ?array{kelas_santri: mixed, santri: Santri, raport: Raport}
     */
    private function matchRosterEntry(string $excelName, Collection $roster): ?array
    {
        $targetTokens = $this->tokenizeName($excelName);
        if ($targetTokens === []) {
            return null;
        }
        $targetCompact = implode('', $targetTokens);

        // 1. Exact compact match
        foreach ($roster as $entry) {
            $dbTokens = $this->tokenizeName($entry['santri']->nama_lengkap);
            if (implode('', $dbTokens) === $targetCompact) {
                return $entry;
            }
        }

        // 2. All tokens of shorter name present in the other (min 2 tokens, e.g. "Aisyah Assalamah" vs "Aisyah Aqila Assalamah")
        foreach ($roster as $entry) {
            $dbTokens = $this->tokenizeName($entry['santri']->nama_lengkap);
            $shorter = count($targetTokens) <= count($dbTokens) ? $targetTokens : $dbTokens;
            $longer = count($targetTokens) <= count($dbTokens) ? $dbTokens : $targetTokens;

            if (count($shorter) >= 2 && array_diff($shorter, $longer) === []) {
                return $entry;
            }
        }

        // 3. Typo tolerance strictly inside target class roster (Levenshtein <= 4, or >= 2 shared trailing tokens)
        $best = null;
        $bestDistance = 5;

        foreach ($roster as $entry) {
            $dbTokens = $this->tokenizeName($entry['santri']->nama_lengkap);
            $dbCompact = implode('', $dbTokens);
            $dist = levenshtein(substr($targetCompact, 0, 80), substr($dbCompact, 0, 80));

            if ($dist < $bestDistance) {
                $bestDistance = $dist;
                $best = $entry;
            }

            if (count($targetTokens) >= 3 && count($dbTokens) >= 3) {
                $shared = array_intersect($targetTokens, $dbTokens);
                if (count($shared) >= count($targetTokens) - 1 && count($shared) >= 2) {
                    return $entry;
                }
            }
        }

        return $best;
    }

    /**
     * @return list<string>
     */
    private function tokenizeName(string $name): array
    {
        $normalized = mb_strtolower(trim($name));
        $normalized = str_replace(['.', ',', '-', "'", '`'], ' ', $normalized);
        $tokens = array_values(array_filter(preg_split('/\s+/', $normalized) ?: []));

        if ($tokens !== [] && in_array($tokens[0], ['m', 'moch', 'mochamad', 'muhamad'], true)) {
            $tokens[0] = 'muhammad';
        }

        return $tokens;
    }

    private function canonicalSubjectName(string $rawName): string
    {
        $trimmed = trim(preg_replace('/\s+/', ' ', $rawName) ?? $rawName);
        $lower = mb_strtolower($trimmed);

        return self::SUBJECT_ALIASES[$lower] ?? $trimmed;
    }

    private function generateUniqueKode(string $subjectName): string
    {
        $words = array_values(array_filter(preg_split('/\s+/', strtoupper($subjectName)) ?: []));
        $base = count($words) >= 2
            ? substr($words[0], 0, 2).substr($words[1], 0, 2)
            : substr($words[0] ?? 'MPL', 0, 4);
        $base = preg_replace('/[^A-Z0-9]/', '', $base) ?: 'MPL';

        $candidate = $base;
        $counter = 2;
        while (MataPelajaran::query()->where('kode', $candidate)->exists()) {
            $candidate = substr($base, 0, 3).$counter;
            $counter++;
        }

        return $candidate;
    }

    private function parseScore(mixed $raw): ?float
    {
        if ($raw === null) {
            return null;
        }
        $str = trim((string) $raw);
        if ($str === '' || ! is_numeric($str)) {
            return null;
        }

        $val = round((float) $str, 2);
        if ($val < 0 || $val > 100) {
            return null;
        }

        return $val;
    }
}
