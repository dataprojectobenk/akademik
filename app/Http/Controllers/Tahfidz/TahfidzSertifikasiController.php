<?php

namespace App\Http\Controllers\Tahfidz;

use App\Enums\Tahfidz\JenisUjianSertifikat;
use App\Enums\Tahfidz\StatusSertifikatTahfidz;
use App\Http\Controllers\Controller;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzSertifikat;
use App\Models\TahfidzSertifikatJuz;
use App\Models\User;
use App\Services\Tahfidz\TahfidzNilaiCalculator;
use App\Services\Tahfidz\TahfidzWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TahfidzSertifikasiController extends Controller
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

        $jenisFilter = (string) $request->query('jenis_ujian', 'all');
        $statusFilter = (string) $request->query('status', 'all');
        $mustawaFilter = $request->integer('mustawa_id');
        $searchFilter = trim((string) $request->query('q', ''));

        $isGlobalViewer = $user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz']);
        $halaqahOptions = $this->workspace->resolveAccessibleHalaqahs($user, $semester);
        $accessibleHalaqahIds = $halaqahOptions->pluck('id')->all();

        $placementsQuery = TahfidzHalaqahSantri::query()
            ->with([
                'halaqah.mustawa:id,kode,angka_romawi,nama,tipe',
                'santri' => fn ($q) => $q->with([
                    'tahfidzProfil.mustawaAktif:id,kode,angka_romawi,nama',
                    'kelasSantris' => fn ($kq) => $kq->where('status', 'aktif')->with('kelas:id,nama_kelas'),
                ]),
            ])
            ->where('is_active', true)
            ->whereHas('santri');

        if ($semester) {
            $placementsQuery->where('tahun_ajaran_id', $semester->tahun_ajaran_id);
        }

        if (! $isGlobalViewer) {
            $placementsQuery->whereIn('halaqah_id', $accessibleHalaqahIds === [] ? [0] : $accessibleHalaqahIds);
        }

        $placements = $placementsQuery->get();
        $placementBySantri = $placements->keyBy('santri_id');
        $accessibleSantriIds = $placements->pluck('santri_id')->unique()->values()->all();

        if ($isGlobalViewer) {
            $santriQuery = Santri::query()
                ->with([
                    'tahfidzProfil.mustawaAktif:id,kode,angka_romawi,nama',
                    'kelasSantris' => fn ($kq) => $kq->where('status', 'aktif')->with('kelas:id,nama_kelas'),
                ])
                ->where('status_santri', 'aktif')
                ->orderBy('nama_lengkap');

            if (! $pengaturan->sertakan_kelas_13_dan_khatam) {
                $santriQuery->where(function ($q): void {
                    $q->whereNull('jenjang_aktif')
                        ->orWhere('jenjang_aktif', '!=', 'pengabdian');
                });
            }

            $santriOptions = $santriQuery->get()->map(function (Santri $s) use ($placementBySantri) {
                $pl = $placementBySantri->get($s->id);
                $mustawa = $pl?->halaqah?->mustawa ?? $s->tahfidzProfil?->mustawaAktif;
                $kelasLabel = $s->kelasSantris->first()?->kelas?->nama_kelas
                    ?? ($s->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-');

                return [
                    'id' => $s->id,
                    'nis' => $s->nis,
                    'nama_lengkap' => $s->nama_lengkap,
                    'kelas_label' => $kelasLabel,
                    'mustawa_id' => $mustawa?->id,
                    'mustawa_nama' => $mustawa?->nama ?? '-',
                    'halaqah_nama' => $pl?->halaqah?->nama_halaqah ?? '-',
                ];
            })->values();
        } else {
            $santriOptions = $placements
                ->sortBy(fn (TahfidzHalaqahSantri $hs) => $hs->santri->nama_lengkap)
                ->map(function (TahfidzHalaqahSantri $hs) {
                    $s = $hs->santri;
                    $mustawa = $hs->halaqah?->mustawa ?? $s->tahfidzProfil?->mustawaAktif;
                    $kelasLabel = $s->kelasSantris->first()?->kelas?->nama_kelas
                        ?? ($s->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-');

                    return [
                        'id' => $s->id,
                        'nis' => $s->nis,
                        'nama_lengkap' => $s->nama_lengkap,
                        'kelas_label' => $kelasLabel,
                        'mustawa_id' => $mustawa?->id,
                        'mustawa_nama' => $mustawa?->nama ?? '-',
                        'halaqah_nama' => $hs->halaqah?->nama_halaqah ?? '-',
                    ];
                })->values();
        }

        $sertifikatQuery = TahfidzSertifikat::query()
            ->with([
                'santri:id,nis,nama_lengkap,jenis_kelamin,tingkat_kelas_aktif,jenjang_aktif',
                'mustawa:id,kode,angka_romawi,nama',
                'juzs.penguji:id,nama_lengkap',
            ])
            ->orderByDesc('id');

        if ($semester) {
            $sertifikatQuery->where('semester_id', $semester->id);
        }

        if (! $isGlobalViewer) {
            $sertifikatQuery->whereIn('santri_id', $accessibleSantriIds === [] ? [0] : $accessibleSantriIds);
        }

        // KPI stats sebelum filter tabel
        $allForStats = (clone $sertifikatQuery)->get();
        $stats = [
            'total' => $allForStats->count(),
            'ptm_count' => $allForStats->filter(fn (TahfidzSertifikat $r) => $r->jenis_ujian === JenisUjianSertifikat::Ptm)->count(),
            'pam_count' => $allForStats->filter(fn (TahfidzSertifikat $r) => $r->jenis_ujian === JenisUjianSertifikat::Pam)->count(),
            'terbit_count' => $allForStats->filter(fn (TahfidzSertifikat $r) => $r->status === StatusSertifikatTahfidz::Terbit)->count(),
            'draft_remedial_count' => $allForStats->filter(fn (TahfidzSertifikat $r) => $r->status !== StatusSertifikatTahfidz::Terbit)->count(),
        ];

        if (in_array($jenisFilter, ['PTM', 'PAM'], true)) {
            $sertifikatQuery->where('jenis_ujian', $jenisFilter);
        }

        if (in_array($statusFilter, ['draft', 'terbit', 'remedial'], true)) {
            $sertifikatQuery->where('status', $statusFilter);
        }

        if ($mustawaFilter > 0) {
            $sertifikatQuery->where('mustawa_id', $mustawaFilter);
        }

        if ($searchFilter !== '') {
            $sertifikatQuery->where(function ($q) use ($searchFilter): void {
                $q->where('no_sertifikat', 'like', "%{$searchFilter}%")
                    ->orWhere('paket_juz', 'like', "%{$searchFilter}%")
                    ->orWhereHas('santri', function ($sq) use ($searchFilter): void {
                        $sq->where('nama_lengkap', 'like', "%{$searchFilter}%")
                            ->orWhere('nis', 'like', "%{$searchFilter}%");
                    });
            });
        }

        $sertifikats = $sertifikatQuery->paginate(20)->withQueryString()->through(fn (TahfidzSertifikat $row) => [
            'id' => $row->id,
            'santri_id' => $row->santri_id,
            'santri_nis' => $row->santri?->nis ?? '-',
            'santri_nama' => $row->santri?->nama_lengkap ?? '-',
            'mustawa_id' => $row->mustawa_id,
            'mustawa_nama' => $row->mustawa?->nama ?? '-',
            'mustawa_romawi' => $row->mustawa?->angka_romawi ?? '-',
            'jenis_ujian' => $row->jenis_ujian?->value ?? 'PTM',
            'jenis_label' => $row->jenis_ujian?->label() ?? '',
            'paket_juz' => $row->paket_juz,
            'rata_rata_tasmi' => $row->rata_rata_tasmi !== null ? (float) $row->rata_rata_tasmi : null,
            'rata_rata_munaqosyah' => $row->rata_rata_munaqosyah !== null ? (float) $row->rata_rata_munaqosyah : null,
            'nilai_akhir' => $row->nilai_akhir !== null ? (float) $row->nilai_akhir : null,
            'no_sertifikat' => $row->no_sertifikat ?? '',
            'no_bulan_keluar' => $row->no_bulan_keluar ?? '',
            'tanggal_sertifikat' => $row->tanggal_sertifikat?->format('Y-m-d') ?? '',
            'status' => $row->status?->value ?? 'draft',
            'catatan' => $row->catatan ?? '',
            'juzs' => $row->juzs->map(fn (TahfidzSertifikatJuz $j) => [
                'id' => $j->id,
                'juz_ke' => $j->juz_ke,
                'urutan' => $j->urutan,
                'nilai_tasmi' => $j->nilai_tasmi !== null ? (string) (float) $j->nilai_tasmi : '',
                'nilai_munaqosyah' => $j->nilai_munaqosyah !== null ? (string) (float) $j->nilai_munaqosyah : '',
                'penguji_id' => $j->penguji_id ? (string) $j->penguji_id : '',
                'penguji_nama' => $j->penguji?->nama_lengkap ?? $j->penguji_nama_snapshot ?? '-',
                'tanggal_ujian' => $j->tanggal_ujian?->format('Y-m-d') ?? '',
            ])->values(),
        ]);

        $mustawas = TahfidzMustawa::query()
            ->aktif()
            ->get(['id', 'kode', 'angka_romawi', 'nama', 'tipe', 'kkm_default']);

        $asatidzOptions = User::query()
            ->where('is_active', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'niy']);

        $canEdit = ($semester === null || ! $semester->is_locked)
            && ($user->hasAnyRole(['super_admin', 'pj_tahfidz'])
                || $user->hasRole('pengampu_tahfidz')
                || $user->tahfidzHalaqahs()->where('is_active', true)->exists());

        return Inertia::render('Tahfidz/Sertifikasi/Index', [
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
            'sertifikats' => $sertifikats,
            'stats' => $stats,
            'santriOptions' => $santriOptions,
            'mustawas' => $mustawas,
            'asatidzOptions' => $asatidzOptions,
            'pengaturanCalc' => [
                'tahfizh_bobot_tasmi' => (int) $pengaturan->tahfizh_bobot_tasmi,
                'tahfizh_bobot_munaqosyah' => (int) $pengaturan->tahfizh_bobot_munaqosyah,
                'pembulatan_nilai' => $pengaturan->pembulatan_nilai,
                'kkm_tahfizh_default' => (float) $pengaturan->kkm_tahfizh_default,
            ],
            'filters' => [
                'jenis_ujian' => $jenisFilter,
                'status' => $statusFilter,
                'mustawa_id' => $mustawaFilter > 0 ? (string) $mustawaFilter : '',
                'q' => $searchFilter,
            ],
            'canEdit' => $canEdit,
            'periodeAktif' => $period['activeSemester'] ? [
                'tahun_ajaran' => $period['activeSemester']->tahunAjaran?->nama ?? '-',
                'semester' => $period['activeSemester']->nama,
            ] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request, requireContext: true);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pencatatan sertifikasi PTM/PAM');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci, data sertifikasi tidak dapat ditambahkan.');
        }

        $this->authorizeSantriScope($request->user(), (int) $validated['santri_id'], $semester);
        $pengaturan = $this->workspace->resolvePengaturan();

        $sertifikat = DB::transaction(function () use ($validated, $semester, $request, $pengaturan): TahfidzSertifikat {
            $sertifikat = TahfidzSertifikat::query()->create([
                'santri_id' => (int) $validated['santri_id'],
                'semester_id' => $semester->id,
                'mustawa_id' => (int) $validated['mustawa_id'],
                'jenis_ujian' => $validated['jenis_ujian'],
                'paket_juz' => implode(',', array_column($validated['juzs'], 'juz_ke')),
                'no_sertifikat' => trim((string) ($validated['no_sertifikat'] ?? '')) ?: null,
                'no_bulan_keluar' => trim((string) ($validated['no_bulan_keluar'] ?? '')) ?: null,
                'tanggal_sertifikat' => $validated['tanggal_sertifikat'] ?? null,
                'status' => $validated['status'],
                'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
                'updated_by' => $request->user()->id,
            ]);

            $this->syncSertifikatJuzs($sertifikat, $validated['juzs']);

            return $this->calculator->recalculateSertifikat($sertifikat, $pengaturan, $request->user()->id);
        });

        return back()->with('success', "Data ujian {$sertifikat->jenis_ujian->value} (Juz {$sertifikat->paket_juz}) berhasil disimpan.");
    }

    public function update(Request $request, TahfidzSertifikat $sertifikat): RedirectResponse
    {
        $semester = $sertifikat->semester;
        $this->workspace->resolveActiveSemesterOrFail($sertifikat->semester_id, 'Pembaruan sertifikasi PTM/PAM');
        if ($semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci, data sertifikasi tidak dapat diubah.');
        }

        $this->authorizeSantriScope($request->user(), (int) $sertifikat->santri_id, $semester);
        $validated = $this->validatePayload($request, requireContext: false);
        $pengaturan = $this->workspace->resolvePengaturan();

        $updated = DB::transaction(function () use ($sertifikat, $validated, $request, $pengaturan): TahfidzSertifikat {
            $sertifikat->update([
                'mustawa_id' => (int) $validated['mustawa_id'],
                'jenis_ujian' => $validated['jenis_ujian'],
                'paket_juz' => implode(',', array_column($validated['juzs'], 'juz_ke')),
                'no_sertifikat' => trim((string) ($validated['no_sertifikat'] ?? '')) ?: null,
                'no_bulan_keluar' => trim((string) ($validated['no_bulan_keluar'] ?? '')) ?: null,
                'tanggal_sertifikat' => $validated['tanggal_sertifikat'] ?? null,
                'status' => $validated['status'],
                'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
                'updated_by' => $request->user()->id,
            ]);

            $this->syncSertifikatJuzs($sertifikat, $validated['juzs']);

            return $this->calculator->recalculateSertifikat($sertifikat, $pengaturan, $request->user()->id);
        });

        return back()->with('success', "Data ujian {$updated->jenis_ujian->value} (Juz {$updated->paket_juz}) berhasil diperbarui.");
    }

    public function destroy(Request $request, TahfidzSertifikat $sertifikat): RedirectResponse
    {
        $semester = $sertifikat->semester;
        $this->workspace->resolveActiveSemesterOrFail($sertifikat->semester_id, 'Penghapusan sertifikasi PTM/PAM');
        if ($semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci, data sertifikasi tidak dapat dihapus.');
        }

        $this->authorizeSantriScope($request->user(), (int) $sertifikat->santri_id, $semester);
        $sertifikat->delete();

        return back()->with('success', 'Data ujian PTM/PAM berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $requireContext): array
    {
        $rules = [
            'mustawa_id' => ['required', 'integer', 'exists:tahfidz_mustawas,id'],
            'jenis_ujian' => ['required', Rule::enum(JenisUjianSertifikat::class)],
            'no_sertifikat' => ['nullable', 'string', 'max:100'],
            'no_bulan_keluar' => ['nullable', 'string', 'max:50'],
            'tanggal_sertifikat' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(StatusSertifikatTahfidz::class)],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'juzs' => ['required', 'array', 'min:1', 'max:6'],
            'juzs.*.juz_ke' => ['required', 'integer', 'min:1', 'max:30'],
            'juzs.*.nilai_tasmi' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'juzs.*.nilai_munaqosyah' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'juzs.*.penguji_id' => ['nullable', 'integer', 'exists:users,id'],
            'juzs.*.tanggal_ujian' => ['nullable', 'date'],
        ];

        if ($requireContext) {
            $rules['semester_id'] = ['nullable', 'integer', 'exists:semesters,id'];
            $rules['santri_id'] = ['required', 'integer', 'exists:santris,id'];
        }

        $validated = $request->validate($rules);

        $jenisEnum = JenisUjianSertifikat::from($validated['jenis_ujian']);
        $maxSlots = $jenisEnum->targetJuzCount();
        if (count($validated['juzs']) > $maxSlots) {
            throw ValidationException::withMessages([
                'juzs' => "Ujian {$jenisEnum->value} maksimal terdiri dari {$maxSlots} juz.",
            ]);
        }

        $seenJuz = [];
        foreach ($validated['juzs'] as $idx => $slot) {
            $juzKe = (int) $slot['juz_ke'];
            if (isset($seenJuz[$juzKe])) {
                throw ValidationException::withMessages([
                    "juzs.{$idx}.juz_ke" => "Juz {$juzKe} tidak boleh duplikat dalam satu sertifikat.",
                ]);
            }
            $seenJuz[$juzKe] = true;
        }

        return $validated;
    }

    /**
     * @param  array<int, array<string, mixed>>  $juzRows
     */
    private function syncSertifikatJuzs(TahfidzSertifikat $sertifikat, array $juzRows): void
    {
        $sertifikat->juzs()->delete();

        $pengujiIds = collect($juzRows)
            ->pluck('penguji_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $pengujiMap = $pengujiIds !== []
            ? User::query()->whereIn('id', $pengujiIds)->pluck('nama_lengkap', 'id')
            : collect();

        foreach (array_values($juzRows) as $idx => $slot) {
            $pengujiId = ! empty($slot['penguji_id']) ? (int) $slot['penguji_id'] : null;
            $tasmi = ($slot['nilai_tasmi'] ?? '') !== '' ? round((float) $slot['nilai_tasmi'], 2) : null;
            $munaqosyah = ($slot['nilai_munaqosyah'] ?? '') !== '' ? round((float) $slot['nilai_munaqosyah'], 2) : null;

            TahfidzSertifikatJuz::query()->create([
                'tahfidz_sertifikat_id' => $sertifikat->id,
                'juz_ke' => (int) $slot['juz_ke'],
                'urutan' => $idx + 1,
                'nilai_tasmi' => $tasmi,
                'nilai_munaqosyah' => $munaqosyah,
                'penguji_id' => $pengujiId,
                'penguji_nama_snapshot' => $pengujiId ? $pengujiMap->get($pengujiId) : null,
                'tanggal_ujian' => $slot['tanggal_ujian'] ?? null,
            ]);
        }
    }

    private function authorizeSantriScope(User $user, int $santriId, ?Semester $semester): void
    {
        if ($user->hasAnyRole(['super_admin', 'pj_tahfidz'])) {
            return;
        }

        $query = TahfidzHalaqahSantri::query()
            ->where('santri_id', $santriId)
            ->where('is_active', true)
            ->whereHas('halaqah', function ($q) use ($user, $semester): void {
                $q->where('muhaffizh_id', $user->id)
                    ->where('is_active', true);
                if ($semester) {
                    $q->where('tahun_ajaran_id', $semester->tahun_ajaran_id);
                }
            });

        if (! $query->exists()) {
            if ($user->hasRole('mudir')) {
                abort(403, 'Akun Mudir bersifat baca-saja untuk pencatatan PTM/PAM.');
            }

            abort(403, 'Santri ini bukan anggota aktif halaqah binaan Anda.');
        }
    }
}
