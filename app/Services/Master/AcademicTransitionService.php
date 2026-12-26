<?php

namespace App\Services\Master;

use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\Raport;
use App\Models\RaportNilai;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Services\Raport\RaportNilaiCalculator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicTransitionService
{
    public function __construct(
        private readonly RaportNilaiCalculator $calculator,
    ) {}

    /**
     * Salin plotting mata pelajaran dari semester sumber ke semester target secara idempoten.
     *
     * @return array{kelas_count: int, added: int, updated: int}
     */
    public function cloneMapelBetweenSemesters(
        Semester $sourceSemester,
        Semester $targetSemester,
        ?int $onlyKelasId = null,
        bool $syncUnstartedDetails = false,
    ): array {
        if ($sourceSemester->id === $targetSemester->id) {
            throw ValidationException::withMessages([
                'source_semester_id' => 'Semester sumber dan semester tujuan tidak boleh sama.',
            ]);
        }

        if ($targetSemester->is_locked) {
            throw ValidationException::withMessages([
                'semester_id' => "Semester {$targetSemester->nama} sudah dikunci sehingga plotting mapel tidak dapat diubah.",
            ]);
        }

        $targetKelasQuery = Kelas::query()
            ->where('tahun_ajaran_id', $targetSemester->tahun_ajaran_id)
            ->orderBy('tingkat_kelas')
            ->orderBy('nama_kelas');

        if ($onlyKelasId !== null) {
            $targetKelasQuery->where('id', $onlyKelasId);
        }

        $targetKelasList = $targetKelasQuery->get();
        if ($targetKelasList->isEmpty()) {
            return ['kelas_count' => 0, 'added' => 0, 'updated' => 0];
        }

        $sameTahunAjaran = (int) $sourceSemester->tahun_ajaran_id === (int) $targetSemester->tahun_ajaran_id;
        $sourceKelasByName = $sameTahunAjaran
            ? collect()
            : Kelas::query()
                ->where('tahun_ajaran_id', $sourceSemester->tahun_ajaran_id)
                ->get()
                ->keyBy(fn (Kelas $k) => mb_strtolower(trim($k->nama_kelas)));

        $sourceKelasIds = $sameTahunAjaran
            ? $targetKelasList->pluck('id')->all()
            : $targetKelasList
                ->map(fn (Kelas $k) => $sourceKelasByName->get(mb_strtolower(trim($k->nama_kelas)))?->id)
                ->filter()
                ->values()
                ->all();

        if ($sourceKelasIds === []) {
            return ['kelas_count' => 0, 'added' => 0, 'updated' => 0];
        }

        $sourceMapelsByKelas = KelasMataPelajaran::query()
            ->where('semester_id', $sourceSemester->id)
            ->whereIn('kelas_id', $sourceKelasIds)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->groupBy('kelas_id');

        $existingTargetMap = KelasMataPelajaran::query()
            ->withExists('raportNilais')
            ->where('semester_id', $targetSemester->id)
            ->whereIn('kelas_id', $targetKelasList->pluck('id')->all())
            ->get()
            ->keyBy(fn (KelasMataPelajaran $km) => "{$km->kelas_id}-{$km->mata_pelajaran_id}");

        $added = 0;
        $updated = 0;
        $touchedKelasIds = [];

        DB::transaction(function () use (
            $targetKelasList,
            $sameTahunAjaran,
            $sourceKelasByName,
            $sourceMapelsByKelas,
            $existingTargetMap,
            $targetSemester,
            $syncUnstartedDetails,
            &$added,
            &$updated,
            &$touchedKelasIds
        ): void {
            foreach ($targetKelasList as $targetKelas) {
                $sourceKelasId = $sameTahunAjaran
                    ? $targetKelas->id
                    : $sourceKelasByName->get(mb_strtolower(trim($targetKelas->nama_kelas)))?->id;

                if (! $sourceKelasId) {
                    continue;
                }

                /** @var Collection<int, KelasMataPelajaran> $srcItems */
                $srcItems = $sourceMapelsByKelas->get($sourceKelasId, collect());
                if ($srcItems->isEmpty()) {
                    continue;
                }

                foreach ($srcItems as $src) {
                    $key = "{$targetKelas->id}-{$src->mata_pelajaran_id}";
                    /** @var ?KelasMataPelajaran $existing */
                    $existing = $existingTargetMap->get($key);

                    if (! $existing) {
                        KelasMataPelajaran::query()->create([
                            'kelas_id' => $targetKelas->id,
                            'semester_id' => $targetSemester->id,
                            'mata_pelajaran_id' => $src->mata_pelajaran_id,
                            'guru_pengampu_id' => $src->guru_pengampu_id,
                            'kkm' => $src->kkm,
                            'bobot_uh' => $src->bobot_uh,
                            'bobot_pts' => $src->bobot_pts,
                            'bobot_pas' => $src->bobot_pas,
                            'urutan' => $src->urutan,
                            'status_input' => 'belum_mulai',
                            'submitted_at' => null,
                            'submitted_by' => null,
                        ]);
                        $added++;
                        $touchedKelasIds[$targetKelas->id] = true;
                    } elseif (
                        $syncUnstartedDetails
                        && $existing->status_input === 'belum_mulai'
                        && ! $existing->raport_nilais_exists
                    ) {
                        $existing->update([
                            'guru_pengampu_id' => $src->guru_pengampu_id,
                            'kkm' => $src->kkm,
                            'bobot_uh' => $src->bobot_uh,
                            'bobot_pts' => $src->bobot_pts,
                            'bobot_pas' => $src->bobot_pas,
                            'urutan' => $src->urutan,
                        ]);
                        $updated++;
                        $touchedKelasIds[$targetKelas->id] = true;
                    }
                }
            }
        });

        return [
            'kelas_count' => count($touchedKelasIds),
            'added' => $added,
            'updated' => $updated,
        ];
    }

    /**
     * Salin struktur rombel (dan opsional plotting mapel) dari Tahun Ajaran sumber ke Tahun Ajaran tujuan.
     *
     * @return array{kelas_created: int, kelas_skipped: int, mapels_added: int}
     */
    public function cloneRombelAndMapelToTahunAjaran(
        TahunAjaran $sourceTa,
        TahunAjaran $targetTa,
        bool $includeMapels = true,
        ?Semester $targetSemester = null,
    ): array {
        if ($sourceTa->id === $targetTa->id) {
            throw ValidationException::withMessages([
                'source_tahun_ajaran_id' => 'Tahun ajaran sumber dan tujuan tidak boleh sama.',
            ]);
        }

        $sourceKelasList = Kelas::query()
            ->where('tahun_ajaran_id', $sourceTa->id)
            ->orderBy('tingkat_kelas')
            ->orderBy('nama_kelas')
            ->get();

        if ($sourceKelasList->isEmpty()) {
            return ['kelas_created' => 0, 'kelas_skipped' => 0, 'mapels_added' => 0];
        }

        $existingTargetByName = Kelas::query()
            ->where('tahun_ajaran_id', $targetTa->id)
            ->get()
            ->keyBy(fn (Kelas $k) => mb_strtolower(trim($k->nama_kelas)));

        $sourceSemester = Semester::query()
            ->where('tahun_ajaran_id', $sourceTa->id)
            ->orderBy('kode_angka')
            ->first();

        $targetSemesters = $targetSemester
            ? collect([$targetSemester])
            : Semester::query()
                ->where('tahun_ajaran_id', $targetTa->id)
                ->where('is_locked', false)
                ->orderBy('kode_angka')
                ->get();

        $kelasCreated = 0;
        $kelasSkipped = 0;
        $mapelsAdded = 0;

        DB::transaction(function () use (
            $sourceKelasList,
            $existingTargetByName,
            $targetTa,
            $includeMapels,
            $sourceSemester,
            $targetSemesters,
            &$kelasCreated,
            &$kelasSkipped,
            &$mapelsAdded
        ): void {
            $sourceMapelsByKelas = ($includeMapels && $sourceSemester)
                ? KelasMataPelajaran::query()
                    ->where('semester_id', $sourceSemester->id)
                    ->whereIn('kelas_id', $sourceKelasList->pluck('id')->all())
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('kelas_id')
                : collect();

            foreach ($sourceKelasList as $srcKelas) {
                $normName = mb_strtolower(trim($srcKelas->nama_kelas));
                /** @var ?Kelas $dstKelas */
                $dstKelas = $existingTargetByName->get($normName);

                if (! $dstKelas) {
                    $dstKelas = Kelas::query()->create([
                        'tahun_ajaran_id' => $targetTa->id,
                        'jenjang' => $srcKelas->jenjang,
                        'tingkat_kelas' => $srcKelas->tingkat_kelas,
                        'nama_kelas' => $srcKelas->nama_kelas,
                        'jenis_kelamin' => $srcKelas->jenis_kelamin ?? 'L',
                        'wali_kelas_id' => $srcKelas->wali_kelas_id,
                        'kkm_default' => $srcKelas->kkm_default,
                    ]);
                    $existingTargetByName->put($normName, $dstKelas);
                    $kelasCreated++;
                } else {
                    $kelasSkipped++;
                }

                if ($includeMapels && $sourceSemester && $targetSemesters->isNotEmpty()) {
                    $srcMapels = $sourceMapelsByKelas->get($srcKelas->id, collect());
                    foreach ($targetSemesters as $tSem) {
                        if ($tSem->is_locked) {
                            continue;
                        }
                        foreach ($srcMapels as $srcKm) {
                            $record = KelasMataPelajaran::query()->firstOrCreate(
                                [
                                    'kelas_id' => $dstKelas->id,
                                    'semester_id' => $tSem->id,
                                    'mata_pelajaran_id' => $srcKm->mata_pelajaran_id,
                                ],
                                [
                                    'guru_pengampu_id' => $srcKm->guru_pengampu_id,
                                    'kkm' => $srcKm->kkm,
                                    'bobot_uh' => $srcKm->bobot_uh,
                                    'bobot_pts' => $srcKm->bobot_pts,
                                    'bobot_pas' => $srcKm->bobot_pas,
                                    'urutan' => $srcKm->urutan,
                                    'status_input' => 'belum_mulai',
                                ]
                            );
                            if ($record->wasRecentlyCreated) {
                                $mapelsAdded++;
                            }
                        }
                    }
                }
            }
        });

        return [
            'kelas_created' => $kelasCreated,
            'kelas_skipped' => $kelasSkipped,
            'mapels_added' => $mapelsAdded,
        ];
    }

    /**
     * Eksekusi kenaikan kelas massal (naik kelas, tinggal kelas, lulus, pengabdian, atau lewati).
     *
     * @param  list<array{santri_id: int, aksi: string, target_kelas_id?: ?int}>  $items
     * @return array{naik_kelas: int, tinggal_kelas: int, lulus: int, pengabdian: int, lewati: int}
     */
    public function executeKenaikanKelas(
        Kelas $sourceKelas,
        TahunAjaran $targetTa,
        array $items,
    ): array {
        $santriIds = array_values(array_unique(array_map(static fn (array $i): int => (int) $i['santri_id'], $items)));
        $activeSourceMembers = KelasSantri::query()
            ->with('santri:id,nis,nama_lengkap,jenis_kelamin')
            ->where('kelas_id', $sourceKelas->id)
            ->where('status', 'aktif')
            ->whereIn('santri_id', $santriIds === [] ? [0] : $santriIds)
            ->get()
            ->keyBy('santri_id');

        $targetKelasIds = collect($items)
            ->pluck('target_kelas_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $targetKelasMap = $targetKelasIds !== []
            ? Kelas::query()
                ->where('tahun_ajaran_id', $targetTa->id)
                ->whereIn('id', $targetKelasIds)
                ->get()
                ->keyBy('id')
            : collect();

        $existingActiveInTargetTa = KelasSantri::query()
            ->with('kelas:id,nama_kelas')
            ->whereIn('santri_id', $santriIds === [] ? [0] : $santriIds)
            ->where('status', 'aktif')
            ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $targetTa->id))
            ->get()
            ->keyBy('santri_id');

        $errors = [];
        foreach ($items as $idx => $item) {
            $santriId = (int) $item['santri_id'];
            $aksi = (string) $item['aksi'];
            /** @var ?KelasSantri $member */
            $member = $activeSourceMembers->get($santriId);

            if (! $member || ! $member->santri) {
                $errors["items.{$idx}.santri_id"] = "Santri ID {$santriId} bukan anggota aktif di kelas {$sourceKelas->nama_kelas}.";

                continue;
            }

            if ($aksi === 'lewati') {
                continue;
            }

            if (in_array($aksi, ['naik_kelas', 'tinggal_kelas'], true)) {
                $targetKelasId = ! empty($item['target_kelas_id']) ? (int) $item['target_kelas_id'] : 0;
                /** @var ?Kelas $targetKelas */
                $targetKelas = $targetKelasMap->get($targetKelasId);

                if (! $targetKelas) {
                    $errors["items.{$idx}.target_kelas_id"] = "Kelas tujuan untuk {$member->santri->nama_lengkap} harus berada pada Tahun Ajaran {$targetTa->nama}.";

                    continue;
                }

                if ($targetKelas->id === $sourceKelas->id) {
                    $errors["items.{$idx}.target_kelas_id"] = "Kelas tujuan untuk {$member->santri->nama_lengkap} tidak boleh sama dengan kelas asal.";

                    continue;
                }

                $targetGender = $targetKelas->jenis_kelamin ?? 'L';
                if ($member->santri->jenis_kelamin !== $targetGender) {
                    $genderLabel = $targetGender === 'P' ? 'Akhwat' : 'Ikhwan';
                    $errors["items.{$idx}.target_kelas_id"] = "{$member->santri->nama_lengkap} tidak sesuai dengan kelompok {$genderLabel} kelas {$targetKelas->nama_kelas}.";

                    continue;
                }

                /** @var ?KelasSantri $alreadyInTargetTa */
                $alreadyInTargetTa = $existingActiveInTargetTa->get($santriId);
                if ($alreadyInTargetTa && $alreadyInTargetTa->kelas_id !== $targetKelas->id) {
                    $errors["items.{$idx}.target_kelas_id"] = "{$member->santri->nama_lengkap} sudah terdaftar aktif di {$alreadyInTargetTa->kelas?->nama_kelas} pada Tahun Ajaran {$targetTa->nama}.";
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $counts = [
            'naik_kelas' => 0,
            'tinggal_kelas' => 0,
            'lulus' => 0,
            'pengabdian' => 0,
            'lewati' => 0,
        ];

        DB::transaction(function () use ($items, $activeSourceMembers, $targetKelasMap, &$counts): void {
            foreach ($items as $item) {
                $santriId = (int) $item['santri_id'];
                $aksi = (string) $item['aksi'];
                /** @var ?KelasSantri $member */
                $member = $activeSourceMembers->get($santriId);
                if (! $member || ! $member->santri) {
                    continue;
                }

                if ($aksi === 'lewati') {
                    $counts['lewati']++;

                    continue;
                }

                /** @var Santri $santri */
                $santri = $member->santri;

                if (in_array($aksi, ['naik_kelas', 'tinggal_kelas'], true)) {
                    /** @var Kelas $targetKelas */
                    $targetKelas = $targetKelasMap->get((int) $item['target_kelas_id']);

                    $member->update([
                        'status' => $aksi,
                    ]);

                    KelasSantri::query()->updateOrCreate(
                        [
                            'kelas_id' => $targetKelas->id,
                            'santri_id' => $santri->id,
                        ],
                        [
                            'status' => 'aktif',
                        ]
                    );

                    $santri->update([
                        'jenjang_aktif' => $targetKelas->jenjang,
                        'tingkat_kelas_aktif' => $targetKelas->tingkat_kelas,
                        'status_santri' => 'aktif',
                    ]);

                    $counts[$aksi]++;
                } elseif ($aksi === 'lulus') {
                    $member->update(['status' => 'lulus']);
                    $santri->update(['status_santri' => 'lulus']);
                    $counts['lulus']++;
                } elseif ($aksi === 'pengabdian') {
                    $member->update(['status' => 'lulus']);
                    $santri->update([
                        'jenjang_aktif' => 'pengabdian',
                        'tingkat_kelas_aktif' => 13,
                        'status_santri' => 'aktif',
                    ]);
                    $counts['pengabdian']++;
                }
            }
        });

        return $counts;
    }

    /**
     * Periksa dampak pemindahan/penambahan kandidat santri ke kelas tujuan pada tahun ajaran yang sama,
     * termasuk keberadaan nilai draft dan kecocokan mata pelajaran di kelas tujuan.
     *
     * @param  list<int>  $santriIds
     * @return array<int, array{
     *     santri_id: int,
     *     same_ta_transfer: bool,
     *     source_kelas_id: ?int,
     *     source_kelas_nama: ?string,
     *     blocked_final_semesters: list<string>,
     *     filled_nilai_count: int,
     *     matched_nilai_count: int,
     *     unmatched_mapels: list<string>
     * }>
     */
    public function inspectAssignCandidatesToKelas(Kelas $targetKelas, array $santriIds): array
    {
        $cleanIds = array_values(array_unique(array_map('intval', $santriIds)));
        if ($cleanIds === []) {
            return [];
        }

        $semestersInTa = Semester::query()
            ->where('tahun_ajaran_id', $targetKelas->tahun_ajaran_id)
            ->orderBy('kode_angka')
            ->get();

        $semesterIdsInTa = $semestersInTa->pluck('id')->all();
        $semestersById = $semestersInTa->keyBy('id');

        $activeSameTaBySantri = KelasSantri::query()
            ->with('kelas:id,nama_kelas,tahun_ajaran_id')
            ->whereIn('santri_id', $cleanIds)
            ->where('status', 'aktif')
            ->where('kelas_id', '!=', $targetKelas->id)
            ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $targetKelas->tahun_ajaran_id))
            ->get()
            ->keyBy('santri_id');

        $targetKmBySemAndMapel = $semesterIdsInTa !== []
            ? KelasMataPelajaran::query()
                ->where('kelas_id', $targetKelas->id)
                ->whereIn('semester_id', $semesterIdsInTa)
                ->get()
                ->groupBy('semester_id')
                ->map(fn (Collection $items) => $items->keyBy('mata_pelajaran_id'))
            : collect();

        $raportsBySantri = $semesterIdsInTa !== []
            ? Raport::query()
                ->with([
                    'kelas:id,nama_kelas',
                    'raportNilais.kelasMataPelajaran.mataPelajaran:id,nama',
                ])
                ->whereIn('semester_id', $semesterIdsInTa)
                ->whereIn('santri_id', $cleanIds)
                ->where('kelas_id', '!=', $targetKelas->id)
                ->get()
                ->groupBy('santri_id')
            : collect();

        $result = [];
        foreach ($cleanIds as $santriId) {
            /** @var ?KelasSantri $activeSameTa */
            $activeSameTa = $activeSameTaBySantri->get($santriId);
            /** @var Collection<int, Raport> $santriRaports */
            $santriRaports = $raportsBySantri->get($santriId, collect());

            $blockedFinalSemesters = [];
            $filledNilaiCount = 0;
            $matchedNilaiCount = 0;
            $unmatchedMapels = [];
            $fallbackSourceKelasId = null;
            $fallbackSourceKelasNama = null;

            foreach ($santriRaports as $raport) {
                $semester = $semestersById->get($raport->semester_id);
                $semesterLabel = $semester?->nama ?? "Semester {$raport->semester_id}";
                if ($fallbackSourceKelasId === null && $raport->kelas) {
                    $fallbackSourceKelasId = (int) $raport->kelas->id;
                    $fallbackSourceKelasNama = $raport->kelas->nama_kelas;
                }

                $filledNilais = $raport->raportNilais->filter(
                    fn (RaportNilai $n): bool => $this->hasFilledGrade($n)
                );

                if ($raport->status !== 'draft') {
                    $blockedFinalSemesters[] = "{$semesterLabel} ({$raport->status})";
                }

                if ($semester?->is_locked) {
                    continue;
                }

                /** @var Collection<int, KelasMataPelajaran> $targetMapels */
                $targetMapels = $targetKmBySemAndMapel->get($raport->semester_id, collect());

                foreach ($filledNilais as $nilai) {
                    $filledNilaiCount++;
                    $mapel = $nilai->kelasMataPelajaran?->mataPelajaran;
                    $mapelId = $nilai->kelasMataPelajaran?->mata_pelajaran_id;
                    if ($mapelId && $targetMapels->has($mapelId)) {
                        $matchedNilaiCount++;
                    } else {
                        $mapelName = $mapel?->nama ?? "Mapel #{$mapelId}";
                        $unmatchedMapels[] = "{$mapelName} ({$semesterLabel})";
                    }
                }
            }

            $sourceKelasId = $activeSameTa?->kelas_id ?? $fallbackSourceKelasId;
            $sourceKelasNama = $activeSameTa?->kelas?->nama_kelas ?? $fallbackSourceKelasNama;

            $result[$santriId] = [
                'santri_id' => $santriId,
                'same_ta_transfer' => $activeSameTa !== null || $santriRaports->isNotEmpty(),
                'source_kelas_id' => $sourceKelasId !== null ? (int) $sourceKelasId : null,
                'source_kelas_nama' => $sourceKelasNama,
                'blocked_final_semesters' => array_values(array_unique($blockedFinalSemesters)),
                'filled_nilai_count' => $filledNilaiCount,
                'matched_nilai_count' => $matchedNilaiCount,
                'unmatched_mapels' => array_values(array_unique($unmatchedMapels)),
            ];
        }

        return $result;
    }

    /**
     * Masukkan banyak santri ke kelas target (mendukung santri tanpa kelas, mutasi antar kelas di TA aktif,
     * serta penarikan dari TA sebelumnya) beserta migrasi nilai mapel yang cocok saat disetujui.
     *
     * @param  list<int>  $santriIds
     * @return array{
     *     assigned_count: int,
     *     migrated_santri_count: int,
     *     migrated_nilai_count: int,
     *     unmatched_warnings: list<string>
     * }
     */
    public function assignSantrisToKelas(
        Kelas $targetKelas,
        array $santriIds,
        bool $confirmMigrateGrades = false,
        ?int $actingUserId = null,
    ): array {
        $cleanIds = array_values(array_unique(array_map('intval', $santriIds)));
        if ($cleanIds === []) {
            throw ValidationException::withMessages([
                'santri_ids' => 'Pilih minimal satu santri untuk dimasukkan ke kelas.',
            ]);
        }

        $targetKelas->loadMissing('waliKelas:id,nama_lengkap');
        $targetGender = $targetKelas->jenis_kelamin ?? 'L';

        $santris = Santri::query()
            ->whereIn('id', $cleanIds)
            ->get()
            ->keyBy('id');

        $errors = [];
        foreach ($cleanIds as $santriId) {
            /** @var ?Santri $santri */
            $santri = $santris->get($santriId);
            if (! $santri) {
                $errors['santri_ids'][] = "Santri ID {$santriId} tidak ditemukan.";

                continue;
            }
            if ($santri->jenis_kelamin !== $targetGender) {
                $genderLabel = $targetGender === 'P' ? 'Akhwat' : 'Ikhwan';
                $errors['santri_ids'][] = "{$santri->nama_lengkap} tidak sesuai dengan kelompok {$genderLabel} kelas {$targetKelas->nama_kelas}.";
            }
        }

        $inspection = $this->inspectAssignCandidatesToKelas($targetKelas, $cleanIds);
        $santriWithGrades = [];
        $unmatchedWarnings = [];

        foreach ($cleanIds as $santriId) {
            $santri = $santris->get($santriId);
            $info = $inspection[$santriId] ?? null;
            if (! $santri || ! $info) {
                continue;
            }

            if ($info['blocked_final_semesters'] !== []) {
                $errors['santri_ids'][] = "{$santri->nama_lengkap} sudah memiliki raport berstatus ".implode(', ', $info['blocked_final_semesters']).'. Buka status raport ke Draft di menu Cetak E-Rapor terlebih dahulu sebelum memindahkan kelas.';
            }

            if ($info['filled_nilai_count'] > 0) {
                $santriWithGrades[] = "{$santri->nama_lengkap} ({$info['filled_nilai_count']} nilai)";
                foreach ($info['unmatched_mapels'] as $unmatched) {
                    $unmatchedWarnings[] = "{$santri->nama_lengkap}: {$unmatched}";
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($santriWithGrades !== [] && ! $confirmMigrateGrades) {
            throw ValidationException::withMessages([
                'confirm_migrate_grades' => 'Terdapat santri yang sudah memiliki nilai raport di kelas asal ('.implode(', ', $santriWithGrades).'). Setujui konfirmasi pemindahan nilai terlebih dahulu.',
            ]);
        }

        $semestersInTa = Semester::query()
            ->where('tahun_ajaran_id', $targetKelas->tahun_ajaran_id)
            ->where('is_locked', false)
            ->get();
        $unlockedSemesterIds = $semestersInTa->pluck('id')->all();

        $targetKmBySemAndMapel = $unlockedSemesterIds !== []
            ? KelasMataPelajaran::query()
                ->where('kelas_id', $targetKelas->id)
                ->whereIn('semester_id', $unlockedSemesterIds)
                ->get()
                ->groupBy('semester_id')
                ->map(fn (Collection $items) => $items->keyBy('mata_pelajaran_id'))
            : collect();

        $assignedCount = 0;
        $migratedSantriCount = 0;
        $migratedNilaiCount = 0;
        $touchedClassSemesters = [];

        DB::transaction(function () use (
            $cleanIds,
            $santris,
            $targetKelas,
            $unlockedSemesterIds,
            $targetKmBySemAndMapel,
            $actingUserId,
            &$assignedCount,
            &$migratedSantriCount,
            &$migratedNilaiCount,
            &$touchedClassSemesters
        ): void {
            foreach ($cleanIds as $santriId) {
                /** @var ?Santri $santri */
                $santri = $santris->get($santriId);
                if (! $santri) {
                    continue;
                }

                // Nonaktifkan keanggotaan aktif pada kelas lain di Tahun Ajaran yang sama sebagai mutasi
                KelasSantri::query()
                    ->where('santri_id', $santri->id)
                    ->where('status', 'aktif')
                    ->where('kelas_id', '!=', $targetKelas->id)
                    ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $targetKelas->tahun_ajaran_id))
                    ->update(['status' => 'mutasi']);

                // Nonaktifkan keanggotaan aktif dari Tahun Ajaran lain sebagai naik_kelas agar arsip tetap jelas
                KelasSantri::query()
                    ->where('santri_id', $santri->id)
                    ->where('status', 'aktif')
                    ->where('kelas_id', '!=', $targetKelas->id)
                    ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', '!=', $targetKelas->tahun_ajaran_id))
                    ->update(['status' => 'naik_kelas']);

                KelasSantri::query()->updateOrCreate(
                    [
                        'kelas_id' => $targetKelas->id,
                        'santri_id' => $santri->id,
                    ],
                    [
                        'status' => 'aktif',
                    ]
                );

                $santri->update([
                    'jenjang_aktif' => $targetKelas->jenjang,
                    'tingkat_kelas_aktif' => $targetKelas->tingkat_kelas,
                    'status_santri' => 'aktif',
                ]);

                if ($unlockedSemesterIds !== []) {
                    $draftRaports = Raport::query()
                        ->with(['raportNilais.kelasMataPelajaran'])
                        ->where('santri_id', $santri->id)
                        ->whereIn('semester_id', $unlockedSemesterIds)
                        ->where('kelas_id', '!=', $targetKelas->id)
                        ->where('status', 'draft')
                        ->get();

                    foreach ($draftRaports as $raport) {
                        $oldKelasId = (int) $raport->kelas_id;
                        $semesterId = (int) $raport->semester_id;
                        /** @var Collection<int, KelasMataPelajaran> $targetMapels */
                        $targetMapels = $targetKmBySemAndMapel->get($semesterId, collect());
                        $existingByKm = $raport->raportNilais->keyBy('kelas_mata_pelajaran_id');
                        $movedInThisRaport = 0;

                        foreach ($raport->raportNilais as $nilai) {
                            $mapelId = $nilai->kelasMataPelajaran?->mata_pelajaran_id;
                            if (! $mapelId) {
                                continue;
                            }

                            /** @var ?KelasMataPelajaran $targetKm */
                            $targetKm = $targetMapels->get($mapelId);
                            if (! $targetKm || (int) $targetKm->id === (int) $nilai->kelas_mata_pelajaran_id) {
                                continue;
                            }

                            /** @var ?RaportNilai $existingTargetRow */
                            $existingTargetRow = $existingByKm->get($targetKm->id);

                            if (! $existingTargetRow) {
                                $nilai->update([
                                    'kelas_mata_pelajaran_id' => $targetKm->id,
                                    'updated_by' => $actingUserId,
                                ]);
                                $existingByKm->put($targetKm->id, $nilai);
                                if ($this->hasFilledGrade($nilai)) {
                                    $movedInThisRaport++;
                                }
                            } elseif ($this->hasFilledGrade($nilai) && ! $this->hasFilledGrade($existingTargetRow)) {
                                $existingTargetRow->update([
                                    'nilai_pts' => $nilai->nilai_pts,
                                    'uh_1' => $nilai->uh_1,
                                    'uh_2' => $nilai->uh_2,
                                    'uh_3' => $nilai->uh_3,
                                    'uh_4' => $nilai->uh_4,
                                    'nilai_pas' => $nilai->nilai_pas,
                                    'nilai_murni' => $nilai->nilai_murni,
                                    'nilai_remedial' => $nilai->nilai_remedial,
                                    'is_remedial' => $nilai->is_remedial,
                                    'nilai_akademik' => $nilai->nilai_akademik,
                                    'predikat_minat' => $nilai->predikat_minat,
                                    'kkm_snapshot' => $nilai->kkm_snapshot,
                                    'updated_by' => $actingUserId,
                                ]);
                                $nilai->delete();
                                $movedInThisRaport++;
                            } elseif (! $this->hasFilledGrade($nilai)) {
                                $nilai->delete();
                            }
                        }

                        $raport->update([
                            'kelas_id' => $targetKelas->id,
                            'wali_kelas_nama_snapshot' => $targetKelas->waliKelas?->nama_lengkap,
                            'updated_by' => $actingUserId,
                        ]);

                        if ($movedInThisRaport > 0) {
                            $migratedSantriCount++;
                            $migratedNilaiCount += $movedInThisRaport;
                        }

                        $touchedClassSemesters["{$oldKelasId}-{$semesterId}"] = [$oldKelasId, $semesterId];
                        $touchedClassSemesters["{$targetKelas->id}-{$semesterId}"] = [$targetKelas->id, $semesterId];
                    }
                }

                $assignedCount++;
            }

            foreach ($touchedClassSemesters as [$kelasId, $semesterId]) {
                $this->calculator->recalculateKelasRanking($kelasId, $semesterId);
            }
        });

        return [
            'assigned_count' => $assignedCount,
            'migrated_santri_count' => $migratedSantriCount,
            'migrated_nilai_count' => $migratedNilaiCount,
            'unmatched_warnings' => array_values(array_unique($unmatchedWarnings)),
        ];
    }

    /**
     * Keluarkan banyak santri sekaligus dari kelas berjalan (mutasi, lulus, atau pengabdian 13).
     *
     * @param  list<int>  $santriIds
     */
    public function removeSantrisFromKelas(Kelas $kelas, array $santriIds, string $exitStatus = 'mutasi'): int
    {
        $cleanIds = array_values(array_unique(array_map('intval', $santriIds)));
        if ($cleanIds === []) {
            return 0;
        }

        $members = KelasSantri::query()
            ->with('santri')
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->whereIn('santri_id', $cleanIds)
            ->get();

        if ($members->isEmpty()) {
            return 0;
        }

        $updated = 0;

        DB::transaction(function () use ($members, $exitStatus, &$updated): void {
            foreach ($members as $member) {
                $santri = $member->santri;
                if (! $santri) {
                    continue;
                }

                if ($exitStatus === 'lulus') {
                    $member->update(['status' => 'lulus']);
                    $santri->update(['status_santri' => 'lulus']);
                } elseif ($exitStatus === 'pengabdian') {
                    $member->update(['status' => 'lulus']);
                    $santri->update([
                        'jenjang_aktif' => 'pengabdian',
                        'tingkat_kelas_aktif' => 13,
                        'status_santri' => 'aktif',
                    ]);
                } else {
                    $member->update(['status' => 'mutasi']);
                }

                $updated++;
            }
        });

        return $updated;
    }

    private function hasFilledGrade(RaportNilai $nilai): bool
    {
        return $nilai->nilai_pts !== null
            || $nilai->uh_1 !== null
            || $nilai->uh_2 !== null
            || $nilai->uh_3 !== null
            || $nilai->uh_4 !== null
            || $nilai->nilai_pas !== null
            || $nilai->nilai_murni !== null
            || $nilai->nilai_remedial !== null
            || $nilai->nilai_akademik !== null
            || $nilai->predikat_minat !== null;
    }
}
