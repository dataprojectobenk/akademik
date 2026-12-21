<?php

namespace App\Http\Controllers\Kbm;

use App\Enums\Kbm\StatusAbsensiKbm;
use App\Enums\Kbm\StatusPertemuanKbm;
use App\Enums\Kesehatan\StatusVerifikasiKesehatan;
use App\Http\Controllers\Controller;
use App\Models\KbmJurnalPertemuan;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Services\Kbm\KbmAbsensiService;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KbmJurnalController extends Controller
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
        $settings = $this->kbmService->resolveLembagaSettings($period['lembaga']);

        $kelasList = $this->workspace->resolveAccessibleKelas($user, $semester, 'nilai');
        $requestedKelasId = $request->integer('kelas_id');

        if ($requestedKelasId) {
            $activeKelas = $kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first();
        } elseif ($semester && $kelasList->isNotEmpty() && $user->role !== 'super_admin') {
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

            if (! in_array($user->role, ['super_admin', 'mudir'], true) && (int) $activeKelas->wali_kelas_id !== (int) $user->id) {
                $kmQuery->where('guru_pengampu_id', $user->id);
            }

            $kelasMapels = $kmQuery->get();
        }

        $requestedKmId = $request->integer('kelas_mata_pelajaran_id');
        $activeKm = $requestedKmId
            ? ($kelasMapels->firstWhere('id', $requestedKmId) ?? $kelasMapels->first())
            : ($kelasMapels->first(fn (KelasMataPelajaran $km) => $this->workspace->canEditKelasMapel($user, $km)) ?? $kelasMapels->first());

        $editingJurnalId = $request->integer('edit_jurnal_id');
        $editingJurnal = null;
        if ($editingJurnalId && $activeKm) {
            $editingJurnal = KbmJurnalPertemuan::query()
                ->with(['ketidakhadirans'])
                ->where('id', $editingJurnalId)
                ->where('kelas_mata_pelajaran_id', $activeKm->id)
                ->first();
        }

        $tanggal = trim((string) $request->query('tanggal', $editingJurnal?->tanggal?->format('Y-m-d') ?? now()->toDateString()));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = now()->toDateString();
        }

        $healthAlerts = $activeKelas
            ? $this->kbmService->resolveHealthStatusesForKelas($activeKelas, $tanggal)
            : ['approved_by_santri' => [], 'pending_by_santri' => []];

        $roster = collect();
        $recentJurnals = collect();
        $occupiedSlots = collect();
        $nextPertemuanKe = 1;

        if ($activeKelas && $semester && $activeKm) {
            $members = KelasSantri::query()
                ->with('santri:id,nis,nama_lengkap')
                ->where('kelas_id', $activeKelas->id)
                ->where('status', 'aktif')
                ->whereHas('santri')
                ->get()
                ->sortBy(fn (KelasSantri $ks) => [$ks->no_urut ?? 9999, mb_strtolower((string) $ks->santri?->nama_lengkap)])
                ->values();

            $existingExceptions = $editingJurnal
                ? $editingJurnal->ketidakhadirans->keyBy('santri_id')
                : collect();

            $roster = $members->map(function (KelasSantri $ks, int $idx) use ($existingExceptions, $healthAlerts, $editingJurnal) {
                $santri = $ks->santri;
                $exc = $existingExceptions->get($santri->id);
                $approvedHealth = $healthAlerts['approved_by_santri'][$santri->id] ?? null;
                $pendingHealth = $healthAlerts['pending_by_santri'][$santri->id] ?? null;

                $defaultStatus = 'hadir';
                $defaultKet = '';
                $healthStatus = null;

                if ($exc) {
                    $defaultStatus = $exc->status instanceof StatusAbsensiKbm ? $exc->status->value : (string) $exc->status;
                    $defaultKet = $exc->keterangan ?? '';
                    $healthStatus = $exc->status_verifikasi_kesehatan instanceof StatusVerifikasiKesehatan
                        ? $exc->status_verifikasi_kesehatan->value
                        : $exc->status_verifikasi_kesehatan;
                } elseif (! $editingJurnal && $approvedHealth !== null) {
                    // Otomatis pre-select Sakit bila santri sedang tercatat dirawat/sakit oleh Divisi Kesehatan
                    $defaultStatus = 'sakit';
                    $defaultKet = $approvedHealth['keluhan_awal'] ?? $approvedHealth['status_label'];
                    $healthStatus = 'approved';
                }

                return [
                    'no' => $idx + 1,
                    'santri_id' => $santri->id,
                    'nis' => $santri->nis,
                    'nama_lengkap' => $santri->nama_lengkap,
                    'status' => $defaultStatus,
                    'keterangan' => $defaultKet,
                    'status_verifikasi_kesehatan' => $healthStatus,
                    'approved_health' => $approvedHealth,
                    'pending_health' => $pendingHealth,
                ];
            })->values();

            $recentJurnals = KbmJurnalPertemuan::query()
                ->with(['guru:id,nama_lengkap', 'ketidakhadirans.santri:id,nis,nama_lengkap'])
                ->where('kelas_mata_pelajaran_id', $activeKm->id)
                ->orderByDesc('tanggal')
                ->orderByDesc('jam_ke_mulai')
                ->limit(25)
                ->get()
                ->map(function (KbmJurnalPertemuan $j): array {
                    $statusEnum = $j->status_pertemuan instanceof StatusPertemuanKbm
                        ? $j->status_pertemuan
                        : StatusPertemuanKbm::tryFrom((string) $j->status_pertemuan);

                    return [
                        'id' => $j->id,
                        'tanggal' => $j->tanggal->format('Y-m-d'),
                        'pertemuan_ke' => $j->pertemuan_ke,
                        'jam_ke_mulai' => $j->jam_ke_mulai,
                        'jam_ke_selesai' => $j->jam_ke_selesai,
                        'jumlah_jp' => $j->jumlah_jp,
                        'status_pertemuan' => $statusEnum?->value ?? (string) $j->status_pertemuan,
                        'status_label' => $statusEnum?->label() ?? (string) $j->status_pertemuan,
                        'materi_diajarkan' => $j->materi_diajarkan,
                        'rencana_pertemuan_berikutnya' => $j->rencana_pertemuan_berikutnya,
                        'catatan_kbm' => $j->catatan_kbm,
                        'guru_nama' => $j->guru?->nama_lengkap ?? '-',
                        'total_santri_aktif' => $j->total_santri_aktif,
                        'jumlah_hadir' => $j->jumlah_hadir,
                        'jumlah_tidak_hadir' => $j->jumlah_tidak_hadir,
                        'jumlah_terlambat' => $j->jumlah_terlambat,
                        'ketidakhadiran_list' => $j->ketidakhadirans->map(fn ($kh) => [
                            'santri_id' => $kh->santri_id,
                            'nama_lengkap' => $kh->santri?->nama_lengkap ?? '-',
                            'status' => $kh->status instanceof StatusAbsensiKbm ? $kh->status->value : (string) $kh->status,
                            'status_verifikasi_kesehatan' => $kh->status_verifikasi_kesehatan instanceof StatusVerifikasiKesehatan
                                ? $kh->status_verifikasi_kesehatan->value
                                : $kh->status_verifikasi_kesehatan,
                            'keterangan' => $kh->keterangan,
                        ])->values()->all(),
                    ];
                })->values();

            $occupiedSlots = KbmJurnalPertemuan::query()
                ->with('kelasMataPelajaran.mataPelajaran:id,nama')
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $activeKelas->id)
                ->whereDate('tanggal', $tanggal)
                ->when($editingJurnal !== null, fn ($q) => $q->where('id', '!=', $editingJurnal->id))
                ->orderBy('jam_ke_mulai')
                ->get()
                ->map(fn (KbmJurnalPertemuan $j) => [
                    'id' => $j->id,
                    'mapel' => $j->kelasMataPelajaran?->mataPelajaran?->nama ?? '-',
                    'jam_ke_mulai' => $j->jam_ke_mulai,
                    'jam_ke_selesai' => $j->jam_ke_selesai,
                ])->values();

            $nextPertemuanKe = ((int) KbmJurnalPertemuan::query()
                ->where('kelas_mata_pelajaran_id', $activeKm->id)
                ->max('pertemuan_ke')) + 1;
        }

        $canEdit = $activeKm !== null
            && $semester !== null
            && ! $semester->is_locked
            && $this->workspace->canEditKelasMapel($user, $activeKm);

        return Inertia::render('Kbm/Jurnal/Index', [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'santri_count' => $k->kelas_santris_count,
            ])->values(),
            'activeKelasId' => $activeKelas?->id,
            'mapelOptions' => $kelasMapels->map(fn (KelasMataPelajaran $km) => [
                'id' => $km->id,
                'nama' => $km->mataPelajaran?->nama ?? '-',
                'kode' => $km->mataPelajaran?->kode,
                'pengampu' => $km->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
                'can_edit' => $this->workspace->canEditKelasMapel($user, $km),
            ])->values(),
            'activeMapel' => $activeKm ? [
                'id' => $activeKm->id,
                'nama' => $activeKm->mataPelajaran?->nama ?? '-',
                'pengampu' => $activeKm->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
            ] : null,
            'tanggal' => $tanggal,
            'canEdit' => $canEdit,
            'aturanJp' => $settings,
            'occupiedSlots' => $occupiedSlots,
            'healthBannerAlerts' => array_values($healthAlerts['approved_by_santri']),
            'roster' => $roster,
            'recentJurnals' => $recentJurnals,
            'editingJurnal' => $editingJurnal ? [
                'id' => $editingJurnal->id,
                'tanggal' => $editingJurnal->tanggal->format('Y-m-d'),
                'pertemuan_ke' => $editingJurnal->pertemuan_ke,
                'jam_ke_mulai' => $editingJurnal->jam_ke_mulai,
                'jam_ke_selesai' => $editingJurnal->jam_ke_selesai,
                'status_pertemuan' => $editingJurnal->status_pertemuan instanceof StatusPertemuanKbm
                    ? $editingJurnal->status_pertemuan->value
                    : (string) $editingJurnal->status_pertemuan,
                'materi_diajarkan' => $editingJurnal->materi_diajarkan,
                'rencana_pertemuan_berikutnya' => $editingJurnal->rencana_pertemuan_berikutnya ?? '',
                'catatan_kbm' => $editingJurnal->catatan_kbm ?? '',
            ] : null,
            'nextPertemuanKe' => $nextPertemuanKe,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateJurnalRequest($request);
        $kelasMapel = KelasMataPelajaran::query()->with('semester', 'kelas')->findOrFail($validated['kelas_mata_pelajaran_id']);
        $this->workspace->authorizeMapelEditor($request->user(), $kelasMapel);

        if ($kelasMapel->semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci sehingga jurnal & absensi tidak dapat ditambahkan.');
        }

        $jurnal = $this->kbmService->recordJurnalAndAbsensi(
            $kelasMapel,
            $kelasMapel->semester,
            $validated,
            $validated['exceptions'] ?? [],
            $request->user()->id,
        );

        return back()->with(
            'success',
            "Jurnal pertemuan ke-{$jurnal->pertemuan_ke} ({$jurnal->jumlah_jp} JP) & absensi ({$jurnal->jumlah_hadir}/{$jurnal->total_santri_aktif} hadir) berhasil disimpan."
        );
    }

    public function update(Request $request, KbmJurnalPertemuan $jurnal): RedirectResponse
    {
        $jurnal->loadMissing('kelasMataPelajaran.semester', 'kelasMataPelajaran.kelas');
        $kelasMapel = $jurnal->kelasMataPelajaran;
        $this->workspace->authorizeMapelEditor($request->user(), $kelasMapel);

        if ($kelasMapel->semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci sehingga jurnal & absensi tidak dapat diubah.');
        }

        $validated = $this->validateJurnalRequest($request, requireKmId: false);

        $updated = $this->kbmService->recordJurnalAndAbsensi(
            $kelasMapel,
            $kelasMapel->semester,
            $validated,
            $validated['exceptions'] ?? [],
            $request->user()->id,
            $jurnal,
        );

        return redirect()
            ->route('kbm.jurnal.index', [
                'semester_id' => $kelasMapel->semester_id,
                'kelas_id' => $kelasMapel->kelas_id,
                'kelas_mata_pelajaran_id' => $kelasMapel->id,
                'tanggal' => $updated->tanggal->format('Y-m-d'),
            ])
            ->with('success', "Jurnal pertemuan ke-{$updated->pertemuan_ke} berhasil diperbarui.");
    }

    public function destroy(Request $request, KbmJurnalPertemuan $jurnal): RedirectResponse
    {
        $jurnal->loadMissing('kelasMataPelajaran.semester');
        $this->workspace->authorizeMapelEditor($request->user(), $jurnal->kelasMataPelajaran);

        if ($jurnal->kelasMataPelajaran?->semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci sehingga jurnal tidak dapat dihapus.');
        }

        $this->kbmService->deleteJurnal($jurnal);

        return back()->with('success', 'Jurnal pertemuan dan absensi terkait berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateJurnalRequest(Request $request, bool $requireKmId = true): array
    {
        $rules = [
            'tanggal' => ['required', 'date'],
            'pertemuan_ke' => ['nullable', 'integer', 'min:1', 'max:500'],
            'jam_ke_mulai' => ['required', 'integer', 'min:1', 'max:12'],
            'jam_ke_selesai' => ['required', 'integer', 'gte:jam_ke_mulai', 'max:12'],
            'status_pertemuan' => ['required', Rule::enum(StatusPertemuanKbm::class)],
            'materi_diajarkan' => ['required', 'string', 'max:5000'],
            'rencana_pertemuan_berikutnya' => ['nullable', 'string', 'max:5000'],
            'catatan_kbm' => ['nullable', 'string', 'max:2000'],
            'exceptions' => ['nullable', 'array'],
            'exceptions.*.santri_id' => ['required', 'integer', 'exists:santris,id'],
            'exceptions.*.status' => ['required', Rule::enum(StatusAbsensiKbm::class)],
            'exceptions.*.keterangan' => ['nullable', 'string', 'max:255'],
        ];

        if ($requireKmId) {
            $rules['kelas_mata_pelajaran_id'] = ['required', 'integer', 'exists:kelas_mata_pelajarans,id'];
        }

        return $request->validate($rules);
    }
}
