<?php

namespace App\Services\Tahfidz;

use App\Models\Santri;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzProfil;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class TahfidzSheetImportService
{
    /**
     * Hasilkan template Excel untuk impor profil tahfidz & penempatan halaqah.
     */
    public function generateTemplateXlsx(): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'template_tahfidz_'.uniqid().'.xlsx';

        $options = new XlsxWriterOptions;
        $options->setColumnWidth(16, 1, 3, 4, 5, 7, 9);
        $options->setColumnWidth(28, 2, 6, 8);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );

        $writer->getCurrentSheet()->setName('MASTER DATABASE');
        $writer->addRow(Row::fromValuesWithStyle([
            'NIS',
            'Nama Santri',
            'Jenis Kelamin',
            'Kelas',
            'Mustawa',
            'Pembimbing',
            'Total Hafalan',
            'Rincian Hafalan',
            'Juz Saat ini',
        ], $headerStyle));

        $writer->addRow(Row::fromValues([
            '2608002',
            'Salman Musyaffa',
            'BANIN',
            '8',
            'II',
            'Ust Syukron',
            '3 Juz',
            '1 - 3',
            '3',
        ]));

        $writer->addRow(Row::fromValues([
            '',
            'Asma Syukriyyah',
            'BANAT',
            '9',
            'II',
            'Ustdazah Maya Handayani, S.E',
            '6 Juz',
            '30-27, 1,2',
            '2',
        ]));

        $writer->close();

        return $path;
    }

    /**
     * Parse file ekspor Google Sheet (.xlsx / .csv) dan cocokkan nama santri ke database akademik.
     *
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     summary: array{total: int, matched: int, suggested: int, unmatched: int}
     * }
     */
    public function parseAndMatch(UploadedFile $file): array
    {
        $rawRows = $this->readRows($file);
        if ($rawRows === []) {
            return [
                'rows' => [],
                'summary' => ['total' => 0, 'matched' => 0, 'suggested' => 0, 'unmatched' => 0],
            ];
        }

        $headerRow = array_map(fn ($v) => $this->normalizeHeader((string) $v), $rawRows[0]);
        $colMap = $this->resolveColumnMap($headerRow);

        $santris = Santri::query()
            ->where('status_santri', 'aktif')
            ->get(['id', 'nis', 'nama_lengkap', 'jenis_kelamin', 'tingkat_kelas_aktif']);

        $santrisByNis = $santris->keyBy(fn (Santri $s) => strtolower(trim($s->nis)));
        $santrisNormalized = $santris->map(fn (Santri $s) => [
            'santri' => $s,
            'norm' => $this->normalizeName($s->nama_lengkap),
        ]);

        $mustawas = TahfidzMustawa::query()->orderBy('urutan')->get();
        $mustawaByRomawi = $mustawas->keyBy(fn (TahfidzMustawa $m) => strtoupper(trim($m->angka_romawi)));
        $mustawaByKode = $mustawas->keyBy(fn (TahfidzMustawa $m) => strtoupper(trim($m->kode)));

        $users = User::query()
            ->where('is_active', true)
            ->get(['id', 'nama_lengkap'])
            ->map(fn (User $u) => [
                'user' => $u,
                'norm' => $this->normalizeName($u->nama_lengkap),
            ]);

        $parsed = [];
        $summary = ['total' => 0, 'matched' => 0, 'suggested' => 0, 'unmatched' => 0];

        foreach (array_slice($rawRows, 1) as $idx => $cells) {
            $namaSheet = trim((string) ($cells[$colMap['nama']] ?? ''));
            if ($namaSheet === '') {
                continue;
            }

            $nisSheet = $colMap['nis'] !== null ? trim((string) ($cells[$colMap['nis']] ?? '')) : '';
            $genderRaw = strtoupper(trim((string) ($cells[$colMap['gender']] ?? '')));
            $jenisKelamin = match (true) {
                in_array($genderRaw, ['P', 'BANAT', 'AKHWAT', 'PEREMPUAN'], true) => 'P',
                in_array($genderRaw, ['L', 'BANIN', 'IKHWAN', 'LAKI-LAKI'], true) => 'L',
                default => null,
            };

            $kelasRaw = trim((string) ($cells[$colMap['kelas']] ?? ''));
            $mustawaRaw = strtoupper(trim((string) ($cells[$colMap['mustawa']] ?? '')));
            $pembimbingRaw = trim((string) ($cells[$colMap['pembimbing']] ?? ''));
            $totalHafalanRaw = trim((string) ($cells[$colMap['total_hafalan']] ?? ''));
            $rincianHafalan = trim((string) ($cells[$colMap['rincian_hafalan']] ?? ''));
            $juzSaatIniRaw = trim((string) ($cells[$colMap['juz_saat_ini']] ?? ''));

            // Match Mustawa (I..VI, -, 1..6)
            $mustawa = $this->resolveMustawa($mustawaRaw, $mustawaByRomawi, $mustawaByKode, $mustawas);

            // Match Pembimbing / Muhaffizh
            $muhaffizh = $this->matchUser($pembimbingRaw, $users);

            // Match Santri (NIS first, then exact normalized name, then fuzzy)
            $matchResult = $this->matchSantri($nisSheet, $namaSheet, $santrisByNis, $santrisNormalized);
            $matchedSantri = $matchResult['santri'];
            $matchStatus = $matchResult['status'];

            $summary['total']++;
            $summary[$matchStatus]++;

            $parsed[] = [
                'row_number' => $idx + 2,
                'nis_sheet' => $nisSheet,
                'nama_sheet' => $namaSheet,
                'jenis_kelamin' => $jenisKelamin ?? $matchedSantri?->jenis_kelamin ?? 'L',
                'kelas_sheet' => $kelasRaw,
                'mustawa_raw' => $mustawaRaw,
                'mustawa_id' => $mustawa?->id,
                'mustawa_nama' => $mustawa?->nama ?? 'Belum cocok',
                'pembimbing_raw' => $pembimbingRaw,
                'muhaffizh_id' => $muhaffizh?->id,
                'muhaffizh_nama' => $muhaffizh?->nama_lengkap,
                'total_hafalan_juz' => $this->parseJuzNumeric($totalHafalanRaw),
                'rincian_hafalan' => $rincianHafalan,
                'juz_saat_ini' => $this->parseFirstInt($juzSaatIniRaw),
                'santri_id' => $matchedSantri?->id,
                'matched_santri_nama' => $matchedSantri?->nama_lengkap,
                'matched_santri_nis' => $matchedSantri?->nis,
                'match_status' => $matchStatus,
                'similarity' => $matchResult['similarity'],
            ];
        }

        return [
            'rows' => $parsed,
            'summary' => $summary,
        ];
    }

    /**
     * Eksekusi penyimpanan hasil pratinjau impor ke halaqah & profil tahfidz.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{imported: int, skipped: int, halaqahs_created: int}
     */
    public function commitImport(int $tahunAjaranId, array $rows, int $actorId): array
    {
        $mustawasById = TahfidzMustawa::query()->get()->keyBy('id');
        $muhaffizhNames = User::query()->pluck('nama_lengkap', 'id');

        $imported = 0;
        $skipped = 0;
        $halaqahsCreated = 0;

        DB::transaction(function () use (
            $tahunAjaranId,
            $rows,
            $actorId,
            $mustawasById,
            $muhaffizhNames,
            &$imported,
            &$skipped,
            &$halaqahsCreated
        ): void {
            foreach ($rows as $row) {
                $santriId = ! empty($row['santri_id']) ? (int) $row['santri_id'] : null;
                $mustawaId = ! empty($row['mustawa_id']) ? (int) $row['mustawa_id'] : null;

                if (! $santriId || ! $mustawaId) {
                    $skipped++;

                    continue;
                }

                $santri = Santri::query()->find($santriId);
                $mustawa = $mustawasById->get($mustawaId);
                if (! $santri || ! $mustawa) {
                    $skipped++;

                    continue;
                }

                $muhaffizhId = ! empty($row['muhaffizh_id']) ? (int) $row['muhaffizh_id'] : null;
                $gender = $santri->jenis_kelamin === 'P' ? 'P' : 'L';
                $genderLabel = $gender === 'P' ? 'Banat' : 'Banin';

                $halaqahQuery = TahfidzHalaqah::query()
                    ->where('tahun_ajaran_id', $tahunAjaranId)
                    ->where('mustawa_id', $mustawa->id)
                    ->where('jenis_kelamin', $gender);

                if ($muhaffizhId) {
                    $halaqahQuery->where('muhaffizh_id', $muhaffizhId);
                } else {
                    $halaqahQuery->whereNull('muhaffizh_id');
                }

                $halaqah = $halaqahQuery->first();
                if (! $halaqah) {
                    $pembimbingLabel = $muhaffizhId
                        ? ($muhaffizhNames->get($muhaffizhId) ?? 'Pembimbing')
                        : 'Umum';
                    $romawi = $mustawa->angka_romawi === '-' ? 'Khatam' : "Mustawa {$mustawa->angka_romawi}";
                    $baseName = mb_substr("Halaqah {$pembimbingLabel} - {$romawi} ({$genderLabel})", 0, 95);
                    $namaHalaqah = $baseName;
                    $suffix = 2;
                    while (
                        TahfidzHalaqah::query()
                            ->where('tahun_ajaran_id', $tahunAjaranId)
                            ->where('nama_halaqah', $namaHalaqah)
                            ->exists()
                    ) {
                        $namaHalaqah = mb_substr($baseName, 0, 90)." #{$suffix}";
                        $suffix++;
                    }

                    $halaqah = TahfidzHalaqah::query()->create([
                        'tahun_ajaran_id' => $tahunAjaranId,
                        'mustawa_id' => $mustawa->id,
                        'nama_halaqah' => $namaHalaqah,
                        'jenis_kelamin' => $gender,
                        'muhaffizh_id' => $muhaffizhId,
                        'is_active' => true,
                    ]);
                    $halaqahsCreated++;
                }

                TahfidzHalaqahSantri::query()
                    ->where('tahun_ajaran_id', $tahunAjaranId)
                    ->where('santri_id', $santri->id)
                    ->where('halaqah_id', '!=', $halaqah->id)
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'tanggal_keluar' => now()->toDateString(),
                    ]);

                TahfidzHalaqahSantri::query()->updateOrCreate(
                    [
                        'halaqah_id' => $halaqah->id,
                        'santri_id' => $santri->id,
                    ],
                    [
                        'tahun_ajaran_id' => $tahunAjaranId,
                        'tanggal_gabung' => now()->toDateString(),
                        'tanggal_keluar' => null,
                        'is_active' => true,
                    ]
                );

                $totalJuz = (float) ($row['total_hafalan_juz'] ?? 0);
                $juzSaatIni = ! empty($row['juz_saat_ini']) ? (int) $row['juz_saat_ini'] : null;
                if ($juzSaatIni !== null && ($juzSaatIni < 1 || $juzSaatIni > 30)) {
                    $juzSaatIni = null;
                }

                TahfidzProfil::query()->updateOrCreate(
                    ['santri_id' => $santri->id],
                    [
                        'mustawa_aktif_id' => $mustawa->id,
                        'muhaffizh_aktif_id' => $muhaffizhId,
                        'total_hafalan_juz' => min(30.0, max(0.0, $totalJuz)),
                        'rincian_hafalan' => ($row['rincian_hafalan'] ?? '') !== '' ? trim((string) $row['rincian_hafalan']) : null,
                        'juz_saat_ini' => $juzSaatIni,
                        'is_khatam' => $mustawa->kode === 'KHATAM' || $totalJuz >= 30.0,
                        'updated_by' => $actorId,
                    ]
                );

                $imported++;
            }
        });

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'halaqahs_created' => $halaqahsCreated,
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readRows(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $reader = $ext === 'csv' ? new CsvReader : new XlsxReader;
        $reader->open($file->getRealPath());

        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $cells = $row->toArray();
                $nonEmpty = array_filter($cells, fn ($v) => trim((string) $v) !== '');
                if ($nonEmpty !== []) {
                    $rows[] = $cells;
                }
            }
            break;
        }

        $reader->close();

        return $rows;
    }

    private function normalizeHeader(string $header): string
    {
        $clean = strtolower(trim($header));

        return (string) preg_replace('/\s+/', ' ', $clean);
    }

    /**
     * @param  array<int, string>  $headers
     * @return array{
     *     nis: ?int,
     *     nama: int,
     *     gender: ?int,
     *     kelas: ?int,
     *     mustawa: ?int,
     *     pembimbing: ?int,
     *     total_hafalan: ?int,
     *     rincian_hafalan: ?int,
     *     juz_saat_ini: ?int
     * }
     */
    private function resolveColumnMap(array $headers): array
    {
        $find = function (array $candidates) use ($headers): ?int {
            foreach ($candidates as $candidate) {
                foreach ($headers as $idx => $h) {
                    if ($h === $candidate || str_contains($h, $candidate)) {
                        return $idx;
                    }
                }
            }

            return null;
        };

        $namaIdx = $find(['nama santri', 'nama lengkap', 'nama']);
        if ($namaIdx === null) {
            $namaIdx = 0;
        }

        return [
            'nis' => $find(['nis']),
            'nama' => $namaIdx,
            'gender' => $find(['jenis kelamin', 'banin/banat', 'gender']),
            'kelas' => $find(['kelas']),
            'mustawa' => $find(['mustawa']),
            'pembimbing' => $find(['pembimbing', 'muhaffizh', 'musyrifah', 'musyrif']),
            'total_hafalan' => $find(['total hafalan']),
            'rincian_hafalan' => $find(['rincian hafalan']),
            'juz_saat_ini' => $find(['juz saat ini']),
        ];
    }

    private function normalizeName(string $name): string
    {
        $lower = strtolower(trim($name));
        $stripped = (string) preg_replace('/\b(ustadzah|ustdzah|ustadz|ustzh|ust|s\.e|lc|a\.md|s\.pd|s\.t)\b/i', ' ', $lower);
        $alnum = (string) preg_replace('/[^a-z0-9\s]/', ' ', $stripped);

        return trim((string) preg_replace('/\s+/', ' ', $alnum));
    }

    private function resolveMustawa(string $raw, $byRomawi, $byKode, $all): ?TahfidzMustawa
    {
        if ($raw === '' || $raw === '-') {
            return $byKode->get('KHATAM');
        }

        if ($byRomawi->has($raw)) {
            return $byRomawi->get($raw);
        }

        if ($byKode->has($raw)) {
            return $byKode->get($raw);
        }

        if (is_numeric($raw)) {
            return $all->firstWhere('urutan', (int) $raw);
        }

        return null;
    }

    private function matchUser(string $raw, $users): ?User
    {
        $norm = $this->normalizeName($raw);
        if ($norm === '') {
            return null;
        }

        foreach ($users as $item) {
            if ($item['norm'] === $norm || str_contains($item['norm'], $norm) || str_contains($norm, $item['norm'])) {
                return $item['user'];
            }
        }

        return null;
    }

    /**
     * @return array{santri: ?Santri, status: string, similarity: int}
     */
    private function matchSantri(string $nis, string $nama, $byNis, $normalizedList): array
    {
        if ($nis !== '' && $byNis->has(strtolower($nis))) {
            return [
                'santri' => $byNis->get(strtolower($nis)),
                'status' => 'matched',
                'similarity' => 100,
            ];
        }

        $norm = $this->normalizeName($nama);
        if ($norm === '') {
            return ['santri' => null, 'status' => 'unmatched', 'similarity' => 0];
        }

        foreach ($normalizedList as $entry) {
            if ($entry['norm'] === $norm) {
                return [
                    'santri' => $entry['santri'],
                    'status' => 'matched',
                    'similarity' => 100,
                ];
            }
        }

        $best = null;
        $bestPercent = 0.0;
        foreach ($normalizedList as $entry) {
            similar_text($norm, $entry['norm'], $percent);
            if ($percent > $bestPercent) {
                $bestPercent = $percent;
                $best = $entry['santri'];
            }
        }

        if ($best && $bestPercent >= 78.0) {
            return [
                'santri' => $best,
                'status' => 'suggested',
                'similarity' => (int) round($bestPercent),
            ];
        }

        return ['santri' => null, 'status' => 'unmatched', 'similarity' => (int) round($bestPercent)];
    }

    private function parseJuzNumeric(string $raw): float
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)/', $raw, $matches)) {
            return (float) str_replace(',', '.', $matches[1]);
        }

        return 0.0;
    }

    private function parseFirstInt(string $raw): ?int
    {
        if (preg_match('/(\d+)/', $raw, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }
}
