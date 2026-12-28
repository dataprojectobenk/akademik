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
use Carbon\Carbon;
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

        $izinAlerts = $activeKelas
            ? $this->kbmService->resolveIzinStatusesForKelas($activeKelas, $tanggal)
            : [];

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

            $roster = $members->map(function (KelasSantri $ks, int $idx) use ($existingExceptions, $healthAlerts, $izinAlerts, $editingJurnal) {
                $santri = $ks->santri;
                $exc = $existingExceptions->get($santri->id);
                $approvedHealth = $healthAlerts['approved_by_santri'][$santri->id] ?? null;
                $pendingHealth = $healthAlerts['pending_by_santri'][$santri->id] ?? null;
                $activeIzin = $izinAlerts[$santri->id] ?? null;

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
                } elseif (! $editingJurnal && $activeIzin !== null) {
                    // Otomatis pre-select Izin bila santri tercatat sedang izin keluar & belum kembali
                    $defaultStatus = 'izin';
                    $keperluan = $activeIzin['keperluan'] !== ''
                        ? $activeIzin['keperluan']
                        : $activeIzin['jenis_label'];
                    $defaultKet = $activeIzin['is_overdue']
                        ? "{$keperluan} (belum kembali, est. {$activeIzin['estimasi_label']})"
                        : $keperluan;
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
                    'active_izin' => $activeIzin,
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
            'izinBannerAlerts' => array_values($izinAlerts),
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
        $this->workspace->resolveActiveSemesterOrFail($kelasMapel->semester_id, 'Pencatatan jurnal KBM');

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
        $this->workspace->resolveActiveSemesterOrFail($kelasMapel->semester_id, 'Pembaruan jurnal KBM');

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
        $this->workspace->resolveActiveSemesterOrFail($jurnal->kelasMataPelajaran?->semester_id, 'Penghapusan jurnal KBM');

        if ($jurnal->kelasMataPelajaran?->semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci sehingga jurnal tidak dapat dihapus.');
        }

        $this->kbmService->deleteJurnal($jurnal);

        return back()->with('success', 'Jurnal pertemuan dan absensi terkait berhasil dihapus.');
    }

    /**
     * Halaman khusus Riwayat Jurnal Pembelajaran KBM (card di mobile, tabel di desktop HD+).
     */
    public function riwayat(Request $request): Response
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['activeSemester'] ?? $period['selectedSemester'];

        $isGlobalViewer = $user->hasAnyRole(['super_admin', 'mudir']);
        $kelasList = $this->workspace->resolveAccessibleKelas($user, $semester, 'nilai');

        $rawKelas = $request->query('kelas_id', 'all');
        $activeKelas = ($rawKelas !== null && $rawKelas !== '' && $rawKelas !== 'all')
            ? $kelasList->firstWhere('id', (int) $rawKelas)
            : null;

        // Opsi mapel sesuai hak akses (pengampu: hanya mapel yang diampu; wali/admin: mapel kelas)
        $mapelQuery = KelasMataPelajaran::query()
            ->with(['mataPelajaran:id,kode,nama', 'kelas:id,nama_kelas'])
            ->when($semester !== null, fn ($q) => $q->where('semester_id', $semester->id))
            ->whereIn('kelas_id', $activeKelas ? [$activeKelas->id] : ($kelasList->pluck('id')->all() ?: [0]))
            ->orderBy('kelas_id')
            ->orderBy('urutan')
            ->orderBy('id');

        if (! $isGlobalViewer) {
            $waliKelasIds = $kelasList
                ->filter(fn (Kelas $k) => (int) $k->wali_kelas_id === (int) $user->id)
                ->pluck('id')
                ->all();

            $mapelQuery->where(function ($q) use ($user, $waliKelasIds): void {
                $q->where('guru_pengampu_id', $user->id);
                if ($waliKelasIds !== []) {
                    $q->orWhereIn('kelas_id', $waliKelasIds);
                }
            });
        }

        $kelasMapels = $mapelQuery->get();
        $rawKm = $request->query('kelas_mata_pelajaran_id', 'all');
        $activeKm = ($rawKm !== null && $rawKm !== '' && $rawKm !== 'all')
            ? $kelasMapels->firstWhere('id', (int) $rawKm)
            : null;

        $mode = $request->query('mode') === 'semester' ? 'semester' : 'bulanan';
        $bulanOptions = $this->kbmService->resolveMonthOptions($semester, $activeKelas);
        $defaultMonth = collect($bulanOptions)->first(fn (array $m) => $m['bulan'] === (int) now()->month && $m['tahun'] === (int) now()->year)
            ?? collect($bulanOptions)->last()
            ?? ['bulan' => (int) now()->month, 'tahun' => (int) now()->year, 'label' => now()->translatedFormat('F Y')];

        $hasExplicitMonth = $request->filled('bulan');
        $bulan = $request->integer('bulan', (int) $defaultMonth['bulan']);
        if ($request->filled('tahun')) {
            $tahun = $request->integer('tahun');
            $matchedOpt = collect($bulanOptions)->first(fn (array $m) => $m['bulan'] === $bulan && $m['tahun'] === $tahun);
        } else {
            $matchedOpt = ($hasExplicitMonth ? null : $defaultMonth)
                ?? collect($bulanOptions)->last(fn (array $m) => $m['bulan'] === $bulan)
                ?? $defaultMonth;
            $tahun = (int) ($matchedOpt['tahun'] ?? $defaultMonth['tahun']);
        }
        $search = trim((string) $request->query('q', ''));

        $jurnalQuery = KbmJurnalPertemuan::query()
            ->with([
                'kelas:id,nama_kelas,wali_kelas_id',
                'kelasMataPelajaran.mataPelajaran:id,kode,nama',
                'kelasMataPelajaran:id,mata_pelajaran_id,guru_pengampu_id',
                'guru:id,nama_lengkap',
                'ketidakhadirans.santri:id,nis,nama_lengkap',
            ])
            ->when($semester !== null, fn ($q) => $q->where('semester_id', $semester->id))
            ->when($activeKelas !== null, fn ($q) => $q->where('kelas_id', $activeKelas->id))
            ->when($activeKelas === null && ! $isGlobalViewer, fn ($q) => $q->whereIn('kelas_id', $kelasList->pluck('id')->all() ?: [0]))
            ->when($activeKm !== null, fn ($q) => $q->where('kelas_mata_pelajaran_id', $activeKm->id))
            ->when($activeKm === null && ! $isGlobalViewer, fn ($q) => $q->whereIn('kelas_mata_pelajaran_id', $kelasMapels->pluck('id')->all() ?: [0]))
            ->when($mode === 'bulanan', fn ($q) => $q->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('materi_diajarkan', 'like', "%{$search}%")
                        ->orWhere('rencana_pertemuan_berikutnya', 'like', "%{$search}%")
                        ->orWhereHas('guru', fn ($gq) => $gq->where('nama_lengkap', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_ke_mulai')
            ->orderByDesc('id');

        $canFillJurnal = $user->hasPermission('kbm.jurnal') && $semester !== null && ! $semester->is_locked;

        $jurnals = $jurnalQuery->paginate(15)->withQueryString()->through(function (KbmJurnalPertemuan $j) use ($user, $canFillJurnal): array {
            $statusEnum = $j->status_pertemuan instanceof StatusPertemuanKbm
                ? $j->status_pertemuan
                : StatusPertemuanKbm::tryFrom((string) $j->status_pertemuan);

            $km = $j->kelasMataPelajaran;
            $canEditRow = $canFillJurnal && $km !== null && $this->workspace->canEditKelasMapel($user, $km);

            return [
                'id' => $j->id,
                'tanggal' => $j->tanggal->format('Y-m-d'),
                'tanggal_label' => Carbon::parse($j->tanggal)->translatedFormat('d M Y'),
                'pertemuan_ke' => $j->pertemuan_ke,
                'jam_ke_mulai' => $j->jam_ke_mulai,
                'jam_ke_selesai' => $j->jam_ke_selesai,
                'jumlah_jp' => $j->jumlah_jp,
                'kelas_id' => $j->kelas_id,
                'kelas_nama' => $j->kelas?->nama_kelas ?? '-',
                'kelas_mata_pelajaran_id' => $j->kelas_mata_pelajaran_id,
                'mapel_nama' => $km?->mataPelajaran?->nama ?? '-',
                'guru_nama' => $j->guru?->nama_lengkap ?? '-',
                'status_pertemuan' => $statusEnum?->value ?? (string) $j->status_pertemuan,
                'status_label' => $statusEnum?->label() ?? (string) $j->status_pertemuan,
                'materi_diajarkan' => $j->materi_diajarkan,
                'rencana_pertemuan_berikutnya' => $j->rencana_pertemuan_berikutnya,
                'total_santri_aktif' => $j->total_santri_aktif,
                'jumlah_hadir' => $j->jumlah_hadir,
                'jumlah_tidak_hadir' => $j->jumlah_tidak_hadir,
                'jumlah_terlambat' => $j->jumlah_terlambat,
                'can_edit' => $canEditRow,
                'ketidakhadiran_list' => $j->ketidakhadirans->map(fn ($kh) => [
                    'santri_id' => $kh->santri_id,
                    'nama_lengkap' => $kh->santri?->nama_lengkap ?? '-',
                    'status' => $kh->status instanceof StatusAbsensiKbm ? $kh->status->value : (string) $kh->status,
                    'status_label' => $kh->status instanceof StatusAbsensiKbm ? $kh->status->label() : (string) $kh->status,
                ])->values()->all(),
            ];
        });

        return Inertia::render('Kbm/RiwayatJurnal/Index', [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
            ])->values(),
            'activeKelasId' => $activeKelas?->id ?? 'all',
            'mapelOptions' => $kelasMapels->map(fn (KelasMataPelajaran $km) => [
                'id' => $km->id,
                'nama' => $km->mataPelajaran?->nama ?? '-',
                'kelas_nama' => $km->kelas?->nama_kelas ?? '-',
                'label' => $activeKelas
                    ? ($km->mataPelajaran?->nama ?? '-')
                    : (($km->mataPelajaran?->nama ?? '-').' · '.($km->kelas?->nama_kelas ?? '-')),
            ])->values(),
            'activeKmId' => $activeKm?->id ?? 'all',
            'mode' => $mode,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'bulanOptions' => $bulanOptions,
            'search' => $search,
            'jurnals' => $jurnals,
            'canFillJurnal' => $canFillJurnal,
        ]);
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
