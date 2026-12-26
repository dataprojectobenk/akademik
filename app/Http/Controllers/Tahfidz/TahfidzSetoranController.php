<?php

namespace App\Http\Controllers\Tahfidz;

use App\Enums\Tahfidz\JenisSetoranTahfidz;
use App\Enums\Tahfidz\PredikatKehadiranHalaqah;
use App\Enums\Tahfidz\PredikatSetoran;
use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportKehadiran;
use App\Models\TahfidzSetoran;
use App\Services\Tahfidz\TahfidzWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TahfidzSetoranController extends Controller
{
    public function __construct(
        private readonly TahfidzWorkspaceService $workspace,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $pengaturan = $this->workspace->resolvePengaturan();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $halaqahOptions = $this->workspace->resolveAccessibleHalaqahs($user, $semester);
        $requestedHalaqahId = $request->integer('halaqah_id');
        $activeHalaqah = $requestedHalaqahId
            ? ($halaqahOptions->firstWhere('id', $requestedHalaqahId) ?? $halaqahOptions->first())
            : $halaqahOptions->first();

        $jenisFilter = (string) $request->query('jenis_setoran', 'all');
        $tanggalFilter = trim((string) $request->query('tanggal', ''));
        $searchFilter = trim((string) $request->query('q', ''));

        $canEditHalaqah = $semester !== null
            && $activeHalaqah !== null
            && ! $semester->is_locked
            && $this->workspace->canEditHalaqah($user, $activeHalaqah);

        $setorans = null;
        $rekapSantris = collect();
        $bulanHeaders = [];
        $kehadiranRows = collect();
        $stats = [
            'total_setoran' => 0,
            'total_ziyadah' => 0,
            'total_dauriyyah' => 0,
            'total_itqoniyyah' => 0,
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

            // Agregat per jenis setoran untuk KPI halaqah semester ini
            $aggByJenis = TahfidzSetoran::query()
                ->where('semester_id', $semester->id)
                ->whereIn('santri_id', $santriIds === [] ? [0] : $santriIds)
                ->selectRaw('jenis_setoran, COALESCE(SUM(jumlah_halaman), 0) as total_hal, COUNT(*) as total_cnt')
                ->groupBy('jenis_setoran')
                ->get()
                ->keyBy(fn ($r) => $r->jenis_setoran instanceof \BackedEnum ? $r->jenis_setoran->value : (string) $r->jenis_setoran);

            $stats = [
                'total_setoran' => (int) $aggByJenis->sum('total_cnt'),
                'total_ziyadah' => (int) ($aggByJenis->get('ziyadah')?->total_hal ?? 0),
                'total_dauriyyah' => (int) ($aggByJenis->get('dauriyyah')?->total_hal ?? 0),
                'total_itqoniyyah' => (int) ($aggByJenis->get('itqoniyyah')?->total_hal ?? 0),
            ];

            // Agregat per santri untuk Tab Rekap Mutaba'ah
            $aggBySantri = TahfidzSetoran::query()
                ->where('semester_id', $semester->id)
                ->whereIn('santri_id', $santriIds === [] ? [0] : $santriIds)
                ->selectRaw('santri_id, jenis_setoran, COALESCE(SUM(jumlah_halaman), 0) as total_hal, COUNT(*) as frekuensi')
                ->groupBy('santri_id', 'jenis_setoran')
                ->get()
                ->groupBy('santri_id');

            $raportsBySantri = TahfidzRaport::query()
                ->with('kehadirans')
                ->where('semester_id', $semester->id)
                ->whereIn('santri_id', $santriIds === [] ? [0] : $santriIds)
                ->get()
                ->keyBy('santri_id');

            $bulanHeaders = $this->workspace->resolveKehadiranMonths($semester, $pengaturan);

            foreach ($members as $idx => $hs) {
                $s = $hs->santri;
                $kelasLabel = $s->kelasSantris->first()?->kelas?->nama_kelas
                    ?? ($s->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-');

                $santriAgg = $aggBySantri->get($s->id, collect())
                    ->keyBy(fn ($r) => $r->jenis_setoran instanceof \BackedEnum ? $r->jenis_setoran->value : (string) $r->jenis_setoran);

                $rekapSantris->push([
                    'no' => $idx + 1,
                    'santri_id' => $s->id,
                    'nis' => $s->nis,
                    'nama_lengkap' => $s->nama_lengkap,
                    'kelas_label' => $kelasLabel,
                    'total_ziyadah' => (int) ($santriAgg->get('ziyadah')?->total_hal ?? 0),
                    'total_dauriyyah' => (int) ($santriAgg->get('dauriyyah')?->total_hal ?? 0),
                    'total_itqoniyyah' => (int) ($santriAgg->get('itqoniyyah')?->total_hal ?? 0),
                    'frekuensi_setoran' => (int) $santriAgg->sum('frekuensi'),
                    'juz_saat_ini' => $s->tahfidzProfil?->juz_saat_ini,
                    'halaman_saat_ini' => $s->tahfidzProfil?->halaman_saat_ini,
                    'total_hafalan_juz' => (float) ($s->tahfidzProfil?->total_hafalan_juz ?? 0),
                ]);

                $raport = $raportsBySantri->get($s->id);
                $kehadiranMap = [];
                $kehadiranMetaMap = [];
                if ($raport) {
                    foreach ($raport->kehadirans as $kh) {
                        $khKey = "{$kh->tahun}-{$kh->bulan}";
                        $kehadiranMap[$khKey] = $kh->predikat?->value ?? '';
                        if ($kh->total_sesi !== null) {
                            $kehadiranMetaMap[$khKey] = [
                                'total_sesi' => (int) $kh->total_sesi,
                                'hadir' => (int) ($kh->jumlah_hadir ?? 0),
                                'sakit' => (int) ($kh->jumlah_sakit ?? 0),
                                'izin' => (int) ($kh->jumlah_izin ?? 0),
                                'alpa' => (int) ($kh->jumlah_alpa ?? 0),
                                'terlambat' => (int) ($kh->jumlah_terlambat ?? 0),
                                'sumber_data' => $kh->sumber_data ?? 'manual',
                            ];
                        }
                    }
                }

                $values = [];
                $meta = [];
                foreach ($bulanHeaders as $bh) {
                    $key = "{$bh['tahun']}-{$bh['bulan']}";
                    $values[$key] = $kehadiranMap[$key] ?? '';
                    $meta[$key] = $kehadiranMetaMap[$key] ?? null;
                }

                $kehadiranRows->push([
                    'no' => $idx + 1,
                    'santri_id' => $s->id,
                    'nis' => $s->nis,
                    'nama_lengkap' => $s->nama_lengkap,
                    'kelas_label' => $kelasLabel,
                    'is_raport_locked' => $this->workspace->isRaportLocked($raport),
                    'values' => $values,
                    'meta' => $meta,
                ]);
            }

            // Query log setoran harian terfilter
            $setoranQuery = TahfidzSetoran::query()
                ->with(['santri:id,nis,nama_lengkap', 'muhaffizh:id,nama_lengkap', 'halaqah:id,muhaffizh_id'])
                ->where('semester_id', $semester->id)
                ->whereIn('santri_id', $santriIds === [] ? [0] : $santriIds)
                ->orderByDesc('tanggal_setor')
                ->orderByDesc('id');

            if (in_array($jenisFilter, ['ziyadah', 'dauriyyah', 'itqoniyyah'], true)) {
                $setoranQuery->where('jenis_setoran', $jenisFilter);
            }

            if ($tanggalFilter !== '') {
                $setoranQuery->whereDate('tanggal_setor', $tanggalFilter);
            }

            if ($searchFilter !== '') {
                $setoranQuery->whereHas('santri', function ($sq) use ($searchFilter): void {
                    $sq->where('nama_lengkap', 'like', "%{$searchFilter}%")
                        ->orWhere('nis', 'like', "%{$searchFilter}%");
                });
            }

            $setorans = $setoranQuery->paginate(20)->withQueryString()->through(function (TahfidzSetoran $row) use ($user, $canEditHalaqah, $raportsBySantri) {
                $rowRaport = $raportsBySantri->get($row->santri_id);
                $canEditSourceHalaqah = $row->halaqah
                    ? $this->workspace->canEditHalaqah($user, $row->halaqah)
                    : $user->isSuperAdmin();

                return [
                    'id' => $row->id,
                    'santri_id' => $row->santri_id,
                    'santri_nis' => $row->santri?->nis ?? '-',
                    'santri_nama' => $row->santri?->nama_lengkap ?? '-',
                    'muhaffizh_nama' => $row->muhaffizh?->nama_lengkap ?? '-',
                    'tanggal_setor' => $row->tanggal_setor?->format('Y-m-d'),
                    'jenis_setoran' => $row->jenis_setoran?->value,
                    'jenis_label' => $row->jenis_setoran?->label(),
                    'juz_mulai' => $row->juz_mulai,
                    'juz_sampai' => $row->juz_sampai,
                    'juz' => $row->juz,
                    'halaman_mulai' => $row->halaman_mulai,
                    'halaman_sampai' => $row->halaman_sampai,
                    'no_halaman' => $row->no_halaman,
                    'jumlah_halaman' => (int) $row->jumlah_halaman,
                    'predikat' => $row->predikat?->value,
                    'catatan_kendala' => $row->catatan_kendala,
                    'can_edit_row' => $canEditHalaqah && $canEditSourceHalaqah && ! $this->workspace->isRaportLocked($rowRaport),
                ];
            });
        }

        return Inertia::render('Tahfidz/Setoran/Index', [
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
                'gender_label' => $h->genderLabel(),
                'muhaffizh_nama' => $h->muhaffizh?->nama_lengkap ?? 'Belum ditetapkan',
                'anggota_count' => (int) $h->halaqah_santris_count,
            ])->values(),
            'activeHalaqah' => $activeHalaqah ? [
                'id' => $activeHalaqah->id,
                'nama_halaqah' => $activeHalaqah->nama_halaqah,
                'mustawa_nama' => $activeHalaqah->mustawa?->nama ?? '-',
                'mustawa_romawi' => $activeHalaqah->mustawa?->angka_romawi ?? '-',
                'gender_label' => $activeHalaqah->genderLabel(),
                'muhaffizh_nama' => $activeHalaqah->muhaffizh?->nama_lengkap ?? 'Belum ditetapkan',
            ] : null,
            'setorans' => $setorans,
            'rekapSantris' => $rekapSantris->values(),
            'bulanHeaders' => $bulanHeaders,
            'kehadiranRows' => $kehadiranRows->values(),
            'stats' => $stats,
            'filters' => [
                'jenis_setoran' => $jenisFilter,
                'tanggal' => $tanggalFilter,
                'q' => $searchFilter,
            ],
            'initialTab' => in_array((string) $request->query('tab', 'log'), ['log', 'rekap', 'kehadiran'], true)
                ? (string) $request->query('tab', 'log')
                : 'log',
            'canImportExcel' => $user->hasAnyRole(['super_admin', 'pj_tahfidz'])
                || (! $user->hasRole('mudir') && $user->hasPermission('tahfidz.halaqah.manage')),
            'isPengampu' => $user->hasAnyRole(['musyrif', 'ustadz', 'pengampu_tahfidz'])
                || $user->tahfidzHalaqahs()->where('is_active', true)->exists(),
            'canEdit' => $canEditHalaqah,
            'periodeAktif' => $period['activeSemester'] ? [
                'tahun_ajaran' => $period['activeSemester']->tahunAjaran?->nama ?? '-',
                'semester' => $period['activeSemester']->nama,
            ] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSetoran($request, requireContext: true);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pencatatan setoran harian');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci, setoran baru tidak dapat ditambahkan.');
        }

        $halaqah = TahfidzHalaqah::query()->findOrFail($validated['halaqah_id']);
        $this->workspace->authorizeHalaqahEditor($request->user(), $halaqah);
        $this->workspace->validateHalaqahSemesterMatch($halaqah, $semester);

        $isMember = TahfidzHalaqahSantri::query()
            ->where('halaqah_id', $halaqah->id)
            ->where('santri_id', $validated['santri_id'])
            ->where('is_active', true)
            ->exists();

        if (! $isMember) {
            return back()->withErrors([
                'santri_id' => 'Santri tidak terdaftar aktif pada halaqah ini.',
            ]);
        }

        $this->workspace->ensureRaportEditable($semester->id, (int) $validated['santri_id'], 'setoran harian');

        $payload = $this->normalizeSetoranPayload($validated);

        DB::transaction(function () use ($semester, $halaqah, $validated, $payload, $request): void {
            TahfidzSetoran::query()->create([
                ...$payload,
                'semester_id' => $semester->id,
                'halaqah_id' => $halaqah->id,
                'santri_id' => $validated['santri_id'],
                'muhaffizh_id' => $halaqah->muhaffizh_id ?? $request->user()->id,
                'input_by' => $request->user()->id,
            ]);

            $this->workspace->syncSetoranAggregates($semester->id, (int) $validated['santri_id'], $request->user()->id);
        });

        return back()->with('success', 'Setoran harian berhasil dicatat.');
    }

    public function update(Request $request, TahfidzSetoran $setoran): RedirectResponse
    {
        $semester = $setoran->semester;
        $this->workspace->resolveActiveSemesterOrFail($setoran->semester_id, 'Pembaruan setoran harian');
        if ($semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci, setoran tidak dapat diubah.');
        }

        if ($setoran->halaqah) {
            $this->workspace->authorizeHalaqahEditor($request->user(), $setoran->halaqah);
        } elseif (! $request->user()->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki akses mengubah setoran ini.');
        }

        $this->workspace->ensureRaportEditable($setoran->semester_id, $setoran->santri_id, 'setoran harian');

        $validated = $this->validateSetoran($request, requireContext: false);
        $payload = $this->normalizeSetoranPayload($validated);

        DB::transaction(function () use ($setoran, $payload, $request): void {
            $setoran->update([
                ...$payload,
                'input_by' => $request->user()->id,
            ]);

            $this->workspace->syncSetoranAggregates($setoran->semester_id, $setoran->santri_id, $request->user()->id);
        });

        return back()->with('success', 'Setoran harian berhasil diperbarui.');
    }

    public function destroy(Request $request, TahfidzSetoran $setoran): RedirectResponse
    {
        $semester = $setoran->semester;
        $this->workspace->resolveActiveSemesterOrFail($setoran->semester_id, 'Penghapusan setoran harian');
        if ($semester?->is_locked) {
            return back()->with('error', 'Semester telah dikunci, setoran tidak dapat dihapus.');
        }

        if ($setoran->halaqah) {
            $this->workspace->authorizeHalaqahEditor($request->user(), $setoran->halaqah);
        } elseif (! $request->user()->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki akses menghapus setoran ini.');
        }

        $this->workspace->ensureRaportEditable($setoran->semester_id, $setoran->santri_id, 'setoran harian');

        DB::transaction(function () use ($setoran, $request): void {
            $semesterId = $setoran->semester_id;
            $santriId = $setoran->santri_id;
            $setoran->delete();

            $this->workspace->syncSetoranAggregates($semesterId, $santriId, $request->user()->id);
        });

        return back()->with('success', 'Data setoran berhasil dihapus.');
    }

    public function saveKehadiran(Request $request, TahfidzHalaqah $halaqah): RedirectResponse
    {
        $this->workspace->authorizeHalaqahEditor($request->user(), $halaqah);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.santri_id' => ['required', 'integer', 'exists:santris,id'],
            'entries.*.bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'entries.*.tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'entries.*.predikat' => ['nullable', Rule::enum(PredikatKehadiranHalaqah::class)],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Penyimpanan kehadiran halaqah');
        if ($semester->is_locked) {
            return back()->with('error', 'Semester telah dikunci, kehadiran halaqah tidak dapat diubah.');
        }

        $this->workspace->validateHalaqahSemesterMatch($halaqah, $semester);

        $savedCount = 0;
        $skippedLocked = 0;

        DB::transaction(function () use ($halaqah, $semester, $validated, $request, &$savedCount, &$skippedLocked): void {
            $roster = $this->workspace->ensureHalaqahRosterWithRaports($halaqah, $semester, $request->user()->id);
            $raportBySantri = $roster->mapWithKeys(fn (array $item) => [$item['santri']->id => $item['raport']]);
            $raportIds = $raportBySantri->pluck('id')->all();

            $existingMap = TahfidzRaportKehadiran::query()
                ->whereIn('tahfidz_raport_id', $raportIds === [] ? [0] : $raportIds)
                ->get()
                ->keyBy(fn (TahfidzRaportKehadiran $kh) => "{$kh->tahfidz_raport_id}-{$kh->tahun}-{$kh->bulan}");

            foreach ($validated['entries'] as $entry) {
                $raport = $raportBySantri->get((int) $entry['santri_id']);
                if (! $raport) {
                    continue;
                }
                if ($this->workspace->isRaportLocked($raport)) {
                    $skippedLocked++;

                    continue;
                }

                $tahun = (int) $entry['tahun'];
                $bulan = (int) $entry['bulan'];
                $predikat = ($entry['predikat'] ?? '') !== '' ? $entry['predikat'] : null;
                $existing = $existingMap->get("{$raport->id}-{$tahun}-{$bulan}");
                $existingPredikat = $existing?->predikat?->value;

                if ($existing && $existingPredikat === $predikat) {
                    continue;
                }

                $payload = [
                    'predikat' => $predikat,
                    'updated_by' => $request->user()->id,
                ];
                if (! $existing || $existing->total_sesi === null) {
                    $payload['sumber_data'] = 'manual';
                }

                TahfidzRaportKehadiran::query()->updateOrCreate(
                    [
                        'tahfidz_raport_id' => $raport->id,
                        'tahun' => $tahun,
                        'bulan' => $bulan,
                    ],
                    $payload
                );
                $savedCount++;
            }
        });

        if ($savedCount === 0 && $skippedLocked > 0) {
            return back()->with('error', 'Raport tahfidz seluruh santri terpilih sudah difinalisasi/diterbitkan sehingga kehadiran tidak dapat diubah.');
        }

        return back()->with('success', "Kehadiran halaqah {$halaqah->nama_halaqah} berhasil disimpan.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSetoran(Request $request, bool $requireContext): array
    {
        $rules = [
            'tanggal_setor' => ['required', 'date'],
            'jenis_setoran' => ['required', Rule::enum(JenisSetoranTahfidz::class)],
            'juz_mulai' => ['nullable', 'required_with:juz_sampai', 'integer', 'min:1', 'max:30'],
            'juz_sampai' => ['nullable', 'integer', 'min:1', 'max:30', 'gte:juz_mulai'],
            'juz' => ['nullable', 'string', 'max:30'],
            'halaman_mulai' => ['nullable', 'required_with:halaman_sampai', 'integer', 'min:1', 'max:604'],
            'halaman_sampai' => ['nullable', 'integer', 'min:1', 'max:604', 'gte:halaman_mulai'],
            'no_halaman' => ['nullable', 'string', 'max:50'],
            'jumlah_halaman' => ['nullable', 'integer', 'min:1', 'max:604'],
            'predikat' => ['nullable', Rule::enum(PredikatSetoran::class)],
            'catatan_kendala' => ['nullable', 'string', 'max:1000'],
        ];

        if ($requireContext) {
            $rules['semester_id'] = ['nullable', 'integer', 'exists:semesters,id'];
            $rules['halaqah_id'] = ['required', 'integer', 'exists:tahfidz_halaqahs,id'];
            $rules['santri_id'] = ['required', 'integer', 'exists:santris,id'];
        }

        return $request->validate($rules, [
            'juz_mulai.required_with' => 'Juz mulai wajib diisi apabila juz sampai diisi.',
            'halaman_mulai.required_with' => 'Halaman mulai wajib diisi apabila halaman sampai diisi.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizeSetoranPayload(array $validated): array
    {
        $juzMulai = ! empty($validated['juz_mulai']) ? (int) $validated['juz_mulai'] : null;
        $juzSampai = ! empty($validated['juz_sampai']) ? (int) $validated['juz_sampai'] : $juzMulai;

        $halMulai = ! empty($validated['halaman_mulai']) ? (int) $validated['halaman_mulai'] : null;
        $halSampai = ! empty($validated['halaman_sampai']) ? (int) $validated['halaman_sampai'] : $halMulai;

        $jumlahHalaman = ! empty($validated['jumlah_halaman'])
            ? (int) $validated['jumlah_halaman']
            : ($halMulai !== null && $halSampai !== null ? max(1, $halSampai - $halMulai + 1) : 1);

        $juzLabel = trim((string) ($validated['juz'] ?? ''));
        if ($juzLabel === '' && $juzMulai !== null) {
            $juzLabel = ($juzSampai !== null && $juzSampai !== $juzMulai)
                ? "{$juzMulai} - {$juzSampai}"
                : (string) $juzMulai;
        }

        $halLabel = trim((string) ($validated['no_halaman'] ?? ''));
        if ($halLabel === '' && $halMulai !== null) {
            $halLabel = ($halSampai !== null && $halSampai !== $halMulai)
                ? "{$halMulai} - {$halSampai}"
                : (string) $halMulai;
        }

        return [
            'tanggal_setor' => $validated['tanggal_setor'],
            'jenis_setoran' => $validated['jenis_setoran'],
            'juz_mulai' => $juzMulai,
            'juz_sampai' => $juzSampai,
            'juz' => $juzLabel !== '' ? $juzLabel : null,
            'halaman_mulai' => $halMulai,
            'halaman_sampai' => $halSampai,
            'no_halaman' => $halLabel !== '' ? $halLabel : null,
            'jumlah_halaman' => $jumlahHalaman,
            'predikat' => ($validated['predikat'] ?? '') !== '' ? $validated['predikat'] : null,
            'catatan_kendala' => trim((string) ($validated['catatan_kendala'] ?? '')) ?: null,
        ];
    }
}
