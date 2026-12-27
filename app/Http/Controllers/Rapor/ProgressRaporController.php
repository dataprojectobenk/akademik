<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Raport;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProgressRaporController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
    ) {}

    /**
     * Tampilkan halaman Progress E-Rapor untuk Admin/TU, Mudir, dan Wali Kelas.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $isGlobalViewer = $user->isSuperAdmin() || $user->hasRole('mudir');

        $kelasQuery = Kelas::query()
            ->with(['waliKelas:id,nama_lengkap'])
            ->withCount(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')])
            ->orderBy('tingkat_kelas')
            ->orderBy('nama_kelas');

        if ($semester) {
            $kelasQuery->where('tahun_ajaran_id', $semester->tahun_ajaran_id);
        }

        if (! $isGlobalViewer) {
            $kelasQuery->where('wali_kelas_id', $user->id);
        }

        $kelasModels = $kelasQuery->get();

        $raportCountsByKelas = collect();
        if ($semester && $kelasModels->isNotEmpty()) {
            $raportCountsByKelas = Raport::query()
                ->where('semester_id', $semester->id)
                ->whereIn('kelas_id', $kelasModels->pluck('id')->all())
                ->selectRaw("kelas_id, SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_count, SUM(CASE WHEN status = 'final' THEN 1 ELSE 0 END) as final_count, SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published_count")
                ->groupBy('kelas_id')
                ->get()
                ->keyBy('kelas_id');
        }

        $mapelProgress = collect();
        $totalSantri = 0;
        $totalMapel = 0;
        $totalMapelSelesai = 0;
        $totalFinal = 0;
        $totalPublished = 0;

        $kelasProgress = $kelasModels->map(function (Kelas $kelas) use (
            $semester,
            $user,
            $raportCountsByKelas,
            &$mapelProgress,
            &$totalSantri,
            &$totalMapel,
            &$totalMapelSelesai,
            &$totalFinal,
            &$totalPublished
        ): array {
            $readiness = $semester
                ? $this->workspace->buildKelasReadiness($kelas, $semester)
                : [
                    'total_santri' => (int) $kelas->kelas_santris_count,
                    'mapel_metrics' => collect(),
                    'non_akademik' => [
                        'total_aspek_sp' => 0,
                        'sikap_complete' => 0,
                        'catatan_filled' => 0,
                        'ekskul_filled' => 0,
                    ],
                    'readiness_percent' => 0,
                ];

            $metrics = collect($readiness['mapel_metrics']);
            $kelasMapelTotal = $metrics->count();
            $kelasMapelSelesai = $metrics->whereIn('status_input', ['selesai', 'terkunci'])->count();
            $santriCount = (int) $readiness['total_santri'];

            $statusRow = $raportCountsByKelas->get($kelas->id);
            $draftCount = (int) ($statusRow?->draft_count ?? 0);
            $finalCount = (int) ($statusRow?->final_count ?? 0);
            $publishedCount = (int) ($statusRow?->published_count ?? 0);

            $totalSantri += $santriCount;
            $totalMapel += $kelasMapelTotal;
            $totalMapelSelesai += $kelasMapelSelesai;
            $totalFinal += $finalCount;
            $totalPublished += $publishedCount;

            foreach ($metrics as $m) {
                $mapelProgress->push([
                    'id' => $m['id'],
                    'kelas_id' => $kelas->id,
                    'kelas' => $kelas->nama_kelas,
                    'nama' => $m['nama'],
                    'kategori' => $m['kategori'] === 'pokok' ? 'Pokok' : 'Tambahan',
                    'pengampu' => $m['pengampu'],
                    'kkm' => $m['kkm'],
                    'status_input' => $m['status_input'],
                    'na_filled' => $m['na_filled'],
                    'total_santri' => $m['total_santri'],
                    'remedial_pending' => $m['remedial_pending'],
                ]);
            }

            $canManageWali = $this->workspace->canEditWaliModule($user, $kelas);

            return [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'jenjang' => strtoupper((string) $kelas->jenjang),
                'tingkat' => $kelas->tingkat_kelas,
                'wali_kelas' => $kelas->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
                'santri_count' => $santriCount,
                'kkm_default' => (float) $kelas->kkm_default,
                'mapel_total' => $kelasMapelTotal,
                'mapel_selesai' => $kelasMapelSelesai,
                'sikap_complete' => (int) ($readiness['non_akademik']['sikap_complete'] ?? 0),
                'catatan_filled' => (int) ($readiness['non_akademik']['catatan_filled'] ?? 0),
                'ekskul_filled' => (int) ($readiness['non_akademik']['ekskul_filled'] ?? 0),
                'draft_count' => $draftCount,
                'final_count' => $finalCount,
                'published_count' => $publishedCount,
                'readiness_percent' => (int) ($readiness['readiness_percent'] ?? 0),
                'can_manage_wali' => $canManageWali,
            ];
        })->values();

        $avgReadiness = $kelasProgress->isNotEmpty()
            ? (int) round($kelasProgress->avg('readiness_percent'))
            : 0;

        return Inertia::render('Rapor/Progress/Index', [
            'periodeAktif' => $semester ? [
                'tahun_ajaran' => $semester->tahunAjaran?->nama ?? '-',
                'semester' => $semester->nama,
                'titimangsa' => $semester->titimangsa_raport?->translatedFormat('d F Y'),
                'is_locked' => (bool) $semester->is_locked,
            ] : null,
            'scopeLabel' => $isGlobalViewer ? "Seluruh Rombel Ma'had" : 'Rombel Binaan Wali Kelas',
            'stats' => [
                'total_santri' => $totalSantri,
                'total_kelas' => $kelasProgress->count(),
                'mapel_selesai' => $totalMapelSelesai,
                'total_mapel' => $totalMapel,
                'raport_final' => $totalFinal,
                'raport_published' => $totalPublished,
                'rata_rata_kesiapan' => $avgReadiness,
            ],
            'kelasList' => $kelasProgress,
            'mapelProgress' => $mapelProgress->values(),
            'permissions' => [
                'can_entry_nilai' => $user->hasPermission('rapor.nilai'),
                'can_cetak' => $user->hasAnyPermission(['rapor.cetak', 'rapor.publish']),
                'can_sikap' => $user->hasPermission('rapor.sikap'),
                'can_catatan' => $user->hasPermission('rapor.catatan'),
            ],
        ]);
    }
}
