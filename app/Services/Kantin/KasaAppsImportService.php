<?php

namespace App\Services\Kantin;

use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\Santri;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

class KasaAppsImportService
{
    /**
     * Token nama khas laki-laki (Ikhwan) pada data santri Indonesia/Pesantren.
     */
    private const MALE_TOKENS = [
        'muhammad', 'muhamad', 'm.', 'm', 'ahmad', 'abdul', 'abdurrahman', 'ibnu', 'habib',
        'hafidz', 'hafiz', 'ibrahim', 'yusuf', 'zaid', 'adam', 'ali', 'umar', 'utsman',
        'zakariya', 'salman', 'daffa', 'fariz', 'fadhlan', 'fawaz', 'fathir', 'fahri',
        'alfian', 'affan', 'ahsan', 'albarra', 'althaf', 'amhar', 'awaluddin', 'afwu',
        'frandivta', 'ghani', 'ghiyats', 'haidar', 'harisul', 'iftikar', 'iqbal',
        'jalaluddin', 'kamil', 'keanu', 'khairo', 'khoerul', 'mahmud', 'mufadhol',
        'mumtaz', 'nabhan', 'naufal', 'nazhmi', 'nizar', 'putra', 'rafka', 'rafli',
        'razan', 'rifki', 'shidqi', 'syafiq', 'tsaqif', 'wijdan', 'yasir', 'azka',
        'aqil', 'fatih', 'rasya', 'rayhan', 'rizqy', 'rizki', 'akmal',
    ];

    /**
     * Token nama khas perempuan (Akhwat) pada data santri Indonesia/Pesantren.
     */
    private const FEMALE_TOKENS = [
        'afifah', 'afiyah', 'aisyah', 'annisa', 'nisa', 'aqila', 'aqeela', 'ashila',
        'asma', 'athirah', 'audrey', 'azzahra', 'zahra', 'zahira', 'zahrotun', 'zahwa',
        'zulfa', 'daanisha', 'desilva', 'difa', 'fakhira', 'fathimah', 'fatimah', 'febi',
        'fildzah', 'ghaziya', 'haritsa', 'hasna', 'imani', 'izza', 'kamila', 'khairunnisa',
        'khoirunnisa', 'khalisa', 'latiful', 'liyana', 'mahira', 'mima', 'mufida',
        'mustanirah', 'nadillah', 'najwa', 'naqiya', 'nathania', 'naura', 'noviyanti',
        'putri', 'rahmah', 'raisha', 'raqilla', 'rofifah', 'sadna', 'salsabila', 'salwa',
        'salwaa', 'shaliha', 'shidqia', 'siti', 'syafura', 'syahara', 'syukriyyah',
        'tsabita', 'tsalitsa', 'wika', 'binti', 'ayu', 'dewi', 'nurul', 'sri', 'alifa',
    ];

