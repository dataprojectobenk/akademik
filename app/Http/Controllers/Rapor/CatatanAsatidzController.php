<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Raport;
use App\Models\Santri;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CatatanAsatidzController extends Controller
{
    public function __construct(private readonly RaportWorkspaceService $workspace) {}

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

            $rows = $roster->values()->map(function (array $item, int $idx) {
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
                    'catatan_asatidz' => $raport->catatan_asatidz ?? '',
                    'tanggapan_orang_tua' => $raport->tanggapan_orang_tua ?? '',
                ];
            });
        }

        $canEdit = $activeKelas !== null
            && $semester !== null
            && ! $semester->is_locked
            && $this->workspace->canEditWaliModule($user, $activeKelas);

        return Inertia::render('Rapor/Catatan/Index', [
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
        ]);
    }

    public function save(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.raport_id' => ['required', 'integer', 'exists:raports,id'],
            'entries.*.catatan_asatidz' => ['nullable', 'string', 'max:2000'],
            'entries.*.tanggapan_orang_tua' => ['nullable', 'string', 'max:2000'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Penyimpanan catatan asatidz');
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

                $catatan = trim((string) ($entry['catatan_asatidz'] ?? ''));
                $tanggapan = trim((string) ($entry['tanggapan_orang_tua'] ?? ''));

                $raport->update([
                    'catatan_asatidz' => $catatan === '' ? null : $catatan,
                    'tanggapan_orang_tua' => $tanggapan === '' ? null : $tanggapan,
                    'updated_by' => $user->id,
                ]);
            }
        });

        return back()->with('success', "Catatan asatidz kelas {$kelas->nama_kelas} berhasil disimpan.");
    }
}
