<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\Raport;
use App\Models\Santri;
use App\Models\User;
use App\Services\Dashboard\RoleDashboardService;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly RoleDashboardService $roleDashboard,
        private readonly RaportWorkspaceService $workspace,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $semesterAktif = $this->workspace->resolvePeriod($request)['activeSemester'];

        $hasAcademicAccess = $user->isSuperAdmin()
            || $user->hasAnyPermission(['rapor.progress', 'rapor.nilai', 'rapor.minat', 'rapor.sikap', 'rapor.absensi', 'rapor.catatan', 'rapor.cetak']);

        $isGlobalViewer = $user->hasAnyRole(['super_admin', 'mudir']);
        $kelasList = collect();
        $mapelProgress = collect();

        if ($hasAcademicAccess) {
            $kelasQuery = Kelas::query()
                ->with(['waliKelas:id,nama_lengkap'])
                ->withCount('kelasSantris');

            if ($semesterAktif) {
                $kelasQuery->where('tahun_ajaran_id', $semesterAktif->tahun_ajaran_id);
            }

            if (! $isGlobalViewer) {
                $kelasQuery->where(function ($q) use ($user, $semesterAktif): void {
                    $q->where('wali_kelas_id', $user->id)
                        ->orWhereHas('kelasMataPelajarans', function ($km) use ($user, $semesterAktif): void {
                            $km->where('guru_pengampu_id', $user->id);
                            if ($semesterAktif) {
                                $km->where('semester_id', $semesterAktif->id);
                            }
                        });
                });
            }

            $kelasList = $kelasQuery->orderBy('tingkat_kelas')->orderBy('nama_kelas')->get();

            $mapelQuery = KelasMataPelajaran::query()
                ->with(['mataPelajaran:id,nama,kategori', 'kelas:id,nama_kelas', 'guruPengampu:id,nama_lengkap']);

            if ($semesterAktif) {
                $mapelQuery->where('semester_id', $semesterAktif->id);
            }

            if (! $isGlobalViewer) {
                $waliKelasIds = $kelasList
                    ->filter(fn (Kelas $k) => (int) $k->wali_kelas_id === (int) $user->id)
                    ->pluck('id');

                $mapelQuery->where(function ($q) use ($user, $waliKelasIds): void {
                    $q->where('guru_pengampu_id', $user->id);
                    if ($waliKelasIds->isNotEmpty()) {
                        $q->orWhereIn('kelas_id', $waliKelasIds);
                    }
                });
            }

            $mapelProgress = $mapelQuery->orderBy('kelas_id')->orderBy('urutan')->get()->map(fn (KelasMataPelajaran $km) => [
                'id' => $km->id,
                'kelas_id' => $km->kelas_id,
                'kelas' => $km->kelas?->nama_kelas ?? '-',
                'nama' => $km->mataPelajaran?->nama ?? '-',
                'kategori' => $km->mataPelajaran?->kategori === 'pokok' ? 'Pokok' : 'Tambahan',
                'guru_pengampu_id' => $km->guru_pengampu_id,
                'pengampu' => $km->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
                'kkm' => (float) $km->kkm,
                'status_input' => $km->status_input,
            ]);
        }

        $isGlobalSantriScope = $user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz', 'kesehatan', 'staff_tu', 'musyrif'])
            || $user->hasPermission('santri.manage');

        $isScopedRole = ! $isGlobalSantriScope && $user->hasAnyRole(['wali_kelas', 'pengampu_tahfidz']);

        if ($isScopedRole) {
            $waliKelasIds = $user->hasRole('wali_kelas')
                ? $kelasList->filter(fn (Kelas $k) => (int) $k->wali_kelas_id === (int) $user->id)->pluck('id')
                : collect();

            $totalSantriAktif = Santri::query()
                ->where('status_santri', 'aktif')
                ->where(function ($q) use ($user, $semesterAktif, $waliKelasIds): void {
                    if ($waliKelasIds->isNotEmpty()) {
                        $q->whereHas('kelasSantris', fn ($kq) => $kq->whereIn('kelas_id', $waliKelasIds)->where('status', 'aktif'));
                    }
                    if ($user->hasRole('pengampu_tahfidz')) {
                        $method = $waliKelasIds->isNotEmpty() ? 'orWhereHas' : 'whereHas';
                        $q->{$method}('tahfidzHalaqahSantris', function ($hq) use ($user, $semesterAktif): void {
                            $hq->where('is_active', true)
                                ->whereHas('halaqah', function ($q2) use ($user, $semesterAktif): void {
                                    $q2->where('muhaffizh_id', $user->id);
                                    if ($semesterAktif) {
                                        $q2->where('tahun_ajaran_id', $semesterAktif->tahun_ajaran_id);
                                    }
                                });
                        });
                    }
                    if ($waliKelasIds->isEmpty() && ! $user->hasRole('pengampu_tahfidz')) {
                        $q->whereRaw('1 = 0');
                    }
                })
                ->count();
        } else {
            $totalSantriAktif = Santri::query()->where('status_santri', 'aktif')->count();
        }

        $totalMapelSelesai = $mapelProgress->whereIn('status_input', ['selesai', 'terkunci'])->count();
        $totalMapel = $mapelProgress->count();

        $raportSiap = ($semesterAktif && $hasAcademicAccess)
            ? Raport::query()
                ->where('semester_id', $semesterAktif->id)
                ->whereIn('status', ['final', 'published'])
                ->when(! $isGlobalViewer && $user->hasRole('wali_kelas'), fn ($q) => $q->whereIn('kelas_id', $kelasList->filter(fn (Kelas $k) => (int) $k->wali_kelas_id === (int) $user->id)->pluck('id')))
                ->count()
            : 0;

        $roleDashboard = $this->roleDashboard->build(
            $user,
            $semesterAktif,
            $kelasList,
            $mapelProgress,
            $totalSantriAktif,
        );

        return Inertia::render('Dashboard', [
            'periodeAktif' => $semesterAktif ? [
                'tahun_ajaran' => $semesterAktif->tahunAjaran?->nama ?? '-',
                'semester' => $semesterAktif->nama,
                'titimangsa' => $semesterAktif->titimangsa_raport?->translatedFormat('d F Y'),
                'is_locked' => (bool) $semesterAktif->is_locked,
            ] : null,
            'stats' => [
                'total_santri_aktif' => $totalSantriAktif,
                'total_kelas' => $kelasList->count(),
                'mapel_selesai' => $totalMapelSelesai,
                'total_mapel' => $totalMapel,
                'raport_siap' => $raportSiap,
            ],
            'asatidzSummary' => ($user->hasAnyPermission(['asatidz.view', 'asatidz.manage']) || $user->hasAnyRole(['super_admin', 'mudir'])) ? [
                'total' => User::query()->count(),
                'aktif' => User::query()->where('is_active', true)->count(),
                'dengan_akun' => User::query()->whereNotNull('username')->count(),
                'pengajar' => User::query()->where('is_pengajar', true)->count(),
            ] : null,
            'kelasList' => $kelasList->map(function (Kelas $k) use ($mapelProgress, $user) {
                $kelasMapels = $mapelProgress->where('kelas_id', $k->id);
                $canEntryKelas = $user->isSuperAdmin()
                    || (int) $k->wali_kelas_id === (int) $user->id
                    || $kelasMapels->contains(fn (array $m) => (int) ($m['guru_pengampu_id'] ?? 0) === (int) $user->id);

                return [
                    'id' => $k->id,
                    'nama_kelas' => $k->nama_kelas,
                    'jenjang' => strtoupper($k->jenjang),
                    'tingkat' => $k->tingkat_kelas,
                    'wali_kelas' => $k->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
                    'santri_count' => $k->kelas_santris_count,
                    'kkm_default' => (float) $k->kkm_default,
                    'mapel_total' => $kelasMapels->count(),
                    'mapel_selesai' => $kelasMapels->whereIn('status_input', ['selesai', 'terkunci'])->count(),
                    'can_entry_nilai' => $canEntryKelas,
                ];
            }),
            'mapelProgress' => $mapelProgress,
            'roleDashboard' => $roleDashboard,
        ]);
    }
}
