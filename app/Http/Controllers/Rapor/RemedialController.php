<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\RaportNilai;
use App\Services\Raport\RaportSpreadsheetService;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RemedialController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly RaportSpreadsheetService $spreadsheet,
    ) {}

    public function index(Request $request): Response
    {
        $payload = $this->resolveRemedialData($request);

        return Inertia::render('Rapor/Remedial/Index', $payload);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $payload = $this->resolveRemedialData($request);
        $path = $this->spreadsheet->generateRemedialWorkbook($payload);

        $kelasSlug = $payload['activeKelas'] ? Str::slug($payload['activeKelas']['nama_kelas']) : 'semua-kelas';
        $filterSlug = Str::slug($payload['statusFilter'] ?? 'remedial');

        return response()
            ->download($path, "daftar-remedial-{$kelasSlug}-{$filterSlug}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveRemedialData(Request $request): array
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];
        $lembaga = $period['lembaga'];

        $kelasList = $this->workspace->resolveAccessibleKelas($user, $semester, 'nilai');
        $rawKelasParam = $request->query('kelas_id');

        if ($rawKelasParam === 'all') {
            $activeKelas = null;
        } elseif ($rawKelasParam !== null && $rawKelasParam !== '') {
            $requestedKelasId = (int) $rawKelasParam;
            if (! $kelasList->contains('id', $requestedKelasId)) {
                abort(403, 'Anda tidak berhak melihat daftar remedial kelas ini.');
            }
            $activeKelas = $kelasList->firstWhere('id', $requestedKelasId);
        } else {
            // Default otomatis ke kelas pertama agar selaras dengan modul E-Rapor lainnya
            $activeKelas = $kelasList->first();
        }

        $targetKelasIds = $activeKelas ? collect([$activeKelas->id]) : $kelasList->pluck('id');

        $isGlobalViewer = $user->hasAnyRole(['super_admin', 'mudir']);
        $waliKelasIds = $kelasList
            ->filter(fn (Kelas $k) => (int) $k->wali_kelas_id === (int) $user->id)
            ->pluck('id');

        $kelasMapels = collect();
        if ($semester && $targetKelasIds->isNotEmpty()) {
            $kmQuery = KelasMataPelajaran::query()
                ->with(['mataPelajaran:id,kode,nama,kategori', 'guruPengampu:id,nama_lengkap'])
                ->where('semester_id', $semester->id)
                ->whereIn('kelas_id', $targetKelasIds);

            if (! $isGlobalViewer) {
                $kmQuery->where(function ($q) use ($user, $waliKelasIds): void {
                    $q->where('guru_pengampu_id', $user->id);
                    if ($waliKelasIds->isNotEmpty()) {
                        $q->orWhereIn('kelas_id', $waliKelasIds);
                    }
                });
            }

            $kelasMapels = $kmQuery->get();
        }

        $statusFilter = $request->string('filter')->toString();
        if (! in_array($statusFilter, ['belum_tuntas', 'sudah_remedial', 'semua'], true)) {
            $statusFilter = 'belum_tuntas';
        }

        $statusFilterLabel = match ($statusFilter) {
            'sudah_remedial' => 'Sudah Input Remedial',
            'semua' => 'Semua Terdampak (Belum Tuntas + Remedial)',
            default => 'Perlu Remedial (Nilai < KKM)',
        };

        $allowedKmIds = $kelasMapels->pluck('id')->values();
        $mapelColumns = collect();
        $matrixRows = collect();
        $totalEntriSesuaiFilter = 0;

        if ($semester && $targetKelasIds->isNotEmpty() && $allowedKmIds->isNotEmpty()) {
            // 1. Cari entri nilai yang memenuhi kriteria filter remedial
            $matchingQuery = RaportNilai::query()
                ->with([
                    'raport:id,santri_id,semester_id,kelas_id',
                    'raport.santri:id,nis,nama_lengkap',
                    'raport.kelas:id,nama_kelas,tingkat_kelas,wali_kelas_id',
                    'kelasMataPelajaran:id,kelas_id,mata_pelajaran_id,kkm,urutan',
                    'kelasMataPelajaran.mataPelajaran:id,kode,nama,kategori',
                ])
                ->whereIn('kelas_mata_pelajaran_id', $allowedKmIds)
                ->whereHas('raport', function ($q) use ($semester, $targetKelasIds): void {
                    $q->where('semester_id', $semester->id)
                        ->whereIn('kelas_id', $targetKelasIds)
                        ->whereHas('santri');
                });

            $this->applyRemedialFilterConstraint($matchingQuery, $statusFilter);
            $matchingNilais = $matchingQuery->get();
            $totalEntriSesuaiFilter = $matchingNilais->count();

            if ($matchingNilais->isNotEmpty()) {
                // Kolom mapel hanya memuat mapel yang memiliki kasus remedial pada filter aktif
                $remedialMapelIds = $matchingNilais
                    ->map(fn (RaportNilai $n) => $n->kelasMataPelajaran?->mata_pelajaran_id)
                    ->filter()
                    ->unique()
                    ->values();

                $mapelColumns = $kelasMapels
                    ->whereIn('mata_pelajaran_id', $remedialMapelIds)
                    ->groupBy('mata_pelajaran_id')
                    ->map(function (Collection $group) {
                        /** @var KelasMataPelajaran $firstKm */
                        $firstKm = $group->first();
                        $mp = $firstKm->mataPelajaran;

                        return [
                            'id' => $mp?->id,
                            'kode' => $mp?->kode ?? '-',
                            'nama' => $mp?->nama ?? '-',
                            'kategori' => $mp?->kategori ?? 'pokok',
                            'urutan' => (int) ($group->min('urutan') ?? 999),
                        ];
                    })
                    ->sortBy(fn (array $col) => [
                        $col['kategori'] === 'pokok' ? 0 : 1,
                        $col['urutan'],
                        mb_strtolower((string) $col['nama']),
                    ])
                    ->values();

                // Santri yang tampil adalah santri yang memiliki minimal 1 mapel masuk kategori filter
                $affectedRaportIds = $matchingNilais->pluck('raport_id')->unique()->values();
                $columnKmIds = $kelasMapels
                    ->whereIn('mata_pelajaran_id', $remedialMapelIds)
                    ->pluck('id')
                    ->values();

                // Muat semua nilai milik santri terdampak untuk mapel-mapel di kolom header
                $allColumnNilais = RaportNilai::query()
                    ->with([
                        'raport:id,santri_id,semester_id,kelas_id',
                        'raport.santri:id,nis,nama_lengkap',
                        'raport.kelas:id,nama_kelas,tingkat_kelas',
                        'kelasMataPelajaran:id,kelas_id,mata_pelajaran_id,kkm,urutan',
                    ])
                    ->whereIn('raport_id', $affectedRaportIds)
                    ->whereIn('kelas_mata_pelajaran_id', $columnKmIds)
                    ->get();

                $nilaisByRaport = $allColumnNilais->groupBy('raport_id');

                $matrixRows = $matchingNilais
                    ->groupBy('raport_id')
                    ->values()
                    ->map(function (Collection $matchedGroup) use ($nilaisByRaport, $mapelColumns, $semester) {
                        /** @var RaportNilai $sample */
                        $sample = $matchedGroup->first();
                        $raport = $sample->raport;
                        $santri = $raport?->santri;
                        $kelas = $raport?->kelas;
                        $santriNilais = ($nilaisByRaport->get($raport->id) ?? collect())
                            ->keyBy(fn (RaportNilai $n) => $n->kelasMataPelajaran?->mata_pelajaran_id);

                        $cells = [];
                        foreach ($mapelColumns as $col) {
                            /** @var ?RaportNilai $n */
                            $n = $santriNilais->get($col['id']);
                            $cells[(string) $col['id']] = $this->formatCell($n, $semester->id, $kelas?->id);
                        }

                        return [
                            'santri_id' => $santri?->id,
                            'nis' => $santri?->nis ?? '-',
                            'nama_lengkap' => $santri?->nama_lengkap ?? '-',
                            'kelas_id' => $kelas?->id,
                            'kelas' => $kelas?->nama_kelas ?? '-',
                            'tingkat_kelas' => $kelas?->tingkat_kelas ?? 99,
                            'remedial_count' => $matchedGroup->count(),
                            'cells' => $cells,
                        ];
                    })
                    ->sortBy(fn (array $row) => [
                        $row['tingkat_kelas'],
                        mb_strtolower((string) $row['kelas']),
                        mb_strtolower((string) $row['nama_lengkap']),
                    ])
                    ->values()
                    ->map(fn (array $row, int $idx) => [
                        'no' => $idx + 1,
                        ...$row,
                    ]);
            }
        }

        return [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'lembaga' => [
                'nama_mahad' => $lembaga?->nama_mahad ?? 'Pesantren Mafatih',
            ],
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'wali_kelas_nama' => $k->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
                'santri_count' => $k->kelas_santris_count,
            ])->values(),
            'activeKelas' => $activeKelas ? [
                'id' => $activeKelas->id,
                'nama_kelas' => $activeKelas->nama_kelas,
                'wali_kelas_nama' => $activeKelas->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
            ] : null,
            'statusFilter' => $statusFilter,
            'statusFilterLabel' => $statusFilterLabel,
            'summary' => [
                'total_santri' => $matrixRows->count(),
                'total_mapel_terdampak' => $mapelColumns->count(),
                'total_entri' => $totalEntriSesuaiFilter,
            ],
            'mapelColumns' => $mapelColumns->values()->all(),
            'matrixRows' => $matrixRows->values()->all(),
        ];
    }

    /**
     * @param  Builder<RaportNilai>  $query
     */
    private function applyRemedialFilterConstraint($query, string $statusFilter): void
    {
        if ($statusFilter === 'belum_tuntas') {
            $query->whereNotNull('nilai_akademik')
                ->whereColumn('nilai_akademik', '<', 'kkm_snapshot');
        } elseif ($statusFilter === 'sudah_remedial') {
            $query->where('is_remedial', true);
        } else {
            $query->where(function ($q): void {
                $q->where(function ($sub): void {
                    $sub->whereNotNull('nilai_akademik')
                        ->whereColumn('nilai_akademik', '<', 'kkm_snapshot');
                })->orWhere('is_remedial', true);
            });
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCell(?RaportNilai $n, int $semesterId, ?int $kelasId): array
    {
        if (! $n || $n->nilai_akademik === null) {
            return [
                'nilai_akhir' => null,
                'keterangan' => '-',
                'status_key' => 'empty',
                'leger_url' => null,
            ];
        }

        $nilaiAkhir = round((float) $n->nilai_akademik, 2);
        $kkm = (float) $n->kkm_snapshot;
        $isTuntas = $nilaiAkhir >= $kkm;
        $kmId = $n->kelas_mata_pelajaran_id;
        $legerUrl = "/rapor/nilai?semester_id={$semesterId}&kelas_id={$kelasId}&kelas_mata_pelajaran_id={$kmId}";

        if (! $isTuntas) {
            return [
                'nilai_akhir' => $nilaiAkhir,
                'keterangan' => $n->is_remedial ? 'Rem < KKM' : 'Remedial',
                'status_key' => $n->is_remedial ? 'remedial_kurang' : 'perlu_remedial',
                'leger_url' => $legerUrl,
            ];
        }

        if ($n->is_remedial) {
            return [
                'nilai_akhir' => $nilaiAkhir,
                'keterangan' => 'Tuntas Rem',
                'status_key' => 'tuntas_remedial',
                'leger_url' => $legerUrl,
            ];
        }

        return [
            'nilai_akhir' => $nilaiAkhir,
            'keterangan' => 'Tuntas',
            'status_key' => 'tuntas',
            'leger_url' => $legerUrl,
        ];
    }
}
