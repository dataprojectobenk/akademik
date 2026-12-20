<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\Raport;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Services\Master\AcademicTransitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KenaikanKelasController extends Controller
{
    public function __construct(
        private readonly AcademicTransitionService $transition,
    ) {}

    public function index(Request $request): Response
    {
        $tahunAjarans = TahunAjaran::query()
            ->withCount('kelas')
            ->orderByDesc('tahun_mulai')
            ->get();

        $activeSemester = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();
        $activeTaId = $activeSemester?->tahun_ajaran_id;

        $requestedSourceTaId = $request->integer('source_tahun_ajaran_id');
        $requestedTargetTaId = $request->integer('target_tahun_ajaran_id');

        $sourceTa = $requestedSourceTaId
            ? $tahunAjarans->firstWhere('id', $requestedSourceTaId)
            : ($tahunAjarans->firstWhere('id', $activeTaId) ?? $tahunAjarans->first());

        $targetTa = $requestedTargetTaId
            ? $tahunAjarans->firstWhere('id', $requestedTargetTaId)
            : ($tahunAjarans->first(fn (TahunAjaran $ta) => $sourceTa && $ta->tahun_mulai > $sourceTa->tahun_mulai)
                ?? $tahunAjarans->first(fn (TahunAjaran $ta) => $sourceTa && $ta->id !== $sourceTa->id)
                ?? $sourceTa);

        $sourceKelasList = $sourceTa
            ? Kelas::query()
                ->with('waliKelas:id,nama_lengkap')
                ->withCount(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->whereHas('santri')])
                ->where('tahun_ajaran_id', $sourceTa->id)
                ->orderBy('tingkat_kelas')
                ->orderBy('jenis_kelamin')
                ->orderBy('nama_kelas')
                ->get()
            : collect();

        $requestedSourceKelasId = $request->integer('source_kelas_id');
        $activeSourceKelas = $requestedSourceKelasId
            ? ($sourceKelasList->firstWhere('id', $requestedSourceKelasId) ?? $sourceKelasList->first())
            : $sourceKelasList->first();

        $targetKelasList = $targetTa
            ? Kelas::query()
                ->where('tahun_ajaran_id', $targetTa->id)
                ->orderBy('tingkat_kelas')
                ->orderBy('jenis_kelamin')
                ->orderBy('nama_kelas')
                ->get()
            : collect();

        $santriRows = collect();
        $defaultAksi = 'naik_kelas';
        $suggestedTargetKelasId = null;

        if ($activeSourceKelas) {
            $nextTingkat = $activeSourceKelas->tingkat_kelas + 1;
            if ((int) $activeSourceKelas->tingkat_kelas >= 12) {
                $defaultAksi = 'lulus';
            } else {
                $matchingTargets = $targetKelasList->filter(
                    fn (Kelas $tk) => (int) $tk->tingkat_kelas === $nextTingkat
                        && ($tk->jenis_kelamin ?? 'L') === ($activeSourceKelas->jenis_kelamin ?? 'L')
                );
                $suggestedTargetKelasId = $matchingTargets->first()?->id;
            }

            $members = KelasSantri::query()
                ->with('santri:id,nis,nisn,nama_lengkap,jenis_kelamin,jenjang_aktif,tingkat_kelas_aktif,status_santri')
                ->where('kelas_id', $activeSourceKelas->id)
                ->where('status', 'aktif')
                ->whereHas('santri')
                ->get()
                ->sortBy(fn (KelasSantri $ks) => [
                    $ks->no_urut ?? 9999,
                    mb_strtolower((string) $ks->santri?->nama_lengkap),
                ])
                ->values();

            $latestSourceSemester = Semester::query()
                ->where('tahun_ajaran_id', $activeSourceKelas->tahun_ajaran_id)
                ->orderByDesc('kode_angka')
                ->first();

            $raportsBySantri = ($latestSourceSemester && $members->isNotEmpty())
                ? Raport::query()
                    ->where('semester_id', $latestSourceSemester->id)
                    ->where('kelas_id', $activeSourceKelas->id)
                    ->whereIn('santri_id', $members->pluck('santri_id')->all())
                    ->get(['santri_id', 'rata_rata_nilai', 'status', 'keputusan_naik'])
                    ->keyBy('santri_id')
                : collect();

            $santriIds = $members->pluck('santri_id')->all();
            $alreadyPlacedInTarget = ($targetTa && $santriIds !== [])
                ? KelasSantri::query()
                    ->with('kelas:id,nama_kelas')
                    ->whereIn('santri_id', $santriIds)
                    ->where('status', 'aktif')
                    ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $targetTa->id))
                    ->get()
                    ->keyBy('santri_id')
                : collect();

            $santriRows = $members->map(function (KelasSantri $ks, int $idx) use (
                $raportsBySantri,
                $alreadyPlacedInTarget,
                $defaultAksi,
                $suggestedTargetKelasId
            ) {
                $s = $ks->santri;
                $raport = $raportsBySantri->get($s->id);
                $existingTarget = $alreadyPlacedInTarget->get($s->id);

                $rowDefaultAksi = $defaultAksi;
                if ($raport?->keputusan_naik === false && $defaultAksi === 'naik_kelas') {
                    $rowDefaultAksi = 'tinggal_kelas';
                }

                return [
                    'no' => $idx + 1,
                    'santri_id' => $s->id,
                    'nis' => $s->nis,
                    'nama_lengkap' => $s->nama_lengkap,
                    'jenis_kelamin' => $s->jenis_kelamin,
                    'rata_rata_nilai' => $raport?->rata_rata_nilai !== null ? (float) $raport->rata_rata_nilai : null,
                    'raport_status' => $raport?->status,
                    'keputusan_naik' => $raport?->keputusan_naik,
                    'existing_target_kelas' => $existingTarget?->kelas?->nama_kelas,
                    'default_aksi' => $existingTarget ? 'lewati' : $rowDefaultAksi,
                    'suggested_target_kelas_id' => $rowDefaultAksi === 'naik_kelas' ? $suggestedTargetKelasId : null,
                ];
            })->values();
        }

        return Inertia::render('Master/KenaikanKelas/Index', [
            'tahunAjarans' => $tahunAjarans->map(fn (TahunAjaran $ta) => [
                'id' => $ta->id,
                'nama' => $ta->nama,
                'tahun_mulai' => $ta->tahun_mulai,
                'is_active' => (bool) $ta->is_active,
                'kelas_count' => (int) $ta->kelas_count,
            ])->values(),
            'sourceTa' => $sourceTa ? [
                'id' => $sourceTa->id,
                'nama' => $sourceTa->nama,
            ] : null,
            'targetTa' => $targetTa ? [
                'id' => $targetTa->id,
                'nama' => $targetTa->nama,
            ] : null,
            'sourceKelasList' => $sourceKelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenjang' => $k->jenjang,
                'tingkat_kelas' => $k->tingkat_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'wali_kelas_nama' => $k->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
                'santri_count' => (int) $k->kelas_santris_count,
            ])->values(),
            'activeSourceKelas' => $activeSourceKelas ? [
                'id' => $activeSourceKelas->id,
                'nama_kelas' => $activeSourceKelas->nama_kelas,
                'jenjang' => $activeSourceKelas->jenjang,
                'tingkat_kelas' => $activeSourceKelas->tingkat_kelas,
                'jenis_kelamin' => $activeSourceKelas->jenis_kelamin ?? 'L',
            ] : null,
            'targetKelasList' => $targetKelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenjang' => $k->jenjang,
                'tingkat_kelas' => $k->tingkat_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
            ])->values(),
            'suggestedTargetKelasId' => $suggestedTargetKelasId,
            'defaultAksi' => $defaultAksi,
            'santriRows' => $santriRows,
            'periodeAktif' => $activeSemester ? [
                'tahun_ajaran' => $activeSemester->tahunAjaran?->nama ?? '-',
                'semester' => $activeSemester->nama,
            ] : null,
        ]);
    }

    public function execute(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'target_tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajarans,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.santri_id' => ['required', 'integer', 'exists:santris,id'],
            'items.*.aksi' => ['required', Rule::in(['naik_kelas', 'tinggal_kelas', 'lulus', 'pengabdian', 'lewati'])],
            'items.*.target_kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
        ]);

        $sourceKelas = Kelas::query()->findOrFail($validated['source_kelas_id']);
        $targetTa = TahunAjaran::query()->findOrFail($validated['target_tahun_ajaran_id']);

        $counts = $this->transition->executeKenaikanKelas($sourceKelas, $targetTa, $validated['items']);

        $parts = [];
        if ($counts['naik_kelas'] > 0) {
            $parts[] = "{$counts['naik_kelas']} naik kelas";
        }
        if ($counts['tinggal_kelas'] > 0) {
            $parts[] = "{$counts['tinggal_kelas']} tinggal kelas";
        }
        if ($counts['lulus'] > 0) {
            $parts[] = "{$counts['lulus']} lulus";
        }
        if ($counts['pengabdian'] > 0) {
            $parts[] = "{$counts['pengabdian']} pengabdian (13)";
        }
        if ($counts['lewati'] > 0) {
            $parts[] = "{$counts['lewati']} dilewati";
        }

        $summaryText = $parts !== [] ? implode(', ', $parts) : 'tidak ada perubahan';

        return back()->with('success', "Proses kenaikan kelas {$sourceKelas->nama_kelas} selesai: {$summaryText}.");
    }
}
