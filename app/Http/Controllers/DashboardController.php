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

        $kelasQuery = Kelas::query()
            ->with(['waliKelas:id,nama_lengkap'])
            ->withCount('kelasSantris');

        if ($semesterAktif) {
            $kelasQuery->where('tahun_ajaran_id', $semesterAktif->tahun_ajaran_id);
        }

        if ($user->role === 'wali_kelas') {
            $kelasQuery->where('wali_kelas_id', $user->id);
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
            'pengampu' => $km->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
            'kkm' => (float) $km->kkm,
            'status_input' => $km->status_input,
        ]);

        $totalSantriAktif = Santri::query()->where('status_santri', 'aktif')->count();
        $totalMapelSelesai = $mapelProgress->whereIn('status_input', ['selesai', 'terkunci'])->count();
        $totalMapel = $mapelProgress->count();

        $raportSiap = $semesterAktif
            ? Raport::query()->where('semester_id', $semesterAktif->id)->whereIn('status', ['final', 'published'])->count()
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
            'kelasList' => $kelasList->map(function (Kelas $k) use ($mapelProgress) {
                $kelasMapels = $mapelProgress->where('kelas_id', $k->id);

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
                ];
            }),
            'mapelProgress' => $mapelProgress,
        ]);
    }
}
