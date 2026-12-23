<?php

namespace App\Http\Controllers\Kbm;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\Semester;
use App\Models\User;
use App\Services\Kbm\KbmAbsensiService;
use App\Services\Raport\RaportWorkspaceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KbmRekapAbsensiController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly KbmAbsensiService $kbmService,
    ) {}

    public function index(Request $request): Response
    {
        $scope = $this->resolveScope($request);

        return Inertia::render('Kbm/Rekap/Index', $this->resolveRekapPayload($request, $scope));
    }

    public function pengampu(Request $request): Response
    {
        return Inertia::render('Kbm/Rekap/Index', $this->resolveRekapPayload($request, 'pengampu'));
    }

    public function wali(Request $request): Response
    {
        return Inertia::render('Kbm/Rekap/Index', $this->resolveRekapPayload($request, 'wali'));
    }

    public function admin(Request $request): Response
    {
        return Inertia::render('Kbm/Rekap/Index', $this->resolveRekapPayload($request, 'admin'));
    }

    public function syncRaport(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        ]);

        $semester = Semester::query()->findOrFail($validated['semester_id']);
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci sehingga absensi raport tidak dapat disinkronkan.');
        }

        $synced = $this->kbmService->syncToRaport($kelas, $semester, $user->id);

        if ($synced === 0) {
            return back()->with('error', "Belum ada jurnal KBM atau raport draft di kelas {$kelas->nama_kelas} untuk disinkronkan.");
        }

        return back()->with('success', "Berhasil menyinkronkan rekap absensi KBM (aturan >= 4 JP/hari) untuk {$synced} santri ke Raport {$kelas->nama_kelas}.");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $scope = $this->resolveScope($request);
        $payload = $this->resolveRekapPayload($request, $scope);

        $activeKelasId = $payload['activeKelasId'] ?? null;
        $kelas = ($activeKelasId !== null && $activeKelasId !== 'all')
            ? Kelas::query()->find((int) $activeKelasId)
            : null;
        $semester = Semester::query()->with('tahunAjaran')->findOrFail((int) $payload['selectedSemester']['id']);

        $periodeLabel = $payload['mode'] === 'semester'
            ? 'Satu Semester Penuh'
            : ($payload['selectedBulanLabel'] ?? "{$payload['bulan']}/{$payload['tahun']}");

        $path = $this->kbmService->generateRecapWorkbook($kelas, $semester, $periodeLabel, [
            'santriRows' => $payload['santriRows'],
            'jurnalRows' => $payload['jurnalRows'],
            'aturan' => $payload['aturan'],
            'stats' => $payload['stats'],
        ], (bool) ($payload['isPengampuView'] ?? false));

        $kelasSlug = $kelas ? $kelas->nama_kelas : 'semua-kelas';
        $slug = Str::slug("{$kelasSlug}-{$periodeLabel}");

        return response()
            ->download($path, "rekap-absensi-kbm-{$slug}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    private function resolveScope(Request $request): string
    {
        /** @var User $user */
        $user = $request->user();
        $requested = (string) $request->query('scope', '');

        if ($requested === 'pengampu' && $user->hasPermission('kbm.rekap.pengampu')) {
            return 'pengampu';
        }
        if ($requested === 'wali' && $user->hasPermission('kbm.rekap.wali')) {
            return 'wali';
        }
        if ($requested === 'admin' && $user->hasPermission('kbm.rekap.admin')) {
            return 'admin';
        }

        if ($user->hasPermission('kbm.rekap.admin')) {
            return 'admin';
        }
        if ($user->hasPermission('kbm.rekap.wali')) {
            return 'wali';
        }

        return 'pengampu';
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveRekapPayload(Request $request, string $scope): array
    {
        /** @var User $user */
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);

        // Semua tampilan menggunakan periode semester aktif saat ini kecuali diminta eksplisit di query.
        $semester = $request->filled('semester_id')
            ? $period['selectedSemester']
            : ($period['activeSemester'] ?? $period['selectedSemester']);

        $kelasList = $this->resolveScopedKelas($user, $semester, $scope);

        $rawKelas = $request->query('kelas_id');
        $activeKelas = null;

        if ($scope === 'admin') {
            if ($rawKelas !== null && $rawKelas !== '' && $rawKelas !== 'all') {
                $activeKelas = $kelasList->firstWhere('id', (int) $rawKelas);
            }
        } else {
            $requestedKelasId = $request->integer('kelas_id');
            if ($requestedKelasId) {
                $activeKelas = $kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first();
            } else {
                $activeKelas = $kelasList->first();
            }
        }

        $isPengampuView = $scope === 'pengampu';
        $kelasMapels = collect();
        $activeKm = null;

        if ($isPengampuView && $activeKelas && $semester) {
            $kelasMapels = KelasMataPelajaran::query()
                ->with(['mataPelajaran:id,kode,nama', 'guruPengampu:id,nama_lengkap'])
                ->where('kelas_id', $activeKelas->id)
                ->where('semester_id', $semester->id)
                ->where('guru_pengampu_id', $user->id)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get();

            $rawKm = $request->query('kelas_mata_pelajaran_id');
            $activeKm = ($rawKm !== null && $rawKm !== '' && $rawKm !== 'all')
                ? ($kelasMapels->firstWhere('id', (int) $rawKm) ?? $kelasMapels->first())
                : $kelasMapels->first();
        }

        $mode = $request->query('mode') === 'semester' ? 'semester' : 'bulanan';

        $bulanOptions = $this->kbmService->resolveMonthOptions($semester, $activeKelas);
        $defaultMonth = collect($bulanOptions)->first(fn (array $m) => $m['bulan'] === (int) now()->month && $m['tahun'] === (int) now()->year)
            ?? collect($bulanOptions)->last()
            ?? ['bulan' => (int) now()->month, 'tahun' => (int) now()->year, 'label' => now()->translatedFormat('F Y')];

        $hasExplicitMonth = $request->filled('bulan');
        $bulan = $request->integer('bulan', (int) $defaultMonth['bulan']);

        if ($request->filled('tahun')) {
            $tahun = $request->integer('tahun');
            $matchedOpt = collect($bulanOptions)->first(fn (array $m) => $m['bulan'] === $bulan && $m['tahun'] === $tahun);
        } else {
            $matchedOpt = ($hasExplicitMonth ? null : $defaultMonth)
                ?? collect($bulanOptions)->last(fn (array $m) => $m['bulan'] === $bulan)
                ?? $defaultMonth;
            $tahun = (int) ($matchedOpt['tahun'] ?? $defaultMonth['tahun']);
        }
        $selectedBulanLabel = $matchedOpt['label'] ?? Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y');

        if (! $semester) {
            $recap = $this->emptyRecap($period['lembaga']);
        } elseif ($scope === 'admin' && $activeKelas === null) {
            $recap = $this->kbmService->buildRecapAllKelasData($kelasList, $semester, $mode, $bulan, $tahun);
        } elseif ($activeKelas !== null) {
            $recap = $this->kbmService->buildRecapData(
                $activeKelas,
                $semester,
                $mode,
                $bulan,
                $tahun,
                $activeKm,
                $isPengampuView ? $kelasMapels : null,
            );
        } else {
            $recap = $this->emptyRecap($period['lembaga']);
        }

        $canSyncRaport = ! $isPengampuView
            && $activeKelas !== null
            && $semester !== null
            && ! $semester->is_locked
            && $this->workspace->canEditWaliModule($user, $activeKelas);

        return [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'rekapScope' => $scope,
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'santri_count' => $k->kelas_santris_count,
            ])->values(),
            'activeKelasId' => $scope === 'admin' && $activeKelas === null ? 'all' : $activeKelas?->id,
            'activeKelasLabel' => $activeKelas?->nama_kelas ?? ($scope === 'admin' ? 'Semua Kelas' : null),
            'mapelOptions' => $kelasMapels->map(fn (KelasMataPelajaran $km) => [
                'id' => $km->id,
                'nama' => $km->mataPelajaran?->nama ?? '-',
                'pengampu' => $km->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
            ])->values(),
            'activeKmId' => $isPengampuView ? ($activeKm?->id ?? '') : 'all',
            'mode' => $mode,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'selectedBulanLabel' => $selectedBulanLabel,
            'bulanOptions' => $bulanOptions,
            'santriRows' => $recap['santriRows'],
            'jurnalRows' => $recap['jurnalRows'],
            'stats' => $recap['stats'],
            'aturan' => $recap['aturan'],
            'canSyncRaport' => $canSyncRaport,
            'canFillJurnal' => $user->hasPermission('kbm.jurnal'),
            'isPengampuView' => $isPengampuView,
        ];
    }

    /**
     * @return Collection<int, Kelas>
     */
    private function resolveScopedKelas(User $user, ?Semester $semester, string $scope): Collection
    {
        if (! $semester) {
            return collect();
        }

        $query = Kelas::query()
            ->with('waliKelas:id,nama_lengkap,niy')
            ->withCount(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->whereHas('santri')])
            ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
            ->orderBy('tingkat_kelas')
            ->orderBy('jenis_kelamin')
            ->orderBy('nama_kelas');

        if ($scope === 'wali') {
            $query->where('wali_kelas_id', $user->id);
        } elseif ($scope === 'pengampu') {
            $query->whereHas('kelasMataPelajarans', function ($km) use ($user, $semester): void {
                $km->where('semester_id', $semester->id)
                    ->where('guru_pengampu_id', $user->id);
            });
        }

        return $query->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyRecap(mixed $lembaga): array
    {
        return [
            'santriRows' => [],
            'jurnalRows' => [],
            'stats' => [
                'total_pertemuan' => 0,
                'total_jp' => 0,
                'total_santri' => 0,
                'rata_persen_hadir' => 0.0,
                'santri_absen_raport' => 0,
            ],
            'aturan' => $this->kbmService->resolveLembagaSettings($lembaga),
        ];
    }
}
