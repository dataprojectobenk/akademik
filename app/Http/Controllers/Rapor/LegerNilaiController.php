<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\Raport;
use App\Models\RaportNilai;
use App\Models\Santri;
use App\Services\Raport\RaportNilaiCalculator;
use App\Services\Raport\RaportSpreadsheetService;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LegerNilaiController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly RaportNilaiCalculator $calculator,
        private readonly RaportSpreadsheetService $spreadsheet,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $kelasList = $this->workspace->resolveAccessibleKelas($user, $semester, 'nilai');
        $requestedKelasId = $request->integer('kelas_id');
        if ($requestedKelasId) {
            $activeKelas = $kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first();
        } elseif ($semester && $kelasList->isNotEmpty() && ! $user->isSuperAdmin()) {
            $taughtKelasIds = KelasMataPelajaran::query()
                ->where('semester_id', $semester->id)
                ->where('guru_pengampu_id', $user->id)
                ->whereIn('kelas_id', $kelasList->pluck('id'))
                ->pluck('kelas_id')
                ->all();

            $activeKelas = $kelasList->first(fn (Kelas $k) => in_array($k->id, $taughtKelasIds, true))
                ?? $kelasList->first();
        } else {
            $activeKelas = $kelasList->first();
        }

        $kelasMapels = collect();
        if ($activeKelas && $semester) {
            $kmQuery = KelasMataPelajaran::query()
                ->with(['mataPelajaran:id,kode,nama,kategori', 'guruPengampu:id,nama_lengkap'])
                ->where('kelas_id', $activeKelas->id)
                ->where('semester_id', $semester->id)
                ->orderBy('urutan')
                ->orderBy('id');

            if (! $user->hasAnyRole(['super_admin', 'mudir']) && (int) $activeKelas->wali_kelas_id !== (int) $user->id) {
                $kmQuery->where('guru_pengampu_id', $user->id);
            }

            $kelasMapels = $kmQuery->get();
        }

        $requestedKmId = $request->integer('kelas_mata_pelajaran_id');
        $activeKm = $requestedKmId
            ? ($kelasMapels->firstWhere('id', $requestedKmId) ?? $kelasMapels->first())
            : ($kelasMapels->first(fn (KelasMataPelajaran $km) => $this->workspace->canEditKelasMapel($user, $km)) ?? $kelasMapels->first());

        $rows = collect();
        if ($activeKelas && $semester && $activeKm) {
            $roster = $this->workspace->ensureKelasRosterWithRaports($activeKelas, $semester, $user->id);
            $raportIds = $roster->pluck('raport.id')->all();

            $existingNilais = RaportNilai::query()
                ->where('kelas_mata_pelajaran_id', $activeKm->id)
                ->whereIn('raport_id', $raportIds)
                ->get()
                ->keyBy('raport_id');

            $rows = $roster->values()->map(function (array $item, int $idx) use ($existingNilais) {
                /** @var Santri $santri */
                $santri = $item['santri'];
                /** @var Raport $raport */
                $raport = $item['raport'];
                /** @var ?RaportNilai $nilai */
                $nilai = $existingNilais->get($raport->id);

                return [
                    'no' => $idx + 1,
                    'raport_id' => $raport->id,
                    'santri_id' => $santri->id,
                    'nis' => $santri->nis,
                    'nama_lengkap' => $santri->nama_lengkap,
                    'raport_status' => $raport->status,
                    'nilai_pts' => $nilai?->nilai_pts !== null ? (float) $nilai->nilai_pts : '',
                    'uh_1' => $nilai?->uh_1 !== null ? (float) $nilai->uh_1 : '',
                    'uh_2' => $nilai?->uh_2 !== null ? (float) $nilai->uh_2 : '',
                    'uh_3' => $nilai?->uh_3 !== null ? (float) $nilai->uh_3 : '',
                    'uh_4' => $nilai?->uh_4 !== null ? (float) $nilai->uh_4 : '',
                    'nilai_pas' => $nilai?->nilai_pas !== null ? (float) $nilai->nilai_pas : '',
                    'nilai_murni' => $nilai?->nilai_murni !== null ? (float) $nilai->nilai_murni : null,
                    'nilai_remedial' => $nilai?->nilai_remedial !== null ? (float) $nilai->nilai_remedial : '',
                    'is_remedial' => (bool) ($nilai?->is_remedial ?? false),
                    'nilai_akademik' => $nilai?->nilai_akademik !== null ? (float) $nilai->nilai_akademik : null,
                    'predikat_minat' => $nilai?->predikat_minat ?? '',
                ];
            });
        }

        $canEditMapel = $activeKm !== null
            && $semester !== null
            && ! $semester->is_locked
            && $activeKm->status_input !== 'terkunci'
            && $this->workspace->canEditKelasMapel($user, $activeKm);

        return Inertia::render('Rapor/Nilai/Index', [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'wali_kelas_nama' => $k->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
                'santri_count' => $k->kelas_santris_count,
            ])->values(),
            'activeKelasId' => $activeKelas?->id,
            'mapelOptions' => $kelasMapels->map(fn (KelasMataPelajaran $km) => [
                'id' => $km->id,
                'kode' => $km->mataPelajaran?->kode,
                'nama' => $km->mataPelajaran?->nama ?? '-',
                'kategori' => $km->mataPelajaran?->kategori ?? 'pokok',
                'pengampu' => $km->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
                'kkm' => (float) $km->kkm,
                'bobot_uh' => $km->bobot_uh,
                'bobot_pts' => $km->bobot_pts,
                'bobot_pas' => $km->bobot_pas,
                'status_input' => $km->status_input,
                'can_edit' => $this->workspace->canEditKelasMapel($user, $km),
            ])->values(),
            'activeMapel' => $activeKm ? [
                'id' => $activeKm->id,
                'mata_pelajaran_id' => $activeKm->mata_pelajaran_id,
                'nama' => $activeKm->mataPelajaran?->nama ?? '-',
                'kode' => $activeKm->mataPelajaran?->kode,
                'kategori' => $activeKm->mataPelajaran?->kategori ?? 'pokok',
                'pengampu' => $activeKm->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
                'kkm' => (float) $activeKm->kkm,
                'bobot_uh' => $activeKm->bobot_uh,
                'bobot_pts' => $activeKm->bobot_pts,
                'bobot_pas' => $activeKm->bobot_pas,
                'status_input' => $activeKm->status_input,
            ] : null,
            'canEditMapel' => $canEditMapel,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'rows' => $rows->values(),
        ]);
    }

    public function bulkSave(Request $request, KelasMataPelajaran $kelasMataPelajaran): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeMapelEditor($user, $kelasMataPelajaran);
        $this->workspace->resolveActiveSemesterOrFail($kelasMataPelajaran->semester_id, 'Penyimpanan leger nilai');

        if ($kelasMataPelajaran->semester?->is_locked) {
            return back()->with('error', 'Semester sudah dikunci sehingga nilai tidak dapat diubah.');
        }

        if ($kelasMataPelajaran->status_input === 'terkunci') {
            return back()->with('error', 'Input nilai untuk mata pelajaran ini sudah dikunci.');
        }

        $validated = $request->validate([
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.raport_id' => ['required', 'integer', 'exists:raports,id'],
            'entries.*.nilai_pts' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.uh_1' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.uh_2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.uh_3' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.uh_4' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.nilai_pas' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.nilai_remedial' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.predikat_minat' => ['nullable', Rule::in(['A', 'B', 'C', 'D'])],
        ]);

        $raportIds = array_column($validated['entries'], 'raport_id');
        $raports = Raport::query()
            ->whereIn('id', $raportIds)
            ->where('kelas_id', $kelasMataPelajaran->kelas_id)
            ->where('semester_id', $kelasMataPelajaran->semester_id)
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($validated, $raports, $kelasMataPelajaran, $user): void {
            $savedCount = 0;

            foreach ($validated['entries'] as $entry) {
                /** @var ?Raport $raport */
                $raport = $raports->get((int) $entry['raport_id']);
                if (! $raport || $raport->status !== 'draft') {
                    continue;
                }

                $nilai = RaportNilai::query()->firstOrNew([
                    'raport_id' => $raport->id,
                    'kelas_mata_pelajaran_id' => $kelasMataPelajaran->id,
                ]);

                $nilai->nilai_pts = $this->floatOrNull($entry['nilai_pts'] ?? null);
                $nilai->uh_1 = $this->floatOrNull($entry['uh_1'] ?? null);
                $nilai->uh_2 = $this->floatOrNull($entry['uh_2'] ?? null);
                $nilai->uh_3 = $this->floatOrNull($entry['uh_3'] ?? null);
                $nilai->uh_4 = $this->floatOrNull($entry['uh_4'] ?? null);
                $nilai->nilai_pas = $this->floatOrNull($entry['nilai_pas'] ?? null);
                $nilai->nilai_remedial = $this->floatOrNull($entry['nilai_remedial'] ?? null);
                $nilai->predikat_minat = ! empty($entry['predikat_minat']) ? $entry['predikat_minat'] : null;
                $nilai->updated_by = $user->id;

                $this->calculator->populateComputedFields($nilai, $kelasMataPelajaran)->save();
                $savedCount++;
            }

            if ($savedCount > 0 && $kelasMataPelajaran->status_input === 'belum_mulai') {
                $kelasMataPelajaran->update(['status_input' => 'proses']);
            }
        });

        $this->calculator->recalculateKelasRanking($kelasMataPelajaran->kelas_id, $kelasMataPelajaran->semester_id);

        return back()->with('success', 'Leger nilai dan perhitungan peringkat kelas berhasil disimpan.');
    }

    public function updateStatus(Request $request, KelasMataPelajaran $kelasMataPelajaran): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeMapelEditor($user, $kelasMataPelajaran);
        $this->workspace->resolveActiveSemesterOrFail($kelasMataPelajaran->semester_id, 'Pembaruan status input nilai');

        if ($kelasMataPelajaran->semester?->is_locked) {
            return back()->with('error', 'Semester sudah dikunci sehingga status mapel tidak dapat diubah.');
        }

        $validated = $request->validate([
            'status_input' => ['required', Rule::in(['belum_mulai', 'proses', 'selesai', 'terkunci'])],
        ]);

        $nextStatus = $validated['status_input'];

        if (($nextStatus === 'terkunci' || $kelasMataPelajaran->status_input === 'terkunci') && ! $user->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengunci atau membuka kunci nilai mata pelajaran.');
        }

        $kelasMataPelajaran->update([
            'status_input' => $nextStatus,
            'submitted_at' => in_array($nextStatus, ['selesai', 'terkunci'], true) ? now() : null,
            'submitted_by' => in_array($nextStatus, ['selesai', 'terkunci'], true) ? $user->id : null,
        ]);

        return back()->with('success', "Status input nilai diperbarui menjadi {$nextStatus}.");
    }

    public function downloadTemplate(Request $request, KelasMataPelajaran $kelasMataPelajaran): BinaryFileResponse
    {
        $user = $request->user();
        $this->workspace->authorizeMapelEditor($user, $kelasMataPelajaran);

        $kelasMataPelajaran->loadMissing(['kelas', 'mataPelajaran']);
        $path = $this->spreadsheet->generateNilaiMapelTemplate($kelasMataPelajaran, $user->id);
        $slug = Str::slug(($kelasMataPelajaran->kelas?->nama_kelas ?? 'kelas').'-'.($kelasMataPelajaran->mataPelajaran?->nama ?? 'mapel'));

        return response()
            ->download($path, "template-nilai-{$slug}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function importExcel(Request $request, KelasMataPelajaran $kelasMataPelajaran): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeMapelEditor($user, $kelasMataPelajaran);
        $this->workspace->resolveActiveSemesterOrFail($kelasMataPelajaran->semester_id, 'Impor nilai Excel');

        if ($kelasMataPelajaran->semester?->is_locked) {
            return back()->with('error', 'Semester sudah dikunci sehingga nilai tidak dapat diimpor.');
        }

        if ($kelasMataPelajaran->status_input === 'terkunci') {
            return back()->with('error', 'Input nilai untuk mata pelajaran ini sudah dikunci.');
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);

        $result = $this->spreadsheet->importNilaiMapel($request->file('file'), $kelasMataPelajaran, $user->id);
        if ($result['error'] !== null) {
            return back()->with('error', $result['error']);
        }

        $msg = "Impor nilai Excel berhasil: {$result['saved']} santri diperbarui.";
        if ($result['skipped'] !== []) {
            $msg .= ' Dilewati: '.implode('; ', array_slice($result['skipped'], 0, 5));
        }

        return back()->with('success', $msg);
    }

    private function floatOrNull(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 2);
    }
}
