<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\Raport;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Services\Master\AcademicTransitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ManajemenKelasController extends Controller
{
    public function __construct(
        private readonly AcademicTransitionService $transition,
    ) {}

    public function index(Request $request): Response
    {
        $tahunAjarans = TahunAjaran::query()
            ->withCount('kelas')
            ->orderByDesc('is_active')
            ->orderByDesc('tahun_mulai')
            ->get();

        $activeSemester = Semester::query()
            ->with('tahunAjaran')
            ->where('is_active', true)
            ->first();

        $activeTaId = $activeSemester?->tahun_ajaran_id
            ?? $tahunAjarans->firstWhere('is_active', true)?->id
            ?? $tahunAjarans->first()?->id;

        $requestedTaId = $request->integer('tahun_ajaran_id');
        $selectedTa = $requestedTaId
            ? ($tahunAjarans->firstWhere('id', $requestedTaId) ?? $tahunAjarans->firstWhere('id', $activeTaId))
            : $tahunAjarans->firstWhere('id', $activeTaId);

        $kelasList = $selectedTa
            ? Kelas::query()
                ->with('waliKelas:id,nama_lengkap')
                ->withCount(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->whereHas('santri')])
                ->where('tahun_ajaran_id', $selectedTa->id)
                ->orderBy('tingkat_kelas')
                ->orderBy('jenis_kelamin')
                ->orderBy('nama_kelas')
                ->get()
            : collect();

        $requestedKelasId = $request->integer('kelas_id');
        $activeTargetKelas = $requestedKelasId
            ? ($kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first())
            : $kelasList->first();

        $targetSemesterForDisplay = null;
        if ($selectedTa) {
            $targetSemesterForDisplay = ($activeSemester && (int) $activeSemester->tahun_ajaran_id === (int) $selectedTa->id)
                ? $activeSemester
                : Semester::query()
                    ->where('tahun_ajaran_id', $selectedTa->id)
                    ->orderByDesc('is_active')
                    ->orderBy('kode_angka')
                    ->first();
        }

        $currentMembers = collect();
        if ($activeTargetKelas) {
            $members = KelasSantri::query()
                ->with('santri:id,nis,nisn,nama_lengkap,jenis_kelamin,jenjang_aktif,tingkat_kelas_aktif,status_santri')
                ->where('kelas_id', $activeTargetKelas->id)
                ->where('status', 'aktif')
                ->whereHas('santri')
                ->get()
                ->sortBy(fn (KelasSantri $ks) => [
                    $ks->no_urut ?? 9999,
                    mb_strtolower((string) $ks->santri?->nama_lengkap),
                ])
                ->values();

            $raportsBySantri = ($targetSemesterForDisplay && $members->isNotEmpty())
                ? Raport::query()
                    ->where('semester_id', $targetSemesterForDisplay->id)
                    ->where('kelas_id', $activeTargetKelas->id)
                    ->whereIn('santri_id', $members->pluck('santri_id')->all())
                    ->get(['id', 'santri_id', 'rata_rata_nilai', 'status'])
                    ->keyBy('santri_id')
                : collect();

            $currentMembers = $members->map(function (KelasSantri $ks, int $idx) use ($raportsBySantri): array {
                $santri = $ks->santri;
                $raport = $raportsBySantri->get($santri->id);

                return [
                    'no' => $idx + 1,
                    'santri_id' => $santri->id,
                    'nis' => $santri->nis,
                    'nisn' => $santri->nisn,
                    'nama_lengkap' => $santri->nama_lengkap,
                    'jenis_kelamin' => $santri->jenis_kelamin,
                    'rata_rata_nilai' => $raport?->rata_rata_nilai !== null ? (float) $raport->rata_rata_nilai : null,
                    'raport_status' => $raport?->status,
                ];
            })->values();
        }

        $sourceKelasOptions = Kelas::query()
            ->with('tahunAjaran:id,nama,tahun_mulai,is_active')
            ->withCount(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->whereHas('santri')])
            ->when($activeTargetKelas, fn ($q) => $q->where('id', '!=', $activeTargetKelas->id))
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('tingkat_kelas')
            ->orderBy('nama_kelas')
            ->get()
            ->map(fn (Kelas $k) => [
                'id' => $k->id,
                'tahun_ajaran_id' => $k->tahun_ajaran_id,
                'tahun_ajaran_nama' => $k->tahunAjaran?->nama ?? '-',
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'tingkat_kelas' => $k->tingkat_kelas,
                'santri_count' => (int) $k->kelas_santris_count,
            ])
            ->values();

        $sourceMode = in_array($request->string('source')->toString(), ['unplaced', 'kelas', 'all'], true)
            ? $request->string('source')->toString()
            : 'unplaced';
        $sourceKelasId = $request->integer('source_kelas_id') ?: null;
        $genderFilter = in_array($request->string('gender')->toString(), ['match', 'all', 'L', 'P'], true)
            ? $request->string('gender')->toString()
            : 'match';
        $search = trim($request->string('q')->toString());

        $candidateSantris = collect();
        if ($activeTargetKelas && $selectedTa) {
            $memberIdsInTarget = $currentMembers->pluck('santri_id')->all();

            $candidateQuery = Santri::query()
                ->where('status_santri', 'aktif')
                ->when($memberIdsInTarget !== [], fn ($q) => $q->whereNotIn('id', $memberIdsInTarget))
                ->with([
                    'kelasSantris' => fn ($q) => $q
                        ->where('status', 'aktif')
                        ->with('kelas:id,nama_kelas,tahun_ajaran_id'),
                ]);

            if ($sourceMode === 'unplaced') {
                $candidateQuery->whereDoesntHave('kelasSantris', function ($q) use ($selectedTa): void {
                    $q->where('status', 'aktif')
                        ->whereHas('kelas', fn ($kq) => $kq->where('tahun_ajaran_id', $selectedTa->id));
                });
            } elseif ($sourceMode === 'kelas' && $sourceKelasId) {
                $candidateQuery->whereHas('kelasSantris', function ($q) use ($sourceKelasId): void {
                    $q->where('kelas_id', $sourceKelasId)
                        ->where('status', 'aktif');
                });
            }

            if ($genderFilter === 'match') {
                $candidateQuery->where('jenis_kelamin', $activeTargetKelas->jenis_kelamin ?? 'L');
            } elseif (in_array($genderFilter, ['L', 'P'], true)) {
                $candidateQuery->where('jenis_kelamin', $genderFilter);
            }

            if ($search !== '') {
                $candidateQuery->where(function ($q) use ($search): void {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            }

            $candidates = $candidateQuery
                ->orderBy('nama_lengkap')
                ->get(['id', 'nis', 'nisn', 'nama_lengkap', 'jenis_kelamin', 'jenjang_aktif', 'tingkat_kelas_aktif']);

            $inspection = $this->transition->inspectAssignCandidatesToKelas(
                $activeTargetKelas,
                $candidates->pluck('id')->all()
            );

            $candidateSantris = $candidates->map(function (Santri $santri) use ($selectedTa, $inspection): array {
                $activeMembership = $santri->kelasSantris
                    ->first(fn (KelasSantri $ks) => $ks->kelas && (int) $ks->kelas->tahun_ajaran_id === (int) $selectedTa->id)
                    ?? $santri->kelasSantris->first();

                $info = $inspection[$santri->id] ?? [
                    'same_ta_transfer' => false,
                    'source_kelas_id' => null,
                    'source_kelas_nama' => null,
                    'blocked_final_semesters' => [],
                    'filled_nilai_count' => 0,
                    'matched_nilai_count' => 0,
                    'unmatched_mapels' => [],
                ];

                return [
                    'id' => $santri->id,
                    'nis' => $santri->nis,
                    'nisn' => $santri->nisn,
                    'nama_lengkap' => $santri->nama_lengkap,
                    'jenis_kelamin' => $santri->jenis_kelamin,
                    'jenjang_aktif' => $santri->jenjang_aktif,
                    'tingkat_kelas_aktif' => $santri->tingkat_kelas_aktif,
                    'current_kelas_nama' => $info['source_kelas_nama'] ?? $activeMembership?->kelas?->nama_kelas,
                    'same_ta_transfer' => $info['same_ta_transfer'],
                    'blocked_final_semesters' => $info['blocked_final_semesters'],
                    'filled_nilai_count' => $info['filled_nilai_count'],
                    'matched_nilai_count' => $info['matched_nilai_count'],
                    'unmatched_mapels' => $info['unmatched_mapels'],
                ];
            })->values();
        }

        return Inertia::render('Master/ManajemenKelas/Index', [
            'tahunAjarans' => $tahunAjarans->map(fn (TahunAjaran $ta) => [
                'id' => $ta->id,
                'nama' => $ta->nama,
                'tahun_mulai' => $ta->tahun_mulai,
                'is_active' => (bool) $ta->is_active || (int) $ta->id === (int) $activeTaId,
                'kelas_count' => (int) $ta->kelas_count,
            ])->values(),
            'selectedTa' => $selectedTa ? [
                'id' => $selectedTa->id,
                'nama' => $selectedTa->nama,
                'is_active' => (bool) $selectedTa->is_active || (int) $selectedTa->id === (int) $activeTaId,
            ] : null,
            'kelasList' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenjang' => $k->jenjang,
                'tingkat_kelas' => $k->tingkat_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'wali_kelas_nama' => $k->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
                'santri_count' => (int) $k->kelas_santris_count,
            ])->values(),
            'activeTargetKelas' => $activeTargetKelas ? [
                'id' => $activeTargetKelas->id,
                'nama_kelas' => $activeTargetKelas->nama_kelas,
                'jenjang' => $activeTargetKelas->jenjang,
                'tingkat_kelas' => $activeTargetKelas->tingkat_kelas,
                'jenis_kelamin' => $activeTargetKelas->jenis_kelamin ?? 'L',
                'wali_kelas_nama' => $activeTargetKelas->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
            ] : null,
            'currentMembers' => $currentMembers,
            'candidateSantris' => $candidateSantris,
            'sourceKelasOptions' => $sourceKelasOptions,
            'filters' => [
                'source' => $sourceMode,
                'source_kelas_id' => $sourceKelasId,
                'gender' => $genderFilter,
                'q' => $search,
            ],
            'periodeAktif' => $activeSemester ? [
                'tahun_ajaran' => $activeSemester->tahunAjaran?->nama ?? '-',
                'semester' => $activeSemester->nama,
                'is_locked' => (bool) $activeSemester->is_locked,
            ] : null,
        ]);
    }

    public function assign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'santri_ids' => ['required', 'array', 'min:1'],
            'santri_ids.*' => ['required', 'integer', 'exists:santris,id'],
            'confirm_migrate_grades' => ['boolean'],
        ]);

        $targetKelas = Kelas::query()->findOrFail($validated['target_kelas_id']);

        $result = $this->transition->assignSantrisToKelas(
            targetKelas: $targetKelas,
            santriIds: array_map('intval', $validated['santri_ids']),
            confirmMigrateGrades: (bool) ($validated['confirm_migrate_grades'] ?? false),
            actingUserId: $request->user()?->id,
        );

        $msg = "{$result['assigned_count']} santri berhasil dimasukkan ke kelas {$targetKelas->nama_kelas}.";
        if ($result['migrated_nilai_count'] > 0) {
            $msg .= " {$result['migrated_nilai_count']} nilai mapel dari {$result['migrated_santri_count']} santri otomatis dipindahkan.";
        }
        if ($result['unmatched_warnings'] !== []) {
            $msg .= ' Perhatian mapel belum di-plot di kelas tujuan: '.implode('; ', array_slice($result['unmatched_warnings'], 0, 3)).'.';
        }

        return back()->with('success', $msg);
    }

    public function remove(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'santri_ids' => ['required', 'array', 'min:1'],
            'santri_ids.*' => ['required', 'integer', 'exists:santris,id'],
            'exit_status' => ['required', Rule::in(['mutasi', 'lulus', 'pengabdian'])],
        ]);

        $kelas = Kelas::query()->findOrFail($validated['kelas_id']);
        $count = $this->transition->removeSantrisFromKelas(
            kelas: $kelas,
            santriIds: array_map('intval', $validated['santri_ids']),
            exitStatus: $validated['exit_status'],
        );

        $label = match ($validated['exit_status']) {
            'lulus' => 'ditandai Lulus',
            'pengabdian' => 'dipindahkan ke Pengabdian (13)',
            default => 'dikeluarkan (mutasi)',
        };

        return back()->with('success', "{$count} santri di kelas {$kelas->nama_kelas} berhasil {$label}.");
    }
}
