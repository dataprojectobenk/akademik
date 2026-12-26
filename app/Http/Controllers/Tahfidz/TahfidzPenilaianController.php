<?php

namespace App\Http\Controllers\Tahfidz;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportJuz;
use App\Models\TahfidzRaportTahsin;
use App\Models\TahfidzSetoran;
use App\Models\User;
use App\Services\Tahfidz\TahfidzNilaiCalculator;
use App\Services\Tahfidz\TahfidzPenilaianImportService;
use App\Services\Tahfidz\TahfidzWorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TahfidzPenilaianController extends Controller
{
    public function __construct(
        private readonly TahfidzWorkspaceService $workspace,
        private readonly TahfidzNilaiCalculator $calculator,
        private readonly TahfidzPenilaianImportService $importService,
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

        $searchFilter = trim((string) $request->query('q', ''));
        $mustawa = $activeHalaqah?->mustawa;
        $mode = $mustawa?->isTahsin() ? 'tahsin' : 'tahfizh';
        $kkm = $this->calculator->resolveKkm($mustawa, $pengaturan);

        $canEditHalaqah = $semester !== null
            && $activeHalaqah !== null
            && $activeHalaqah->is_active
            && ! $semester->is_locked
            && $this->canEditPenilaianDirect($user, $activeHalaqah);
        $canImportExcel = $this->canImportPenilaian($user);
        $isMonitorOnly = ! $canEditHalaqah && $user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz']);

        $rows = collect();
        $stats = [
            'total_santri' => 0,
            'sudah_dinilai' => 0,
            'tuntas_kkm' => 0,
            'rata_nilai_akhir' => null,
        ];

        if ($semester && $activeHalaqah) {
            $members = TahfidzHalaqahSantri::query()
                ->with([
                    'santri' => fn ($q) => $q->with([
                        'tahfidzProfil',
                        'kelasSantris' => fn ($kq) => $kq->where('status', 'aktif')->with('kelas:id,nama_kelas'),
                    ]),
                ])
                ->where('halaqah_id', $activeHalaqah->id)
                ->where('is_active', true)
                ->whereHas('santri')
                ->get()
                ->sortBy(fn (TahfidzHalaqahSantri $hs) => $hs->santri->nama_lengkap)
                ->values();

            $santriIds = $members->pluck('santri_id')->all();

            $raportsBySantri = TahfidzRaport::query()
                ->with(['tahsin', 'juzs.penguji:id,nama_lengkap'])
                ->where('semester_id', $semester->id)
                ->whereIn('santri_id', $santriIds === [] ? [0] : $santriIds)
                ->get()
                ->keyBy('santri_id');

            $aggBySantri = TahfidzSetoran::query()
                ->where('semester_id', $semester->id)
                ->whereIn('santri_id', $santriIds === [] ? [0] : $santriIds)
                ->selectRaw('santri_id, jenis_setoran, COALESCE(SUM(jumlah_halaman), 0) as total_hal, COUNT(*) as frekuensi')
                ->groupBy('santri_id', 'jenis_setoran')
                ->get()
                ->groupBy('santri_id');

            $sumNilaiAkhir = 0.0;
            $countDinilai = 0;
            $countTuntas = 0;

            foreach ($members as $idx => $hs) {
                $s = $hs->santri;
                $profil = $s->tahfidzProfil;
                $raport = $raportsBySantri->get($s->id);
                $tahsin = $raport?->tahsin;
                $isLocked = $this->workspace->isRaportLocked($raport);

                $kelasLabel = $s->kelasSantris->first()?->kelas?->nama_kelas
                    ?? ($s->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-');

                $santriAgg = $aggBySantri->get($s->id, collect())
                    ->keyBy(fn ($r) => $r->jenis_setoran instanceof \BackedEnum ? $r->jenis_setoran->value : (string) $r->jenis_setoran);

                $nilaiAkhir = $raport?->nilai_akhir !== null ? (float) $raport->nilai_akhir : null;
                if ($nilaiAkhir !== null) {
                    $sumNilaiAkhir += $nilaiAkhir;
                    $countDinilai++;
                    if ($nilaiAkhir >= $kkm) {
                        $countTuntas++;
                    }
                }

                $rows->push([
                    'no' => $idx + 1,
                    'santri_id' => $s->id,
                    'nis' => $s->nis,
                    'nama_lengkap' => $s->nama_lengkap,
                    'kelas_label' => $kelasLabel,
                    'raport_id' => $raport?->id,
                    'raport_status' => $raport?->status?->value ?? 'draft',
                    'is_raport_locked' => $isLocked,
                    'total_ziyadah' => (int) ($santriAgg->get('ziyadah')?->total_hal ?? $raport?->total_halaman_ziyadah ?? 0),
                    'total_dauriyyah' => (int) ($santriAgg->get('dauriyyah')?->total_hal ?? $raport?->total_halaman_dauriyyah ?? 0),
                    'total_itqoniyyah' => (int) ($santriAgg->get('itqoniyyah')?->total_hal ?? $raport?->total_halaman_itqoniyyah ?? 0),
                    'frekuensi_setoran' => (int) ($santriAgg->sum('frekuensi') ?: ($raport?->frekuensi_setoran ?? 0)),
                    'total_juz_awal' => $raport?->total_juz_awal !== null ? (float) $raport->total_juz_awal : ($profil?->total_hafalan_juz !== null ? (float) $profil->total_hafalan_juz : 0.0),
                    'total_juz_akhir' => $raport?->total_juz_akhir !== null ? (float) $raport->total_juz_akhir : ($profil?->total_hafalan_juz !== null ? (float) $profil->total_hafalan_juz : 0.0),
                    'rincian_hafalan' => $raport?->rincian_hafalan_snapshot ?? $profil?->rincian_hafalan ?? '',
                    'rata_rata_tasmi' => $raport?->rata_rata_tasmi !== null ? (float) $raport->rata_rata_tasmi : null,
                    'rata_rata_munaqosyah' => $raport?->rata_rata_munaqosyah !== null ? (float) $raport->rata_rata_munaqosyah : null,
                    'nilai_akhir' => $nilaiAkhir,
                    'predikat_akhir' => $raport?->predikat_akhir,
                    'catatan_muhaffizh' => $raport?->catatan_muhaffizh ?? '',
                    'rekomendasi_kenaikan_mustawa' => $raport?->rekomendasi_kenaikan_mustawa,
                    'tahsin' => [
                        'nilai_bacaan_halaman_acak' => $tahsin?->nilai_bacaan_halaman_acak !== null ? (string) (float) $tahsin->nilai_bacaan_halaman_acak : '',
                        'nilai_halaman_talaqqi' => $tahsin?->nilai_halaman_talaqqi !== null ? (string) (float) $tahsin->nilai_halaman_talaqqi : '',
                        'nilai_lainnya' => $tahsin?->nilai_lainnya !== null ? (string) (float) $tahsin->nilai_lainnya : '',
                        'nilai_rata_rata' => $tahsin?->nilai_rata_rata !== null ? (float) $tahsin->nilai_rata_rata : null,
                        'catatan' => $tahsin?->catatan ?? '',
                    ],
                    'juzs' => ($raport?->juzs ?? collect())->map(fn (TahfidzRaportJuz $j) => [
                        'id' => $j->id,
                        'juz_ke' => $j->juz_ke,
                        'urutan' => $j->urutan,
                        'nilai_tasmi' => $j->nilai_tasmi !== null ? (float) $j->nilai_tasmi : null,
                        'nilai_munaqosyah' => $j->nilai_munaqosyah !== null ? (float) $j->nilai_munaqosyah : null,
                        'nilai_akhir_juz' => $j->nilai_akhir_juz !== null ? (float) $j->nilai_akhir_juz : null,
                        'penguji_id' => $j->penguji_id,
                        'penguji_nama' => $j->penguji?->nama_lengkap ?? $j->penguji_nama_snapshot ?? '-',
                        'tanggal_ujian' => $j->tanggal_ujian?->format('Y-m-d'),
                        'is_remedial' => (bool) $j->is_remedial,
                        'catatan' => $j->catatan ?? '',
                    ])->values(),
                ]);
            }

            $stats = [
                'total_santri' => $members->count(),
                'sudah_dinilai' => $countDinilai,
                'tuntas_kkm' => $countTuntas,
                'rata_nilai_akhir' => $countDinilai > 0 ? round($sumNilaiAkhir / $countDinilai, 2) : null,
            ];
        }

        if ($searchFilter !== '') {
            $needle = strtolower($searchFilter);
            $rows = $rows->filter(function (array $row) use ($needle): bool {
                return str_contains(strtolower((string) $row['nama_lengkap']), $needle)
                    || str_contains(strtolower((string) $row['nis']), $needle);
            })->values();
        }

        $asatidzOptions = User::query()
            ->where('is_active', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'niy']);

        return Inertia::render('Tahfidz/Penilaian/Index', [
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
                'mustawa_id' => $activeHalaqah->mustawa_id,
                'mustawa_nama' => $activeHalaqah->mustawa?->nama ?? '-',
                'mustawa_romawi' => $activeHalaqah->mustawa?->angka_romawi ?? '-',
                'mustawa_tipe' => $activeHalaqah->mustawa?->tipe ?? 'tahfizh',
                'gender_label' => $activeHalaqah->genderLabel(),
                'muhaffizh_nama' => $activeHalaqah->muhaffizh?->nama_lengkap ?? 'Belum ditetapkan',
            ] : null,
            'mode' => $mode,
            'kkm' => $kkm,
            'pengaturanCalc' => [
                'tahsin_mode_hitung' => $pengaturan->tahsin_mode_hitung,
                'tahsin_bobot_acak' => (int) $pengaturan->tahsin_bobot_acak,
                'tahsin_bobot_talaqqi' => (int) $pengaturan->tahsin_bobot_talaqqi,
                'tahsin_bobot_lainnya' => (int) $pengaturan->tahsin_bobot_lainnya,
                'tahfizh_bobot_tasmi' => (int) $pengaturan->tahfizh_bobot_tasmi,
                'tahfizh_bobot_munaqosyah' => (int) $pengaturan->tahfizh_bobot_munaqosyah,
                'pembulatan_nilai' => $pengaturan->pembulatan_nilai,
            ],
            'rows' => $rows->values(),
            'stats' => $stats,
            'asatidzOptions' => $asatidzOptions,
            'filters' => [
                'q' => $searchFilter,
            ],
            'canEdit' => $canEditHalaqah,
            'canImportExcel' => $canImportExcel,
            'isMonitorOnly' => $isMonitorOnly,
            'periodeAktif' => $period['activeSemester'] ? [
                'tahun_ajaran' => $period['activeSemester']->tahunAjaran?->nama ?? '-',
                'semester' => $period['activeSemester']->nama,
            ] : null,
        ]);
    }

    public function saveTahsin(Request $request, TahfidzHalaqah $halaqah): RedirectResponse
    {
        $halaqah->loadMissing('mustawa');
        $this->authorizeDirectGrader($request->user(), $halaqah);

        if (! $halaqah->mustawa?->isTahsin()) {
            throw ValidationException::withMessages([
                'halaqah_id' => 'Penilaian Tahsin hanya berlaku untuk halaqah Mustawa 1 (Tahsin).',
            ]);
        }

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.santri_id' => ['required', 'integer', 'exists:santris,id'],
            'entries.*.nilai_bacaan_halaman_acak' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.nilai_halaman_talaqqi' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.nilai_lainnya' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.catatan' => ['nullable', 'string', 'max:1000'],
            'entries.*.rekomendasi_kenaikan_mustawa' => ['nullable', 'boolean'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Penyimpanan nilai Tahsin');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci, nilai Tahsin tidak dapat disimpan.');
        }

        $this->workspace->validateHalaqahSemesterMatch($halaqah, $semester);
        $pengaturan = $this->workspace->resolvePengaturan();
        $kkm = $this->calculator->resolveKkm($halaqah->mustawa, $pengaturan);

        $savedCount = 0;
        $skippedLocked = 0;

        DB::transaction(function () use ($halaqah, $semester, $validated, $request, $pengaturan, $kkm, &$savedCount, &$skippedLocked): void {
            $roster = $this->workspace->ensureHalaqahRosterWithRaports($halaqah, $semester, $request->user()->id);
            $raportBySantri = $roster->mapWithKeys(fn (array $item) => [$item['santri']->id => $item['raport']]);

            foreach ($validated['entries'] as $entry) {
                /** @var ?TahfidzRaport $raport */
                $raport = $raportBySantri->get((int) $entry['santri_id']);
                if (! $raport) {
                    continue;
                }
                if ($this->workspace->isRaportLocked($raport)) {
                    $skippedLocked++;

                    continue;
                }

                $acak = $this->toNullableFloat($entry['nilai_bacaan_halaman_acak'] ?? null);
                $talaqqi = $this->toNullableFloat($entry['nilai_halaman_talaqqi'] ?? null);
                $lainnya = $this->toNullableFloat($entry['nilai_lainnya'] ?? null);
                $catatan = trim((string) ($entry['catatan'] ?? '')) ?: null;

                $nilaiRata = $this->calculator->calculateTahsinNilai($acak, $talaqqi, $lainnya, $pengaturan);

                TahfidzRaportTahsin::query()->updateOrCreate(
                    ['tahfidz_raport_id' => $raport->id],
                    [
                        'nilai_bacaan_halaman_acak' => $acak,
                        'nilai_halaman_talaqqi' => $talaqqi,
                        'nilai_lainnya' => $lainnya,
                        'catatan' => $catatan,
                        'nilai_rata_rata' => $nilaiRata,
                        'updated_by' => $request->user()->id,
                    ]
                );

                $rekomendasi = array_key_exists('rekomendasi_kenaikan_mustawa', $entry) && $entry['rekomendasi_kenaikan_mustawa'] !== null
                    ? (bool) $entry['rekomendasi_kenaikan_mustawa']
                    : ($nilaiRata !== null ? $nilaiRata >= $kkm : null);

                $raport->update([
                    'rekomendasi_kenaikan_mustawa' => $rekomendasi,
                    'catatan_muhaffizh' => $catatan,
                ]);

                $this->calculator->recalculateRaport($raport, $pengaturan, $request->user()->id);
                $savedCount++;
            }
        });

        if ($savedCount === 0 && $skippedLocked > 0) {
            return back()->with('error', 'Seluruh raport santri pada halaqah ini sudah difinalisasi/diterbitkan.');
        }

        return back()->with('success', "Nilai Tahsin {$halaqah->nama_halaqah} berhasil disimpan ({$savedCount} santri).");
    }

    public function saveTahfizh(Request $request, TahfidzHalaqah $halaqah): RedirectResponse
    {
        $halaqah->loadMissing('mustawa');
        $this->authorizeDirectGrader($request->user(), $halaqah);

        if ($halaqah->mustawa?->isTahsin()) {
            throw ValidationException::withMessages([
                'halaqah_id' => 'Halaqah ini bertipe Tahsin (Mustawa 1). Gunakan simpan penilaian Tahsin.',
            ]);
        }

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.santri_id' => ['required', 'integer', 'exists:santris,id'],
            'entries.*.total_juz_akhir' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'entries.*.rincian_hafalan_snapshot' => ['nullable', 'string', 'max:1000'],
            'entries.*.catatan_muhaffizh' => ['nullable', 'string', 'max:1000'],
            'entries.*.rekomendasi_kenaikan_mustawa' => ['nullable', 'boolean'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Penyimpanan rekap penilaian Tahfizh');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci, rekap penilaian Tahfizh tidak dapat disimpan.');
        }

        $this->workspace->validateHalaqahSemesterMatch($halaqah, $semester);
        $pengaturan = $this->workspace->resolvePengaturan();

        $savedCount = 0;
        $skippedLocked = 0;

        DB::transaction(function () use ($halaqah, $semester, $validated, $request, $pengaturan, &$savedCount, &$skippedLocked): void {
            $roster = $this->workspace->ensureHalaqahRosterWithRaports($halaqah, $semester, $request->user()->id);
            $raportBySantri = $roster->mapWithKeys(fn (array $item) => [$item['santri']->id => $item['raport']]);

            foreach ($validated['entries'] as $entry) {
                /** @var ?TahfidzRaport $raport */
                $raport = $raportBySantri->get((int) $entry['santri_id']);
                if (! $raport) {
                    continue;
                }
                if ($this->workspace->isRaportLocked($raport)) {
                    $skippedLocked++;

                    continue;
                }

                $totalJuzRaw = $this->toNullableFloat($entry['total_juz_akhir'] ?? null);
                $totalJuzAkhir = $totalJuzRaw !== null ? round($totalJuzRaw, 1) : null;
                $rincian = trim((string) ($entry['rincian_hafalan_snapshot'] ?? '')) ?: null;
                $catatan = trim((string) ($entry['catatan_muhaffizh'] ?? '')) ?: null;

                $raport->update([
                    'total_juz_akhir' => $totalJuzAkhir,
                    'rincian_hafalan_snapshot' => $rincian,
                    'catatan_muhaffizh' => $catatan,
                    'rekomendasi_kenaikan_mustawa' => array_key_exists('rekomendasi_kenaikan_mustawa', $entry)
                        ? ($entry['rekomendasi_kenaikan_mustawa'] === null ? null : (bool) $entry['rekomendasi_kenaikan_mustawa'])
                        : $raport->rekomendasi_kenaikan_mustawa,
                    'updated_by' => $request->user()->id,
                ]);

                if ($semester->is_active && ($totalJuzAkhir !== null || array_key_exists('rincian_hafalan_snapshot', $entry))) {
                    $profil = TahfidzProfil::query()->firstOrNew(['santri_id' => $raport->santri_id]);
                    if ($totalJuzAkhir !== null) {
                        $profil->total_hafalan_juz = min(30.0, max(0.0, $totalJuzAkhir));
                        $profil->is_khatam = $totalJuzAkhir >= 30.0;
                    }
                    if (array_key_exists('rincian_hafalan_snapshot', $entry)) {
                        $profil->rincian_hafalan = $rincian;
                    }
                    $profil->updated_by = $request->user()->id;
                    $profil->save();
                }

                $this->calculator->recalculateRaport($raport, $pengaturan, $request->user()->id);
                $savedCount++;
            }
        });

        if ($savedCount === 0 && $skippedLocked > 0) {
            return back()->with('error', 'Seluruh raport santri pada halaqah ini sudah difinalisasi/diterbitkan.');
        }

        return back()->with('success', "Rekap penilaian Tahfizh {$halaqah->nama_halaqah} berhasil disimpan ({$savedCount} santri).");
    }

    public function storeJuz(Request $request, TahfidzHalaqah $halaqah): RedirectResponse
    {
        $halaqah->loadMissing('mustawa');
        $this->authorizeDirectGrader($request->user(), $halaqah);

        if ($halaqah->mustawa?->isTahsin()) {
            throw ValidationException::withMessages([
                'halaqah_id' => 'Ujian kenaikan juz hanya berlaku untuk Mustawa 2–6 (Tahfizh).',
            ]);
        }

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'santri_id' => ['required', 'integer', 'exists:santris,id'],
            'juz_ke' => ['required', 'integer', 'min:1', 'max:30'],
            'nilai_tasmi' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai_munaqosyah' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'penguji_id' => ['nullable', 'integer', 'exists:users,id'],
            'tanggal_ujian' => ['nullable', 'date'],
            'is_remedial' => ['boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pencatatan nilai ujian juz');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci, nilai ujian juz tidak dapat ditambahkan.');
        }

        $this->workspace->validateHalaqahSemesterMatch($halaqah, $semester);

        $isMember = TahfidzHalaqahSantri::query()
            ->where('halaqah_id', $halaqah->id)
            ->where('santri_id', $validated['santri_id'])
            ->where('is_active', true)
            ->exists();

        if (! $isMember) {
            throw ValidationException::withMessages([
                'santri_id' => 'Santri tidak terdaftar aktif pada halaqah ini.',
            ]);
        }

        $this->workspace->ensureRaportEditable($semester->id, (int) $validated['santri_id'], 'ujian kenaikan juz');
        $pengaturan = $this->workspace->resolvePengaturan();

        DB::transaction(function () use ($halaqah, $semester, $validated, $request, $pengaturan): void {
            $roster = $this->workspace->ensureHalaqahRosterWithRaports($halaqah, $semester, $request->user()->id);
            $rosterItem = $roster->firstWhere('santri.id', (int) $validated['santri_id']);
            if (! $rosterItem) {
                throw ValidationException::withMessages([
                    'santri_id' => 'Santri tidak terdaftar aktif pada halaqah ini.',
                ]);
            }
            /** @var TahfidzRaport $raport */
            $raport = $rosterItem['raport'];

            $exists = TahfidzRaportJuz::query()
                ->where('tahfidz_raport_id', $raport->id)
                ->where('juz_ke', (int) $validated['juz_ke'])
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'juz_ke' => "Juz {$validated['juz_ke']} sudah tercatat pada raport santri ini di semester berjalan.",
                ]);
            }

            $pengujiId = ! empty($validated['penguji_id']) ? (int) $validated['penguji_id'] : null;
            $pengujiNama = $pengujiId ? User::query()->find($pengujiId)?->nama_lengkap : null;

            $tasmi = $this->toNullableFloat($validated['nilai_tasmi'] ?? null);
            $munaqosyah = $this->toNullableFloat($validated['nilai_munaqosyah'] ?? null);
            $nextUrutan = ((int) TahfidzRaportJuz::query()->where('tahfidz_raport_id', $raport->id)->max('urutan')) + 1;

            TahfidzRaportJuz::query()->create([
                'tahfidz_raport_id' => $raport->id,
                'juz_ke' => (int) $validated['juz_ke'],
                'urutan' => $nextUrutan,
                'nilai_tasmi' => $tasmi,
                'nilai_munaqosyah' => $munaqosyah,
                'nilai_akhir_juz' => $this->calculator->calculateJuzNilaiAkhir($tasmi, $munaqosyah, $pengaturan),
                'penguji_id' => $pengujiId,
                'penguji_nama_snapshot' => $pengujiNama,
                'tanggal_ujian' => $validated['tanggal_ujian'] ?? null,
                'is_remedial' => (bool) ($validated['is_remedial'] ?? false),
                'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
                'updated_by' => $request->user()->id,
            ]);

            $this->calculator->recalculateRaport($raport, $pengaturan, $request->user()->id);
        });

        return back()->with('success', "Nilai ujian Juz {$validated['juz_ke']} berhasil ditambahkan.");
    }

    public function updateJuz(Request $request, TahfidzRaportJuz $raportJuz): RedirectResponse
    {
        $raport = $raportJuz->raport()->with(['semester', 'halaqah'])->firstOrFail();
        $this->workspace->resolveActiveSemesterOrFail($raport->semester_id, 'Pembaruan nilai ujian juz');
        if ($raport->semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci, nilai ujian juz tidak dapat diubah.');
        }

        if ($raport->halaqah) {
            $this->authorizeDirectGrader($request->user(), $raport->halaqah);
        } else {
            abort(403, 'Anda tidak memiliki akses mengubah nilai ujian juz ini.');
        }

        $this->workspace->ensureRaportEditable($raport->semester_id, $raport->santri_id, 'ujian kenaikan juz');

        $validated = $request->validate([
            'juz_ke' => [
                'required',
                'integer',
                'min:1',
                'max:30',
                Rule::unique('tahfidz_raport_juzs', 'juz_ke')
                    ->where(fn ($q) => $q->where('tahfidz_raport_id', $raport->id))
                    ->ignore($raportJuz->id),
            ],
            'nilai_tasmi' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai_munaqosyah' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'penguji_id' => ['nullable', 'integer', 'exists:users,id'],
            'tanggal_ujian' => ['nullable', 'date'],
            'is_remedial' => ['boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'juz_ke.unique' => 'Juz tersebut sudah tercatat pada raport santri ini di semester berjalan.',
        ]);

        $pengaturan = $this->workspace->resolvePengaturan();

        DB::transaction(function () use ($raport, $raportJuz, $validated, $request, $pengaturan): void {
            $pengujiId = ! empty($validated['penguji_id']) ? (int) $validated['penguji_id'] : null;
            $pengujiNama = $pengujiId ? User::query()->find($pengujiId)?->nama_lengkap : null;
            $tasmi = $this->toNullableFloat($validated['nilai_tasmi'] ?? null);
            $munaqosyah = $this->toNullableFloat($validated['nilai_munaqosyah'] ?? null);

            $raportJuz->update([
                'juz_ke' => (int) $validated['juz_ke'],
                'nilai_tasmi' => $tasmi,
                'nilai_munaqosyah' => $munaqosyah,
                'nilai_akhir_juz' => $this->calculator->calculateJuzNilaiAkhir($tasmi, $munaqosyah, $pengaturan),
                'penguji_id' => $pengujiId,
                'penguji_nama_snapshot' => $pengujiNama,
                'tanggal_ujian' => $validated['tanggal_ujian'] ?? null,
                'is_remedial' => (bool) ($validated['is_remedial'] ?? false),
                'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
                'updated_by' => $request->user()->id,
            ]);

            $this->calculator->recalculateRaport($raport, $pengaturan, $request->user()->id);
        });

        return back()->with('success', "Nilai ujian Juz {$validated['juz_ke']} berhasil diperbarui.");
    }

    public function destroyJuz(Request $request, TahfidzRaportJuz $raportJuz): RedirectResponse
    {
        $raport = $raportJuz->raport()->with(['semester', 'halaqah'])->firstOrFail();
        $this->workspace->resolveActiveSemesterOrFail($raport->semester_id, 'Penghapusan nilai ujian juz');
        if ($raport->semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci, nilai ujian juz tidak dapat dihapus.');
        }

        if ($raport->halaqah) {
            $this->authorizeDirectGrader($request->user(), $raport->halaqah);
        } else {
            abort(403, 'Anda tidak memiliki akses menghapus nilai ujian juz ini.');
        }

        $this->workspace->ensureRaportEditable($raport->semester_id, $raport->santri_id, 'ujian kenaikan juz');
        $pengaturan = $this->workspace->resolvePengaturan();

        DB::transaction(function () use ($raport, $raportJuz, $request, $pengaturan): void {
            $raportJuz->delete();
            $this->calculator->recalculateRaport($raport, $pengaturan, $request->user()->id);
        });

        return back()->with('success', 'Data ujian kenaikan juz berhasil dihapus.');
    }

    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $this->authorizeImportOperator($request->user());

        $pengaturan = $this->workspace->resolvePengaturan();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'] ?? abort(422, 'Semester aktif tidak ditemukan.');

        $halaqahOptions = $this->workspace->resolveAccessibleHalaqahs($request->user(), $semester);
        $requestedHalaqahId = $request->integer('halaqah_id');
        $targetHalaqahs = $requestedHalaqahId
            ? $halaqahOptions->where('id', $requestedHalaqahId)->values()
            : $halaqahOptions;

        $mode = (string) $request->query('mode', '');
        if (! in_array($mode, ['tahsin', 'tahfizh'], true)) {
            $firstHq = $targetHalaqahs->first();
            $mode = $firstHq?->mustawa?->isTahsin() ? 'tahsin' : 'tahfizh';
        }

        $filePath = $this->importService->generateTemplateXlsx(
            $targetHalaqahs,
            $semester,
            $mode,
            $pengaturan,
        );

        return response()
            ->download($filePath, "template_penilaian_{$mode}.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function previewImport(Request $request): JsonResponse
    {
        $this->authorizeImportOperator($request->user());

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'mode' => ['required', Rule::in(['tahsin', 'tahfizh'])],
            'halaqah_id' => ['nullable', 'integer', 'exists:tahfidz_halaqahs,id'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pratinjau impor penilaian Tahfidz');
        $targetHalaqah = ! empty($validated['halaqah_id'])
            ? TahfidzHalaqah::query()->with('mustawa')->find($validated['halaqah_id'])
            : null;
        $pengaturan = $this->workspace->resolvePengaturan();

        if ($targetHalaqah) {
            $this->workspace->validateHalaqahSemesterMatch($targetHalaqah, $semester);
        }

        $preview = $this->importService->preview(
            $validated['file'],
            $semester,
            $validated['mode'],
            $targetHalaqah,
            $pengaturan,
        );

        return response()->json([
            'status' => true,
            'data' => $preview,
        ]);
    }

    public function commitImport(Request $request): RedirectResponse
    {
        $this->authorizeImportOperator($request->user());

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'mode' => ['required', Rule::in(['tahsin', 'tahfizh'])],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.is_valid' => ['required', 'boolean'],
            'rows.*.santri_id' => ['nullable', 'integer', 'exists:santris,id'],
            'rows.*.nilai_bacaan_halaman_acak' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rows.*.nilai_halaman_talaqqi' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rows.*.nilai_lainnya' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rows.*.juz_ke' => ['nullable', 'integer', 'min:1', 'max:30'],
            'rows.*.nilai_tasmi' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rows.*.nilai_munaqosyah' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rows.*.penguji_id' => ['nullable', 'integer', 'exists:users,id'],
            'rows.*.penguji_nama' => ['nullable', 'string', 'max:150'],
            'rows.*.tanggal_ujian' => ['nullable', 'date'],
            'rows.*.is_remedial' => ['nullable', 'boolean'],
            'rows.*.total_juz_akhir' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'rows.*.rincian_hafalan_snapshot' => ['nullable', 'string', 'max:1000'],
            'rows.*.rekomendasi_kenaikan_mustawa' => ['nullable', 'boolean'],
            'rows.*.catatan_muhaffizh' => ['nullable', 'string', 'max:1000'],
            'rows.*.catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Impor penilaian Tahfidz');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci, impor penilaian dibatalkan.');
        }

        $pengaturan = $this->workspace->resolvePengaturan();
        $imported = $this->importService->commit(
            $validated['rows'],
            $semester,
            $validated['mode'],
            $request->user()->id,
            $pengaturan,
        );

        return back()->with('success', "Berhasil mengimpor {$imported} baris penilaian {$validated['mode']}.");
    }

    private function canEditPenilaianDirect(User $user, TahfidzHalaqah $halaqah): bool
    {
        return (int) $halaqah->muhaffizh_id === (int) $user->id;
    }

    private function authorizeDirectGrader(User $user, TahfidzHalaqah $halaqah): void
    {
        if ((int) $halaqah->muhaffizh_id !== (int) $user->id) {
            if ($user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz'])) {
                abort(403, 'Penilaian langsung hanya dapat diisi oleh Pengampu Tahfidz. Admin dan PJ Tahfidz hanya dapat melihat atau mengimpor data dari Excel.');
            }

            abort(403, "Anda bukan pembimbing halaqah {$halaqah->nama_halaqah}.");
        }
    }

    private function canImportPenilaian(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'pj_tahfidz']);
    }

    private function authorizeImportOperator(User $user): void
    {
        if (! $this->canImportPenilaian($user)) {
            abort(403, 'Hanya Admin atau PJ Tahfidz yang dapat mengimpor data penilaian dari Excel.');
        }
    }

    private function toNullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 2);
    }
}
