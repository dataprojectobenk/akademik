<?php

namespace App\Services\Raport;

use App\Models\AspekSikapPerilaku;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\PengaturanLembaga;
use App\Models\Raport;
use App\Models\RaportEkstrakurikuler;
use App\Models\RaportNilai;
use App\Models\RaportSikapPerilaku;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RaportWorkspaceService
{
    /**
     * Ambil daftar semester serta semester terpilih (default aktif).
     *
     * @return array{
     *     semesters: Collection<int, Semester>,
     *     selectedSemester: ?Semester,
     *     activeSemester: ?Semester,
     *     lembaga: ?PengaturanLembaga
     * }
     */
    public function resolvePeriod(Request $request): array
    {
        $lembaga = PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();
        $semesters = Semester::query()
            ->with('tahunAjaran:id,tahun_mulai,tahun_selesai,nama,is_active')
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        $activeSemester = $semesters->firstWhere('is_active', true) ?? $semesters->first();
        $requestedId = $request->integer('semester_id');
        $selectedSemester = $requestedId
            ? ($semesters->firstWhere('id', $requestedId) ?? $activeSemester)
            : $activeSemester;

        return [
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'activeSemester' => $activeSemester,
            'lembaga' => $lembaga,
        ];
    }

    /**
     * Ambil daftar kelas sesuai cakupan otorisasi pengguna pada tahun ajaran semester terkait.
     *
     * @return Collection<int, Kelas>
     */
    public function resolveAccessibleKelas(User $user, ?Semester $semester, string $scope = 'wali'): Collection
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

        if (! in_array($user->role, ['super_admin', 'mudir'], true)) {
            $isPembinaEkskul = $scope === 'minat'
                && Ekstrakurikuler::query()->where('pembina_id', $user->id)->where('is_active', true)->exists();

            if (! $isPembinaEkskul) {
                $query->where(function ($q) use ($user, $semester, $scope): void {
                    $q->where('wali_kelas_id', $user->id);

                    if (in_array($scope, ['nilai', 'minat'], true)) {
                        $q->orWhereHas('kelasMataPelajarans', function ($km) use ($user, $semester): void {
                            $km->where('semester_id', $semester->id)
                                ->where('guru_pengampu_id', $user->id);
                        });
                    }
                });
            }
        }

        return $query->get();
    }

    public function canEditWaliModule(User $user, Kelas $kelas): bool
    {
        return $user->role === 'super_admin' || (int) $kelas->wali_kelas_id === (int) $user->id;
    }

    public function canEditKelasMapel(User $user, KelasMataPelajaran $kelasMapel): bool
    {
        return $user->role === 'super_admin' || (int) $kelasMapel->guru_pengampu_id === (int) $user->id;
    }

    public function authorizeWaliOrAdmin(User $user, Kelas $kelas): void
    {
        if (! $this->canEditWaliModule($user, $kelas)) {
            abort(403, "Anda bukan wali kelas {$kelas->nama_kelas}.");
        }
    }

    public function authorizeMapelEditor(User $user, KelasMataPelajaran $kelasMapel): void
    {
        if (! $this->canEditKelasMapel($user, $kelasMapel)) {
            abort(403, 'Anda bukan guru pengampu mata pelajaran ini.');
        }
    }

    /**
     * Pastikan setiap santri aktif dalam kelas memiliki record Raport pada semester terkait.
     *
     * @return Collection<int, array{kelas_santri: KelasSantri, santri: \App\Models\Santri, raport: Raport}>
     */
    public function ensureKelasRosterWithRaports(Kelas $kelas, Semester $semester, ?int $actingUserId = null): Collection
    {
        $roster = KelasSantri::query()
            ->with(['santri.orangTua'])
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->whereHas('santri')
            ->get()
            ->sortBy(fn (KelasSantri $ks) => [
                $ks->no_urut ?? 9999,
                mb_strtolower((string) $ks->santri?->nama_lengkap),
            ])
            ->values();

        if ($roster->isEmpty()) {
            return collect();
        }

        $santriIds = $roster->pluck('santri_id')->all();
        $existingRaports = Raport::query()
            ->where('semester_id', $semester->id)
            ->whereIn('santri_id', $santriIds)
            ->get()
            ->keyBy('santri_id');

        DB::transaction(function () use ($roster, $existingRaports, $kelas, $semester, $actingUserId): void {
            foreach ($roster as $ks) {
                $existing = $existingRaports->get($ks->santri_id);
                if (! $existing) {
                    $created = Raport::query()->create([
                        'semester_id' => $semester->id,
                        'kelas_id' => $kelas->id,
                        'santri_id' => $ks->santri_id,
                        'status' => 'draft',
                        'wali_kelas_nama_snapshot' => $kelas->waliKelas?->nama_lengkap,
                        'updated_by' => $actingUserId,
                    ]);
                    $existingRaports->put($ks->santri_id, $created);
                } elseif ($existing->kelas_id !== $kelas->id && $existing->status === 'draft') {
                    $existing->update([
                        'kelas_id' => $kelas->id,
                        'wali_kelas_nama_snapshot' => $kelas->waliKelas?->nama_lengkap,
                    ]);
                }
            }
        });

        return $roster->map(fn (KelasSantri $ks) => [
            'kelas_santri' => $ks,
            'santri' => $ks->santri,
            'raport' => $existingRaports->get($ks->santri_id),
        ]);
    }

    /**
     * Hitung metrik kesiapan cetak & kelengkapan entry per kelas dan semester.
     *
     * @return array<string, mixed>
     */
    public function buildKelasReadiness(Kelas $kelas, Semester $semester): array
    {
        $roster = $this->ensureKelasRosterWithRaports($kelas, $semester);
        $totalSantri = $roster->count();
        $raportIds = $roster->pluck('raport.id')->filter()->values()->all();

        $kelasMapels = KelasMataPelajaran::query()
            ->with(['mataPelajaran:id,kode,nama,kategori', 'guruPengampu:id,nama_lengkap'])
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $nilaisByKm = $raportIds !== []
            ? RaportNilai::query()
                ->whereIn('raport_id', $raportIds)
                ->get()
                ->groupBy('kelas_mata_pelajaran_id')
            : collect();

        $mapelMetrics = $kelasMapels->map(function (KelasMataPelajaran $km) use ($nilaisByKm, $totalSantri) {
            $rows = $nilaisByKm->get($km->id, collect());
            $ptsFilled = $rows->whereNotNull('nilai_pts')->count();
            $uhFilled = $rows->filter(fn (RaportNilai $n) => $n->uh_1 !== null || $n->uh_2 !== null || $n->uh_3 !== null || $n->uh_4 !== null)->count();
            $pasFilled = $rows->whereNotNull('nilai_pas')->count();
            $minatFilled = $rows->whereNotNull('predikat_minat')->count();
            $naFilled = $rows->whereNotNull('nilai_akademik')->count();
            $remedialPending = $rows->filter(function (RaportNilai $n) use ($km): bool {
                return $n->nilai_murni !== null
                    && (float) $n->nilai_murni < (float) $km->kkm
                    && $n->nilai_remedial === null;
            })->count();

            return [
                'id' => $km->id,
                'kode' => $km->mataPelajaran?->kode,
                'nama' => $km->mataPelajaran?->nama ?? '-',
                'kategori' => $km->mataPelajaran?->kategori ?? 'pokok',
                'pengampu' => $km->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
                'kkm' => (float) $km->kkm,
                'status_input' => $km->status_input,
                'pts_filled' => $ptsFilled,
                'uh_filled' => $uhFilled,
                'pas_filled' => $pasFilled,
                'minat_filled' => $minatFilled,
                'na_filled' => $naFilled,
                'remedial_pending' => $remedialPending,
                'total_santri' => $totalSantri,
            ];
        })->values();

        $totalAspek = AspekSikapPerilaku::query()->where('is_active', true)->count();
        $spCounts = $raportIds !== []
            ? RaportSikapPerilaku::query()
                ->whereIn('raport_id', $raportIds)
                ->whereNotNull('predikat')
                ->selectRaw('raport_id, COUNT(*) as total')
                ->groupBy('raport_id')
                ->pluck('total', 'raport_id')
            : collect();

        $sikapCompleteCount = 0;
        $catatanFilledCount = 0;
        foreach ($roster as $entry) {
            /** @var Raport $r */
            $r = $entry['raport'];
            if ($totalAspek > 0 && ((int) ($spCounts->get($r->id) ?? 0)) >= $totalAspek) {
                $sikapCompleteCount++;
            }
            if (trim((string) ($r->catatan_asatidz ?? '')) !== '') {
                $catatanFilledCount++;
            }
        }

        $ekskulCount = $raportIds !== []
            ? RaportEkstrakurikuler::query()->whereIn('raport_id', $raportIds)->distinct('raport_id')->count('raport_id')
            : 0;

        $totalSlots = max(1, ($mapelMetrics->count() * $totalSantri) + ($totalSantri * 2));
        $filledSlots = $mapelMetrics->sum('na_filled') + $sikapCompleteCount + $catatanFilledCount;
        $readinessPercent = $totalSantri === 0
            ? 0
            : (int) min(100, round(($filledSlots / $totalSlots) * 100));

        return [
            'total_santri' => $totalSantri,
            'mapel_metrics' => $mapelMetrics,
            'non_akademik' => [
                'total_aspek_sp' => $totalAspek,
                'sikap_complete' => $sikapCompleteCount,
                'catatan_filled' => $catatanFilledCount,
                'ekskul_filled' => $ekskulCount,
            ],
            'readiness_percent' => $readinessPercent,
        ];
    }

    /**
     * Format data periode standar untuk props Inertia halaman Rapor.
     *
     * @param  Collection<int, Semester>  $semesters
     * @return array<string, mixed>
     */
    public function serializePeriodProps(Collection $semesters, ?Semester $selectedSemester, ?Semester $activeSemester): array
    {
        return [
            'semesters' => $semesters->map(fn (Semester $s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'tahun_ajaran_id' => $s->tahun_ajaran_id,
                'tahun_ajaran' => $s->tahunAjaran?->nama ?? '-',
                'is_active' => $s->is_active,
                'is_locked' => $s->is_locked,
            ])->values(),
            'selectedSemester' => $selectedSemester ? [
                'id' => $selectedSemester->id,
                'nama' => $selectedSemester->nama,
                'tahun_ajaran_id' => $selectedSemester->tahun_ajaran_id,
                'tahun_ajaran' => $selectedSemester->tahunAjaran?->nama ?? '-',
                'is_active' => $selectedSemester->is_active,
                'is_locked' => $selectedSemester->is_locked,
                'titimangsa_raport' => $selectedSemester->titimangsa_raport?->format('Y-m-d'),
                'kota_titimangsa' => $selectedSemester->kota_titimangsa,
            ] : null,
            'periodeAktif' => $activeSemester ? [
                'tahun_ajaran' => $activeSemester->tahunAjaran?->nama ?? '-',
                'semester' => $activeSemester->nama,
            ] : null,
        ];
    }
}
