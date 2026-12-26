<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\KbmJurnalPertemuan;
use App\Models\Kelas;
use App\Models\Raport;
use App\Models\RaportPrestasi;
use App\Models\Santri;
use App\Services\Kbm\KbmAbsensiService;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AbsensiPrestasiController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly KbmAbsensiService $kbmService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $kelasList = $this->workspace->resolveAccessibleKelas($user, $semester, 'wali');
        $requestedKelasId = $request->integer('kelas_id');
        $activeKelas = $requestedKelasId
            ? ($kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first())
            : $kelasList->first();

        $rows = collect();
        if ($activeKelas && $semester) {
            $roster = $this->workspace->ensureKelasRosterWithRaports($activeKelas, $semester, $user->id);
            $raportIds = $roster->pluck('raport.id')->all();

            $prestasiMap = $raportIds !== []
                ? RaportPrestasi::query()
                    ->whereIn('raport_id', $raportIds)
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('raport_id')
                : collect();

            $rows = $roster->values()->map(function (array $item, int $idx) use ($prestasiMap) {
                /** @var Santri $santri */
                $santri = $item['santri'];
                /** @var Raport $raport */
                $raport = $item['raport'];

                return [
                    'no' => $idx + 1,
                    'raport_id' => $raport->id,
                    'nis' => $santri->nis,
                    'nama_lengkap' => $santri->nama_lengkap,
                    'raport_status' => $raport->status,
                    'sakit' => (int) $raport->sakit,
                    'izin' => (int) $raport->izin,
                    'tanpa_keterangan' => (int) $raport->tanpa_keterangan,
                    'prestasis' => $prestasiMap->get($raport->id, collect())->map(fn (RaportPrestasi $p) => [
                        'id' => $p->id,
                        'jenis_kegiatan' => $p->jenis_kegiatan,
                        'keterangan_nilai' => $p->keterangan_nilai,
                        'urutan' => $p->urutan,
                    ])->values(),
                ];
            });
        }

        $canEdit = $activeKelas !== null
            && $semester !== null
            && ! $semester->is_locked
            && $this->workspace->canEditWaliModule($user, $activeKelas);

        $kbmStats = null;
        if ($activeKelas && $semester) {
            $jurnalCount = KbmJurnalPertemuan::query()
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $activeKelas->id)
                ->count();
            $settings = $this->kbmService->resolveLembagaSettings($period['lembaga']);
            $kbmStats = [
                'jurnal_count' => $jurnalCount,
                'jp_per_hari' => $settings['jp_per_hari'],
                'ambang_jp_tidak_masuk' => $settings['ambang_jp_tidak_masuk'],
            ];
        }

        return Inertia::render('Rapor/Absensi/Index', [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'santri_count' => $k->kelas_santris_count,
            ])->values(),
            'activeKelasId' => $activeKelas?->id,
            'rows' => $rows->values(),
            'canEdit' => $canEdit,
            'kbmStats' => $kbmStats,
        ]);
    }

    public function syncFromKbm(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Sinkronisasi absensi dari KBM');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester sudah dikunci.');
        }

        $synced = $this->kbmService->syncToRaport($kelas, $semester, $user->id);
        if ($synced === 0) {
            return back()->with('error', "Belum ada jurnal KBM atau raport draft di kelas {$kelas->nama_kelas}.");
        }

        return back()->with('success', "Berhasil menarik rekap absensi KBM (aturan >= 4 JP/hari) untuk {$synced} santri ke Raport {$kelas->nama_kelas}.");
    }

    public function saveAbsensi(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.raport_id' => ['required', 'integer', 'exists:raports,id'],
            'entries.*.sakit' => ['required', 'integer', 'min:0', 'max:200'],
            'entries.*.izin' => ['required', 'integer', 'min:0', 'max:200'],
            'entries.*.tanpa_keterangan' => ['required', 'integer', 'min:0', 'max:200'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Penyimpanan rekap ketidakhadiran');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester sudah dikunci.');
        }

        $raports = Raport::query()
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->whereIn('id', array_column($validated['entries'], 'raport_id'))
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($validated, $raports, $user): void {
            foreach ($validated['entries'] as $entry) {
                /** @var ?Raport $raport */
                $raport = $raports->get((int) $entry['raport_id']);
                if (! $raport || $raport->status !== 'draft') {
                    continue;
                }

                $raport->update([
                    'sakit' => (int) $entry['sakit'],
                    'izin' => (int) $entry['izin'],
                    'tanpa_keterangan' => (int) $entry['tanpa_keterangan'],
                    'updated_by' => $user->id,
                ]);
            }
        });

        return back()->with('success', "Rekap ketidakhadiran kelas {$kelas->nama_kelas} berhasil disimpan.");
    }

    public function storePrestasi(Request $request, Raport $raport): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $raport->kelas);
        $this->workspace->resolveActiveSemesterOrFail($raport->semester_id, 'Penambahan catatan prestasi');

        if ($raport->semester?->is_locked || $raport->status !== 'draft') {
            return back()->with('error', 'Semester atau raport ini sudah terkunci.');
        }

        $validated = $request->validate([
            'jenis_kegiatan' => ['required', 'string', 'max:200'],
            'keterangan_nilai' => ['required', 'string', 'max:200'],
        ]);

        $nextUrutan = ((int) $raport->raportPrestasis()->max('urutan')) + 1;

        $raport->raportPrestasis()->create([
            'jenis_kegiatan' => trim($validated['jenis_kegiatan']),
            'keterangan_nilai' => trim($validated['keterangan_nilai']),
            'urutan' => $nextUrutan,
            'updated_by' => $user->id,
        ]);

        return back()->with('success', 'Catatan prestasi berhasil ditambahkan.');
    }

    public function destroyPrestasi(Request $request, Raport $raport, RaportPrestasi $prestasi): RedirectResponse
    {
        if ($prestasi->raport_id !== $raport->id) {
            abort(404);
        }

        $this->workspace->authorizeWaliOrAdmin($request->user(), $raport->kelas);
        $this->workspace->resolveActiveSemesterOrFail($raport->semester_id, 'Penghapusan catatan prestasi');

        if ($raport->semester?->is_locked || $raport->status !== 'draft') {
            return back()->with('error', 'Semester atau raport ini sudah terkunci.');
        }

        $prestasi->delete();

        return back()->with('success', 'Catatan prestasi berhasil dihapus.');
    }
}
