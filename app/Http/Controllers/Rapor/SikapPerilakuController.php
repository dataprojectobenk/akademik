<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\AspekSikapPerilaku;
use App\Models\Kelas;
use App\Models\Raport;
use App\Models\RaportSikapPerilaku;
use App\Models\Santri;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SikapPerilakuController extends Controller
{
    public function __construct(private readonly RaportWorkspaceService $workspace) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $kelasList = $this->workspace->resolveAccessibleKelas($user, $semester, 'wali');
        $requestedKelasId = $request->integer('kelas_id');
        $activeKelas = $requestedKelasId
            ? ($kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first())
            : $kelasList->first();

        $aspeks = AspekSikapPerilaku::query()
            ->where('is_active', true)
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $santriRows = collect();
        $activeSantri = null;
        $activeRaport = null;
        $scores = [];

        if ($activeKelas && $semester) {
            $roster = $this->workspace->ensureKelasRosterWithRaports($activeKelas, $semester, $user->id);
            $raportIds = $roster->pluck('raport.id')->all();

            $filledCounts = $raportIds !== []
                ? RaportSikapPerilaku::query()
                    ->whereIn('raport_id', $raportIds)
                    ->whereNotNull('predikat')
                    ->selectRaw('raport_id, COUNT(*) as total')
                    ->groupBy('raport_id')
                    ->pluck('total', 'raport_id')
                : collect();

            $santriRows = $roster->values()->map(function (array $item, int $idx) use ($filledCounts) {
                /** @var Santri $s */
                $s = $item['santri'];
                /** @var Raport $r */
                $r = $item['raport'];

                return [
                    'no' => $idx + 1,
                    'santri_id' => $s->id,
                    'raport_id' => $r->id,
                    'nis' => $s->nis,
                    'nama_lengkap' => $s->nama_lengkap,
                    'raport_status' => $r->status,
                    'filled_count' => (int) ($filledCounts->get($r->id) ?? 0),
                ];
            });

            $requestedSantriId = $request->integer('santri_id');
            $selectedEntry = $requestedSantriId
                ? ($roster->first(fn (array $it) => $it['santri']->id === $requestedSantriId) ?? $roster->first())
                : $roster->first();

            if ($selectedEntry) {
                $activeSantri = $selectedEntry['santri'];
                $activeRaport = $selectedEntry['raport'];
                $existingScores = RaportSikapPerilaku::query()
                    ->where('raport_id', $activeRaport->id)
                    ->pluck('predikat', 'aspek_sikap_perilaku_id');

                foreach ($aspeks as $aspek) {
                    $scores[$aspek->id] = $existingScores->get($aspek->id) ?? '';
                }
            }
        }

        $canEdit = $activeKelas !== null
            && $semester !== null
            && ! $semester->is_locked
            && ($activeRaport === null || $activeRaport->status === 'draft')
            && $this->workspace->canEditWaliModule($user, $activeKelas);

        return Inertia::render('Rapor/Sikap/Index', [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'santri_count' => $k->kelas_santris_count,
            ])->values(),
            'activeKelasId' => $activeKelas?->id,
            'santriList' => $santriRows->values(),
            'activeSantri' => $activeSantri ? [
                'id' => $activeSantri->id,
                'nis' => $activeSantri->nis,
                'nama_lengkap' => $activeSantri->nama_lengkap,
                'raport_status' => $activeRaport?->status ?? 'draft',
            ] : null,
            'aspekSikaps' => $aspeks->where('kategori', 'sikap')->values()->map(fn ($a) => [
                'id' => $a->id,
                'nama' => $a->nama,
                'urutan' => $a->urutan,
            ]),
            'aspekPerilakus' => $aspeks->where('kategori', 'perilaku')->values()->map(fn ($a) => [
                'id' => $a->id,
                'nama' => $a->nama,
                'urutan' => $a->urutan,
            ]),
            'totalAspek' => $aspeks->count(),
            'scores' => $scores,
            'canEdit' => $canEdit,
        ]);
    }

    public function save(Request $request, Kelas $kelas, Santri $santri): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'scores' => ['required', 'array'],
            'scores.*' => ['nullable', Rule::in(['A', 'B', 'C', 'D'])],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Penyimpanan nilai sikap & perilaku');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester sudah dikunci sehingga nilai sikap & perilaku tidak dapat diubah.');
        }

        $raport = Raport::query()->firstOrCreate(
            ['semester_id' => $semester->id, 'santri_id' => $santri->id],
            ['kelas_id' => $kelas->id, 'status' => 'draft', 'updated_by' => $user->id]
        );

        if ($raport->status !== 'draft') {
            return back()->with('error', 'Raport santri ini sudah difinalisasi dan tidak dapat diubah.');
        }

        $activeAspekIds = AspekSikapPerilaku::query()->where('is_active', true)->pluck('id')->all();

        DB::transaction(function () use ($validated, $raport, $activeAspekIds, $user): void {
            foreach ($validated['scores'] as $aspekId => $predikat) {
                $aspekInt = (int) $aspekId;
                if (! in_array($aspekInt, $activeAspekIds, true)) {
                    continue;
                }

                RaportSikapPerilaku::query()->updateOrCreate(
                    ['raport_id' => $raport->id, 'aspek_sikap_perilaku_id' => $aspekInt],
                    [
                        'predikat' => $predikat ?: null,
                        'updated_by' => $user->id,
                    ]
                );
            }
        });

        return back()->with('success', "Penilaian sikap & perilaku {$santri->nama_lengkap} berhasil disimpan.");
    }

    public function fillDefault(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'predikat' => ['required', Rule::in(['A', 'B', 'C', 'D'])],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pengisian default sikap & perilaku');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester sudah dikunci.');
        }

        $roster = $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $user->id);
        $aspekIds = AspekSikapPerilaku::query()->where('is_active', true)->pluck('id')->all();

        $filled = 0;
        DB::transaction(function () use ($roster, $aspekIds, $validated, $user, &$filled): void {
            foreach ($roster as $entry) {
                /** @var Raport $raport */
                $raport = $entry['raport'];
                if ($raport->status !== 'draft') {
                    continue;
                }

                $existing = RaportSikapPerilaku::query()
                    ->where('raport_id', $raport->id)
                    ->whereNotNull('predikat')
                    ->pluck('aspek_sikap_perilaku_id')
                    ->all();

                foreach ($aspekIds as $aspekId) {
                    if (in_array($aspekId, $existing, true)) {
                        continue;
                    }

                    RaportSikapPerilaku::query()->updateOrCreate(
                        ['raport_id' => $raport->id, 'aspek_sikap_perilaku_id' => $aspekId],
                        ['predikat' => $validated['predikat'], 'updated_by' => $user->id]
                    );
                    $filled++;
                }
            }
        });

        return back()->with('success', "Predikat default '{$validated['predikat']}' diisi pada {$filled} indikator yang masih kosong.");
    }
}
