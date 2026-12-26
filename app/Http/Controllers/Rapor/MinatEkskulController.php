<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\Raport;
use App\Models\RaportEkstrakurikuler;
use App\Models\RaportNilai;
use App\Models\Santri;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MinatEkskulController extends Controller
{
    public function __construct(private readonly RaportWorkspaceService $workspace) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $kelasList = $this->workspace->resolveAccessibleKelas($user, $semester, 'minat');
        $requestedKelasId = $request->integer('kelas_id');
        $activeKelas = $requestedKelasId
            ? ($kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first())
            : $kelasList->first();

        $isSuperAdmin = $user->isSuperAdmin();
        $isMudir = $user->hasRole('mudir');
        $isWaliOfActiveKelas = $activeKelas !== null && (int) $activeKelas->wali_kelas_id === (int) $user->id;
        $canViewAllEkskul = $isSuperAdmin || $isMudir || $isWaliOfActiveKelas;

        $ekskulQuery = Ekstrakurikuler::query()
            ->with('pembina:id,nama_lengkap')
            ->where('is_active', true)
            ->orderBy('nama');

        if (! $canViewAllEkskul) {
            $ekskulQuery->where('pembina_id', $user->id);
        }

        $ekskulList = $ekskulQuery->get();

        $requestedEkskulId = $request->integer('ekstrakurikuler_id');
        $activeEkskul = $requestedEkskulId
            ? ($ekskulList->firstWhere('id', $requestedEkskulId) ?? $ekskulList->first())
            : ($ekskulList->firstWhere('pembina_id', $user->id) ?? $ekskulList->first());

        $ekskulRows = collect();
        $mapelOptions = collect();
        $activeKm = null;
        $mapelRows = collect();

        if ($activeKelas && $semester) {
            $roster = $this->workspace->ensureKelasRosterWithRaports($activeKelas, $semester, $user->id);
            $raportIds = $roster->pluck('raport.id')->all();

            if ($activeEkskul) {
                $existingEkskul = RaportEkstrakurikuler::query()
                    ->where('ekstrakurikuler_id', $activeEkskul->id)
                    ->whereIn('raport_id', $raportIds)
                    ->get()
                    ->keyBy('raport_id');

                $ekskulRows = $roster->values()->map(function (array $item, int $idx) use ($existingEkskul) {
                    /** @var Santri $santri */
                    $santri = $item['santri'];
                    /** @var Raport $raport */
                    $raport = $item['raport'];
                    /** @var ?RaportEkstrakurikuler $rec */
                    $rec = $existingEkskul->get($raport->id);

                    return [
                        'no' => $idx + 1,
                        'raport_id' => $raport->id,
                        'nis' => $santri->nis,
                        'nama_lengkap' => $santri->nama_lengkap,
                        'raport_status' => $raport->status,
                        'nilai_minat' => $rec?->nilai_minat ?? '',
                        'nilai_kesungguhan' => $rec?->nilai_kesungguhan ?? '',
                        'nilai_inovasi' => $rec?->nilai_inovasi ?? '',
                    ];
                });
            }

            $kmQuery = KelasMataPelajaran::query()
                ->with(['mataPelajaran:id,kode,nama', 'guruPengampu:id,nama_lengkap'])
                ->where('kelas_id', $activeKelas->id)
                ->where('semester_id', $semester->id)
                ->orderBy('urutan')
                ->orderBy('id');

            if (! $isSuperAdmin && ! $isMudir && ! $isWaliOfActiveKelas) {
                $kmQuery->where('guru_pengampu_id', $user->id);
            }

            $mapelOptions = $kmQuery->get();

            $requestedKmId = $request->integer('kelas_mata_pelajaran_id');
            $activeKm = $requestedKmId
                ? ($mapelOptions->firstWhere('id', $requestedKmId) ?? $mapelOptions->first())
                : ($mapelOptions->first(fn (KelasMataPelajaran $km) => $isSuperAdmin || $isWaliOfActiveKelas || (int) $km->guru_pengampu_id === (int) $user->id) ?? $mapelOptions->first());

            if ($activeKm) {
                $existingMapel = RaportNilai::query()
                    ->where('kelas_mata_pelajaran_id', $activeKm->id)
                    ->whereIn('raport_id', $raportIds)
                    ->get()
                    ->keyBy('raport_id');

                $mapelRows = $roster->values()->map(function (array $item, int $idx) use ($existingMapel) {
                    /** @var Santri $santri */
                    $santri = $item['santri'];
                    /** @var Raport $raport */
                    $raport = $item['raport'];
                    /** @var ?RaportNilai $nilai */
                    $nilai = $existingMapel->get($raport->id);

                    return [
                        'no' => $idx + 1,
                        'raport_id' => $raport->id,
                        'nis' => $santri->nis,
                        'nama_lengkap' => $santri->nama_lengkap,
                        'raport_status' => $raport->status,
                        'predikat_minat' => $nilai?->predikat_minat ?? '',
                    ];
                });
            }
        }

        $canEditEkskul = $activeKelas !== null
            && $activeEkskul !== null
            && $semester !== null
            && ! $semester->is_locked
            && ($isSuperAdmin
                || $isWaliOfActiveKelas
                || ($activeEkskul->pembina_id !== null && (int) $activeEkskul->pembina_id === (int) $user->id));

        $canEditMapelMinat = $activeKelas !== null
            && $activeKm !== null
            && $semester !== null
            && ! $semester->is_locked
            && ($isSuperAdmin
                || $isWaliOfActiveKelas
                || ($activeKm->guru_pengampu_id !== null && (int) $activeKm->guru_pengampu_id === (int) $user->id));

        $canManageNonAkademik = $activeKelas !== null
            && $semester !== null
            && ! $semester->is_locked
            && ($isSuperAdmin || $isWaliOfActiveKelas);

        return Inertia::render('Rapor/Minat/Index', [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'santri_count' => $k->kelas_santris_count,
            ])->values(),
            'activeKelasId' => $activeKelas?->id,
            'ekskulOptions' => $ekskulList->map(fn (Ekstrakurikuler $e) => [
                'id' => $e->id,
                'nama' => $e->nama,
                'pembina' => $e->pembina?->nama_lengkap ?? 'Belum ditetapkan',
                'can_edit' => $isSuperAdmin || $isWaliOfActiveKelas || ($e->pembina_id !== null && (int) $e->pembina_id === (int) $user->id),
            ])->values(),
            'activeEkskulId' => $activeEkskul?->id,
            'ekskulRows' => $ekskulRows->values(),
            'canEditEkskul' => $canEditEkskul,
            'canManageNonAkademik' => $canManageNonAkademik,
            'mapelOptions' => $mapelOptions->map(fn (KelasMataPelajaran $km) => [
                'id' => $km->id,
                'nama' => $km->mataPelajaran?->nama ?? '-',
                'pengampu' => $km->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
                'can_edit' => $isSuperAdmin || $isWaliOfActiveKelas || ($km->guru_pengampu_id !== null && (int) $km->guru_pengampu_id === (int) $user->id),
            ])->values(),
            'activeKmId' => $activeKm?->id,
            'mapelRows' => $mapelRows->values(),
            'canEditMapelMinat' => $canEditMapelMinat,
        ]);
    }

    public function saveEkskul(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'ekstrakurikuler_id' => ['required', 'integer', 'exists:ekstrakurikulers,id'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.raport_id' => ['required', 'integer', 'exists:raports,id'],
            'entries.*.nilai_minat' => ['nullable', Rule::in(['A', 'B', 'C', 'D'])],
            'entries.*.nilai_kesungguhan' => ['nullable', Rule::in(['A', 'B', 'C', 'D'])],
            'entries.*.nilai_inovasi' => ['nullable', Rule::in(['A', 'B', 'C', 'D'])],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Penyimpanan nilai ekstrakurikuler');
        $ekskul = Ekstrakurikuler::query()->findOrFail($validated['ekstrakurikuler_id']);
        $isAllowed = $user->isSuperAdmin()
            || (int) $kelas->wali_kelas_id === (int) $user->id
            || ($ekskul->pembina_id !== null && (int) $ekskul->pembina_id === (int) $user->id);

        if (! $isAllowed) {
            abort(403, 'Anda tidak berhak mengisi nilai ekstrakurikuler pada kelas ini.');
        }

        $raports = Raport::query()
            ->with('semester')
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->whereIn('id', array_column($validated['entries'], 'raport_id'))
            ->get()
            ->keyBy('id');

        if ($semester->is_locked) {
            return back()->with('error', 'Semester sudah dikunci sehingga data ekstrakurikuler tidak dapat diubah.');
        }

        DB::transaction(function () use ($validated, $raports, $ekskul, $user): void {
            foreach ($validated['entries'] as $entry) {
                /** @var ?Raport $raport */
                $raport = $raports->get((int) $entry['raport_id']);
                if (! $raport || $raport->status !== 'draft') {
                    continue;
                }

                $minat = $entry['nilai_minat'] ?: null;
                $kesungguhan = $entry['nilai_kesungguhan'] ?: null;
                $inovasi = $entry['nilai_inovasi'] ?: null;

                if ($minat === null && $kesungguhan === null && $inovasi === null) {
                    RaportEkstrakurikuler::query()
                        ->where('raport_id', $raport->id)
                        ->where('ekstrakurikuler_id', $ekskul->id)
                        ->delete();

                    continue;
                }

                RaportEkstrakurikuler::query()->updateOrCreate(
                    ['raport_id' => $raport->id, 'ekstrakurikuler_id' => $ekskul->id],
                    [
                        'nilai_minat' => $minat,
                        'nilai_kesungguhan' => $kesungguhan,
                        'nilai_inovasi' => $inovasi,
                        'updated_by' => $user->id,
                    ]
                );
            }
        });

        return back()->with('success', "Nilai ekstrakurikuler {$ekskul->nama} berhasil disimpan.");
    }

    public function saveMinatMapel(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'kelas_mata_pelajaran_id' => ['required', 'integer', 'exists:kelas_mata_pelajarans,id'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.raport_id' => ['required', 'integer', 'exists:raports,id'],
            'entries.*.predikat_minat' => ['nullable', Rule::in(['A', 'B', 'C', 'D'])],
        ]);

        $km = KelasMataPelajaran::query()
            ->with('semester')
            ->where('kelas_id', $kelas->id)
            ->findOrFail($validated['kelas_mata_pelajaran_id']);
        $this->workspace->resolveActiveSemesterOrFail($km->semester_id, 'Penyimpanan minat mata pelajaran');

        if ($km->semester?->is_locked) {
            return back()->with('error', 'Semester sudah dikunci.');
        }

        $allowed = $user->isSuperAdmin()
            || (int) $kelas->wali_kelas_id === (int) $user->id
            || (int) $km->guru_pengampu_id === (int) $user->id;

        if (! $allowed) {
            abort(403, 'Anda tidak berhak mengubah minat mata pelajaran ini.');
        }

        $raports = Raport::query()
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $km->semester_id)
            ->whereIn('id', array_column($validated['entries'], 'raport_id'))
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($validated, $raports, $km, $user): void {
            foreach ($validated['entries'] as $entry) {
                /** @var ?Raport $raport */
                $raport = $raports->get((int) $entry['raport_id']);
                if (! $raport || $raport->status !== 'draft') {
                    continue;
                }

                $nilai = RaportNilai::query()->firstOrNew([
                    'raport_id' => $raport->id,
                    'kelas_mata_pelajaran_id' => $km->id,
                ]);
                if ($nilai->kkm_snapshot === null) {
                    $nilai->kkm_snapshot = $km->kkm;
                }
                $nilai->predikat_minat = $entry['predikat_minat'] ?: null;
                $nilai->updated_by = $user->id;
                $nilai->save();
            }
        });

        return back()->with('success', 'Predikat minat mata pelajaran berhasil disimpan.');
    }
}
