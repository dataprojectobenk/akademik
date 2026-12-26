<?php

namespace App\Http\Controllers\Tahfidz;

use App\Enums\Tahfidz\StatusAbsensiHalaqah;
use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\TahfidzAbsensiSesi;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Services\Tahfidz\TahfidzAbsensiImportService;
use App\Services\Tahfidz\TahfidzAbsensiService;
use App\Services\Tahfidz\TahfidzWorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TahfidzAbsensiController extends Controller
{
    public function __construct(
        private readonly TahfidzWorkspaceService $workspace,
        private readonly TahfidzAbsensiService $absensiService,
        private readonly TahfidzAbsensiImportService $importService,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $pengaturan = $this->workspace->resolvePengaturan();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $hasPengampuAssignment = $user->hasAnyRole(['musyrif', 'ustadz', 'pengampu_tahfidz'])
            || $user->tahfidzHalaqahs()->where('is_active', true)->exists();

        $isAdminRekap = ! $hasPengampuAssignment && (
            $user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz'])
            || $user->hasPermission('tahfidz.halaqah.manage')
        );

        if ($isAdminRekap) {
            return redirect()->route('tahfidz.setoran.index', array_filter([
                'tab' => 'kehadiran',
                'semester_id' => $request->query('semester_id'),
                'halaqah_id' => $request->query('halaqah_id'),
            ], fn ($v) => $v !== null && $v !== ''));
        }

        $halaqahOptions = $this->workspace->resolveAccessibleHalaqahs($user, $semester)
            ->filter(fn (TahfidzHalaqah $h) => (int) $h->muhaffizh_id === (int) $user->id)
            ->values();
        $requestedHalaqahId = $request->integer('halaqah_id');
        $activeHalaqah = $requestedHalaqahId
            ? ($halaqahOptions->firstWhere('id', $requestedHalaqahId) ?? $halaqahOptions->first())
            : $halaqahOptions->first();
        $targetHalaqahs = $activeHalaqah ? collect([$activeHalaqah]) : collect();

        $bulanHeaders = $semester
            ? $this->workspace->resolveKehadiranMonths($semester, $pengaturan)
            : [];

        $defaultBulanHeader = collect($bulanHeaders)->firstWhere('bulan', (int) now()->month)
            ?? ($bulanHeaders[0] ?? ['bulan' => (int) now()->month, 'tahun' => (int) now()->year]);

        $selectedBulan = $request->integer('bulan', (int) $defaultBulanHeader['bulan']);
        $matchedHeader = collect($bulanHeaders)->firstWhere('bulan', $selectedBulan);
        $selectedTahun = $request->integer('tahun', (int) ($matchedHeader['tahun'] ?? $defaultBulanHeader['tahun']));

        $sesiOptions = $pengaturan->resolvedSesiAbsensi();
        $tanggal = trim((string) $request->query('tanggal', now()->toDateString()));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = now()->toDateString();
        }

        $requestedSesi = trim((string) $request->query('waktu_sesi', ''));
        $waktuSesi = collect($sesiOptions)->contains('kode', $requestedSesi)
            ? $requestedSesi
            : $this->resolveDefaultSesiByTime($sesiOptions, (int) now()->hour);

        $searchFilter = trim((string) $request->query('q', ''));

        $dailyRoster = collect();
        $activeSesiRecord = null;
        $recentSessions = collect();

        if (! $isAdminRekap && $semester && $activeHalaqah) {
            $members = TahfidzHalaqahSantri::query()
                ->with([
                    'santri.kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas'),
                ])
                ->where('halaqah_id', $activeHalaqah->id)
                ->where('is_active', true)
                ->whereHas('santri')
                ->get()
                ->sortBy(fn (TahfidzHalaqahSantri $hs) => $hs->santri->nama_lengkap)
                ->values();

            $sesiRecord = TahfidzAbsensiSesi::query()
                ->with(['ketidakhadirans', 'dicatatOleh:id,nama_lengkap'])
                ->where('halaqah_id', $activeHalaqah->id)
                ->where('tanggal', $tanggal)
                ->where('waktu_sesi', $waktuSesi)
                ->first();

            $exceptionBySantri = $sesiRecord
                ? $sesiRecord->ketidakhadirans->keyBy('santri_id')
                : collect();

            if ($sesiRecord) {
                $activeSesiRecord = [
                    'id' => $sesiRecord->id,
                    'tanggal' => $sesiRecord->tanggal->format('Y-m-d'),
                    'waktu_sesi' => $sesiRecord->waktu_sesi,
                    'total_santri_aktif' => $sesiRecord->total_santri_aktif,
                    'jumlah_hadir' => $sesiRecord->jumlah_hadir,
                    'jumlah_tidak_hadir' => $sesiRecord->jumlah_tidak_hadir,
                    'jumlah_terlambat' => $sesiRecord->jumlah_terlambat,
                    'catatan_sesi' => $sesiRecord->catatan_sesi,
                    'dicatat_oleh' => $sesiRecord->dicatatOleh?->nama_lengkap,
                ];
            }

            $dailyRoster = $members->map(function (TahfidzHalaqahSantri $hs, int $idx) use ($exceptionBySantri) {
                $santri = $hs->santri;
                $exc = $exceptionBySantri->get($santri->id);
                $kelasLabel = $santri->kelasSantris->first()?->kelas?->nama_kelas
                    ?? ($santri->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-');

                return [
                    'no' => $idx + 1,
                    'santri_id' => $santri->id,
                    'nis' => $santri->nis,
                    'nama_lengkap' => $santri->nama_lengkap,
                    'kelas_label' => $kelasLabel,
                    'status' => $exc ? ($exc->status instanceof StatusAbsensiHalaqah ? $exc->status->value : (string) $exc->status) : 'hadir',
                    'keterangan' => $exc?->keterangan ?? '',
                ];
            })->values();

            $recentSessions = TahfidzAbsensiSesi::query()
                ->where('semester_id', $semester->id)
                ->where('halaqah_id', $activeHalaqah->id)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(15)
                ->get()
                ->map(fn (TahfidzAbsensiSesi $s) => [
                    'id' => $s->id,
                    'tanggal' => $s->tanggal->format('Y-m-d'),
                    'waktu_sesi' => $s->waktu_sesi,
                    'total_santri_aktif' => $s->total_santri_aktif,
                    'jumlah_hadir' => $s->jumlah_hadir,
                    'jumlah_tidak_hadir' => $s->jumlah_tidak_hadir,
                    'jumlah_terlambat' => $s->jumlah_terlambat,
                ])
                ->values();
        }

        $recap = $semester
            ? $this->absensiService->buildMonthlyRecap($targetHalaqahs, $semester, $selectedBulan, $selectedTahun, $pengaturan)
            : [
                'halaqahSummaries' => [],
                'santriRows' => [],
                'stats' => [
                    'total_halaqah' => 0,
                    'total_sesi' => 0,
                    'total_santri' => 0,
                    'rata_persen_hadir' => 0.0,
                    'total_impor' => 0,
                ],
            ];

        $santriRows = collect($recap['santriRows']);
        if ($searchFilter !== '') {
            $needle = strtolower($searchFilter);
            $santriRows = $santriRows->filter(function (array $row) use ($needle) {
                return str_contains(strtolower((string) $row['nama_lengkap']), $needle)
                    || str_contains(strtolower((string) $row['nis']), $needle)
                    || str_contains(strtolower((string) $row['halaqah_nama']), $needle);
            })->values();
        }

        return Inertia::render('Tahfidz/Absensi/Index', [
            'isAdminView' => $isAdminRekap,
            'canImportExcel' => $isAdminRekap,
            'canSyncRaport' => $activeHalaqah !== null && $this->workspace->canEditHalaqah($user, $activeHalaqah),
            'periodeAktif' => $period['activeSemester'] ? [
                'tahun_ajaran' => $period['activeSemester']->tahunAjaran?->nama ?? '-',
                'semester' => $period['activeSemester']->nama,
            ] : null,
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
                'jenis_kelamin' => $h->jenis_kelamin,
                'gender_label' => $h->jenis_kelamin === 'P' ? 'Banat' : 'Banin',
                'mustawa_nama' => $h->mustawa?->nama ?? '-',
                'mustawa_romawi' => $h->mustawa?->angka_romawi ?? '-',
                'muhaffizh_nama' => $h->muhaffizh?->nama_lengkap ?? '-',
                'anggota_count' => $h->halaqah_santris_count ?? 0,
            ])->values(),
            'activeHalaqahId' => $activeHalaqah?->id,
            'sesiOptions' => $sesiOptions,
            'bulanHeaders' => $bulanHeaders,
            'selectedBulan' => $selectedBulan,
            'selectedTahun' => $selectedTahun,
            'tanggal' => $tanggal,
            'waktuSesi' => $waktuSesi,
            'searchFilter' => $searchFilter,
            'dailyRoster' => $dailyRoster,
            'activeSesiRecord' => $activeSesiRecord,
            'recentSessions' => $recentSessions,
            'halaqahSummaries' => $recap['halaqahSummaries'],
            'santriRecapRows' => $santriRows,
            'stats' => $recap['stats'],
            'aturanAbsensi' => [
                'terlambat_dihitung_hadir' => (bool) $pengaturan->terlambat_dihitung_hadir,
                'ambang_predikat' => $pengaturan->resolvedAmbangPredikat(),
            ],
        ]);
    }

    public function storeSesi(Request $request): RedirectResponse
    {
        $user = $request->user();

        $pengaturan = $this->workspace->resolvePengaturan();
        $validSesiCodes = collect($pengaturan->resolvedSesiAbsensi())->pluck('kode')->all();

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'halaqah_id' => ['required', 'integer', 'exists:tahfidz_halaqahs,id'],
            'tanggal' => ['required', 'date'],
            'waktu_sesi' => ['required', 'string', Rule::in($validSesiCodes)],
            'catatan_sesi' => ['nullable', 'string', 'max:500'],
            'exceptions' => ['nullable', 'array'],
            'exceptions.*.santri_id' => ['required', 'integer', 'exists:santris,id'],
            'exceptions.*.status' => ['required', Rule::enum(StatusAbsensiHalaqah::class)],
            'exceptions.*.keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pencatatan absensi halaqah');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci, absensi harian tidak dapat disimpan.');
        }

        $halaqah = TahfidzHalaqah::query()->findOrFail($validated['halaqah_id']);
        if ((int) $halaqah->muhaffizh_id !== (int) $user->id) {
            if ($user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz'])) {
                abort(403, 'Akun Admin/PJ Tahfidz hanya menampilkan rekap & impor rekap Excel. Absensi harian dicatat oleh pengampu halaqah.');
            }
            $this->workspace->authorizeHalaqahEditor($user, $halaqah);
        }
        $this->workspace->validateHalaqahSemesterMatch($halaqah, $semester);

        $sesi = $this->absensiService->recordSession(
            $halaqah,
            $semester,
            $validated['tanggal'],
            $validated['waktu_sesi'],
            $validated['exceptions'] ?? [],
            $validated['catatan_sesi'] ?? null,
            $user->id,
            $pengaturan,
        );

        $sesiLabel = collect($pengaturan->resolvedSesiAbsensi())->firstWhere('kode', $sesi->waktu_sesi)['label'] ?? $sesi->waktu_sesi;

        return back()->with(
            'success',
            "Absensi {$halaqah->nama_halaqah} ({$sesiLabel}, {$sesi->tanggal->format('d/m/Y')}) tersimpan: {$sesi->jumlah_hadir}/{$sesi->total_santri_aktif} hadir."
        );
    }

    public function syncRaport(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'halaqah_id' => ['required', 'integer', 'exists:tahfidz_halaqahs,id'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Sinkronisasi absensi tahfidz');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci, rekap raport tidak dapat diubah.');
        }

        $halaqah = TahfidzHalaqah::query()->findOrFail($validated['halaqah_id']);
        $this->workspace->authorizeHalaqahEditor($request->user(), $halaqah);
        $this->workspace->validateHalaqahSemesterMatch($halaqah, $semester);

        $synced = $this->absensiService->syncMonthToRaport(
            $halaqah,
            $semester,
            (int) $validated['bulan'],
            (int) $validated['tahun'],
            $request->user()->id,
        );

        if ($synced === 0) {
            return back()->with('error', 'Belum ada sesi absensi harian pada bulan ini yang dapat disinkronkan.');
        }

        return back()->with('success', "Berhasil menyinkronkan rekap absensi {$synced} santri ke Kehadiran Halaqah Raport.");
    }

    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $this->authorizeAdminImport($request);

        $pengaturan = $this->workspace->resolvePengaturan();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'] ?? abort(422, 'Semester aktif tidak ditemukan.');

        $halaqahOptions = $this->workspace->resolveAccessibleHalaqahs($request->user(), $semester);
        $requestedHalaqahId = $request->integer('halaqah_id');
        $targetHalaqahs = $requestedHalaqahId
            ? $halaqahOptions->where('id', $requestedHalaqahId)->values()
            : $halaqahOptions;

        $bulan = $request->integer('bulan', (int) now()->month);
        $tahun = $request->integer('tahun', (int) now()->year);

        $filePath = $this->importService->generateTemplateXlsx(
            $targetHalaqahs,
            $semester,
            $bulan,
            $tahun,
            $pengaturan
        );

        return response()
            ->download($filePath, "template_rekap_kehadiran_{$tahun}_{$bulan}.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function previewImport(Request $request): JsonResponse
    {
        $this->authorizeAdminImport($request);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pratinjau impor absensi tahfidz');
        $pengaturan = $this->workspace->resolvePengaturan();

        $preview = $this->importService->preview(
            $validated['file'],
            $semester,
            (int) $validated['bulan'],
            (int) $validated['tahun'],
            $pengaturan,
        );

        return response()->json([
            'status' => true,
            'data' => $preview,
        ]);
    }

    public function commitImport(Request $request): RedirectResponse
    {
        $this->authorizeAdminImport($request);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.is_valid' => ['required', 'boolean'],
            'rows.*.santri_id' => ['nullable', 'integer', 'exists:santris,id'],
            'rows.*.bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'rows.*.tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'rows.*.total_sesi' => ['nullable', 'integer', 'min:0'],
            'rows.*.jumlah_hadir' => ['nullable', 'integer', 'min:0'],
            'rows.*.jumlah_sakit' => ['nullable', 'integer', 'min:0'],
            'rows.*.jumlah_izin' => ['nullable', 'integer', 'min:0'],
            'rows.*.jumlah_alpa' => ['nullable', 'integer', 'min:0'],
            'rows.*.jumlah_terlambat' => ['nullable', 'integer', 'min:0'],
            'rows.*.predikat' => ['nullable', 'string', Rule::in(['A', 'B', 'C', 'D'])],
            'rows.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Impor rekap kehadiran tahfidz');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci, impor rekap kehadiran dibatalkan.');
        }

        $imported = $this->importService->commit(
            $validated['rows'],
            $semester,
            $request->user()->id,
        );

        return back()->with('success', "Berhasil mengimpor rekap kehadiran untuk {$imported} baris santri.");
    }

    private function authorizeAdminImport(Request $request): void
    {
        $user = $request->user();
        $isAllowed = $user->hasAnyRole(['super_admin', 'pj_tahfidz'])
            || (! $user->hasRole('mudir') && $user->hasPermission('tahfidz.halaqah.manage'));

        if (! $isAllowed) {
            abort(403, 'Hanya Admin atau Koordinator Tahfidz yang dapat mengimpor rekap kehadiran Excel.');
        }
    }

    /**
     * Pilih sesi absensi default berdasarkan jam saat halaman dibuka.
     *
     * @param  list<array{kode: string, label: string}>  $sesiOptions
     */
    private function resolveDefaultSesiByTime(array $sesiOptions, int $hour): string
    {
        $codes = collect($sesiOptions)->pluck('kode')->all();

        $preferences = match (true) {
            $hour < 8 => ['subuh', 'pagi', 'harian'],
            $hour < 12 => ['dhuha', 'pagi', 'subuh', 'harian'],
            $hour < 18 => ['ashar', 'dzuhur', 'siang', 'sore', 'harian'],
            default => ['maghrib', 'isya', 'malam', 'ashar', 'harian'],
        };

        foreach ($preferences as $pref) {
            if (in_array($pref, $codes, true)) {
                return $pref;
            }
        }

        return $codes[0] ?? 'subuh';
    }
}
