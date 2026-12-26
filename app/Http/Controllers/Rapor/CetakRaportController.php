<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\AspekSikapPerilaku;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\PengaturanLembaga;
use App\Models\Raport;
use App\Models\RaportNilai;
use App\Models\Santri;
use App\Models\User;
use App\Services\Raport\RaportNilaiCalculator;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CetakRaportController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly RaportNilaiCalculator $calculator,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $kelasList = $this->workspace->resolveAccessibleKelas($user, $semester, 'cetak');
        $requestedKelasId = $request->integer('kelas_id');
        $activeKelas = $requestedKelasId
            ? ($kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first())
            : $kelasList->first();

        $readiness = null;
        $raportRows = collect();

        if ($activeKelas && $semester) {
            $readiness = $this->workspace->buildKelasReadiness($activeKelas, $semester);
            $roster = $this->workspace->ensureKelasRosterWithRaports($activeKelas, $semester, $user->id);
            $raportIds = $roster->pluck('raport.id')->all();

            $mapelCount = KelasMataPelajaran::query()
                ->where('kelas_id', $activeKelas->id)
                ->where('semester_id', $semester->id)
                ->count();

            $nilaisByRaport = $raportIds !== []
                ? RaportNilai::query()->whereIn('raport_id', $raportIds)->get()->groupBy('raport_id')
                : collect();

            $raportRows = $roster->values()->map(function (array $item, int $idx) use ($nilaisByRaport, $mapelCount) {
                /** @var Santri $s */
                $s = $item['santri'];
                /** @var Raport $r */
                $r = $item['raport'];
                $nilais = $nilaisByRaport->get($r->id, collect());
                $tuntasCount = $nilais->filter(fn (RaportNilai $n) => $n->isTuntas())->count();

                return [
                    'no' => $idx + 1,
                    'raport_id' => $r->id,
                    'santri_id' => $s->id,
                    'nis' => $s->nis,
                    'nisn' => $s->nisn,
                    'nama_lengkap' => $s->nama_lengkap,
                    'jumlah_nilai' => $r->jumlah_nilai !== null ? (float) $r->jumlah_nilai : null,
                    'rata_rata_nilai' => $r->rata_rata_nilai !== null ? (float) $r->rata_rata_nilai : null,
                    'peringkat' => $r->peringkat,
                    'tuntas_count' => $tuntasCount,
                    'filled_mapel_count' => $nilais->whereNotNull('nilai_akademik')->count(),
                    'mapel_count' => $mapelCount,
                    'sakit' => (int) $r->sakit,
                    'izin' => (int) $r->izin,
                    'tanpa_keterangan' => (int) $r->tanpa_keterangan,
                    'status' => $r->status,
                ];
            });
        }

        $canPublishOrReopen = $this->canPublishOrReopen($user);
        $statusSummary = [
            'total' => $raportRows->count(),
            'draft' => $raportRows->where('status', 'draft')->count(),
            'final' => $raportRows->where('status', 'final')->count(),
            'published' => $raportRows->where('status', 'published')->count(),
        ];

        return Inertia::render('Rapor/Cetak/Index', [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'wali_kelas_nama' => $k->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
                'santri_count' => $k->kelas_santris_count,
            ])->values(),
            'activeKelas' => $activeKelas ? [
                'id' => $activeKelas->id,
                'nama_kelas' => $activeKelas->nama_kelas,
                'jenis_kelamin' => $activeKelas->jenis_kelamin ?? 'L',
                'wali_kelas_nama' => $activeKelas->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
            ] : null,
            'readiness' => $readiness,
            'statusSummary' => $statusSummary,
            'raportRows' => $raportRows->values(),
            'canManageKelas' => $activeKelas !== null
                && $semester !== null
                && ! $semester->is_locked
                && ($this->workspace->canEditWaliModule($user, $activeKelas) || $canPublishOrReopen),
            'canPublishOrReopen' => $semester !== null && ! $semester->is_locked && $canPublishOrReopen,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    public function recalculate(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeStatusManager($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Hitung ulang peringkat raport');
        $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $user->id);
        $this->calculator->recalculateKelasRanking($kelas->id, $semester->id);

        return back()->with('success', "Jumlah nilai, rata-rata, dan peringkat {$kelas->nama_kelas} berhasil dihitung ulang.");
    }

    public function updateKelasStatus(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeStatusManager($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'status' => ['required', Rule::in(['draft', 'final', 'published'])],
            'only_final' => ['nullable', 'boolean'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pembaruan status raport kelas');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester sudah dikunci.');
        }

        if ($validated['status'] !== 'final' && ! $this->canPublishOrReopen($user)) {
            abort(403, 'Hanya Super Admin atau petugas berizin publikasi yang berhak mempublikasikan atau membuka draft raport.');
        }

        $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $user->id);
        $this->calculator->recalculateKelasRanking($kelas->id, $semester->id);

        $waliSnapshot = $kelas->waliKelas?->nama_lengkap;
        $onlyFinal = (bool) ($validated['only_final'] ?? false) && $validated['status'] === 'published';

        $query = Raport::query()
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id);

        if ($onlyFinal) {
            $query->where('status', 'final');
        }

        $affected = $query->update([
            'status' => $validated['status'],
            'wali_kelas_nama_snapshot' => $waliSnapshot,
            'finalized_at' => $validated['status'] === 'draft' ? null : now(),
            'updated_by' => $user->id,
        ]);

        if ($onlyFinal) {
            if ($affected === 0) {
                return back()->with('error', "Tidak ada raport berstatus Final pada kelas {$kelas->nama_kelas} untuk dipublikasikan. Santri berstatus Draft tetap ditahan.");
            }

            return back()->with('success', "{$affected} raport berstatus Final di kelas {$kelas->nama_kelas} berhasil dipublikasikan. Santri berstatus Draft tetap ditahan dari Portal Wali.");
        }

        $label = match ($validated['status']) {
            'final' => 'difinalisasi',
            'published' => 'dipublikasikan ke Portal Wali',
            default => 'dikembalikan ke draft (ditahan dari Portal Wali)',
        };

        return back()->with('success', "Seluruh raport kelas {$kelas->nama_kelas} berhasil {$label}.");
    }

    public function updateSelectedStatus(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeStatusManager($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'status' => ['required', Rule::in(['draft', 'final', 'published'])],
            'raport_ids' => ['required', 'array', 'min:1'],
            'raport_ids.*' => ['integer'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pembaruan status raport terpilih');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester sudah dikunci.');
        }

        if ($validated['status'] !== 'final' && ! $this->canPublishOrReopen($user)) {
            abort(403, 'Hanya Super Admin atau petugas berizin publikasi yang berhak mempublikasikan atau membuka draft raport.');
        }

        $this->calculator->recalculateKelasRanking($kelas->id, $semester->id);

        $waliSnapshot = $kelas->waliKelas?->nama_lengkap;
        $raportIds = array_values(array_unique(array_map('intval', $validated['raport_ids'])));

        $affected = Raport::query()
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->whereIn('id', $raportIds)
            ->update([
                'status' => $validated['status'],
                'wali_kelas_nama_snapshot' => $waliSnapshot,
                'finalized_at' => $validated['status'] === 'draft' ? null : now(),
                'updated_by' => $user->id,
            ]);

        if ($affected === 0) {
            return back()->with('error', 'Tidak ada raport santri yang sesuai pada kelas ini.');
        }

        $label = match ($validated['status']) {
            'final' => 'difinalisasi',
            'published' => 'dipublikasikan ke Portal Wali',
            default => 'dikembalikan ke draft (ditahan dari Portal Wali)',
        };

        return back()->with('success', "{$affected} raport santri terpilih di kelas {$kelas->nama_kelas} berhasil {$label}.");
    }

    public function updateSingleStatus(Request $request, Raport $raport): RedirectResponse
    {
        $user = $request->user();
        $raport->loadMissing('kelas.waliKelas', 'semester', 'santri:id,nama_lengkap');
        $this->authorizeStatusManager($user, $raport->kelas);
        $this->workspace->resolveActiveSemesterOrFail($raport->semester_id, 'Pembaruan status raport santri');

        if ($raport->semester?->is_locked) {
            return back()->with('error', 'Semester sudah dikunci.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'final', 'published'])],
        ]);

        if ($validated['status'] !== 'final' && ! $this->canPublishOrReopen($user)) {
            abort(403, 'Hanya Super Admin atau petugas berizin publikasi yang berhak mempublikasikan atau membuka draft raport.');
        }

        if ($validated['status'] !== 'draft') {
            $this->calculator->recalculateKelasRanking($raport->kelas_id, $raport->semester_id);
        }

        $raport->update([
            'status' => $validated['status'],
            'wali_kelas_nama_snapshot' => $raport->wali_kelas_nama_snapshot ?: $raport->kelas?->waliKelas?->nama_lengkap,
            'finalized_at' => $validated['status'] === 'draft' ? null : now(),
            'updated_by' => $user->id,
        ]);

        $namaSantri = $raport->santri?->nama_lengkap ?? 'Santri';
        $label = match ($validated['status']) {
            'final' => 'difinalisasi',
            'published' => 'dipublikasikan (dapat diakses di Portal Wali)',
            default => 'dikembalikan ke draft (ditahan dari Portal Wali)',
        };

        return back()->with('success', "Raport {$namaSantri} berhasil {$label}.");
    }

    private function canPublishOrReopen(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('rapor.publish');
    }

    private function authorizeStatusManager(User $user, Kelas $kelas): void
    {
        if (! $this->workspace->canEditWaliModule($user, $kelas) && ! $this->canPublishOrReopen($user)) {
            abort(403, "Anda bukan wali kelas {$kelas->nama_kelas}.");
        }
    }

    private function canViewPrintForKelas(User $user, ?Kelas $kelas): bool
    {
        if ($user->hasAnyRole(['super_admin', 'mudir']) || $this->canPublishOrReopen($user)) {
            return true;
        }

        return $kelas !== null && (int) $kelas->wali_kelas_id === (int) $user->id;
    }

    public function printRaport(Request $request, Raport $raport): Response
    {
        $user = $request->user();
        $raport->loadMissing('kelas');
        $this->workspace->resolveActiveSemesterOrFail($raport->semester_id, 'Cetak raport santri');

        if (! $this->canViewPrintForKelas($user, $raport->kelas)) {
            abort(403, 'Anda tidak berhak mencetak raport santri kelas ini.');
        }

        $lembaga = PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();
        $aspeks = AspekSikapPerilaku::query()->where('is_active', true)->orderBy('kategori')->orderBy('urutan')->get();

        return Inertia::render('Rapor/Cetak/PrintRaport', [
            'title' => "Raport {$raport->santri?->nama_lengkap}",
            'documents' => [$this->workspace->buildPrintableDocument($raport, $lembaga, $aspeks)],
        ]);
    }

    public function printKelasRaport(Request $request, Kelas $kelas): Response
    {
        $user = $request->user();
        if (! $this->canViewPrintForKelas($user, $kelas)) {
            abort(403, 'Anda tidak berhak mencetak raport kelas ini.');
        }

        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];
        abort_if(! $semester, 404, 'Periode semester belum tersedia.');

        $roster = $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $user->id);
        $lembaga = $period['lembaga'];
        $aspeks = AspekSikapPerilaku::query()->where('is_active', true)->orderBy('kategori')->orderBy('urutan')->get();

        $documents = $roster->map(
            fn (array $entry) => $this->workspace->buildPrintableDocument($entry['raport'], $lembaga, $aspeks)
        )->values();

        return Inertia::render('Rapor/Cetak/PrintRaport', [
            'title' => "Raport Kelas {$kelas->nama_kelas}",
            'documents' => $documents,
        ]);
    }

    public function printSampul(Request $request, Santri $santri): Response
    {
        $user = $request->user();
        $santri->load(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas')]);
        $activeKelas = $santri->kelasSantris->first()?->kelas;

        if (! $this->canViewPrintForKelas($user, $activeKelas)) {
            abort(403, 'Anda tidak berhak mencetak sampul raport santri ini.');
        }

        $period = $this->workspace->resolvePeriod($request);

        return Inertia::render('Rapor/Cetak/PrintSampul', [
            'title' => "Sampul Raport {$santri->nama_lengkap}",
            'covers' => [$this->workspace->buildCoverPayload($santri, $activeKelas, $period['lembaga'])],
        ]);
    }

    public function printKelasSampul(Request $request, Kelas $kelas): Response
    {
        $user = $request->user();
        if (! $this->canViewPrintForKelas($user, $kelas)) {
            abort(403, 'Anda tidak berhak mencetak sampul raport kelas ini.');
        }

        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];
        abort_if(! $semester, 404, 'Periode semester belum tersedia.');

        $roster = $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $user->id);

        return Inertia::render('Rapor/Cetak/PrintSampul', [
            'title' => "Sampul Raport Kelas {$kelas->nama_kelas}",
            'covers' => $roster->map(
                fn (array $entry) => $this->workspace->buildCoverPayload($entry['santri'], $kelas, $period['lembaga'])
            )->values(),
        ]);
    }

    public function printBiodata(Request $request, Santri $santri): Response
    {
        $user = $request->user();
        $santri->load(['orangTua', 'kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas.waliKelas')]);
        $activeKelas = $santri->kelasSantris->first()?->kelas;

        if (! $this->canViewPrintForKelas($user, $activeKelas)) {
            abort(403, 'Anda tidak berhak mencetak biodata santri ini.');
        }

        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];
        $lembaga = $period['lembaga'];

        return Inertia::render('Rapor/Cetak/PrintBiodata', [
            'lembaga' => [
                'nama_mahad' => $lembaga?->nama_mahad ?? 'Pesantren Mafatih',
                'kota' => $lembaga?->kota ?? 'Purwakarta',
                'alamat' => $lembaga?->alamat ?? '',
                'mudir_nama' => $semester?->mudir_nama_snapshot ?: ($lembaga?->mudirAktif?->nama_lengkap ?? '-'),
            ],
            'periode' => [
                'tahun_ajaran' => $semester?->tahunAjaran?->nama ?? '-',
                'semester' => $semester?->nama ?? '-',
                'kota_titimangsa' => $semester?->kota_titimangsa ?? ($lembaga?->kota ?? 'Purwakarta'),
                'titimangsa' => $semester?->titimangsa_raport?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y'),
            ],
            'santri' => [
                'nis' => $santri->nis,
                'nisn' => $santri->nisn ?? '-',
                'nama_lengkap' => $santri->nama_lengkap,
                'tempat_lahir' => $santri->tempat_lahir ?? '-',
                'tanggal_lahir' => $santri->tanggal_lahir?->translatedFormat('d F Y') ?? '-',
                'jenis_kelamin' => $santri->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki',
                'agama' => $santri->agama ?? 'Islam',
                'pendidikan_sebelumnya' => $santri->pendidikan_sebelumnya ?? '-',
                'alamat' => $santri->alamat ?? '-',
                'kelas' => $activeKelas?->nama_kelas ?? '-',
                'orang_tua' => [
                    'nama_ayah' => $santri->orangTua?->nama_ayah ?? '-',
                    'profesi_ayah' => $santri->orangTua?->profesi_ayah ?? '-',
                    'alamat_ayah' => $santri->orangTua?->alamat_ayah ?? '-',
                    'nama_ibu' => $santri->orangTua?->nama_ibu ?? '-',
                    'profesi_ibu' => $santri->orangTua?->profesi_ibu ?? '-',
                    'alamat_ibu' => $santri->orangTua?->alamat_ibu ?? '-',
                    'nama_wali' => $santri->orangTua?->nama_wali ?? '-',
                    'profesi_wali' => $santri->orangTua?->profesi_wali ?? '-',
                    'alamat_wali' => $santri->orangTua?->alamat_wali ?? '-',
                    'no_hp_orang_tua' => $santri->orangTua?->no_hp_orang_tua ?? '-',
                ],
            ],
        ]);
    }
}
