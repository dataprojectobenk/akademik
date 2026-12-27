<?php

namespace App\Http\Controllers\Tahfidz;

use App\Enums\Tahfidz\StatusRaportTahfidz;
use App\Enums\Tahfidz\StatusSertifikatTahfidz;
use App\Http\Controllers\Controller;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzRaport;
use App\Models\TahfidzSertifikat;
use App\Models\TahfidzSetoran;
use App\Services\Tahfidz\TahfidzWorkspaceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TahfidzProgressController extends Controller
{
    public function __construct(
        private readonly TahfidzWorkspaceService $workspace,
    ) {}

    /**
     * Tampilkan halaman Progress Rapot Tahfidz untuk Admin/TU, Mudir, dan PJ Tahfidz.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $pengaturan = $this->workspace->resolvePengaturan();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $mustawas = TahfidzMustawa::aktif()->get();
        $halaqahs = $semester
            ? $this->workspace->resolveAccessibleHalaqahs($user, $semester, includeInactiveWithRaports: true)
            : collect();

        $halaqahIds = $halaqahs->pluck('id')->all();

        $raportsByHalaqah = collect();
        $setoranStatsByHalaqah = collect();
        $sertifikatCounts = [];

        if ($semester && $halaqahIds !== []) {
            $raportsByHalaqah = TahfidzRaport::query()
                ->with(['kehadirans:id,tahfidz_raport_id,tahun,bulan,predikat'])
                ->where('semester_id', $semester->id)
                ->whereIn('halaqah_id', $halaqahIds)
                ->get()
                ->groupBy('halaqah_id');

            $setoranStatsByHalaqah = TahfidzSetoran::query()
                ->where('semester_id', $semester->id)
                ->whereIn('halaqah_id', $halaqahIds)
                ->selectRaw('halaqah_id, COUNT(*) as total_setoran, MAX(tanggal_setor) as last_setor')
                ->groupBy('halaqah_id')
                ->get()
                ->keyBy('halaqah_id');

            $sertifikatCounts = TahfidzSertifikat::query()
                ->where('semester_id', $semester->id)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();
        }

        $bulanHeaders = $semester ? $this->workspace->resolveKehadiranMonths($semester, $pengaturan) : [];
        $activeMonthKeys = array_flip(array_map(
            static fn (array $bh): string => "{$bh['tahun']}-{$bh['bulan']}",
            $bulanHeaders
        ));

        $totalSantri = 0;
        $totalNilaiFilled = 0;
        $totalKehadiranFilled = 0;
        $totalDraft = 0;
        $totalFinal = 0;
        $totalPublished = 0;

        $halaqahProgress = $halaqahs->map(function (TahfidzHalaqah $halaqah) use (
            $raportsByHalaqah,
            $setoranStatsByHalaqah,
            $activeMonthKeys,
            &$totalSantri,
            &$totalNilaiFilled,
            &$totalKehadiranFilled,
            &$totalDraft,
            &$totalFinal,
            &$totalPublished
        ): array {
            $raports = $raportsByHalaqah->get($halaqah->id, collect());
            $santriCount = max((int) $halaqah->halaqah_santris_count, $raports->count());

            $nilaiFilled = $raports->whereNotNull('nilai_akhir')->count();
            $kehadiranFilled = $raports->filter(function (TahfidzRaport $r) use ($activeMonthKeys): bool {
                return $r->kehadirans->contains(
                    fn ($k) => $k->predikat !== null && isset($activeMonthKeys["{$k->tahun}-{$k->bulan}"])
                );
            })->count();

            $finalCount = $raports->filter(function (TahfidzRaport $r): bool {
                $status = $r->status instanceof StatusRaportTahfidz ? $r->status->value : (string) $r->status;

                return $status === StatusRaportTahfidz::Final->value;
            })->count();

            $publishedCount = $raports->filter(function (TahfidzRaport $r): bool {
                $status = $r->status instanceof StatusRaportTahfidz ? $r->status->value : (string) $r->status;

                return $status === StatusRaportTahfidz::Published->value;
            })->count();

            $draftCount = max(0, $santriCount - $finalCount - $publishedCount);
            $setoranStat = $setoranStatsByHalaqah->get($halaqah->id);
            $totalSetoran = (int) ($setoranStat?->total_setoran ?? 0);
            $lastSetor = $setoranStat?->last_setor ? (string) $setoranStat->last_setor : null;

            $readinessPercent = $santriCount > 0
                ? (int) min(100, round(($nilaiFilled / $santriCount) * 100))
                : 0;

            if ($santriCount > 0 && ($finalCount + $publishedCount) >= $santriCount) {
                $statusKesiapan = 'selesai';
            } elseif ($santriCount > 0 && $nilaiFilled >= $santriCount) {
                $statusKesiapan = 'siap_final';
            } elseif ($nilaiFilled > 0 || $totalSetoran > 0) {
                $statusKesiapan = 'proses';
            } else {
                $statusKesiapan = 'belum_mulai';
            }

            $totalSantri += $santriCount;
            $totalNilaiFilled += $nilaiFilled;
            $totalKehadiranFilled += $kehadiranFilled;
            $totalDraft += $draftCount;
            $totalFinal += $finalCount;
            $totalPublished += $publishedCount;

            return [
                'id' => $halaqah->id,
                'mustawa_id' => $halaqah->mustawa_id,
                'mustawa_kode' => $halaqah->mustawa?->kode ?? '-',
                'mustawa_romawi' => $halaqah->mustawa?->angka_romawi ?? '-',
                'mustawa_nama' => $halaqah->mustawa?->nama ?? '-',
                'mustawa_tipe' => $halaqah->mustawa?->tipe ?? 'tahfizh',
                'nama_halaqah' => $halaqah->nama_halaqah,
                'jenis_kelamin' => $halaqah->jenis_kelamin,
                'gender_label' => $halaqah->genderLabel(),
                'muhaffizh_nama' => $halaqah->muhaffizh?->nama_lengkap ?? 'Belum ditetapkan',
                'is_active' => (bool) $halaqah->is_active,
                'santri_count' => $santriCount,
                'total_setoran' => $totalSetoran,
                'last_setor' => $lastSetor,
                'nilai_filled' => $nilaiFilled,
                'kehadiran_filled' => $kehadiranFilled,
                'draft_count' => $draftCount,
                'final_count' => $finalCount,
                'published_count' => $publishedCount,
                'readiness_percent' => $readinessPercent,
                'status_kesiapan' => $statusKesiapan,
            ];
        })->values();

        $mustawaSummary = $mustawas->map(function (TahfidzMustawa $mustawa) use ($halaqahProgress): array {
            $rows = $halaqahProgress->where('mustawa_id', $mustawa->id);
            $santriCount = (int) $rows->sum('santri_count');
            $nilaiFilled = (int) $rows->sum('nilai_filled');
            $finalPublished = (int) $rows->sum('final_count') + (int) $rows->sum('published_count');

            return [
                'id' => $mustawa->id,
                'kode' => $mustawa->kode,
                'angka_romawi' => $mustawa->angka_romawi,
                'nama' => $mustawa->nama,
                'tipe' => $mustawa->tipe,
                'halaqah_count' => $rows->count(),
                'santri_count' => $santriCount,
                'nilai_filled' => $nilaiFilled,
                'final_published_count' => $finalPublished,
                'readiness_percent' => $santriCount > 0 ? (int) min(100, round(($nilaiFilled / $santriCount) * 100)) : 0,
            ];
        })->values();

        $overallReadiness = $totalSantri > 0
            ? (int) min(100, round(($totalNilaiFilled / $totalSantri) * 100))
            : 0;

        return Inertia::render('Tahfidz/Progress/Index', [
            'periodeAktif' => $semester ? [
                'tahun_ajaran' => $semester->tahunAjaran?->nama ?? '-',
                'semester' => $semester->nama,
                'is_locked' => (bool) $semester->is_locked,
            ] : null,
            'stats' => [
                'total_halaqah' => $halaqahProgress->count(),
                'total_santri' => $totalSantri,
                'nilai_filled' => $totalNilaiFilled,
                'kehadiran_filled' => $totalKehadiranFilled,
                'raport_draft' => $totalDraft,
                'raport_final' => $totalFinal,
                'raport_published' => $totalPublished,
                'overall_readiness' => $overallReadiness,
                'sertifikat_terbit' => (int) ($sertifikatCounts[StatusSertifikatTahfidz::Terbit->value] ?? 0),
                'sertifikat_draft' => (int) ($sertifikatCounts[StatusSertifikatTahfidz::Draft->value] ?? 0),
            ],
            'mustawaSummary' => $mustawaSummary,
            'halaqahProgress' => $halaqahProgress,
            'permissions' => [
                'can_manage_halaqah' => $user->hasPermission('tahfidz.halaqah.manage'),
                'can_nilai' => $user->hasPermission('tahfidz.nilai'),
                'can_cetak' => $user->hasPermission('tahfidz.cetak'),
            ],
        ]);
    }
}
