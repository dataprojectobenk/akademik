<?php

namespace App\Http\Controllers\Tahfidz;

use App\Enums\Tahfidz\StatusRaportTahfidz;
use App\Http\Controllers\Controller;
use App\Models\PengaturanLembaga;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzRaport;
use App\Models\TahfidzSertifikat;
use App\Models\User;
use App\Services\Tahfidz\TahfidzNilaiCalculator;
use App\Services\Tahfidz\TahfidzWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TahfidzCetakController extends Controller
{
    public function __construct(
        private readonly TahfidzWorkspaceService $workspace,
        private readonly TahfidzNilaiCalculator $calculator,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $pengaturan = $this->workspace->resolvePengaturan();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $halaqahOptions = $this->workspace->resolveAccessibleHalaqahs($user, $semester, includeInactiveWithRaports: true);
        $requestedHalaqahId = $request->integer('halaqah_id');
        $activeHalaqah = $requestedHalaqahId
            ? ($halaqahOptions->firstWhere('id', $requestedHalaqahId) ?? $halaqahOptions->first())
            : $halaqahOptions->first();

        $rows = collect();
        $sertifikatRows = collect();
        $readiness = null;

        if ($activeHalaqah && $semester) {
            $roster = $this->workspace->ensureHalaqahRosterWithRaports($activeHalaqah, $semester, $user->id);
            $raportIds = $roster->pluck('raport.id')->all();
            $santriIds = $roster->pluck('santri.id')->all();

            $raportsById = TahfidzRaport::query()
                ->with(['mustawa', 'tahsin', 'juzs', 'kehadirans'])
                ->whereIn('id', $raportIds === [] ? [0] : $raportIds)
                ->get()
                ->keyBy('id');

            $nilaiFilled = 0;
            $kehadiranFilled = 0;
            $finalCount = 0;
            $publishedCount = 0;
            $bulanHeaders = $this->workspace->resolveKehadiranMonths($semester, $pengaturan);
            $activeMonthKeys = array_flip(array_map(
                static fn (array $bh): string => "{$bh['tahun']}-{$bh['bulan']}",
                $bulanHeaders
            ));
            $bulanCount = count($bulanHeaders);
            $isTahsin = (bool) $activeHalaqah->mustawa?->isTahsin();

            $rows = $roster->values()->map(function (array $item, int $idx) use (
                $raportsById,
                $isTahsin,
                $bulanCount,
                $activeMonthKeys,
                &$nilaiFilled,
                &$kehadiranFilled,
                &$finalCount,
                &$publishedCount
            ) {
                $s = $item['santri'];
                /** @var TahfidzRaport $r */
                $r = $raportsById->get($item['raport']->id) ?? $item['raport'];
                $status = $r->status instanceof StatusRaportTahfidz ? $r->status->value : (string) $r->status;
                $rowIsTahsin = $r->mustawa ? $r->mustawa->isTahsin() : $isTahsin;

                $hasNilai = $r->nilai_akhir !== null;
                if ($hasNilai) {
                    $nilaiFilled++;
                }

                $filledMonths = $r->kehadirans
                    ->filter(fn ($k) => $k->predikat !== null && isset($activeMonthKeys["{$k->tahun}-{$k->bulan}"]))
                    ->count();
                if ($filledMonths > 0) {
                    $kehadiranFilled++;
                }

                if ($status === 'final') {
                    $finalCount++;
                } elseif ($status === 'published') {
                    $publishedCount++;
                }

                $kelasLabel = $s->kelasSantris->first()?->kelas?->nama_kelas
                    ?? ($s->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-');

                return [
                    'no' => $idx + 1,
                    'raport_id' => $r->id,
                    'santri_id' => $s->id,
                    'nis' => $s->nis,
                    'nama_lengkap' => $s->nama_lengkap,
                    'kelas_label' => $kelasLabel,
                    'mode' => $rowIsTahsin ? 'tahsin' : 'tahfizh',
                    'total_juz_akhir' => $r->total_juz_akhir !== null ? (float) $r->total_juz_akhir : null,
                    'juz_count' => $r->juzs->count(),
                    'total_ziyadah' => (int) $r->total_halaman_ziyadah,
                    'total_dauriyyah' => (int) $r->total_halaman_dauriyyah,
                    'nilai_akhir' => $r->nilai_akhir !== null ? (float) $r->nilai_akhir : null,
                    'predikat_akhir' => $r->predikat_akhir,
                    'kehadiran_filled' => $filledMonths,
                    'kehadiran_total' => $bulanCount,
                    'status' => $status,
                ];
            });

            $totalSantri = $rows->count();
            $readiness = [
                'total_santri' => $totalSantri,
                'nilai_filled' => $nilaiFilled,
                'kehadiran_filled' => $kehadiranFilled,
                'final_count' => $finalCount,
                'published_count' => $publishedCount,
                'readiness_percent' => $totalSantri > 0 ? (int) round(($nilaiFilled / $totalSantri) * 100) : 0,
            ];

            $sertifikatRows = TahfidzSertifikat::query()
                ->with(['santri:id,nis,nama_lengkap', 'mustawa:id,nama,angka_romawi'])
                ->where('semester_id', $semester->id)
                ->whereIn('santri_id', $santriIds === [] ? [0] : $santriIds)
                ->orderByDesc('id')
                ->get()
                ->map(fn (TahfidzSertifikat $sf) => [
                    'id' => $sf->id,
                    'santri_nis' => $sf->santri?->nis ?? '-',
                    'santri_nama' => $sf->santri?->nama_lengkap ?? '-',
                    'mustawa_nama' => $sf->mustawa?->nama ?? '-',
                    'jenis_ujian' => $sf->jenis_ujian?->value ?? 'PTM',
                    'paket_juz' => $sf->paket_juz,
                    'nilai_akhir' => $sf->nilai_akhir !== null ? (float) $sf->nilai_akhir : null,
                    'no_sertifikat' => $sf->no_sertifikat ?: '-',
                    'no_bulan_keluar' => $sf->no_bulan_keluar ?: '-',
                    'status' => $sf->status?->value ?? 'draft',
                ])
                ->values();
        }

        $canManageHalaqah = $activeHalaqah !== null
            && $activeHalaqah->is_active
            && $semester !== null
            && ! $semester->is_locked
            && $this->canManageCetak($user, $activeHalaqah);

        return Inertia::render('Tahfidz/Cetak/Index', [
            'semesters' => $period['semesters']->map(fn (Semester $s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'tahun_ajaran' => $s->tahunAjaran?->nama ?? '-',
                'is_active' => (bool) $s->is_active,
                'is_locked' => (bool) $s->is_locked,
            ])->values(),
            'selectedSemester' => $semester ? [
                'id' => $semester->id,
                'nama' => $semester->nama,
                'tahun_ajaran' => $semester->tahunAjaran?->nama ?? '-',
                'is_locked' => (bool) $semester->is_locked,
            ] : null,
            'halaqahOptions' => $halaqahOptions->map(fn (TahfidzHalaqah $h) => [
                'id' => $h->id,
                'nama_halaqah' => $h->nama_halaqah,
                'mustawa_nama' => $h->mustawa?->nama ?? '-',
                'mustawa_romawi' => $h->mustawa?->angka_romawi ?? '-',
                'mustawa_tipe' => $h->mustawa?->tipe ?? 'tahfizh',
                'gender_label' => $h->genderLabel(),
                'muhaffizh_nama' => $h->muhaffizh?->nama_lengkap ?? 'Belum ditetapkan',
                'anggota_count' => (int) $h->halaqah_santris_count,
            ])->values(),
            'activeHalaqah' => $activeHalaqah ? [
                'id' => $activeHalaqah->id,
                'nama_halaqah' => $activeHalaqah->nama_halaqah,
                'mustawa_nama' => $activeHalaqah->mustawa?->nama ?? '-',
                'mustawa_romawi' => $activeHalaqah->mustawa?->angka_romawi ?? '-',
                'mustawa_tipe' => $activeHalaqah->mustawa?->tipe ?? 'tahfizh',
                'gender_label' => $activeHalaqah->genderLabel(),
                'muhaffizh_nama' => $activeHalaqah->muhaffizh?->nama_lengkap ?? 'Belum ditetapkan',
            ] : null,
            'readiness' => $readiness,
            'raportRows' => $rows->values(),
            'sertifikatRows' => $sertifikatRows,
            'canManageHalaqah' => $canManageHalaqah,
            'canPublishOrReopen' => $user->hasAnyRole(['super_admin', 'pj_tahfidz']),
            'periodeAktif' => $period['activeSemester'] ? [
                'tahun_ajaran' => $period['activeSemester']->tahunAjaran?->nama ?? '-',
                'semester' => $period['activeSemester']->nama,
            ] : null,
        ]);
    }

    public function recalculate(Request $request, TahfidzHalaqah $halaqah): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeCetakManager($user, $halaqah);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Hitung ulang raport Tahfidz');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci.');
        }

        $this->workspace->validateHalaqahSemesterMatch($halaqah, $semester);
        $pengaturan = $this->workspace->resolvePengaturan();

        DB::transaction(function () use ($halaqah, $semester, $user, $pengaturan): void {
            $roster = $this->workspace->ensureHalaqahRosterWithRaports($halaqah, $semester, $user->id);
            foreach ($roster as $item) {
                $this->workspace->syncSetoranAggregates($semester->id, $item['santri']->id, $user->id);
                $this->calculator->recalculateRaport($item['raport']->fresh(), $pengaturan, $user->id);
            }
        });

        return back()->with('success', "Seluruh nilai & rekap hafalan {$halaqah->nama_halaqah} berhasil dihitung ulang.");
    }

    public function updateHalaqahStatus(Request $request, TahfidzHalaqah $halaqah): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeCetakManager($user, $halaqah);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'status' => ['required', Rule::enum(StatusRaportTahfidz::class)],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pembaruan status raport Tahfidz');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci.');
        }

        if ($validated['status'] !== StatusRaportTahfidz::Final->value && ! $user->hasAnyRole(['super_admin', 'pj_tahfidz'])) {
            abort(403, 'Hanya Admin atau PJ Tahfidz yang berhak mempublikasikan atau membuka kembali status raport Tahfidz.');
        }

        $this->workspace->validateHalaqahSemesterMatch($halaqah, $semester);
        $pengaturan = $this->workspace->resolvePengaturan();
        $muhaffizhSnapshot = $halaqah->muhaffizh?->nama_lengkap;

        DB::transaction(function () use ($halaqah, $semester, $validated, $user, $pengaturan, $muhaffizhSnapshot): void {
            $roster = $this->workspace->ensureHalaqahRosterWithRaports($halaqah, $semester, $user->id);
            foreach ($roster as $item) {
                /** @var TahfidzRaport $raport */
                $raport = $item['raport'];
                $currentStatus = $raport->status instanceof StatusRaportTahfidz ? $raport->status->value : (string) $raport->status;

                // Pengampu/batch finalisasi tidak boleh menurunkan raport yang sudah published kembali ke final.
                if ($validated['status'] === StatusRaportTahfidz::Final->value && $currentStatus === StatusRaportTahfidz::Published->value) {
                    continue;
                }

                // Skip jika status sudah sama dan sudah finalized/published agar finalized_at tetap stabil.
                if ($currentStatus === $validated['status'] && $currentStatus !== StatusRaportTahfidz::Draft->value) {
                    continue;
                }

                $this->workspace->syncSetoranAggregates($semester->id, $item['santri']->id, $user->id);
                $raport = $this->calculator->recalculateRaport($raport->fresh(), $pengaturan, $user->id);

                $raport->update([
                    'status' => $validated['status'],
                    'muhaffizh_nama_snapshot' => $muhaffizhSnapshot ?: $raport->muhaffizh_nama_snapshot,
                    'finalized_at' => $validated['status'] === StatusRaportTahfidz::Draft->value ? null : ($raport->finalized_at ?? now()),
                    'updated_by' => $user->id,
                ]);
            }
        });

        $label = match ($validated['status']) {
            'final' => 'difinalisasi',
            'published' => 'dipublikasikan',
            default => 'dikembalikan ke draft',
        };

        return back()->with('success', "Seluruh raport {$halaqah->nama_halaqah} berhasil {$label}.");
    }

    public function updateSingleStatus(Request $request, TahfidzRaport $raport): RedirectResponse
    {
        $user = $request->user();
        $raport->loadMissing('halaqah.muhaffizh', 'semester');

        if ($raport->halaqah) {
            $this->authorizeCetakManager($user, $raport->halaqah);
        } elseif (! $user->hasAnyRole(['super_admin', 'pj_tahfidz'])) {
            abort(403, 'Anda tidak berhak mengubah status raport Tahfidz ini.');
        }

        $this->workspace->resolveActiveSemesterOrFail($raport->semester_id, 'Pembaruan status raport Tahfidz');

        if ($raport->semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::enum(StatusRaportTahfidz::class)],
        ]);

        if ($validated['status'] !== StatusRaportTahfidz::Final->value && ! $user->hasAnyRole(['super_admin', 'pj_tahfidz'])) {
            abort(403, 'Hanya Admin atau PJ Tahfidz yang berhak mempublikasikan atau membuka kembali status raport Tahfidz.');
        }

        $currentStatus = $raport->status instanceof StatusRaportTahfidz ? $raport->status->value : (string) $raport->status;
        if ($validated['status'] === StatusRaportTahfidz::Final->value && $currentStatus === StatusRaportTahfidz::Published->value && ! $user->hasAnyRole(['super_admin', 'pj_tahfidz'])) {
            abort(403, 'Raport yang sudah dipublikasikan tidak dapat diturunkan statusnya.');
        }

        $pengaturan = $this->workspace->resolvePengaturan();
        $this->workspace->syncSetoranAggregates($raport->semester_id, $raport->santri_id, $user->id);
        $raport = $this->calculator->recalculateRaport($raport->fresh(), $pengaturan, $user->id);

        $raport->update([
            'status' => $validated['status'],
            'muhaffizh_nama_snapshot' => $raport->halaqah?->muhaffizh?->nama_lengkap ?: $raport->muhaffizh_nama_snapshot,
            'finalized_at' => $validated['status'] === StatusRaportTahfidz::Draft->value ? null : ($raport->finalized_at ?? now()),
            'updated_by' => $user->id,
        ]);

        return back()->with('success', 'Status raport Tahfidz santri berhasil diperbarui.');
    }

    public function printRaport(Request $request, TahfidzRaport $raport): Response
    {
        $user = $request->user();
        $raport->loadMissing(['halaqah', 'santri']);
        $this->workspace->resolveActiveSemesterOrFail($raport->semester_id, 'Cetak raport Tahfidz');

        $this->authorizeRaportViewer($user, $raport);

        $pengaturan = $this->workspace->resolvePengaturan();
        $lembaga = PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();

        return Inertia::render('Tahfidz/Cetak/PrintRaport', [
            'title' => "E-Rapor Tahfidz — {$raport->santri?->nama_lengkap}",
            'backUrl' => route('tahfidz.cetak.index', array_filter([
                'semester_id' => $raport->semester_id,
                'halaqah_id' => $raport->halaqah_id,
            ])),
            'documents' => [$this->workspace->buildPrintableRaportDocument($raport, $pengaturan, $lembaga)],
        ]);
    }

    public function printHalaqahRaport(Request $request, TahfidzHalaqah $halaqah): Response
    {
        $user = $request->user();
        $this->authorizeHalaqahViewer($user, $halaqah);

        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];
        abort_if(! $semester, 404, 'Periode semester belum tersedia.');

        if ((int) $halaqah->tahun_ajaran_id !== (int) $semester->tahun_ajaran_id) {
            abort(422, "Halaqah {$halaqah->nama_halaqah} tidak berada pada tahun ajaran yang sesuai dengan semester terpilih.");
        }

        $pengaturan = $this->workspace->resolvePengaturan();
        $lembaga = PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();
        $roster = $this->workspace->ensureHalaqahRosterWithRaports($halaqah, $semester, $user->id);

        $documents = $roster->map(function (array $entry) use ($pengaturan, $lembaga, $semester, $user) {
            $raport = $entry['raport'];
            if ($raport->wasRecentlyCreated) {
                $this->workspace->syncSetoranAggregates($semester->id, $entry['santri']->id, $user->id);
                $raport = $this->calculator->recalculateRaport($raport->fresh(), $pengaturan, $user->id);
            }

            return $this->workspace->buildPrintableRaportDocument($raport, $pengaturan, $lembaga);
        })->values();

        return Inertia::render('Tahfidz/Cetak/PrintRaport', [
            'title' => "E-Rapor Tahfidz — {$halaqah->nama_halaqah}",
            'backUrl' => route('tahfidz.cetak.index', [
                'semester_id' => $semester->id,
                'halaqah_id' => $halaqah->id,
            ]),
            'documents' => $documents,
        ]);
    }

    public function printSertifikat(Request $request, TahfidzSertifikat $sertifikat): Response
    {
        $user = $request->user();
        $sertifikat->loadMissing(['santri', 'semester']);
        $this->workspace->resolveActiveSemesterOrFail($sertifikat->semester_id, 'Cetak sertifikat Tahfidz');

        if (! $user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz'])) {
            $hasAccess = TahfidzHalaqahSantri::query()
                ->where('santri_id', $sertifikat->santri_id)
                ->where('is_active', true)
                ->when($sertifikat->semester?->tahun_ajaran_id, fn ($q, $taId) => $q->where('tahun_ajaran_id', $taId))
                ->whereHas('halaqah', fn ($q) => $q->where('muhaffizh_id', $user->id))
                ->exists();

            if (! $hasAccess) {
                abort(403, 'Anda tidak berhak mencetak sertifikat santri ini.');
            }
        }

        $pengaturan = $this->workspace->resolvePengaturan();
        $lembaga = PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();

        return Inertia::render('Tahfidz/Cetak/PrintSertifikat', [
            'title' => "Sertifikat {$sertifikat->jenis_ujian?->value} — {$sertifikat->santri?->nama_lengkap}",
            'backUrl' => route('tahfidz.cetak.index', array_filter([
                'semester_id' => $sertifikat->semester_id,
            ])),
            'sertifikats' => [$this->workspace->buildPrintableSertifikatDocument($sertifikat, $pengaturan, $lembaga)],
        ]);
    }

    private function canManageCetak(User $user, TahfidzHalaqah $halaqah): bool
    {
        return $user->hasAnyRole(['super_admin', 'pj_tahfidz'])
            || (int) $halaqah->muhaffizh_id === (int) $user->id;
    }

    private function authorizeCetakManager(User $user, TahfidzHalaqah $halaqah): void
    {
        if (! $this->canManageCetak($user, $halaqah)) {
            abort(403, 'Anda tidak memiliki hak untuk mengelola finalisasi raport halaqah ini.');
        }
    }

    private function authorizeHalaqahViewer(User $user, TahfidzHalaqah $halaqah): void
    {
        if ($user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz'])) {
            return;
        }

        if ((int) $halaqah->muhaffizh_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak mencetak raport halaqah ini.');
        }
    }

    private function authorizeRaportViewer(User $user, TahfidzRaport $raport): void
    {
        if ($user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz'])) {
            return;
        }

        if (! $raport->halaqah || (int) $raport->halaqah->muhaffizh_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak mencetak raport Tahfidz santri ini.');
        }
    }
}
