<?php

namespace App\Http\Controllers\Pesantren;

use App\Enums\Pesantren\KategoriKegiatanHarian;
use App\Enums\Pesantren\StatusAbsensiHarian;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\PesantrenAbsensiKegiatan;
use App\Models\PesantrenAbsensiKetidakhadiran;
use App\Models\PesantrenAbsensiSesi;
use App\Models\Semester;
use App\Models\User;
use App\Services\Kbm\KbmAbsensiService;
use App\Services\Pesantren\AbsensiHarianService;
use App\Services\Raport\RaportWorkspaceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AbsensiHarianController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly AbsensiHarianService $service,
        private readonly KbmAbsensiService $kbmService,
    ) {}

    public function index(Request $request): Response
    {
        $payload = $this->buildPayload($request);

        return Inertia::render('Pesantren/AbsensiHarian/Index', $payload);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeWrite($user);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'kegiatan_id' => ['required', 'integer', 'exists:pesantren_absensi_kegiatans,id'],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'exceptions' => ['nullable', 'array'],
            'exceptions.*.santri_id' => ['required', 'integer', 'exists:santris,id'],
            'exceptions.*.status' => ['required', Rule::in(array_column(StatusAbsensiHarian::cases(), 'value'))],
            'exceptions.*.keterangan' => ['nullable', 'string', 'max:255'],
            'exceptions.*.sumber_otomatis' => ['nullable', 'string', 'max:30'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pencatatan absensi harian');
        $kelas = Kelas::query()->findOrFail($validated['kelas_id']);
        $kegiatan = PesantrenAbsensiKegiatan::query()->findOrFail($validated['kegiatan_id']);

        $this->authorizeKelasScope($user, $kelas);

        if ($semester->is_locked) {
            return back()->with('error', 'Semester sudah dikunci sehingga absensi tidak dapat diubah.');
        }

        $sesi = $this->service->recordSesi(
            kelas: $kelas,
            semester: $semester,
            kegiatan: $kegiatan,
            tanggal: $validated['tanggal'],
            exceptions: $validated['exceptions'] ?? [],
            catatan: $validated['catatan'] ?? null,
            actorId: $user->id,
        );

        return back()->with(
            'success',
            "Absensi {$kegiatan->nama} kelas {$kelas->nama_kelas} ({$validated['tanggal']}) tersimpan: {$sesi->jumlah_hadir}/{$sesi->total_santri_aktif} hadir."
        );
    }

    public function destroy(Request $request, PesantrenAbsensiSesi $sesi): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeWrite($user);
        $sesi->loadMissing(['kelas', 'semester', 'kegiatan']);
        $this->workspace->resolveActiveSemesterOrFail($sesi->semester_id, 'Penghapusan sesi absensi harian');

        if ($sesi->kelas) {
            $this->authorizeKelasScope($user, $sesi->kelas);
        }
        if ($sesi->semester?->is_locked) {
            return back()->with('error', 'Semester sudah dikunci sehingga sesi absensi tidak dapat dihapus.');
        }

        $label = $sesi->kegiatan?->nama ?? 'Sesi';
        $sesi->delete();

        return back()->with('success', "Sesi absensi {$label} berhasil dihapus.");
    }

    public function storeKegiatan(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeMasterWrite($user);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:pesantren_absensi_kegiatans,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(array_column(KategoriKegiatanHarian::cases(), 'value'))],
            'jam_target' => ['nullable', 'string', 'max:10'],
        ]);

        $nextUrutan = ((int) PesantrenAbsensiKegiatan::query()->max('urutan')) + 1;

        PesantrenAbsensiKegiatan::query()->create([
            'kode' => strtoupper(Str::slug($validated['kode'], '_')),
            'nama' => trim($validated['nama']),
            'kategori' => $validated['kategori'],
            'jam_target' => trim((string) ($validated['jam_target'] ?? '')) ?: null,
            'is_active' => true,
            'urutan' => $nextUrutan,
        ]);

        return back()->with('success', 'Sesi kegiatan harian baru berhasil ditambahkan.');
    }

    public function updateKegiatan(Request $request, PesantrenAbsensiKegiatan $kegiatan): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeMasterWrite($user);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(array_column(KategoriKegiatanHarian::cases(), 'value'))],
            'jam_target' => ['nullable', 'string', 'max:10'],
            'is_active' => ['boolean'],
        ]);

        $kegiatan->update([
            'nama' => trim($validated['nama']),
            'kategori' => $validated['kategori'],
            'jam_target' => trim((string) ($validated['jam_target'] ?? '')) ?: null,
            'is_active' => (bool) ($validated['is_active'] ?? $kegiatan->is_active),
        ]);

        return back()->with('success', "Sesi kegiatan {$kegiatan->nama} berhasil diperbarui.");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $payload = $this->buildPayload($request);
        $semester = Semester::query()->with('tahunAjaran')->findOrFail((int) $payload['selectedSemester']['id']);
        $kelas = Kelas::query()->findOrFail((int) $payload['activeKelas']['id']);

        $periodeLabel = $payload['mode'] === 'semester'
            ? 'Satu Semester Penuh'
            : ($payload['selectedBulanLabel'] ?? "{$payload['bulan']}/{$payload['tahun']}");

        $path = $this->service->generateRecapWorkbook($kelas, $semester, $periodeLabel, [
            'santriRows' => $payload['recapRows'],
            'sesiHistory' => $payload['sesiHistory'],
        ]);

        $slug = Str::slug("{$kelas->nama_kelas}-{$periodeLabel}");

        return response()
            ->download($path, "absensi-harian-{$slug}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $isGlobalViewer = $user->isSuperAdmin() || $user->hasAnyRole(['mudir', 'musyrif']);
        $kelasList = $semester
            ? Kelas::query()
                ->withCount(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->whereHas('santri')])
                ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                ->when(! $isGlobalViewer && $user->hasRole('wali_kelas'), fn ($q) => $q->where('wali_kelas_id', $user->id))
                ->when(! $isGlobalViewer && ! $user->hasRole('wali_kelas'), fn ($q) => $q->whereRaw('1 = 0'))
                ->orderBy('tingkat_kelas')
                ->orderBy('jenis_kelamin')
                ->orderBy('nama_kelas')
                ->get()
            : collect();

        $requestedKelasId = $request->integer('kelas_id');
        $activeKelas = $requestedKelasId
            ? ($kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first())
            : $kelasList->first();

        $kegiatans = PesantrenAbsensiKegiatan::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $activeKegiatans = $kegiatans->where('is_active', true)->values();
        $requestedKegiatanId = $request->integer('kegiatan_id');
        $activeKegiatan = $requestedKegiatanId
            ? ($activeKegiatans->firstWhere('id', $requestedKegiatanId) ?? $activeKegiatans->first())
            : $activeKegiatans->first();

        $tanggal = trim((string) $request->query('tanggal', now()->format('Y-m-d')));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = now()->format('Y-m-d');
        }

        $rosterInput = [];
        $existingSesi = null;
        $autoAlerts = [];

        if ($activeKelas && $semester && $activeKegiatan) {
            $existingSesi = PesantrenAbsensiSesi::query()
                ->with('ketidakhadirans')
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $activeKelas->id)
                ->where('kegiatan_id', $activeKegiatan->id)
                ->whereDate('tanggal', $tanggal)
                ->first();

            $existingExceptions = $existingSesi
                ? $existingSesi->ketidakhadirans->keyBy('santri_id')
                : collect();

            $autoFlags = $this->service->resolveAutoFlagsForKelas($activeKelas, $tanggal);
            $healthBySantri = $autoFlags['health_by_santri'];
            $izinBySantri = $autoFlags['izin_by_santri'];

            $members = KelasSantri::query()
                ->with('santri:id,nis,nama_lengkap,jenis_kelamin')
                ->where('kelas_id', $activeKelas->id)
                ->where('status', 'aktif')
                ->whereHas('santri')
                ->get()
                ->sortBy(fn (KelasSantri $ks) => [
                    $ks->no_urut ?? 9999,
                    mb_strtolower((string) $ks->santri?->nama_lengkap),
                ])
                ->values();

            foreach ($members as $idx => $ks) {
                $santri = $ks->santri;
                /** @var ?PesantrenAbsensiKetidakhadiran $saved */
                $saved = $existingExceptions->get($santri->id);
                $health = $healthBySantri[$santri->id] ?? null;
                $izin = $izinBySantri[$santri->id] ?? null;

                $status = 'hadir';
                $keterangan = '';
                $sumberOtomatis = 'manual';

                if ($saved) {
                    $status = $saved->status instanceof StatusAbsensiHarian ? $saved->status->value : (string) $saved->status;
                    $keterangan = (string) ($saved->keterangan ?? '');
                    $sumberOtomatis = (string) ($saved->sumber_otomatis ?? 'manual');
                } elseif ($izin) {
                    $status = $izin['default_status'];
                    $keterangan = $izin['keterangan'];
                    $sumberOtomatis = 'perizinan';
                } elseif ($health) {
                    $status = $health['default_status'];
                    $keterangan = $health['keterangan'];
                    $sumberOtomatis = 'kesehatan';
                }

                if ($izin || $health) {
                    $autoAlerts[] = [
                        'santri_id' => $santri->id,
                        'nama_lengkap' => $santri->nama_lengkap,
                        'type' => $izin ? 'perizinan' : 'kesehatan',
                        'badge' => $izin ? $izin['label'] : $health['label'],
                        'detail' => $izin ? $izin['keterangan'] : $health['keterangan'],
                    ];
                }

                $rosterInput[] = [
                    'no' => $idx + 1,
                    'santri_id' => $santri->id,
                    'nis' => $santri->nis,
                    'nama_lengkap' => $santri->nama_lengkap,
                    'status' => $status,
                    'keterangan' => $keterangan,
                    'sumber_otomatis' => $sumberOtomatis,
                    'health_flag' => $health,
                    'izin_flag' => $izin,
                ];
            }
        }

        $mode = $request->query('mode') === 'semester' ? 'semester' : 'bulanan';
        $bulanOptions = $this->kbmService->resolveMonthOptions($semester, $activeKelas);
        $defaultMonth = collect($bulanOptions)->first(fn (array $m) => $m['bulan'] === (int) now()->month && $m['tahun'] === (int) now()->year)
            ?? collect($bulanOptions)->last()
            ?? ['bulan' => (int) now()->month, 'tahun' => (int) now()->year, 'label' => now()->translatedFormat('F Y')];

        $bulan = $request->integer('bulan', (int) $defaultMonth['bulan']);
        $tahun = $request->filled('tahun')
            ? $request->integer('tahun')
            : (int) (collect($bulanOptions)->last(fn (array $m) => $m['bulan'] === $bulan)['tahun'] ?? $defaultMonth['tahun']);
        $matchedOpt = collect($bulanOptions)->first(fn (array $m) => $m['bulan'] === $bulan && $m['tahun'] === $tahun);
        $selectedBulanLabel = $matchedOpt['label'] ?? Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y');

        $recapFilterKegiatanId = $request->query('rekap_kegiatan_id') === 'all' || ! $request->filled('rekap_kegiatan_id')
            ? null
            : $request->integer('rekap_kegiatan_id');

        $recap = ($activeKelas && $semester)
            ? $this->service->buildRecap($activeKelas, $semester, $mode, $bulan, $tahun, $recapFilterKegiatanId)
            : ['santriRows' => [], 'sesiHistory' => [], 'stats' => ['total_sesi' => 0, 'total_santri' => 0, 'rata_persen_hadir' => 0]];

        return [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'santri_count' => (int) $k->kelas_santris_count,
            ])->values(),
            'activeKelas' => $activeKelas ? [
                'id' => $activeKelas->id,
                'nama_kelas' => $activeKelas->nama_kelas,
                'jenis_kelamin' => $activeKelas->jenis_kelamin ?? 'L',
            ] : null,
            'kegiatans' => $kegiatans->map(fn (PesantrenAbsensiKegiatan $k) => [
                'id' => $k->id,
                'kode' => $k->kode,
                'nama' => $k->nama,
                'kategori' => $k->kategori instanceof KategoriKegiatanHarian ? $k->kategori->value : (string) $k->kategori,
                'kategori_label' => $k->kategori instanceof KategoriKegiatanHarian ? $k->kategori->label() : (string) $k->kategori,
                'jam_target' => $k->jam_target,
                'is_active' => (bool) $k->is_active,
            ])->values(),
            'activeKegiatanId' => $activeKegiatan?->id,
            'tanggal' => $tanggal,
            'existingSesi' => $existingSesi ? [
                'id' => $existingSesi->id,
                'catatan' => $existingSesi->catatan,
                'jumlah_hadir' => $existingSesi->jumlah_hadir,
                'total_santri_aktif' => $existingSesi->total_santri_aktif,
            ] : null,
            'rosterInput' => $rosterInput,
            'autoAlerts' => $autoAlerts,
            'mode' => $mode,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'selectedBulanLabel' => $selectedBulanLabel,
            'bulanOptions' => $bulanOptions,
            'rekapKegiatanId' => $recapFilterKegiatanId ? (string) $recapFilterKegiatanId : 'all',
            'recapRows' => $recap['santriRows'],
            'sesiHistory' => $recap['sesiHistory'],
            'stats' => $recap['stats'],
            'canManage' => $this->canWrite($user) && $semester !== null && ! $semester->is_locked,
            'canManageMaster' => $this->canWriteMaster($user),
        ];
    }

    private function canWrite(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->hasRole('mudir') && ! $user->hasAnyRole(['musyrif', 'wali_kelas'])) {
            return false;
        }

        return $user->hasPermission('pesantren.absensi');
    }

    private function canWriteMaster(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasRole('musyrif');
    }

    private function authorizeWrite(User $user): void
    {
        if (! $this->canWrite($user)) {
            abort(403, 'Anda hanya memiliki akses pantau (baca-saja) pada Absensi Santri Harian.');
        }
    }

    private function authorizeMasterWrite(User $user): void
    {
        if (! $this->canWriteMaster($user)) {
            abort(403, 'Hanya Musyrif atau Super Admin yang dapat mengelola master sesi kegiatan.');
        }
    }

    private function authorizeKelasScope(User $user, Kelas $kelas): void
    {
        if ($user->isSuperAdmin() || $user->hasRole('musyrif') || ! $user->hasRole('wali_kelas')) {
            return;
        }

        if ((int) $kelas->wali_kelas_id === (int) $user->id) {
            return;
        }

        abort(403, "Anda tidak berwenang mengelola absensi harian kelas {$kelas->nama_kelas}.");
    }
}
