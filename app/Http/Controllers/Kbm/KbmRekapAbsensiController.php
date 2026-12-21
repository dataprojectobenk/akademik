<?php

namespace App\Http\Controllers\Kbm;

use App\Http\Controllers\Controller;
use App\Models\KbmJurnalPertemuan;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\Semester;
use App\Services\Kbm\KbmAbsensiService;
use App\Services\Raport\RaportWorkspaceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $payload = $this->resolveRekapPayload($request);

        return Inertia::render('Kbm/Rekap/Index', $payload);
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
        $payload = $this->resolveRekapPayload($request);
        $kelas = Kelas::query()->findOrFail((int) $payload['activeKelasId']);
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

        $slug = Str::slug($kelas->nama_kelas.'-'.$periodeLabel);

        return response()
            ->download($path, "rekap-absensi-kbm-{$slug}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveRekapPayload(Request $request): array
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $kelasList = $this->workspace->resolveAccessibleKelas($user, $semester, 'nilai');
        $requestedKelasId = $request->integer('kelas_id');

        if ($requestedKelasId) {
            $activeKelas = $kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first();
        } elseif ($semester && $kelasList->isNotEmpty()) {
            $taughtKelasIds = $user->role !== 'super_admin'
                ? KelasMataPelajaran::query()
                    ->where('semester_id', $semester->id)
                    ->where('guru_pengampu_id', $user->id)
                    ->whereIn('kelas_id', $kelasList->pluck('id'))
                    ->pluck('kelas_id')
                    ->all()
                : [];

            $jurnalKelasIds = KbmJurnalPertemuan::query()
                ->where('semester_id', $semester->id)
                ->whereIn('kelas_id', $kelasList->pluck('id'))
                ->distinct()
                ->pluck('kelas_id')
                ->all();

            $activeKelas = $kelasList->first(fn (Kelas $k) => in_array($k->id, $taughtKelasIds, true))
                ?? $kelasList->first(fn (Kelas $k) => in_array($k->id, $jurnalKelasIds, true))
                ?? $kelasList->first();
        } else {
            $activeKelas = $kelasList->first();
        }

        $isGlobalOrWali = in_array($user->role, ['super_admin', 'mudir'], true)
            || ($activeKelas !== null && (int) $activeKelas->wali_kelas_id === (int) $user->id);

        $kelasMapels = collect();
        if ($activeKelas && $semester) {
            $kmQuery = KelasMataPelajaran::query()
                ->with(['mataPelajaran:id,kode,nama', 'guruPengampu:id,nama_lengkap'])
                ->where('kelas_id', $activeKelas->id)
                ->where('semester_id', $semester->id)
                ->orderBy('urutan')
                ->orderBy('id');

            if (! $isGlobalOrWali) {
                $kmQuery->where('guru_pengampu_id', $user->id);
            }

            $kelasMapels = $kmQuery->get();
        }

        $rawKm = $request->query('kelas_mata_pelajaran_id');
        if ($isGlobalOrWali) {
            $activeKm = ($rawKm !== null && $rawKm !== '' && $rawKm !== 'all')
                ? $kelasMapels->firstWhere('id', (int) $rawKm)
                : null;
        } else {
            // Guru pengampu mapel hanya melihat rekap sesuai mapel yang diampu (tanpa opsi "Semua Mapel")
            $activeKm = ($rawKm !== null && $rawKm !== '' && $rawKm !== 'all')
                ? ($kelasMapels->firstWhere('id', (int) $rawKm) ?? $kelasMapels->first())
                : $kelasMapels->first();
        }

        $mode = $request->query('mode') === 'semester' ? 'semester' : 'bulanan';

        $bulanOptions = $this->resolveMonthOptions($semester, $activeKelas);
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

        $recap = ($activeKelas && $semester)
            ? $this->kbmService->buildRecapData(
                $activeKelas,
                $semester,
                $mode,
                $bulan,
                $tahun,
                $activeKm,
                $isGlobalOrWali ? null : $kelasMapels,
            )
            : [
                'santriRows' => [],
                'jurnalRows' => [],
                'stats' => [
                    'total_pertemuan' => 0,
                    'total_jp' => 0,
                    'total_santri' => 0,
                    'rata_persen_hadir' => 0.0,
                    'santri_absen_raport' => 0,
                ],
                'aturan' => $this->kbmService->resolveLembagaSettings($period['lembaga']),
            ];

        $canSyncRaport = $activeKelas !== null
            && $semester !== null
            && ! $semester->is_locked
            && $this->workspace->canEditWaliModule($user, $activeKelas);

        return [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'santri_count' => $k->kelas_santris_count,
            ])->values(),
            'activeKelasId' => $activeKelas?->id,
            'mapelOptions' => $kelasMapels->map(fn (KelasMataPelajaran $km) => [
                'id' => $km->id,
                'nama' => $km->mataPelajaran?->nama ?? '-',
                'pengampu' => $km->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
            ])->values(),
            'activeKmId' => $activeKm?->id ?? 'all',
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
            'isGlobalOrWali' => $isGlobalOrWali,
            'isPengampuView' => ! $isGlobalOrWali,
        ];
    }

    /**
     * @return list<array{bulan: int, tahun: int, label: string}>
     */
    private function resolveMonthOptions(?Semester $semester, ?Kelas $kelas): array
    {
        if (! $semester) {
            return [];
        }

        $ta = $semester->tahunAjaran;
        $tahunMulai = (int) ($ta?->tahun_mulai ?? now()->year);
        $tahunSelesai = (int) ($ta?->tahun_selesai ?? ($tahunMulai + 1));

        $months = (int) $semester->kode_angka === 1
            ? [
                ['bulan' => 7, 'tahun' => $tahunMulai],
                ['bulan' => 8, 'tahun' => $tahunMulai],
                ['bulan' => 9, 'tahun' => $tahunMulai],
                ['bulan' => 10, 'tahun' => $tahunMulai],
                ['bulan' => 11, 'tahun' => $tahunMulai],
                ['bulan' => 12, 'tahun' => $tahunMulai],
            ]
            : [
                ['bulan' => 1, 'tahun' => $tahunSelesai],
                ['bulan' => 2, 'tahun' => $tahunSelesai],
                ['bulan' => 3, 'tahun' => $tahunSelesai],
                ['bulan' => 4, 'tahun' => $tahunSelesai],
                ['bulan' => 5, 'tahun' => $tahunSelesai],
                ['bulan' => 6, 'tahun' => $tahunSelesai],
            ];

        if ($kelas) {
            $recordedDates = KbmJurnalPertemuan::query()
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $kelas->id)
                ->pluck('tanggal');

            foreach ($recordedDates as $tgl) {
                $dt = Carbon::parse($tgl);
                $exists = collect($months)->contains(fn (array $m) => $m['bulan'] === (int) $dt->month && $m['tahun'] === (int) $dt->year);
                if (! $exists) {
                    $months[] = ['bulan' => (int) $dt->month, 'tahun' => (int) $dt->year];
                }
            }
        }

        return collect($months)
            ->sortBy(fn (array $m) => sprintf('%04d-%02d', $m['tahun'], $m['bulan']))
            ->values()
            ->map(fn (array $m) => [
                'bulan' => $m['bulan'],
                'tahun' => $m['tahun'],
                'label' => Carbon::create($m['tahun'], $m['bulan'], 1)->translatedFormat('F Y'),
            ])
            ->all();
    }
}