    /**
     * Baca dan analisis data santri dari aplikasi kantin (kasa_apps) tanpa mengubah database akademik.
     *
     * @param  array<string, string>  $genderOverrides  Mapping [nis => 'L'|'P']
     * @return array{
     *     connected: bool,
     *     error: string|null,
     *     total_source: int,
     *     skipped_non_student: int,
     *     items: list<array<string, mixed>>,
     *     summary: array<string, int>
     * }
     */
    public function preview(
        string $connection = 'kantin',
        array $genderOverrides = [],
        bool $includeTrashedSource = false,
    ): array {
        try {
            $query = DB::connection($connection)
                ->table('santris')
                ->select(['id', 'nis', 'nama', 'tingkat_kelas', 'deleted_at'])
                ->orderBy('tingkat_kelas')
                ->orderBy('nis');

            if (! $includeTrashedSource) {
                $query->whereNull('deleted_at');
            }

            $rawRows = $query->get();
        } catch (\Throwable $e) {
            return [
                'connected' => false,
                'error' => 'Gagal terhubung ke database kantin (kasa_apps): '.$e->getMessage(),
                'total_source' => 0,
                'skipped_non_student' => 0,
                'items' => [],
                'summary' => [
                    'ready_new' => 0,
                    'duplicate_nis' => 0,
                    'duplicate_name' => 0,
                    'ikhwan' => 0,
                    'akhwat' => 0,
                ],
            ];
        }

        // Kumpulkan data target saat ini untuk deteksi duplikasi NIS & Nama (termasuk Arsip)
        $existingByNis = [];
        $existingByName = [];
        foreach (Santri::withTrashed()->get(['id', 'nis', 'nisn', 'nama_lengkap', 'jenis_kelamin', 'tingkat_kelas_aktif', 'deleted_at']) as $s) {
            $nisKey = $this->normalizeNis((string) $s->nis);
            if ($nisKey !== '') {
                $existingByNis[$nisKey] = $s;
            }
            $nameKey = $this->normalizeName((string) $s->nama_lengkap);
            if ($nameKey !== '') {
                $existingByName[$nameKey] = $s;
            }
        }

        $seenSourceNis = [];
        $seenSourceNames = [];
        $skippedNonStudent = 0;
        $items = [];

        $readyNew = 0;
        $duplicateNisCount = 0;
        $duplicateNameCount = 0;
        $ikhwanCount = 0;
        $akhwatCount = 0;

        foreach ($rawRows as $row) {
            $nis = $this->normalizeNis((string) ($row->nis ?? ''));
            $nama = $this->cleanName((string) ($row->nama ?? ''));
            $tingkat = is_numeric($row->tingkat_kelas) ? (int) $row->tingkat_kelas : 0;

            if ($this->isNonStudentRow($nis, $nama, $tingkat)) {
                $skippedNonStudent++;
                continue;
            }

            if (mb_strlen($nis) > 30 || mb_strlen($nama) > 150) {
                $skippedNonStudent++;
                continue;
            }

            // Hindari duplikasi internal pada sumber kasa_apps sendiri
            if (isset($seenSourceNis[$nis])) {
                $skippedNonStudent++;
                continue;
            }
            $seenSourceNis[$nis] = true;

            $nameKey = $this->normalizeName($nama);
            $sourceDuplicateName = isset($seenSourceNames[$nameKey]);
            $seenSourceNames[$nameKey] = true;

            $overrideGender = $genderOverrides[$nis] ?? null;
            $gender = in_array($overrideGender, ['L', 'P'], true)
                ? $overrideGender
                : $this->inferJenisKelamin($nama);

            if ($gender === 'P') {
                $akhwatCount++;
            } else {
                $ikhwanCount++;
            }

            $targetByNis = $existingByNis[$nis] ?? null;
            $targetByName = $existingByName[$nameKey] ?? null;

            $conflictType = 'new';
            $conflictDetail = null;

            if ($targetByNis !== null) {
                $conflictType = 'duplicate_nis';
                $duplicateNisCount++;
                $statusSuffix = $targetByNis->trashed() ? ' [Arsip]' : '';
                $conflictDetail = "NIS sudah terdaftar atas nama {$targetByNis->nama_lengkap}{$statusSuffix}";
            } elseif ($sourceDuplicateName || ($targetByName !== null && $this->normalizeNis((string) $targetByName->nis) !== $nis)) {
                $conflictType = 'duplicate_name';
                $duplicateNameCount++;
                $existingOwner = $targetByName
                    ? "atas nama serupa (NIS {$targetByName->nis})"
                    : 'ganda di data sumber kantin';
                $conflictDetail = "Nama identik sudah ada {$existingOwner}";
            } else {
                $readyNew++;
            }

            $items[] = [
                'source_id' => (int) $row->id,
                'nis' => $nis,
                'nama_lengkap' => $nama,
                'tingkat_kelas' => $tingkat,
                'jenjang' => $tingkat <= 9 ? 'wustha' : 'ulya',
                'jenis_kelamin' => $gender,
                'target_kelas_nama' => $this->buildDefaultKelasName($tingkat, $gender),
                'status' => $conflictType,
                'conflict_detail' => $conflictDetail,
                'existing_id' => $targetByNis?->id ?? $targetByName?->id,
                'existing_trashed' => $targetByNis?->trashed() ?? false,
            ];
        }

        return [
            'connected' => true,
            'error' => null,
            'total_source' => $rawRows->count(),
            'skipped_non_student' => $skippedNonStudent,
            'items' => $items,
            'summary' => [
                'ready_new' => $readyNew,
                'duplicate_nis' => $duplicateNisCount,
                'duplicate_name' => $duplicateNameCount,
                'ikhwan' => $ikhwanCount,
                'akhwat' => $akhwatCount,
            ],
        ];
    }

