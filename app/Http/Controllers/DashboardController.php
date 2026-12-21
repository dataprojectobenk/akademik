<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\Raport;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $semesterAktif = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();

        $hasAcademicAccess = $user->role === 'super_admin'
            || $user->hasAnyPermission(['rapor.nilai', 'rapor.minat', 'rapor.sikap', 'rapor.absensi', 'rapor.catatan', 'rapor.cetak']);

        $kelasList = collect();
        $mapelProgress = collect();

        if ($hasAcademicAccess) {
            $kelasQuery = Kelas::query()
                ->with(['waliKelas:id,nama_lengkap'])
                ->withCount('kelasSantris');

            if ($semesterAktif) {
                $kelasQuery->where('tahun_ajaran_id', $semesterAktif->tahun_ajaran_id);
            }

            if ($user->role === 'wali_kelas') {
                $kelasQuery->where('wali_kelas_id', $user->id);
            } elseif ($user->role === 'ustadz') {
                $kelasQuery->whereHas('kelasMataPelajarans', function ($q) use ($user, $semesterAktif): void {
                    $q->where('guru_pengampu_id', $user->id);
                    if ($semesterAktif) {
                        $q->where('semester_id', $semesterAktif->id);
                    }
                });
            }

            $kelasList = $kelasQuery->orderBy('tingkat_kelas')->orderBy('nama_kelas')->get();

            $mapelQuery = KelasMataPelajaran::query()
                ->with(['mataPelajaran:id,nama,kategori', 'kelas:id,nama_kelas', 'guruPengampu:id,nama_lengkap']);

            if ($semesterAktif) {
                $mapelQuery->where('semester_id', $semesterAktif->id);
            }

            if ($user->role === 'ustadz') {
                $mapelQuery->where('guru_pengampu_id', $user->id);
            } elseif ($user->role === 'wali_kelas') {
                $mapelQuery->whereIn('kelas_id', $kelasList->pluck('id'));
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

        if ($user->role === 'wali_kelas') {
            $totalSantriAktif = Santri::query()
                ->where('status_santri', 'aktif')
                ->whereHas('kelasSantris', fn ($q) => $q->whereIn('kelas_id', $kelasList->pluck('id'))->where('status', 'aktif'))
                ->count();
        } elseif ($user->role === 'pengampu_tahfidz') {
            $totalSantriAktif = Santri::query()
                ->where('status_santri', 'aktif')
                ->whereHas('tahfidzHalaqahSantris', function ($q) use ($user, $semesterAktif): void {
                    $q->where('is_active', true)
                        ->whereHas('halaqah', function ($hq) use ($user, $semesterAktif): void {
                            $hq->where('muhaffizh_id', $user->id);
                            if ($semesterAktif) {
                                $hq->where('tahun_ajaran_id', $semesterAktif->tahun_ajaran_id);
                            }
                        });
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
                ->when($user->role === 'wali_kelas', fn ($q) => $q->whereIn('kelas_id', $kelasList->pluck('id')))
                ->count()
            : 0;

        return Inertia::render('Dashboard', [
            'periodeAktif' => $semesterAktif ? [
                'tahun_ajaran' => $semesterAktif->tahunAjaran?->nama ?? '-',
                'semester' => $semesterAktif->nama,
                'titimangsa' => $semesterAktif->titimangsa_raport?->translatedFormat('d F Y'),
            ] : null,
            'stats' => [
                'total_santri_aktif' => $totalSantriAktif,
                'total_kelas' => $kelasList->count(),
                'mapel_selesai' => $totalMapelSelesai,
                'total_mapel' => $totalMapel,
                'raport_siap' => $raportSiap,
            ],
            'asatidzSummary' => ($user->hasAnyPermission(['asatidz.view', 'asatidz.manage']) || in_array($user->role, ['super_admin', 'mudir'], true)) ? [
                'total' => User::query()->count(),
                'aktif' => User::query()->where('is_active', true)->count(),
                'dengan_akun' => User::query()->whereNotNull('username')->count(),
                'pengajar' => User::query()->where('is_pengajar', true)->count(),
            ] : null,
            'kelasList' => $kelasList->map(function (Kelas $k) use ($mapelProgress, $user) {
                $kelasMapels = $mapelProgress->where('kelas_id', $k->id);
                $canEntryKelas = $user->role === 'super_admin'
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
        ]);
    }
}
