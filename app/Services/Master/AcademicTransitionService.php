<?php

namespace App\Services\Master;

use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicTransitionService
{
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
}