    /**
     * Impor data santri dari aplikasi kantin dengan deduplikasi dan pemisahan kelas Ikhwan/Akhwat.
     *
     * @param  array<string, string>  $genderOverrides  Mapping [nis => 'L'|'P']
     * @param  list<string>|null  $onlyNisList  Jika diisi, hanya mengimpor NIS dalam daftar
     * @return array{
     *     created: int,
     *     updated: int,
     *     skipped: int,
     *     classes_created: int,
     *     skipped_details: list<string>,
     *     error: string|null
     * }
     */
    public function import(
        string $connection = 'kantin',
        string $onDuplicate = 'skip',
        array $genderOverrides = [],
        ?array $onlyNisList = null,
        bool $restoreTrashed = false,
        ?int $tahunAjaranId = null,
    ): array {
        $preview = $this->preview($connection, $genderOverrides);
        if (! $preview['connected']) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'classes_created' => 0,
                'skipped_details' => [],
                'error' => $preview['error'],
            ];
        }

        $tahunAjaran = $tahunAjaranId
            ? TahunAjaran::query()->find($tahunAjaranId)
            : TahunAjaran::query()->where('is_active', true)->first()
                ?? TahunAjaran::query()->orderByDesc('tahun_mulai')->first();

        $onlySet = $onlyNisList !== null
            ? array_flip(array_map(fn (string $n) => $this->normalizeNis($n), $onlyNisList))
            : null;

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $classesCreated = 0;
        $skippedDetails = [];

        DB::transaction(function () use (
            $preview,
            $onDuplicate,
            $restoreTrashed,
            $tahunAjaran,
            $onlySet,
            &$created,
            &$updated,
            &$skipped,
            &$classesCreated,
            &$skippedDetails
        ): void {
            $kelasCache = [];

            foreach ($preview['items'] as $item) {
                $nis = $item['nis'];
                if ($onlySet !== null && ! isset($onlySet[$nis])) {
                    continue;
                }

                $status = $item['status'];

                if ($status === 'duplicate_name') {
                    $skipped++;
                    $skippedDetails[] = "{$nis} ({$item['nama_lengkap']}): {$item['conflict_detail']}";
                    continue;
                }

                if ($status === 'duplicate_nis' && $onDuplicate !== 'update') {
                    $skipped++;
                    $skippedDetails[] = "{$nis} ({$item['nama_lengkap']}): {$item['conflict_detail']}";
                    continue;
                }

                $kelas = null;
                if ($tahunAjaran) {
                    $cacheKey = "{$item['tingkat_kelas']}_{$item['jenis_kelamin']}";
                    if (! isset($kelasCache[$cacheKey])) {
                        [$resolvedKelas, $wasCreated] = $this->resolveOrCreateKelas(
                            $tahunAjaran->id,
                            (int) $item['tingkat_kelas'],
                            (string) $item['jenis_kelamin'],
                        );
                        $kelasCache[$cacheKey] = $resolvedKelas;
                        if ($wasCreated) {
                            $classesCreated++;
                        }
                    }
                    $kelas = $kelasCache[$cacheKey];
                }

                if ($status === 'duplicate_nis') {
                    $existing = Santri::withTrashed()->where('nis', $nis)->first();
                    if (! $existing) {
                        continue;
                    }

                    if ($existing->trashed() && ! $restoreTrashed) {
                        $skipped++;
                        $skippedDetails[] = "{$nis} ({$item['nama_lengkap']}): ada di arsip terhapus (lewati)";
                        continue;
                    }

                    if ($existing->trashed()) {
                        $existing->restore();
                    }

                    $existing->update([
                        'nama_lengkap' => $item['nama_lengkap'],
                        'jenis_kelamin' => $item['jenis_kelamin'],
                        'jenjang_aktif' => $item['jenjang'],
                        'tingkat_kelas_aktif' => $item['tingkat_kelas'],
                        'status_santri' => 'aktif',
                    ]);
                    $santri = $existing;
                    $updated++;
                } else {
                    $santri = Santri::query()->create([
                        'nis' => $nis,
                        'nisn' => null,
                        'nama_lengkap' => $item['nama_lengkap'],
                        'jenis_kelamin' => $item['jenis_kelamin'],
                        'agama' => 'Islam',
                        'jenjang_aktif' => $item['jenjang'],
                        'tingkat_kelas_aktif' => $item['tingkat_kelas'],
                        'status_santri' => 'aktif',
                    ]);
                    $created++;
                }

                if ($kelas) {
                    $this->assignSingleActiveKelas($santri, $kelas);
                }
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'classes_created' => $classesCreated,
            'skipped_details' => $skippedDetails,
            'error' => null,
        ];
    }

    /**
     * Heuristik penentuan jenis kelamin ('L' Ikhwan / 'P' Akhwat) dari nama lengkap santri.
     */
    public function inferJenisKelamin(string $nama): string
    {
        $clean = mb_strtolower(trim($nama));
        $clean = str_replace(['*', ',', '.'], ' ', $clean);
        $tokens = array_values(array_filter(preg_split('/\s+/', $clean) ?: []));

        if ($tokens === []) {
            return 'L';
        }

        // Prefix sangat kuat untuk Putra (contoh: Muhammad ..., Ahmad ..., Abdul ...)
        if (in_array($tokens[0], ['muhammad', 'muhamad', 'm', 'ahmad', 'abdul', 'abdurrahman'], true)) {
            return 'L';
        }

        $maleScore = 0;
        $femaleScore = 0;

        foreach ($tokens as $idx => $token) {
            $weight = $idx === 0 ? 2 : 1;
            if (in_array($token, self::MALE_TOKENS, true)) {
                $maleScore += $weight;
            }
            if (in_array($token, self::FEMALE_TOKENS, true)) {
                $femaleScore += $weight;
            }
        }

        if ($femaleScore > $maleScore) {
            return 'P';
        }

        if ($maleScore > $femaleScore) {
            return 'L';
        }

        return 'L';
    }

    public function buildDefaultKelasName(int $tingkatKelas, string $jenisKelamin): string
    {
        $jenjangLabel = $tingkatKelas <= 9 ? 'Wustha' : 'Ulya';
        $genderLabel = $jenisKelamin === 'P' ? 'Akhwat' : 'Ikhwan';

        return "{$tingkatKelas} {$jenjangLabel} {$genderLabel}";
    }

    /**
     * @return array{0: Kelas, 1: bool}
     */
    private function resolveOrCreateKelas(int $tahunAjaranId, int $tingkatKelas, string $jenisKelamin): array
    {
        $existing = Kelas::query()
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('tingkat_kelas', $tingkatKelas)
            ->where('jenis_kelamin', $jenisKelamin)
            ->orderBy('id')
            ->first();

        if ($existing) {
            return [$existing, false];
        }

        $jenjang = $tingkatKelas <= 9 ? 'wustha' : 'ulya';
        $baseName = $this->buildDefaultKelasName($tingkatKelas, $jenisKelamin);
        $candidateName = $baseName;
        $suffix = 2;

        while (Kelas::query()->where('tahun_ajaran_id', $tahunAjaranId)->where('nama_kelas', $candidateName)->exists()) {
            $candidateName = "{$baseName} {$suffix}";
            $suffix++;
        }

        $created = Kelas::query()->create([
            'tahun_ajaran_id' => $tahunAjaranId,
            'jenjang' => $jenjang,
            'tingkat_kelas' => $tingkatKelas,
            'nama_kelas' => $candidateName,
            'jenis_kelamin' => $jenisKelamin,
            'kkm_default' => 60,
        ]);

        return [$created, true];
    }

    private function assignSingleActiveKelas(Santri $santri, Kelas $kelas): void
    {
        KelasSantri::query()
            ->where('santri_id', $santri->id)
            ->where('kelas_id', '!=', $kelas->id)
            ->where('status', 'aktif')
            ->update(['status' => 'naik_kelas']);

        KelasSantri::query()->updateOrCreate(
            ['kelas_id' => $kelas->id, 'santri_id' => $santri->id],
            ['status' => 'aktif']
        );
    }

    private function isNonStudentRow(string $nis, string $nama, int $tingkatKelas): bool
    {
        if ($nis === '' || $nama === '' || $tingkatKelas < 7 || $tingkatKelas > 12) {
            return true;
        }

        $lowerName = mb_strtolower($nama);
        foreach (['pembeli tunai', 'tunai (cash)', 'cash', 'tamu'] as $blocked) {
            if (str_contains($lowerName, $blocked)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeNis(string $nis): string
    {
        return trim($nis);
    }

    private function cleanName(string $nama): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace('*', '', $nama)) ?? $nama);
    }

    private function normalizeName(string $nama): string
    {
        return mb_strtolower($this->cleanName($nama));
    }
}
